<div>

    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Customers</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0)"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item active" aria-current="page">All Customers</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- ===== totals ===== --}}
    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['Customers',          number_format($t->total)],
                ['Have ordered',       number_format($t->ordered)],
                ['VIP',                number_format($t->vip)],
                ['Regular',            number_format($t->regular)],
                ['Spent (completed)',  '£' . number_format((float) $t->revenue, 2)],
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

    <div class="card">
        <div class="card-body">

            {{-- ===== search / filter / sort ===== --}}
            <div class="row g-2 align-items-center mb-2">
                <div class="col-md-5">
                    <input type="search" class="form-control" placeholder="Search name, email or phone..."
                           wire:model.live.debounce.400ms="search">
                </div>
                <div class="col-md-4">
                    <select class="form-select" wire:model.live="segment">
                        <option value="all">All customers</option>
                        <option value="vip">VIP ({{ $vipOrders }}+ orders or £{{ rtrim(rtrim(number_format($vipSpent, 2), '0'), '.') }}+)</option>
                        <option value="regular">Regular ({{ $regularMin }}+ orders)</option>
                        <option value="new">New (1-{{ $regularMin - 1 }} orders)</option>
                        <option value="no_orders">Never ordered</option>
                        <option value="lapsed">Lapsed (no order for a while)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" wire:model.live="sort">
                        <option value="spent">Sort: highest spend</option>
                        <option value="orders">Sort: most orders</option>
                        <option value="recent">Sort: latest order</option>
                        <option value="joined">Sort: newest customer</option>
                        <option value="name">Sort: name A-Z</option>
                    </select>
                </div>
            </div>
            <div class="small text-muted mb-3">
                Labels use <strong>completed</strong> orders. Change the numbers in <code>config/customers.php</code>.
                <span wire:loading class="ms-2">Loading...</span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Customer</th>
                            <th>Label</th>
                            <th class="text-center">Orders</th>
                            <th class="text-end">Spent</th>
                            <th class="text-end">Average</th>
                            <th>Last order</th>
                            <th>Joined</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $c)
                            @php
                                [$label, $colour] = $this->tagOf($c);
                                $avg = $c->completed_count > 0 ? $c->spent / $c->completed_count : 0;
                            @endphp
                            <tr wire:key="cust-{{ $c->id }}">
                                <td>
                                    <a href="{{ route('customers.show', $c->id) }}" class="fw-semibold text-decoration-none">
                                        {{ trim($c->first_name . ' ' . $c->last_name) ?: 'Customer #' . $c->id }}
                                    </a>
                                    <div class="small text-muted">{{ $c->email }}@if ($c->phone) &middot; {{ $c->phone }}@endif</div>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $colour }}">{{ $label }}</span>
                                    @if ($this->isLapsed($c)) <span class="badge bg-light text-dark border">Lapsed</span> @endif
                                </td>
                                <td class="text-center">
                                    {{ $c->completed_count }}
                                    @if ($c->orders_count != $c->completed_count)
                                        <span class="text-muted small">/ {{ $c->orders_count }}</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold">£{{ number_format((float) $c->spent, 2) }}</td>
                                <td class="text-end">{{ $avg ? '£' . number_format($avg, 2) : '-' }}</td>
                                <td>{{ $c->last_order_at ? \Illuminate\Support\Carbon::parse($c->last_order_at)->format('j M Y') : '-' }}</td>
                                <td>{{ $c->created_at ? \Illuminate\Support\Carbon::parse($c->created_at)->format('j M Y') : '-' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('customers.show', $c->id) }}" class="btn btn-sm btn-outline-dark">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No customers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $customers->links() }}</div>
        </div>
    </div>

</div>
