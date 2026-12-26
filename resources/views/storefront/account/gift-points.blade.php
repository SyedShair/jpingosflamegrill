@extends('storefront.layouts.app')

@section('title', 'My Points & Gift Vouchers | ' . config('app.name', "Jpingo's"))

@push('styles')
<style>
  .gp{max-width:980px;margin:0 auto}
  .gp-hero{background:#1C2224;color:#F6EFE4;border-radius:18px;padding:28px;border-bottom:5px solid #D22027;display:flex;gap:24px;align-items:center;justify-content:space-between;flex-wrap:wrap}
  .gp-pts{font-size:56px;font-weight:800;line-height:1;color:#fff}
  .gp-lab{font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:#9BA7AB}
  .gp-how{font-size:14px;color:#cdd5d7;max-width:340px;line-height:1.5}
  .gp-bar{height:10px;background:rgba(255,255,255,.15);border-radius:999px;overflow:hidden;margin:12px 0 6px;min-width:240px}
  .gp-bar i{display:block;height:100%;background:linear-gradient(90deg,#D22027,#ff6b6b);border-radius:999px}
  .gp-tiers{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin:22px 0}
  .gp-tier{border:1px solid #e5e5e5;border-radius:14px;padding:20px;background:#fff;text-align:center;position:relative}
  .gp-tier.on{border-color:#D22027;box-shadow:0 8px 22px rgba(210,32,39,.14)}
  .gp-val{font-size:34px;font-weight:800;color:#D22027;line-height:1}
  .gp-cost{font-size:14px;color:#6b7280;margin:6px 0 14px}
  .gp-tier .btn{width:100%;font-weight:700}
  .gp-tier .need{font-size:13px;color:#6b7280}
  .gp-h{font-size:18px;font-weight:800;margin:26px 0 12px}
  .gp-card{border:1px solid #e5e5e5;border-radius:14px;background:#fff;overflow:hidden}
  .gp-card table{margin:0}
  .gp-card td,.gp-card th{padding:10px 14px;font-size:14px;vertical-align:middle}
  .gp-code{font-family:monospace;font-weight:800;letter-spacing:.06em;background:#F6EFE4;border:1px dashed #D22027;border-radius:6px;padding:3px 9px;cursor:pointer}
  .gp-st{font-size:12px;font-weight:800;border-radius:999px;padding:3px 10px;color:#fff}
  .gp-st.ok{background:#1a9c5c}.gp-st.used{background:#6b7280}.gp-st.old{background:#b8860b}.gp-st.no{background:#D22027}
  .gp-plus{color:#1a9c5c;font-weight:800}.gp-minus{color:#D22027;font-weight:800}
  @media(max-width:600px){.gp-pts{font-size:44px}}
</style>
@endpush

@section('content')
<div class="section section-margin"><div class="container"><div class="gp">

  @if (session('gp_ok'))<div class="alert alert-success">{{ session('gp_ok') }}</div>@endif
  @if (session('gp_error'))<div class="alert alert-danger">{{ session('gp_error') }}</div>@endif

  @php
      $firstTier = collect($tiers)->keys()->first();
      $barTarget = $nextAt ?? collect($tiers)->keys()->last();
      $pct = $barTarget ? min(100, round($balance / max(1, $barTarget) * 100)) : 100;
  @endphp

  <div class="gp-hero">
    <div>
      <div class="gp-lab">Your points</div>
      <div class="gp-pts">{{ number_format($balance) }}</div>
      <div class="gp-bar"><i style="width: {{ $pct }}%"></i></div>
      <div class="gp-lab">
        @if ($nextAt) {{ number_format($nextAt - $balance) }} more points for your next voucher
        @else You can claim any voucher below @endif
      </div>
    </div>
    <div class="gp-how">
      Earn <strong>{{ rtrim(rtrim(number_format($perPound, 2), '0'), '.') }} point{{ $perPound == 1 ? '' : 's' }}</strong> for every £1 you spend
      (food only, once your order is completed). Swap points for a gift voucher and use it at checkout
      in the <em>Discount code</em> box. Vouchers last {{ $expiresIn }} days.
    </div>
  </div>

  <div class="gp-tiers">
    @foreach ($tiers as $cost => $value)
      @php $can = $balance >= $cost; @endphp
      <div class="gp-tier {{ $can ? 'on' : '' }}">
        <div class="gp-val">£{{ rtrim(rtrim(number_format($value, 2), '0'), '.') }}</div>
        <div class="gp-cost">gift voucher &middot; {{ number_format($cost) }} points</div>
        @if ($can)
          <form method="POST" action="{{ route('storefront.gift-points.redeem') }}"
                onsubmit="this.querySelector('button').disabled=true;return confirm('Spend {{ number_format($cost) }} points on a £{{ number_format($value, 2) }} gift voucher?')">
            @csrf
            <input type="hidden" name="points" value="{{ $cost }}">
            <button type="submit" class="btn btn-dark btn-hover-primary rounded-0">Get this voucher</button>
          </form>
        @else
          <div class="need">{{ number_format($cost - $balance) }} more points needed</div>
        @endif
      </div>
    @endforeach
  </div>

  <h3 class="gp-h">My vouchers</h3>
  <div class="gp-card">
    @if ($vouchers->isEmpty())
      <div class="p-4 text-muted">No vouchers yet. Your first one is {{ $firstTier ? number_format($firstTier) : '' }} points away.</div>
    @else
      <div class="table-responsive"><table class="table">
        <thead class="table-light"><tr><th>Code</th><th>Worth</th><th>Status</th><th>Expires</th></tr></thead>
        <tbody>
        @foreach ($vouchers as $v)
          @php
              if ($v->used_at)                       { $st = ['Used', 'used']; }
              elseif ($v->voided_at)                 { $st = ['Cancelled', 'no']; }
              elseif ($v->expires_at && $v->expires_at->isPast()) { $st = ['Expired', 'old']; }
              else                                   { $st = ['Ready to use', 'ok']; }
          @endphp
          <tr>
            <td><span class="gp-code" title="Click to copy" onclick="navigator.clipboard&&navigator.clipboard.writeText('{{ $v->code }}');this.textContent='Copied!';var s=this;setTimeout(function(){s.textContent='{{ $v->code }}'},1200)">{{ $v->code }}</span></td>
            <td>{{ $v->discount_type === 'percent' ? rtrim(rtrim(number_format((float) $v->discount_value, 2), '0'), '.') . '% off' : '£' . number_format((float) $v->discount_value, 2) }}</td>
            <td><span class="gp-st {{ $st[1] }}">{{ $st[0] }}</span></td>
            <td>{{ $v->expires_at ? $v->expires_at->format('j M Y') : '-' }}</td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
    @endif
  </div>

  <h3 class="gp-h">Points history</h3>
  <div class="gp-card">
    @if ($history->isEmpty())
      <div class="p-4 text-muted">Order something and your points will show up here once the order is completed.</div>
    @else
      <div class="table-responsive"><table class="table">
        <thead class="table-light"><tr><th>Date</th><th>What</th><th class="text-end">Points</th></tr></thead>
        <tbody>
        @foreach ($history as $h)
          <tr>
            <td>{{ $h->created_at->format('j M Y') }}</td>
            <td>{{ $h->note }}</td>
            <td class="text-end {{ $h->points >= 0 ? 'gp-plus' : 'gp-minus' }}">{{ $h->points >= 0 ? '+' : '' }}{{ number_format($h->points) }}</td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
    @endif
  </div>

</div></div></div>
@endsection
