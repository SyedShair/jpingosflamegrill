<div>

    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Loyalty</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0)"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item active" aria-current="page">Customer Points</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- ===== current rules ===== --}}
    @php
        $rules = \App\Services\GiftPoints\GiftRules::all();
        $tierText = collect($rules['tiers'])->map(fn ($v, $p) => number_format($p) . ' pts = £' . rtrim(rtrim(number_format($v, 2), '0'), '.'))->implode(' &middot; ');
    @endphp
    <div class="card mb-3">
        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small">
                <strong>Rules now:</strong>
                {{ rtrim(rtrim(number_format($rules['per_pound'], 2), '0'), '.') }} point per £1
                &middot; {!! $tierText !!}
                &middot; vouchers last {{ $rules['expires_in_days'] }} days
            </div>
            <a href="{{ route('gift-point-rules.index') }}" class="btn btn-sm btn-dark">Edit rules</a>
        </div>
    </div>

    {{-- ===== totals ===== --}}
    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['Customers with points', number_format($totals['customers'])],
                ['Points outstanding',    number_format($totals['outstanding'])],
                ['Vouchers issued',       number_format($totals['issued'])],
                ['Vouchers used',         number_format($totals['used'])],
                ['Vouchers unused',       number_format($totals['unused']) . '  (£' . number_format($totals['unused_value'], 2) . ')'],
            ];
        @endphp
        @foreach ($cards as [$label, $value])
            <div class="col-6 col-md-4 col-xl">
                <div class="card h-100 mb-0">
                    <div class="card-body py-3">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="fw-bold fs-5">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ===== search + filter ===== --}}
    <div class="card">
        <div class="card-body">
            <div class="row g-2 align-items-center mb-3">
                <div class="col-md-6">
                    <input type="search" class="form-control" placeholder="Search name, email or phone..."
                           wire:model.live.debounce.400ms="search">
                </div>
                <div class="col-md-4">
                    <select class="form-select" wire:model.live="filter">
                        <option value="all">All customers</option>
                        <option value="with_points">Has points to spend</option>
                        <option value="unused">Has an unused voucher</option>
                        <option value="used">Has used a voucher</option>
                    </select>
                </div>
                <div class="col-md-2 text-md-end small text-muted" wire:loading>Loading...</div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Customer</th>
                            <th class="text-end">Earned</th>
                            <th class="text-end">Spent</th>
                            <th class="text-end">Balance</th>
                            <th class="text-center">Vouchers</th>
                            <th class="text-center">Used</th>
                            <th class="text-center">Unused</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $c)
                            <tr wire:key="cust-{{ $c->id }}">
                                <td>
                                    <a href="{{ route('customers.show', $c->id) }}" class="fw-semibold text-decoration-none">{{ trim($c->first_name . ' ' . $c->last_name) ?: 'Customer #' . $c->id }}</a>
                                    <div class="small text-muted">{{ $c->email }}@if ($c->phone) &middot; {{ $c->phone }}@endif</div>
                                </td>
                                <td class="text-end">{{ number_format($c->earned) }}</td>
                                <td class="text-end">{{ number_format($c->spent) }}</td>
                                <td class="text-end fw-bold">{{ number_format($c->balance) }}</td>
                                <td class="text-center">{{ $c->v_issued }}</td>
                                <td class="text-center">{{ $c->v_used }}</td>
                                <td class="text-center">
                                    @if ($c->v_unused > 0)
                                        <span class="badge bg-success">{{ $c->v_unused }}</span>
                                    @else
                                        0
                                    @endif
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-dark" wire:click="toggle({{ $c->id }})">
                                        {{ $openId === $c->id ? 'Hide' : 'Details' }}
                                    </button>
                                </td>
                            </tr>

                            @if ($openId === $c->id)
                                <tr wire:key="detail-{{ $c->id }}">
                                    <td colspan="8" class="bg-light">
                                        <div class="row g-4 py-2">

                                            {{-- vouchers --}}
                                            <div class="col-lg-6">
                                                <h6 class="fw-bold mb-2">Gift vouchers</h6>
                                                @if ($vouchers->isEmpty())
                                                    <div class="text-muted small">No vouchers yet.</div>
                                                @else
                                                    <table class="table table-sm mb-0">
                                                        <thead><tr><th>Code</th><th>Worth</th><th>Status</th><th>Created</th><th>Expires</th><th>Used on</th></tr></thead>
                                                        <tbody>
                                                            @foreach ($vouchers as $v)
                                                                @php [$label, $colour] = $this->statusOf($v); @endphp
                                                                <tr wire:key="v-{{ $v->id }}">
                                                                    <td class="fw-semibold">{{ $v->code }}</td>
                                                                    <td>£{{ number_format((float) $v->discount_value, 2) }}</td>
                                                                    <td><span class="badge bg-{{ $colour }}">{{ $label }}</span></td>
                                                                    <td>{{ $v->created_at ? $v->created_at->format('j M Y') : '-' }}</td>
                                                                    <td>{{ $v->expires_at ? $v->expires_at->format('j M Y') : '-' }}</td>
                                                                    <td>{{ $v->used_at ? \Illuminate\Support\Carbon::parse($v->used_at)->format('j M Y, H:i') : '-' }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                @endif
                                            </div>

                                            {{-- points history --}}
                                            <div class="col-lg-6">
                                                <h6 class="fw-bold mb-2">Points history <span class="text-muted fw-normal small">(latest 50)</span></h6>
                                                @if ($history->isEmpty())
                                                    <div class="text-muted small">No points yet.</div>
                                                @else
                                                    <table class="table table-sm mb-0">
                                                        <thead><tr><th>Date</th><th>What</th><th class="text-end">Points</th></tr></thead>
                                                        <tbody>
                                                            @foreach ($history as $h)
                                                                <tr wire:key="h-{{ $h->id }}">
                                                                    <td>{{ \Illuminate\Support\Carbon::parse($h->created_at)->format('j M Y') }}</td>
                                                                    <td>{{ $h->note ?: ucfirst($h->type) }}</td>
                                                                    <td class="text-end fw-semibold {{ $h->points < 0 ? 'text-danger' : 'text-success' }}">
                                                                        {{ $h->points > 0 ? '+' : '' }}{{ number_format($h->points) }}
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                @endif
                                            </div>

                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No customers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $customers->links() }}
            </div>
        </div>
    </div>

</div>
