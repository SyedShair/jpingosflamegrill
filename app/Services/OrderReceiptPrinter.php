<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Mike42\Escpos\CapabilityProfile;
use Mike42\Escpos\PrintConnectors\DummyPrintConnector;
use Mike42\Escpos\PrintConnectors\PrintConnector;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;

/**
 * Restaurant order receipt (ESC/POS), laid out like the print9.pdf sample:
 *
 *   shop name · order # / type · date / time · "Order Invoice"
 *   customer block · Item/Price/Qty/Total table · sub-totals · Grand Total
 *   boxed PAYMENT block with COLLECT amount · thank-you · phone · QR code
 *
 * Save as app/Services/OrderReceiptPrinter.php
 */
class OrderReceiptPrinter
{
    /** Characters per line in Font A by paper width (mm). If an 80mm roll leaves a gap on the right, change 42 to 48. */
    private const COLS = [58 => 32, 80 => 42];

    /** Set true to print item rows in double height (easier to read in a kitchen). */
    private const BIG_ITEMS = false;

    /**
     * true  = items grouped under their menu category (STARTERS, MAINS ...), bold,
     *         with extras listed under each item (kitchen-friendly).
     * false = the Item | Price | Qty | Total table from the sample.
     */
    private const GROUP_BY_CATEGORY = true;

    /**
     * How the stored extras are priced. true  = each extra's price_delta is PER ITEM
     * (so 2 x steak with a £1.50 sauce = £3.00 of sauce on the line).
     * false = price_delta is already the total for the whole line.
     */
    private const OPTION_PRICE_PER_UNIT = true;

    /** UK currency symbol. In Windows-1252, £ is byte 0xA3. */
    private const CURRENCY = '£';

    /**
     * Star TSP100III ESC/POS code table:
     * 32 (0x20) = Windows-1252.
     * The printer must be configured for ESC/POS emulation.
     */
    private const STAR_CP1252_TABLE = 32;

    private Printer $p;
    private int $cols;    // characters per line, Font A
    private int $colsB;   // characters per line, Font B (smaller text)

    /**
     * Print straight to a printer on THIS machine (Windows share).
     * Use this on the restaurant PC (localhost). It cannot run on Linux hosting.
     */
    public function print(Order $order, int $paperWidth = 80, ?string $share = null): void
    {
        $share ??= config('restaurant.printer_share', 'StarTSP');

        unset($this->p);
        $connector = new WindowsPrintConnector($share);

        try {
            $this->build($order, $paperWidth, $connector);
        } finally {
            if (isset($this->p)) {
                $this->p->close();
            }
        }
    }

    /**
     * Render the receipt to raw ESC/POS bytes WITHOUT touching any printer.
     * Works on any OS, including the live Linux server. The restaurant PC's
     * print agent downloads these bytes and sends them to the Star printer.
     */
    public function bytes(Order $order, int $paperWidth = 80): string
    {
        unset($this->p);
        $connector = new DummyPrintConnector();

        try {
            $this->build($order, $paperWidth, $connector);
            $data = $connector->getData();
        } finally {
            if (isset($this->p)) {
                $this->p->close();   // finalises the dummy connector
            }
        }

        return $data;
    }

    private function build(Order $order, int $paperWidth, PrintConnector $connector): void
    {
        $order->loadMissing(['items', 'latestPayment']);

        $this->cols  = self::COLS[$paperWidth] ?? 42;
        $this->colsB = intdiv($this->cols * 4, 3);   // Font B is 4/3 as dense as Font A

        // Keep the simple profile to avoid unsupported automatic code-page conversion.
        // We select Star's CP1252 table directly and send pre-encoded bytes with textRaw().
        $profile = CapabilityProfile::load('simple');
        $this->p = new Printer($connector, $profile);

        // Star ESC/POS command: ESC GS t n, with n=32 (Windows-1252).
        $this->p->getPrintConnector()->write("\x1B\x1D\x74" . chr(self::STAR_CP1252_TABLE));

        $this->render($order);
        $this->p->feed(3);
        $this->p->cut();
    }

    private function render(Order $order): void
    {
        $p          = $this->p;
        $c          = $this->cols;
        $setting    = Setting::current();
        $isDelivery = $order->order_type === 'delivery';
        $isDining   = $order->order_type === 'dining';
        $typeLabel  = $isDining ? 'Dining' : ucfirst($order->order_type);
        $payment    = $order->latestPayment;
        $phone      = $setting->phone ?: config('restaurant.phone');

        /* =====================================================
           HEADER — shop name, optional address / VAT
        ===================================================== */
        $shop = ltrim(trim((string) ($setting->site_name ?: config('app.name', 'Restaurant'))), '0');
        $shop = trim($shop) !== '' ? trim($shop) : 'Restaurant';

        // Everything is centred in software (padding spaces), so it stays centred
        // even if the printer ignores its own justification command.
        $p->setJustification(Printer::JUSTIFY_LEFT);

        $doubleWide = mb_strlen($shop) * 2 <= $c;
        $p->setEmphasis(true);
        $p->selectPrintMode(
            $doubleWide
                ? Printer::MODE_DOUBLE_HEIGHT | Printer::MODE_DOUBLE_WIDTH
                : Printer::MODE_DOUBLE_HEIGHT
        );
        foreach (explode("\n", wordwrap($shop, $doubleWide ? intdiv($c, 2) : $c, "\n", true)) as $line) {
            $this->t($this->center($line, $c, $doubleWide ? 2 : 1) . "\n");
        }
        $p->selectPrintMode();
        $p->setEmphasis(false);

        $this->small();
        if ($setting->address) {
            foreach (explode("\n", wordwrap((string) $setting->address, $this->colsB, "\n", true)) as $line) {
                $this->t($this->center($line, $this->colsB) . "\n");
            }
        }
        if ($setting->vat_number) {
            $this->t($this->center('VAT No: ' . $setting->vat_number, $this->colsB) . "\n");
        }
        $this->normal();

        $this->t("\n");

        /* =====================================================
           ORDER META — order # + type, date + time
        ===================================================== */
        $p->setEmphasis(true);
        $this->t($this->row('Order #' . $order->order_number, $typeLabel));
        $p->setEmphasis(false);
        $this->t($this->row('Date ' . $order->created_at->format('d/m/Y'), $order->created_at->format('H:i')));

        if ($order->is_pre_order && $order->pre_order_date) {
            $when = Carbon::parse($order->pre_order_date)->format('D d/m/Y');
            if ($order->pre_order_time) {
                $when .= ' ' . Carbon::parse($order->pre_order_time)->format('H:i');
            }
            $this->t($this->rule('-'));
            $p->setEmphasis(true);
            $this->t($this->row($isDining ? 'TABLE BOOKED' : 'SCHEDULED', $when));
            $p->setEmphasis(false);
        }

        /* =====================================================
           "O r d e r   I n v o i c e" — spaced-out title
        ===================================================== */
        $this->t("\n");
        $p->setEmphasis(true);
        $this->t($this->center($this->spaced('Order Invoice'), $c) . "\n");
        $p->setEmphasis(false);
        $this->t("\n");

        /* =====================================================
           CUSTOMER
        ===================================================== */
        $p->setEmphasis(true);
        $this->t(strtoupper($typeLabel) . "\n");
        $p->setEmphasis(false);

        $p->setEmphasis(true);
        $this->t(mb_strtoupper(trim($order->first_name . ' ' . $order->last_name)) . "\n");
        $this->t($order->phone . "\n");

        if ($isDelivery) {
            $addr = $order->address . ($order->apartment ? ', ' . $order->apartment : '');
            $this->t($this->wrap(mb_strtoupper($addr), $c));
            $this->t(mb_strtoupper(trim($order->city . ' ' . $order->postcode)) . "\n");
        }
        if ($order->notes) {
            $this->t("\n");
            $this->t($this->wrap('NOTE: ' . mb_strtoupper((string) $order->notes), $c));
        }
        $p->setEmphasis(false);

        /* =====================================================
           ITEMS — grouped by category (or the classic table)
        ===================================================== */
        $this->t($this->rule('-'));

        if (self::GROUP_BY_CATEGORY) {
            $this->groupedItems($order);
        } else {
            $this->tableItems($order);
        }

        /* =====================================================
           TOTALS — Sub-Total, Discount, Delivery Fee, Grand Total
        ===================================================== */
        $this->t("\n");
        $this->t($this->row('Sub-Total', $this->money($order->subtotal)));

        if ((float) $order->discount_total > 0) {
            $this->t($this->row(
                'Discount' . ($order->coupon_code ? ' (' . $order->coupon_code . ')' : ''),
                '-' . $this->money($order->discount_total)
            ));
        }
        if ($isDelivery) {
            $fee = (float) $order->delivery_fee;
            $this->t($this->row('Delivery Fee', $fee > 0 ? $this->money($fee) : 'FREE'));
        }

        $this->t($this->dash());
        $p->setEmphasis(true);
        $p->selectPrintMode(Printer::MODE_DOUBLE_HEIGHT);
        $this->t($this->row('Grand Total', $this->money($order->total)));
        $p->selectPrintMode();
        $p->setEmphasis(false);
        $this->t("\n");

        /* =====================================================
           PAYMENT — boxed block
        ===================================================== */
        if ($payment) {
            $labels = ['cod' => 'CASH ON DELIVERY', 'card' => 'CARD'];

            $this->t($this->boxEdge());

            $p->setEmphasis(true);
            $this->t($this->box('PAYMENT'));
            $p->setEmphasis(false);

            $this->t($this->boxRow('Method', $labels[$payment->method] ?? strtoupper((string) $payment->method)));
            $this->t($this->boxRow('Status', strtoupper((string) $payment->status)));

            if ($payment->transaction_id) {
                $this->t($this->boxRow('Txn', (string) $payment->transaction_id));
            }
            if ($payment->paid_at) {
                $this->t($this->boxRow('Paid', $payment->paid_at->format('d/m/Y H:i')));
            }

            $collect = $payment->method === 'cod' && $payment->status === 'pending';
            $isPaid  = $payment->status === 'paid';

            if ($collect || $isPaid) {
                $this->t($this->boxDash());
                $p->setEmphasis(true);
                $p->selectPrintMode(Printer::MODE_DOUBLE_HEIGHT);
                $this->t($this->boxCenter($collect ? 'COLLECT ' . $this->money($order->total) : 'PAID'));
                $p->selectPrintMode();
                $p->setEmphasis(false);
            }

            $this->t($this->boxEdge());
            $this->t("\n");
        }

        /* =====================================================
           FOOTER — thank-you, phone, QR code
        ===================================================== */
        $p->setEmphasis(true);
        $this->t($this->center($isDining ? 'Enjoy your meal.' : 'Thank you for your order.', $c) . "\n");
        $p->setEmphasis(false);

        if ($phone) {
            $this->small();
            $this->t($this->center('Tel: ' . $phone, $this->colsB) . "\n");
            $this->normal();
        }

        // QR code (skipped silently if the printer/mode doesn't support it).
        // It is the only part that uses the printer's own centring.
        try {
            $p->feed(1);
            $p->setJustification(Printer::JUSTIFY_CENTER);
            $p->qrCode(
                route('storefront.order.confirmation', $order->order_number),
                Printer::QR_ECLEVEL_M,
                6
            );
            $p->setJustification(Printer::JUSTIFY_LEFT);
            $this->small();
            $this->t($this->center('Scan to view your order', $this->colsB) . "\n");
            $this->normal();
        } catch (\Throwable $e) {
            report($e);
            $p->setJustification(Printer::JUSTIFY_LEFT);
        }
    }

    /**
     * Convert UTF-8 application text to Windows-1252 and send it without
     * escpos-php attempting a second encoding conversion.
     *
     * Supports normal English names and common Western European accents.
     * Characters that cannot be represented in CP1252 are transliterated.
     */
    private function t(string $s): void
    {
        if ($s === '') {
            return;
        }

        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);

        if ($encoded === false) {
            $encoded = mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        }

        $this->p->textRaw($encoded);
    }

    /* ---------- item layouts ---------- */

    /**
     * Kitchen-friendly layout: items grouped by menu category, each item in bold
     * ("2 x Chicken 65 .... £9.90") with its extras listed in bold underneath.
     *
     * An item's stored line total already INCLUDES its extras, so the main line shows
     * the item's own price (line total minus extras) and each extra is listed below
     * with its own price. Main price + extras always add up to the stored line total.
     */
    private function groupedItems(Order $order): void
    {
        $p = $this->p;
        $c = $this->cols;

        $categories = $this->categoryNames($order);

        // Group by category, keeping the order the items were placed in.
        $groups = [];
        foreach ($order->items as $item) {
            $name = $categories[$item->menu_item_id] ?? null;
            $key  = $name ?: (($item->deal_name || $item->deal_id) ? 'Deals' : 'Other');
            $groups[$key][] = $item;
        }

        $showHeadings = count($groups) > 1;

        foreach ($groups as $heading => $items) {
            if ($showHeadings) {
                $p->setEmphasis(true);
                $p->selectPrintMode(Printer::MODE_DOUBLE_HEIGHT);
                $this->t($this->center('* ' . strtoupper((string) $heading) . ' *', $c) . "\n");
                $p->selectPrintMode();
                $p->setEmphasis(false);
            }

            foreach ($items as $item) {
                // Item line: bold, wrapped, total on the right
                [$mainPrice, , $extraMultiplier] = $this->splitLine($item);

                $p->setEmphasis(true);
                if (self::BIG_ITEMS) {
                    $p->selectPrintMode(Printer::MODE_DOUBLE_HEIGHT);
                }
                $this->t($this->wrapRow(
                    $item->quantity . ' x ' . mb_strtoupper((string) $item->name),
                    $this->money($mainPrice),
                    4
                ));
                if (self::BIG_ITEMS) {
                    $p->selectPrintMode();
                }

                // Extras: bold, indented under the item
                foreach ($item->options ?? [] as $option) {
                    $delta = (float) ($option['price_delta'] ?? 0) * $extraMultiplier;
                    $this->t($this->wrapRow(
                        '  + ' . mb_strtoupper((string) ($option['name'] ?? '')),
                        $delta > 0 ? $this->money($delta) : '',
                        6
                    ));
                }
                $p->setEmphasis(false);

                // Deal name in the smaller font
                if ($item->deal_name) {
                    $this->small();
                    $this->t($this->wrap('  DEAL: ' . mb_strtoupper((string) $item->deal_name), $this->colsB));
                    $this->normal();
                }
            }

            $this->t("\n");
        }
    }

    /** The classic Item | Price | Qty | Total table from the sample receipt. */
    private function tableItems(Order $order): void
    {
        $p = $this->p;
        $c = $this->cols;

        $showPrice = $c >= 40;                         // 58mm paper: drop the Price column
        $priceW = 7;
        $qtyW   = 3;
        $totW   = 8;
        $nameW  = $c - $qtyW - $totW - 2 - ($showPrice ? $priceW + 1 : 0);

        $p->setEmphasis(true);
        $this->t(
            $this->padRight('Item', $nameW)
            . ($showPrice ? ' ' . $this->lpad('Price', $priceW) : '')
            . ' ' . $this->lpad('Qty', $qtyW)
            . ' ' . $this->lpad('Total', $totW) . "\n"
        );
        $p->setEmphasis(false);
        $this->t($this->rule('='));

        foreach ($order->items as $item) {
            if (self::BIG_ITEMS) {
                $p->selectPrintMode(Printer::MODE_DOUBLE_HEIGHT);
            }

            $nameLines = explode("\n", wordwrap((string) $item->name, $nameW, "\n", true));

            // Main line = the item's own price; extras are listed below with theirs.
            [$mainPrice, , $extraMultiplier] = $this->splitLine($item);
            $mainUnit = $mainPrice / max(1, (int) $item->quantity);

            $this->t(
                $this->padRight((string) array_shift($nameLines), $nameW)
                . ($showPrice ? ' ' . $this->lpad($this->money($mainUnit), $priceW) : '')
                . ' ' . $this->lpad((string) $item->quantity, $qtyW)
                . ' ' . $this->lpad($this->money($mainPrice), $totW) . "\n"
            );
            foreach ($nameLines as $extra) {
                $this->t($extra . "\n");
            }

            if (self::BIG_ITEMS) {
                $p->selectPrintMode();
            }

            // Deal + options in the smaller font, like the sample
            $hasSub = $item->deal_name || ! empty($item->options);
            if ($hasSub) {
                $this->small();

                if ($item->deal_name) {
                    $this->t($this->wrap('  Deal: ' . $item->deal_name, $this->colsB));
                }
                foreach ($item->options ?? [] as $option) {
                    $delta = (float) ($option['price_delta'] ?? 0) * $extraMultiplier;
                    $this->t($this->row(
                        '  + ' . ($option['name'] ?? ''),
                        $delta > 0 ? $this->money($delta) : '',
                        $this->colsB
                    ));
                }

                $this->normal();
            }
        }

    }

    /**
     * Split an order line into the item's own price and its extras.
     *
     * @return array{0: float, 1: float, 2: int} [main price for the line, extras total for the line,
     *                                             multiplier to apply to each extra's price_delta]
     */
    private function splitLine($item): array
    {
        $multiplier = self::OPTION_PRICE_PER_UNIT ? max(1, (int) $item->quantity) : 1;

        $extras = 0.0;
        foreach ($item->options ?? [] as $option) {
            $extras += (float) ($option['price_delta'] ?? 0) * $multiplier;
        }

        $main = max(0.0, round((float) $item->line_total - $extras, 2));

        return [$main, $extras, $multiplier];
    }

    /** menu_item_id => category name for every item in the order (empty if unavailable). */
    private function categoryNames(Order $order): array
    {
        $ids = $order->items->pluck('menu_item_id')->filter()->unique()->values()->all();

        if (! $ids || ! class_exists(\App\Models\MenuItem::class)) {
            return [];
        }

        try {
            return \App\Models\MenuItem::with('category')
                ->whereIn('id', $ids)
                ->get()
                ->mapWithKeys(fn ($m) => [$m->id => $m->category->name ?? null])
                ->all();
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    /**
     * Text on the left (wrapped if long) and a price on the right of the FIRST line.
     * Continuation lines are indented by $indent spaces.
     */
    private function wrapRow(string $text, string $right, int $indent = 4): string
    {
        $width = max(8, $this->cols - max(mb_strlen($right) + 1, $indent));
        $lines = explode("\n", wordwrap($text, $width, "\n", true));

        $out = $this->row((string) array_shift($lines), $right);
        foreach ($lines as $line) {
            $out .= str_repeat(' ', $indent) . $line . "\n";
        }

        return $out;
    }

    /* ---------- font helpers ---------- */

    private function small(): void
    {
        $this->p->setFont(Printer::FONT_B);
    }

    private function normal(): void
    {
        $this->p->setFont(Printer::FONT_A);
    }

    /* ---------- layout helpers ---------- */

    private function money($amount): string
    {
        return self::CURRENCY . number_format((float) $amount, 2);
    }

    private function rule(string $char): string
    {
        return str_repeat($char, $this->cols) . "\n";
    }

    /** "- - - - -" dashed line, full width. */
    private function dash(): string
    {
        return substr(str_repeat('- ', (int) ceil($this->cols / 2)), 0, $this->cols) . "\n";
    }

    private function padRight(string $s, int $w): string
    {
        return $s . str_repeat(' ', max(0, $w - mb_strlen($s)));
    }

    private function lpad(string $s, int $w): string
    {
        return str_repeat(' ', max(0, $w - mb_strlen($s))) . $s;
    }

    /**
     * Centre text on a line using padding spaces (does not rely on the printer's
     * justification command). $width = characters per line in the current font;
     * $scale = 2 when the line is printed double-width (every character, including
     * the padding spaces, is then twice as wide).
     */
    private function center(string $text, ?int $width = null, int $scale = 1): string
    {
        $width ??= $this->cols;
        $pad = max(0, intdiv($width - mb_strlen($text) * $scale, 2 * $scale));

        return str_repeat(' ', $pad) . $text;
    }

    /** "O r d e r   I n v o i c e" */
    private function spaced(string $text): string
    {
        return implode('   ', array_map(
            fn (string $word) => implode(' ', mb_str_split($word)),
            explode(' ', $text)
        ));
    }

    /** Left text + right text on one full-width line. */
    private function row(string $left, string $right, ?int $width = null): string
    {
        $width ??= $this->cols;
        $space = $width - mb_strlen($left) - mb_strlen($right);

        if ($space < 1) {
            $left  = mb_substr($left, 0, max(0, $width - mb_strlen($right) - 1));
            $space = 1;
        }

        return $left . str_repeat(' ', $space) . $right . "\n";
    }

    private function wrap(string $text, int $width): string
    {
        $lines = explode("\n", wordwrap($text, max(1, $width), "\n", true));

        return implode("\n", $lines) . "\n";
    }

    /* ---------- payment box helpers ---------- */

    /** +------------------------------------+ */
    private function boxEdge(): string
    {
        return '+' . str_repeat('-', $this->cols - 2) . "+\n";
    }

    /** |  - - - - - - - - - - - - - - - - - |  */
    private function boxDash(): string
    {
        $inner = $this->cols - 4;

        return '| ' . substr(str_repeat('- ', (int) ceil($inner / 2)), 0, $inner) . " |\n";
    }

    private function box(string $inner): string
    {
        $w = $this->cols - 4;

        return '| ' . $this->padRight(mb_substr($inner, 0, $w), $w) . " |\n";
    }

    private function boxRow(string $left, string $right): string
    {
        $w     = $this->cols - 4;
        $space = max(1, $w - mb_strlen($left) - mb_strlen($right));

        return $this->box($left . str_repeat(' ', $space) . $right);
    }

    private function boxCenter(string $text): string
    {
        $w   = $this->cols - 4;
        $pad = max(0, intdiv($w - mb_strlen($text), 2));

        return $this->box(str_repeat(' ', $pad) . $text);
    }
}