{{-- resources/views/livewire/orders/accept-queue.blade.php --}}
<div
    wire:poll.3s.keep-alive="$refresh"
    x-data="{
        thermalWidth: localStorage.getItem('thermalWidth') || '80',

        /* Thermal = AJAX print straight to the Star printer (toast shows the result).
           A4 = printable page opened in a new tab. */
        printOrder(id, url, format, el) {
            if (format === 'thermal') {
                const card  = el && el.closest ? el.closest('.accept-order-card') : null;
                const numEl = card ? card.querySelector('.order-number') : null;
                const label = numEl ? numEl.textContent.trim() : '';

                /* Animated printer toast. Any alert() the print code raises is
                   routed into this same toast (see JpToast.replaceAlert). */
                const t = window.JpToast.printing(label, this.thermalWidth);
                window.__jpPrintToast = t;

                let result;
                try {
                    result = window.printOrderReceipt(id, el, this.thermalWidth);
                } catch (e) {
                    window.__jpPrintToast = null;
                    t.error(e && e.message ? e.message : null);
                    return;
                }

                if (result && typeof result.then === 'function') {
                    result
                        .then((res) => { if (window.__jpPrintToast === t) { window.__jpPrintToast = null; res === false ? t.error() : t.success(); } })
                        .catch((e)  => { if (window.__jpPrintToast === t) { window.__jpPrintToast = null; t.error(e && e.message ? e.message : null); } });
                } else {
                    /* print code returns nothing: close the toast if it never reports back */
                    setTimeout(() => {
                        if (window.__jpPrintToast === t) { window.__jpPrintToast = null; t.success('Sent to the printer'); }
                    }, 12000);
                }
                return;
            }
            window.open(url + '?format=a4', '_blank');
        },

        /* ---------- 24-hour kiosk: screen stays on + full screen ---------- */
        /* ---------- Auto reload every 4 minutes ---------- */
        reloadMs: 4 * 60 * 1000,   /* change the 4 to reload more / less often */
        reloadTimer: null,

        canReload() {
            if (this.wanted) return false;                       /* an order is waiting / the bell is ringing */
            if (window.__jpPrintToast) return false;             /* a receipt is being printed */
            if (document.querySelector('.adjust-item-line')) return false;   /* an order is open in Adjust mode */
            const a = document.activeElement;
            if (a && /^(INPUT|TEXTAREA)$/.test(a.tagName)) return false;      /* someone is typing */
            return true;
        },
        scheduleReload(ms) {
            clearTimeout(this.reloadTimer);
            this.reloadTimer = setTimeout(() => {
                if (!this.canReload()) { this.scheduleReload(15000); return; }   /* busy: try again in 15 s */
                try { sessionStorage.setItem('jpKiosk', this.fullscreen ? '1' : '0'); } catch (e) {}
                location.reload();
            }, ms || this.reloadMs);
        },

        wakeState: 'off',       /* 'on' | 'off' | 'unsupported' */
        wakeSentinel: null,
        fullscreen: false,      /* kiosk mode: the board covers the whole screen */
        usedFsApi: false,
        ac: null,

        init() {
            this.ac = new AbortController();
            const o = { signal: this.ac.signal };

            this.requestWake();

            /* after the 4-minute reload: put the board back into kiosk (full screen) look */
            try {
                if (sessionStorage.getItem('jpKiosk') === '1') { this.fullscreen = true; this.usedFsApi = false; }
            } catch (e) {}
            this.scheduleReload();

            /* the browser drops the screen lock when the tab is hidden: take it back when it is shown again */
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') this.requestWake();
            }, o);

            /* Esc / browser exit from real full screen also leaves kiosk mode */
            document.addEventListener('fullscreenchange', () => {
                if (!document.fullscreenElement && this.usedFsApi && this.fullscreen) {
                    this.fullscreen = false;
                    this.usedFsApi = false;
                }
            }, o);

            /* if the lock was refused (no tap yet / power saver), try again on the next tap */
            document.addEventListener('pointerdown', () => {
                if (this.wakeState === 'off') this.requestWake();
            }, { signal: this.ac.signal, passive: true });
        },

        destroy() {
            if (this.ac) this.ac.abort();
            clearTimeout(this.reloadTimer);
            if (this.wakeSentinel) { try { this.wakeSentinel.release(); } catch (e) {} }
        },

        async requestWake() {
            if (!('wakeLock' in navigator)) { this.wakeState = 'unsupported'; return; }
            if (this.wakeSentinel && !this.wakeSentinel.released) { this.wakeState = 'on'; return; }
            try {
                const s = await navigator.wakeLock.request('screen');
                this.wakeSentinel = s;
                this.wakeState = 'on';
                s.addEventListener('release', () => {
                    if (this.wakeSentinel === s) { this.wakeSentinel = null; this.wakeState = 'off'; }
                });
            } catch (e) {
                this.wakeState = 'off';
            }
        },

        toggleFullscreen() {
            if (this.fullscreen) {
                this.fullscreen = false;
                this.usedFsApi = false;
                if (document.fullscreenElement) {
                    try { (document.exitFullscreen || document.webkitExitFullscreen).call(document); } catch (e) {}
                }
                return;
            }
            this.fullscreen = true;
            const el  = document.documentElement;
            const req = el.requestFullscreen || el.webkitRequestFullscreen;
            if (req) {
                this.usedFsApi = true;
                try {
                    Promise.resolve(req.call(el)).catch(() => { this.usedFsApi = false; });
                } catch (e) { this.usedFsApi = false; }
            }
            this.requestWake();
            this.sync();   /* this tap also unlocks the order-bell sound */
        },

        /* ---------- Uber-style looping order bell ---------- */
        wanted: false,      // server says: at least one live order needs action
        ringing: false,     // drives the shaking bell icon
        needsTap: false,    // browser blocked sound until the page is tapped once
        muted: localStorage.getItem('orderMuted') === '1',
        baseTitle: document.title,

        setRinging(on) {
            const was = this.wanted;
            this.wanted = on;
            if (on && !was && navigator.vibrate) navigator.vibrate([400, 200, 400]);
            this.sync();
        },
        sync() {
            const a = this.$refs.ring;
            const shouldRing = this.wanted && !this.muted;
            this.ringing = this.wanted;
            document.title = this.wanted ? '🔔 NEW ORDER!' : this.baseTitle;
            if (shouldRing) {
                if (a.paused) {
                    a.play().then(() => this.needsTap = false).catch(() => this.needsTap = true);
                }
            } else {
                a.pause();
                a.currentTime = 0;
                this.needsTap = false;
            }
        },
        enableSound() { this.sync(); },
        toggleMute() {
            this.muted = !this.muted;
            localStorage.setItem('orderMuted', this.muted ? '1' : '0');
            this.sync();
        }
    }"
    x-on:orders-need-action.window="setRinging($event.detail.count > 0)"
    x-on:keydown.escape.window="if (fullscreen && !usedFsApi) toggleFullscreen()"
>

    {{-- Looping bell: plays while a live order is waiting, stops when none are --}}
    <audio x-ref="ring" src="{{ asset('storefront/assets/audio/ring.wav') }}" loop preload="auto"></audio>

    {{-- Browsers block sound until the page has been tapped once --}}
    <div x-show="needsTap" x-cloak x-on:click="enableSound()"
         style="position:fixed;top:0;left:0;right:0;z-index:4000;background:#D9A441;color:#1A1A1A;text-align:center;padding:14px;font-weight:800;cursor:pointer;">
        🔔 Tap here to turn on the order bell
    </div>

    <style>
        [x-cloak] { display: none !important; }

        .accept-queue-page {
            background: #0f0f0f;
            min-height: 100vh;
            padding: 24px;
        }

        .accept-queue-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .accept-queue-head h1 {
            color: #fff;
            font-weight: 800;
            margin: 0;
        }

        .accept-queue-tools {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .receipt-width {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #9ca3af;
            font-size: 13px;
        }

        .receipt-width select {
            background: #1f1f1f;
            color: #fff;
            border: 1px solid #333;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 13px;
        }

        /* ---------- Bell icon + mute button ---------- */

        .ring-bell { font-size: 26px; display: inline-block; opacity: .5; }

        .ring-bell.is-ringing {
            opacity: 1;
            animation: bell-shake .6s ease-in-out infinite;
            transform-origin: 50% 10%;
        }

        @keyframes bell-shake {
            0%, 100% { transform: rotate(0); }
            20%      { transform: rotate(18deg); }
            40%      { transform: rotate(-16deg); }
            60%      { transform: rotate(12deg); }
            80%      { transform: rotate(-8deg); }
        }

        /* Screen-on status + full screen buttons (24-hour kiosk use) */
        .wake-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #1f1f1f;
            border: 1px solid #333;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 700;
            color: #9ca3af;
            cursor: pointer;
        }
        .wake-chip i { width: 8px; height: 8px; border-radius: 50%; background: #6b7280; display: inline-block; }
        .wake-chip.is-on { color: #fff; }
        .wake-chip.is-on i { background: #1a9c5c; box-shadow: 0 0 0 3px rgba(26,156,92,.25); }
        .wake-chip.is-off i { background: #D22027; }

        /* Kiosk mode: the order board covers the whole screen, above the admin menu and header */
        .accept-queue-page.is-kiosk {
            position: fixed !important;
            inset: 0 !important;
            margin: 0 !important;
            width: 100vw !important;
            max-width: none !important;
            height: 100vh !important;
            height: 100dvh !important;
            z-index: 2500;
            overflow: auto;
            box-sizing: border-box;
        }

        .kiosk-exit {
            position: fixed;
            right: 14px;
            bottom: 14px;
            z-index: 3500;
            background: rgba(31,31,31,.92);
            color: #fff;
            border: 1px solid #444;
            border-radius: 999px;
            padding: 10px 16px;
            font-size: 13px;
            font-weight: 800;
            box-shadow: 0 6px 20px rgba(0,0,0,.45);
        }

        .mute-btn {
            background: #1f1f1f;
            color: #fff;
            border: 1px solid #333;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 700;
        }

        /* =========================================================
           FULL-SCREEN "TAP ANYWHERE TO ACCEPT" OVERLAY
           A brand-new order takes over the whole screen until it's
           acted on, rather than quietly waiting in a column.
        ========================================================== */

        .accept-overlay {
            position: fixed;
            inset: 0;
            z-index: 3000;
            background: rgba(0, 0, 0, .45);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .accept-overlay-card {
            background: #1a9c5c;
            border-radius: 24px;
            width: 380px;
            max-width: 90vw;
            padding: 48px 28px;
            text-align: center;
            cursor: pointer;
            animation: accept-overlay-pop .25s ease, accept-overlay-pulse 1.4s ease-in-out .25s infinite;
        }

        @keyframes accept-overlay-pop {
            from { transform: scale(.9); opacity: 0; }
            to   { transform: scale(1); opacity: 1; }
        }

        @keyframes accept-overlay-pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(255, 255, 255, .55); }
            50%      { box-shadow: 0 0 0 26px rgba(255, 255, 255, 0); }
        }

        .accept-overlay-count {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .2);
            color: #fff;
            font-size: 44px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }

        .accept-overlay-title { color: #fff; font-size: 24px; font-weight: 800; }
        .accept-overlay-order-number { color: rgba(255, 255, 255, .85); font-size: 15px; margin-top: 4px; }
        .accept-overlay-total { color: #fff; font-size: 18px; font-weight: 800; margin-top: 10px; }
        .accept-overlay-sub { color: rgba(255, 255, 255, .75); font-size: 14px; margin-top: 14px; }

        .accept-overlay-actions { display: flex; gap: 10px; margin-top: 26px; }

        .accept-overlay-actions button {
            flex: 1;
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 800;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: .02em;
        }

        .accept-overlay-btn-reject { background: rgba(255, 255, 255, .15); color: #fff; }
        .accept-overlay-btn-accept { background: #fff; color: #1a9c5c; }

        /* =========================================================
           BOARD — New / Confirmed / Preparing / Ready side by side.
           4 columns on a wide screen, 2 on a tablet, 1 on a phone.
        ========================================================== */

        .accept-queue-board {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            align-items: start;
        }

        @media (max-width: 1399px) {
            .accept-queue-board { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 799px) {
            .accept-queue-board { grid-template-columns: 1fr; }
        }

        .accept-queue-column-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            padding: 0 4px;
        }

        .accept-queue-column-head h2 {
            color: #fff;
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin: 0;
        }

        .accept-queue-column-head .count-badge {
            background: #262626;
            color: #d1d5db;
            font-size: 12px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
        }

        .accept-queue-column.is-pending   .count-badge { background: #D9A441; color: #1A1A1A; }
        .accept-queue-column.is-confirmed .count-badge { background: #6366f1; color: #fff; }
        .accept-queue-column.is-preparing .count-badge { background: #2563eb; color: #fff; }
        .accept-queue-column.is-ready     .count-badge { background: #1a9c5c; color: #fff; }

        .accept-queue-column-body { display: flex; flex-direction: column; gap: 16px; }

        .accept-queue-column-empty {
            color: #6b7280;
            text-align: center;
            padding: 40px 12px;
            font-size: 13.5px;
            border: 1px dashed #2a2a2a;
            border-radius: 12px;
        }

        /* =========================================================
           ORDER CARD
        ========================================================== */

        .accept-order-card {
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0,0,0,.3);
            animation: accept-card-in .3s ease;
        }

        @keyframes accept-card-in {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .accept-order-card .card-head {
            background: #1A1A1A;
            color: #fff;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .accept-order-card .card-head .order-number { font-weight: 800; font-size: 16px; }

        .accept-order-card .card-head .order-type {
            text-transform: uppercase;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
            padding: 4px 10px;
            border-radius: 20px;
        }

        .accept-order-card .order-type.type-delivery { background: #D9A441; color: #1A1A1A; }
        .accept-order-card .order-type.type-pickup   { background: #60a5fa; color: #0b2545; }
        .accept-order-card .order-type.type-dining   { background: #c4b5fd; color: #2e1065; }

        .accept-order-card .card-body { padding: 18px 20px; }

        .accept-order-card .waiting-time { font-size: 12px; color: #9ca3af; margin-bottom: 8px; }

        .accept-order-card .preorder-flag {
            background: #fdf6e9;
            border: 1px solid #f0dca3;
            color: #7a5c12;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12.5px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .accept-order-card .customer-line {
            font-size: 13px;
            color: #374151;
            margin-bottom: 10px;
            line-height: 1.5;
        }

        .accept-order-card .customer-line strong { color: #111827; }

        .accept-order-card .item-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            margin-bottom: 8px;
            gap: 10px;
        }

        .accept-order-card .item-line .qty { font-weight: 700; margin-right: 6px; }

        .accept-order-card .card-subtotals {
            border-top: 1px solid #eee;
            padding-top: 12px;
            margin-top: 10px;
        }

        .accept-order-card .card-subtotals .sub-line {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 6px;
        }

        .accept-order-card .card-total {
            display: flex;
            justify-content: space-between;
            font-weight: 800;
            font-size: 16px;
        }

        .accept-order-card .card-actions { display: flex; gap: 10px; padding: 0 20px 14px; }

        .accept-order-card .card-actions button {
            flex: 1;
            border: none;
            border-radius: 10px;
            padding: 16px;
            font-weight: 800;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: .02em;
            transition: transform .1s ease, opacity .15s ease;
        }

        .accept-order-card .card-actions button:active { transform: scale(.96); }
        .accept-order-card .card-actions button[disabled] { opacity: .5; }

        .accept-order-card .btn-reject        { background: #fbe2e5; color: #b22b40; }
        .accept-order-card .btn-accept        { background: #1a9c5c; color: #fff; }
        .accept-order-card .btn-adjust        { background: #eef2ff; color: #3730a3; flex: 0 0 auto; padding-left: 18px; padding-right: 18px; }
        .accept-order-card .btn-prepare       { background: #6366f1; color: #fff; }
        .accept-order-card .btn-ready         { background: #2563eb; color: #fff; }
        .accept-order-card .btn-complete      { background: #1a9c5c; color: #fff; }
        .accept-order-card .btn-save-adjust   { background: #1a9c5c; color: #fff; }
        .accept-order-card .btn-cancel-adjust { background: #f3f4f6; color: #374151; }

        /* Print row — on every card, in every column */
        .accept-order-card .card-print { display: flex; gap: 8px; padding: 0 20px 18px; }

        .accept-order-card .card-print button {
            flex: 1;
            background: #fff;
            border: 1px solid #d1d5db;
            color: #374151;
            border-radius: 8px;
            padding: 9px 8px;
            font-size: 12px;
            font-weight: 700;
            transition: background .15s ease, border-color .15s ease;
        }

        .accept-order-card .card-print button:hover { background: #f3f4f6; border-color: #9ca3af; }
        .accept-order-card .card-print button[disabled] { opacity: .6; cursor: wait; }

        /* =========================================================
           ADJUST MODE
        ========================================================== */

        .accept-order-card .adjust-item-line { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        .accept-order-card .adjust-item-line .item-name { flex: 1; font-size: 14px; }

        .accept-order-card .adjust-qty-input {
            width: 56px;
            text-align: center;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            padding: 6px 4px;
            font-size: 14px;
            font-weight: 700;
        }

        .accept-order-card .adjust-remove-btn {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 8px;
            background: #fbe2e5;
            color: #b22b40;
            flex-shrink: 0;
            font-size: 16px;
            line-height: 1;
        }

        .accept-order-card .adjust-hint { font-size: 12px; color: #9ca3af; margin-bottom: 14px; }
    </style>

    {{-- =========================================================
         FULL-SCREEN ACCEPT OVERLAY — for orders that need acting on
         right now. Pre-orders scheduled for a future date are
         excluded (see AcceptQueue::render): they sit in the New
         column instead of blacking out the screen days early.
         The looping bell rings for exactly as long as this shows.
    ========================================================== --}}

    @if ($takeoverOrders->isNotEmpty())
        @php
            $nextOrder = $takeoverOrders->first();
            $nextLabel = $nextOrder->order_type === 'dining' ? 'Dining' : ucfirst($nextOrder->order_type);
        @endphp

        <div class="accept-overlay" wire:key="overlay-{{ $nextOrder->id }}">
            <div class="accept-overlay-card" wire:click="accept({{ $nextOrder->id }})">
                <div class="accept-overlay-count">{{ $takeoverOrders->count() }}</div>
                <div class="accept-overlay-title">New order{{ $takeoverOrders->count() > 1 ? 's' : '' }}</div>
                <div class="accept-overlay-order-number">
                    {{ $nextOrder->order_number }} &middot; {{ $nextLabel }}
                    @if ($nextOrder->is_pre_order && $nextOrder->pre_order_time)
                        &middot; for {{ \Illuminate\Support\Carbon::parse($nextOrder->pre_order_time)->format('g:i A') }}
                    @endif
                </div>
                <div class="accept-overlay-total">£{{ number_format($nextOrder->total, 2) }}</div>
                <div class="accept-overlay-sub">Tap anywhere to accept</div>

                <div class="accept-overlay-actions">
                    <button
                        type="button"
                        class="accept-overlay-btn-reject"
                        wire:click.stop="reject({{ $nextOrder->id }})"
                        wire:confirm="Reject order {{ $nextOrder->order_number }}?"
                        wire:loading.attr="disabled"
                    >
                        Reject
                    </button>
                    <button
                        type="button"
                        class="accept-overlay-btn-accept"
                        wire:click.stop="accept({{ $nextOrder->id }})"
                        wire:loading.attr="disabled"
                    >
                        Accept
                    </button>
                </div>
            </div>
        </div>
    @endif

    @php
        $columns = [
            ['stage' => 'pending',   'title' => 'New',       'orders' => $pendingOrders,   'empty' => "No new orders — they'll appear here automatically."],
            ['stage' => 'confirmed', 'title' => 'Confirmed', 'orders' => $confirmedOrders, 'empty' => 'No confirmed orders waiting.'],
            ['stage' => 'preparing', 'title' => 'Preparing', 'orders' => $preparingOrders, 'empty' => 'Nothing being prepared right now.'],
            ['stage' => 'ready',     'title' => 'Ready',     'orders' => $readyOrders,     'empty' => 'Nothing ready for pickup or dispatch.'],
        ];

        $activeTotal = $pendingOrders->count() + $confirmedOrders->count() + $preparingOrders->count() + $readyOrders->count();
    @endphp

    <div class="accept-queue-page" :class="{ 'is-kiosk': fullscreen }">

        <div class="accept-queue-head">
            <h1>Orders ({{ $activeTotal }})</h1>

            <div class="accept-queue-tools">
                {{-- Bell: shakes while an order is waiting; button mutes the sound only --}}
                <span class="ring-bell" :class="{ 'is-ringing': ringing }">🔔</span>
                <button type="button" class="mute-btn" x-on:click="toggleMute()"
                        x-text="muted ? '🔇 Bell off' : '🔔 Bell on'"></button>

                {{-- Screen stays on (Wake Lock). Tap it to try again if it shows red. --}}
                <span class="wake-chip" role="button" tabindex="0"
                      :class="{ 'is-on': wakeState === 'on', 'is-off': wakeState === 'off' }"
                      x-on:click="requestWake()"
                      :title="wakeState === 'on' ? 'The screen will not go to sleep while this page is open' : (wakeState === 'unsupported' ? 'This browser cannot keep the screen on: set Windows power to Never sleep' : 'Screen may turn off. Tap to try again')">
                    <i></i>
                    <span x-text="wakeState === 'on' ? 'Screen stays on' : (wakeState === 'unsupported' ? 'Use Windows power settings' : 'Screen may sleep - tap')"></span>
                </span>

                <button type="button" class="mute-btn" x-on:click="toggleFullscreen()"
                        x-text="fullscreen ? 'Exit full screen' : 'Full screen'"></button>

                <label class="receipt-width">
                    Receipt width
                    <select x-model="thermalWidth" x-on:change="localStorage.setItem('thermalWidth', thermalWidth)">
                        <option value="80">80 mm</option>
                        <option value="58">58 mm</option>
                    </select>
                </label>
            </div>
        </div>

        <div class="accept-queue-board">
            @foreach ($columns as $column)

                <div class="accept-queue-column is-{{ $column['stage'] }}" wire:key="column-{{ $column['stage'] }}">

                    <div class="accept-queue-column-head">
                        <h2>{{ $column['title'] }}</h2>
                        <span class="count-badge">{{ $column['orders']->count() }}</span>
                    </div>

                    <div class="accept-queue-column-body">
                        @forelse ($column['orders'] as $order)
                            @include('livewire.orders.partials.queue-card', [
                                'order' => $order,
                                'stage' => $column['stage'],
                            ])
                        @empty
                            <div class="accept-queue-column-empty">{{ $column['empty'] }}</div>
                        @endforelse
                    </div>

                </div>

            @endforeach
        </div>

    </div>

    <button type="button" class="kiosk-exit" x-show="fullscreen" x-cloak x-on:click="toggleFullscreen()">
        &#10005; Exit full screen
    </button>

    {{-- =========================================================
         ANIMATED TOAST NOTIFICATIONS (replaces alert()). Runs once;
         the toasts live on <body>, so the 3s Livewire poll never
         touches them.
    ========================================================== --}}
    @script
    <script>
if (!window.JpToast) (function (global) {
  'use strict';

  var CSS = [
    ':root{--jpt-bg:#1d2124;--jpt-text:#F6EFE4;--jpt-muted:#9BA7AB;--jpt-border:#343c40;',
    '--jpt-success:#1a9c5c;--jpt-error:#D22027;--jpt-warning:#D9A441;--jpt-info:#3B9AE1;--jpt-print:#E8782A}',

    '.jpt-wrap{position:fixed;top:18px;right:18px;z-index:5000;display:flex;flex-direction:column;gap:12px;',
    'width:min(390px,calc(100vw - 24px));pointer-events:none;font-family:Poppins,system-ui,-apple-system,"Segoe UI",sans-serif}',

    '.jpt{--c:var(--jpt-info);position:relative;display:flex;align-items:flex-start;gap:14px;padding:15px 40px 17px 14px;',
    'background:linear-gradient(135deg,rgba(255,255,255,.05),transparent 55%),var(--jpt-bg);color:var(--jpt-text);',
    'border:1px solid var(--jpt-border);border-radius:16px;overflow:hidden;pointer-events:auto;cursor:default;',
    'box-shadow:0 18px 40px rgba(0,0,0,.45),0 0 0 1px rgba(255,255,255,.02) inset,0 0 28px -8px var(--c);',
    'animation:jpt-in .55s cubic-bezier(.2,.9,.25,1.15) both;transition:height .35s ease,margin .35s ease,opacity .3s ease,transform .35s ease}',
    '.jpt::before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--c)}',
    '.jpt::after{content:"";position:absolute;inset:0;background:radial-gradient(120% 90% at 0% 0%,var(--c),transparent 55%);opacity:.14;pointer-events:none}',
    '.jpt-success{--c:var(--jpt-success)}.jpt-error{--c:var(--jpt-error)}.jpt-warning{--c:var(--jpt-warning)}',
    '.jpt-info{--c:var(--jpt-info)}.jpt-print{--c:var(--jpt-print)}',

    '@keyframes jpt-in{0%{opacity:0;transform:translateX(120%) scale(.92)}60%{opacity:1}100%{opacity:1;transform:none}}',
    '.jpt.jpt-leaving{opacity:0;transform:translateX(115%) scale(.96);height:0!important;margin-top:-12px;padding-top:0;padding-bottom:0;border-width:0}',

    '.jpt-ico{position:relative;z-index:1;flex:0 0 auto;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;',
    'background:color-mix(in srgb,var(--c) 18%,transparent);color:var(--c);animation:jpt-pop .6s .12s cubic-bezier(.2,1.4,.4,1) both}',
    '.jpt-ico svg{width:26px;height:26px;overflow:visible}',
    '@keyframes jpt-pop{0%{transform:scale(.3);opacity:0}100%{transform:scale(1);opacity:1}}',
    '.jpt-ico::after{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid var(--c);opacity:0;animation:jpt-ring 1s .25s ease-out 1}',
    '@keyframes jpt-ring{0%{transform:scale(.8);opacity:.7}100%{transform:scale(1.7);opacity:0}}',

    '.jpt-draw{fill:none;stroke:currentColor;stroke-width:2.6;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:64;stroke-dashoffset:64;animation:jpt-draw .5s .3s ease forwards}',
    '.jpt-draw.d2{animation-delay:.45s}',
    '@keyframes jpt-draw{to{stroke-dashoffset:0}}',
    '.jpt-error .jpt-ico{animation:jpt-pop .6s .12s cubic-bezier(.2,1.4,.4,1) both,jpt-shake .5s .55s ease 1}',
    '@keyframes jpt-shake{0%,100%{transform:translateX(0)}20%{transform:translateX(-5px)}40%{transform:translateX(5px)}60%{transform:translateX(-3px)}80%{transform:translateX(3px)}}',

    /* printer icon */
    '.jpt-printer .body{fill:none;stroke:currentColor;stroke-width:2;stroke-linejoin:round}',
    '.jpt-printer .tray{fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}',
    '.jpt-printer .paper{fill:#F6EFE4;stroke:currentColor;stroke-width:1.4;animation:jpt-paper 1.3s ease-in-out infinite}',
    '.jpt-printer .line{stroke:var(--c);stroke-width:1.4;stroke-linecap:round;animation:jpt-paper 1.3s ease-in-out infinite}',
    '@keyframes jpt-paper{0%{transform:translateY(-7px)}60%,100%{transform:translateY(2px)}}',
    '.jpt-printer .led{fill:#1a9c5c;animation:jpt-blink 1s steps(2) infinite}',
    '@keyframes jpt-blink{50%{opacity:.2}}',

    '.jpt-body{position:relative;z-index:1;min-width:0;padding-top:1px}',
    '.jpt-title{font-weight:700;font-size:14.5px;line-height:1.3;letter-spacing:.01em}',
    '.jpt-msg{font-size:13px;line-height:1.45;color:var(--jpt-muted);margin-top:2px;word-wrap:break-word}',
    '.jpt-title:empty{display:none}.jpt-title:empty+.jpt-msg{color:var(--jpt-text);margin-top:0;font-size:14px}',

    '.jpt-x{position:absolute;z-index:2;top:10px;right:10px;width:26px;height:26px;border:0;border-radius:50%;background:transparent;',
    'color:var(--jpt-muted);cursor:pointer;display:grid;place-items:center;transition:background .15s,color .15s}',
    '.jpt-x:hover{background:rgba(255,255,255,.1);color:#fff}.jpt-x svg{width:14px;height:14px}',

    '.jpt-bar{position:absolute;left:0;right:0;bottom:0;height:3px;background:rgba(255,255,255,.06);z-index:2}',
    '.jpt-bar i{display:block;height:100%;width:100%;background:var(--c);transform-origin:left;animation:jpt-bar linear forwards;animation-duration:var(--d,4s)}',
    '.jpt:hover .jpt-bar i{animation-play-state:paused}',
    '@keyframes jpt-bar{to{transform:scaleX(0)}}',
    '.jpt-busy .jpt-bar i{animation:jpt-busy 1.2s ease-in-out infinite;width:40%}',
    '@keyframes jpt-busy{0%{transform:translateX(-100%)}100%{transform:translateX(260%)}}',

    '@media (max-width:600px){.jpt-wrap{top:auto;bottom:14px;right:12px;left:12px;width:auto;flex-direction:column-reverse}',
    '.jpt{animation-name:jpt-in-m}@keyframes jpt-in-m{0%{opacity:0;transform:translateY(60px) scale(.94)}100%{opacity:1;transform:none}}',
    '.jpt.jpt-leaving{transform:translateY(40px) scale(.96)}}',

    '@media (prefers-reduced-motion:reduce){.jpt,.jpt-ico,.jpt-ico::after,.jpt-draw,.jpt-printer .paper,.jpt-printer .line,.jpt-printer .led{animation:none!important}',
    '.jpt-draw{stroke-dashoffset:0}.jpt{transition:opacity .2s}}'
  ].join('');

  var ICONS = {
    success: '<svg viewBox="0 0 24 24"><path class="jpt-draw" d="M5 12.5l4.5 4.5L19 7.5"/></svg>',
    error: '<svg viewBox="0 0 24 24"><path class="jpt-draw" d="M6.5 6.5l11 11"/><path class="jpt-draw d2" d="M17.5 6.5l-11 11"/></svg>',
    warning: '<svg viewBox="0 0 24 24"><path class="jpt-draw" d="M12 4L2.8 19.5h18.4z"/><path class="jpt-draw d2" d="M12 10v4.5M12 17.2v.1"/></svg>',
    info: '<svg viewBox="0 0 24 24"><path class="jpt-draw" d="M12 11v6"/><path class="jpt-draw d2" d="M12 7.3v.1"/></svg>',
    print: '<svg class="jpt-printer" viewBox="0 0 24 24">' +
      '<g style="clip-path:inset(0 0 9px 0)"><rect class="paper" x="7" y="2.5" width="10" height="9" rx="1"/>' +
      '<line class="line" x1="9.5" y1="6" x2="14.5" y2="6"/><line class="line" x1="9.5" y1="8.5" x2="13" y2="8.5"/></g>' +
      '<rect class="body" x="3" y="10" width="18" height="8" rx="2.2"/><path class="tray" d="M7 18v2.5h10V18"/>' +
      '<circle class="led" cx="17.6" cy="13.2" r=".9"/></svg>'
  };
  var CLOSE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>';

  var wrap, MAX = 5, DEFAULT_MS = { success: 3500, info: 4500, warning: 6000, error: 7000 };

  function ready(fn) {
    if (document.body) fn(); else document.addEventListener('DOMContentLoaded', fn);
  }

  function boot() {
    if (wrap) return;
    if (!document.getElementById('jpt-css')) {
      var s = document.createElement('style'); s.id = 'jpt-css'; s.textContent = CSS; document.head.appendChild(s);
    }
    wrap = document.createElement('div');
    wrap.className = 'jpt-wrap'; wrap.setAttribute('aria-live', 'polite'); wrap.setAttribute('role', 'status');
    document.body.appendChild(wrap);
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function paint(el, o) {
    var type = o.type || 'info';
    el.className = 'jpt jpt-' + type + (o.busy ? ' jpt-busy' : '');
    el.querySelector('.jpt-ico').innerHTML = ICONS[o.icon || type] || ICONS.info;
    el.querySelector('.jpt-title').textContent = o.title || '';
    el.querySelector('.jpt-msg').textContent = o.message || '';
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    var bar = el.querySelector('.jpt-bar'); bar.innerHTML = '';
    var ms = o.busy ? 0 : (o.duration == null ? DEFAULT_MS[type] || 4000 : o.duration);
    if (o.busy || ms > 0) {
      var i = document.createElement('i');
      if (!o.busy) { i.style.setProperty('--d', ms + 'ms'); i.addEventListener('animationend', function () { close(el); }); }
      bar.appendChild(i);
    }
  }

  function close(el) {
    if (!el || el._closing) return;
    el._closing = true;
    el.style.height = el.offsetHeight + 'px';
    void el.offsetHeight;
    el.classList.add('jpt-leaving');
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 420);
  }

  function show(o) {
    if (typeof o === 'string') o = { message: o };
    o = o || {};
    boot();
    var live = wrap.querySelectorAll('.jpt:not(.jpt-leaving)');
    if (live.length >= MAX) close(live[0]);

    var el = document.createElement('div');
    el.innerHTML = '<div class="jpt-ico"></div><div class="jpt-body"><div class="jpt-title"></div><div class="jpt-msg"></div></div>' +
      '<button type="button" class="jpt-x" aria-label="Dismiss">' + CLOSE + '</button><div class="jpt-bar"></div>';
    var node = el; // wrapper div becomes the toast itself
    node.addEventListener('click', function (e) { if (e.target.closest('.jpt-x')) close(node); });
    paint(node, o);
    wrap.appendChild(node);

    var handle = {
      el: node,
      close: function () { close(node); },
      update: function (n) {
        if (node._closing) return handle;
        paint(node, n);
        return handle;
      },
      success: function (m, t) { return handle.update({ type: 'success', message: m, title: t }); },
      error: function (m, t) { return handle.update({ type: 'error', message: m, title: t }); }
    };
    return handle;
  }

  function mk(type) {
    return function (message, title, duration) {
      var o = (message && typeof message === 'object') ? message : { message: message, title: title, duration: duration };
      o.type = type; return show(o);
    };
  }

  var api = {
    show: show,
    success: mk('success'), error: mk('error'), info: mk('info'), warning: mk('warning'),
    clear: function () { if (wrap) [].forEach.call(wrap.querySelectorAll('.jpt'), close); },

    loading: function (message, title) {
      return show({ type: 'info', message: message, title: title, busy: true, duration: 0 });
    },

    /* Animated printer toast. Returns a handle: .success(msg) / .error(msg) / .close() */
    printing: function (orderLabel, width) {
      var h = show({
        type: 'print', icon: 'print', busy: true, duration: 0,
        title: 'Printing receipt' + (orderLabel ? ' - ' + orderLabel : ''),
        message: 'Sending to the Star printer' + (width ? ' (' + width + ' mm)' : '') + '...'
      });
      var ok = h.success, bad = h.error;
      h.success = function (m, t) { return ok(m || 'Receipt printed', t || 'Printed' + (orderLabel ? ' - ' + orderLabel : '')); };
      h.error = function (m, t) { return bad(m || 'Could not reach the printer. Check power, paper and network.', t || 'Print failed'); };
      return h;
    },

    promise: function (p, m) {
      m = m || {};
      var h = show({ type: 'info', busy: true, duration: 0, message: m.loading || 'Working...' });
      return Promise.resolve(p).then(function (r) {
        h.update({ type: 'success', message: typeof m.success === 'function' ? m.success(r) : (m.success || 'Done') });
        return r;
      }, function (e) {
        h.update({ type: 'error', message: typeof m.error === 'function' ? m.error(e) : (m.error || (e && e.message) || 'Something went wrong') });
        throw e;
      });
    },

    /* Turn every window.alert('...') into a toast (type guessed from the words). */
    replaceAlert: function () {
      if (global.__jptNativeAlert) return;
      global.__jptNativeAlert = global.alert;
      global.alert = function (msg) {
        var s = String(msg == null ? '' : msg);
        var type = /fail|error|unable|cannot|can't|could not|offline|not connected|timeout|refused|denied|invalid|wrong/i.test(s) ? 'error'
          : /success|printed|sent|saved|done|complete|ok\b/i.test(s) ? 'success'
          : /warn|check|please|no printer|not found/i.test(s) ? 'warning' : 'info';
        var h = global.__jpPrintToast;           /* a print is in flight: show the result in its toast */
        if (h) {
          global.__jpPrintToast = null;
          h.update({ type: type, title: type === 'error' ? 'Print failed' : (type === 'success' ? 'Printed' : 'Printer'), message: s });
          return;
        }
        show({ type: type, message: s });
      };
    },
    restoreAlert: function () { if (global.__jptNativeAlert) { global.alert = global.__jptNativeAlert; delete global.__jptNativeAlert; } }
  };

  global.JpToast = api;

  /* Livewire / any code:  window.dispatchEvent(new CustomEvent('toast', {detail:{type:'success',message:'Saved'}})) */
  global.addEventListener('toast', function (e) {
    var d = e.detail; if (Array.isArray(d)) d = d[0];
    if (d) show(typeof d === 'string' ? { message: d } : d);
  });

  ready(function () { boot(); api.replaceAlert(); });
})(window);

/* =========================================================
   24-HOUR WATCHDOG. The 3-second Livewire poll above is also what keeps the
   Laravel session alive (every request renews it), and "keep-alive" keeps it
   running in a background tab. This script reacts when that poll fails:
   - 419 / 401 (session or CSRF token expired): reload by itself instead of
     showing the "page expired" box nobody is there to click
   - no successful answer for 20 s (Wi-Fi / server down): red banner, and a
     "Back online" toast when it recovers
========================================================= */
(function () {
  if (window.__jpWatchdog || !window.Livewire || !Livewire.hook) return;
  window.__jpWatchdog = true;

  var lastOk = Date.now(), bar = null, reloading = false, hadBar = false;

  function showBar(text, kind) {
    if (!bar) {
      bar = document.createElement('div');
      bar.style.cssText = 'position:fixed;left:0;right:0;top:0;z-index:4500;padding:12px 16px;text-align:center;' +
        'font:700 14px Poppins,system-ui,sans-serif;box-shadow:0 4px 18px rgba(0,0,0,.4)';
      document.body.appendChild(bar);
    }
    bar.style.background = kind === 'warn' ? '#D9A441' : '#D22027';
    bar.style.color = kind === 'warn' ? '#1A1A1A' : '#fff';
    bar.textContent = text;
    hadBar = true;
  }

  function hideBar() {
    if (bar && bar.parentNode) bar.parentNode.removeChild(bar);
    bar = null;
    if (hadBar && window.JpToast) window.JpToast.success('Connection restored', 'Back online');
    hadBar = false;
  }

  Livewire.hook('request', function (ctx) {
    ctx.succeed(function () { lastOk = Date.now(); if (bar) hideBar(); });

    ctx.fail(function (f) {
      var status = f && f.status;
      if (status === 419 || status === 401) {
        if (f.preventDefault) f.preventDefault();
        if (reloading) return;
        reloading = true;
        showBar(status === 419 ? 'Session refreshed - reloading...' : 'Signed out - reloading to sign in...', 'warn');
        setTimeout(function () { location.reload(); }, 1200);
      }
    });
  });

  setInterval(function () {
    if (reloading || document.hidden) return;
    if (Date.now() - lastOk > 20000) {
      showBar('Connection lost - retrying. Check the Wi-Fi / internet. New orders may be delayed.', 'bad');
    }
  }, 5000);
})();

    </script>
    @endscript

</div>