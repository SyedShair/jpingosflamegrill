{{--
  Legal entity details, read from config/business.php (set in .env).

  Usage:
    @include('storefront.partials.legal-details')                       card (Contact page sidebar)
    @include('storefront.partials.legal-details', ['variant' => 'strip'])   one centred line (footer / under a map)
    @include('storefront.partials.legal-details', ['variant' => 'strip', 'showName' => false])   same line without the name (when the name is already shown above it)

  Only the fields that are filled in are shown.
--}}
@php
    $biz        = config('business');
    $legalName  = trim((string) ($biz['legal_name'] ?? ''));
    $tradingAs  = trim((string) ($biz['trading_name'] ?? ''));
    $coNumber   = trim((string) ($biz['company_number'] ?? ''));
    $regIn      = trim((string) ($biz['registered_in'] ?? ''));
    $regOffice  = trim((string) ($biz['registered_office'] ?? ''));
    $vat        = trim((string) ($biz['vat_number'] ?? ''));
    if ($regOffice === '') {
        $regOffice = trim((string) (\App\Models\Setting::current()->address ?? ''));
    }
    $showTrading = $tradingAs !== '' && strcasecmp($tradingAs, $legalName) !== 0;
    $variant = $variant ?? 'card';
@endphp

@if ($legalName !== '')
    @if ($variant === 'strip')
        @php
            $stripParts = [];
            if ($showName ?? true) {
                $stripParts[] = '<strong>' . htmlspecialchars($legalName, ENT_NOQUOTES, 'UTF-8') . '</strong>';
                if ($showTrading) { $stripParts[] = 'trading as ' . htmlspecialchars($tradingAs, ENT_NOQUOTES, 'UTF-8'); }
            }
            if ($coNumber !== '') { $stripParts[] = ($regIn !== '' ? 'Registered in ' . e($regIn) . ', ' : '') . 'company no. ' . e($coNumber); }
            if ($regOffice !== '') { $stripParts[] = 'Registered office: ' . e($regOffice); }
            if ($vat !== '') { $stripParts[] = 'VAT no. ' . e($vat); }
        @endphp
        @once
            <style>
                :where(.jp-legal-strip) { margin: 6px 0 0; font-size: 13px; line-height: 1.7; text-align: center; color: rgba(255,255,255,.72); }
                :where(.jp-legal-strip strong) { color: #fff; }
            </style>
        @endonce
        @if (count($stripParts))
            <p class="jp-legal-strip">{!! implode(' &middot; ', $stripParts) !!}</p>
        @endif
    @else
        <div class="jp-legal-card" itemscope itemtype="https://schema.org/Organization">
            <h4 class="jp-legal-title"><i class="fa fa-building-o" aria-hidden="true"></i> Company details</h4>
            <dl class="jp-legal-list">
                <div>
                    <dt>Legal name</dt>
                    <dd itemprop="legalName">{!! htmlspecialchars($legalName, ENT_NOQUOTES, 'UTF-8') !!}</dd>
                </div>
                @if ($showTrading)
                    <div>
                        <dt>Trading as</dt>
                        <dd itemprop="name">{!! htmlspecialchars($tradingAs, ENT_NOQUOTES, 'UTF-8') !!}</dd>
                    </div>
                @endif
                @if ($coNumber !== '')
                    <div>
                        <dt>Company number</dt>
                        <dd>{{ $coNumber }}@if ($regIn !== '') <span class="jp-legal-note">(registered in {{ $regIn }})</span>@endif</dd>
                    </div>
                @endif
                @if ($regOffice !== '')
                    <div>
                        <dt>Registered office</dt>
                        <dd>{{ $regOffice }}</dd>
                    </div>
                @endif
                @if ($vat !== '')
                    <div>
                        <dt>VAT number</dt>
                        <dd itemprop="vatID">{{ $vat }}</dd>
                    </div>
                @endif
            </dl>
        </div>
    @endif
@endif
