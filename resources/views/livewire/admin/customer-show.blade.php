<div>

    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Customers</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0)"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}">All Customers</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ trim($c->first_name . ' ' . $c->last_name) }}</li>
                </ol>
            </nav>
        </div>
    </div>

    @if ($flash)
        <div class="alert alert-success" wire:key="flash-{{ md5($flash) }}">{{ $flash }}</div>
    @endif

    {{-- ===== header ===== --}}
    <div class="card">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h4 class="mb-1">
                    {{ trim($c->first_name . ' ' . $c->last_name) ?: 'Customer #' . $c->id }}
                    <span class="badge bg-{{ $tagColour }} align-middle fs-6">{{ $tagLabel }}</span>
                    @if ($lapsed) <span class="badge bg-light text-dark border align-middle fs-6">Lapsed</span> @endif
                </h4>
                <div class="text-muted">
                    {{ $c->email }}@if ($c->phone) &middot; {{ $c->phone }}@endif
                    &middot; Customer since {{ $c->created_at ? \Illuminate\Support\Carbon::parse($c->created_at)->format('j M Y') : '-' }}
                </div>
                <div class="small mt-1">
                    @if ($c->email_verified_at)
                        <span class="text-success">Email verified</span>
                    @else
                        <span class="text-danger">Email not verified</span>
                        <button type="button" class="btn btn-sm btn-link p-0 ms-1" wire:click="markVerified"
                                wire:confirm="Mark this customer's email as verified?">Mark as verified</button>
                    @endif
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Back</a>
                @if (! $editing)
                    <button type="button" class="btn btn-dark" wire:click="startEdit">Edit details</button>
                @endif
            </div>
        </div>
    </div>

    {{-- ===== numbers ===== --}}
    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['Orders',             number_format($s->orders_count) . ($s->cancelled_count ? ' (' . $s->cancelled_count . ' cancelled)' : '')],
                ['Completed',          number_format($s->completed_count)],
                ['Total spent',        '£' . number_format((float) $s->spent, 2)],
                ['Average order',      $avg ? '£' . number_format($avg, 2) : '-'],
                ['Last order',         $s->last_order_at ? \Illuminate\Support\Carbon::parse($s->last_order_at)->format('j M Y') : '-'],
                ['Gift points',        number_format($balance) . ' (' . number_format($lifetime) . ' earned)'],
            ];
        @endphp
        @foreach ($cards as [$label, $value])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card h-100 mb-0">
                    <div class="card-body py-3">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="fw-bold">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-12 col-xl-8">

            {{-- ===== orders ===== --}}
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h5 class="fw-bold mb-0">Orders</h5>
                        <select class="form-select form-select-sm w-auto" wire:model.live="statusFilter">
                            <option value="all">All orders</option>
                            <option value="completed">Completed</option>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="preparing">Preparing</option>
                            <option value="ready">Ready</option>
                            <option value="cancelled">Cancelled / rejected</option>
                        </select>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Order</th><th>Date</th><th>Type</th><th>Status</th><th class="text-end">Total</th><th></th></tr>
                            </thead>
                            <tbody>
                                @forelse ($orders as $o)
                                    <tr wire:key="o-{{ $o->id }}">
                                        <td class="fw-semibold">{{ $o->order_number }}</td>
                                        <td>{{ \Illuminate\Support\Carbon::parse($o->created_at)->format('j M Y, H:i') }}</td>
                                        <td class="text-capitalize">{{ $o->order_type ?? '-' }}</td>
                                        <td>
                                            <span class="badge bg-{{ \App\Services\Customers\CustomerSegments::statusColour($o->status) }} text-capitalize">{{ $o->status }}</span>
                                        </td>
                                        <td class="text-end">£{{ number_format((float) $o->total, 2) }}</td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('orders.print', ['order' => $o->id, 'format' => 'a4']) }}" target="_blank" class="btn btn-sm btn-outline-dark">Print</a>
                                            <a href="{{ route('storefront.order.confirmation', $o->order_number) }}" target="_blank" class="btn btn-sm btn-outline-secondary">View</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">No orders.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">{{ $orders->links() }}</div>
                </div>
            </div>

            {{-- ===== regular items ===== --}}
            @if ($topItems->isNotEmpty())
                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Orders most often</h5>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead><tr><th>Dish</th><th class="text-end">Times ordered</th><th class="text-end">In orders</th></tr></thead>
                                <tbody>
                                    @foreach ($topItems as $item)
                                        <tr>
                                            <td>{{ $item->name }}</td>
                                            <td class="text-end fw-semibold">{{ (int) $item->qty }}</td>
                                            <td class="text-end">{{ $item->in_orders }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-12 col-xl-4">

            {{-- ===== details / edit ===== --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">Details</h5>

                    @if ($editing)
                        <form wire:submit="save">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small mb-1">First name</label>
                                    <input type="text" class="form-control" wire:model="firstName">
                                    @error('firstName') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Last name</label>
                                    <input type="text" class="form-control" wire:model="lastName">
                                    @error('lastName') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label small mb-1">Email</label>
                                    <input type="email" class="form-control" wire:model="email">
                                    <div class="form-text">Gift vouchers already issued stay tied to the old email.</div>
                                    @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label small mb-1">Phone</label>
                                    <input type="text" class="form-control" wire:model="phone">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small mb-1">Address</label>
                                    <input type="text" class="form-control" wire:model="address">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small mb-1">Apartment / unit</label>
                                    <input type="text" class="form-control" wire:model="apartment">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">City</label>
                                    <input type="text" class="form-control" wire:model="city">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Postcode</label>
                                    <input type="text" class="form-control" wire:model="postcode">
                                </div>
                            </div>
                            <div class="d-flex gap-2 mt-3">
                                <button type="submit" class="btn btn-dark flex-fill" wire:loading.attr="disabled" wire:target="save">Save</button>
                                <button type="button" class="btn btn-outline-secondary" wire:click="cancelEdit">Cancel</button>
                            </div>
                        </form>
                    @else
                        <dl class="row mb-0 small">
                            <dt class="col-4 text-muted">Email</dt><dd class="col-8 text-break">{{ $c->email }}</dd>
                            <dt class="col-4 text-muted">Phone</dt><dd class="col-8">{{ $c->phone ?: '-' }}</dd>
                            <dt class="col-4 text-muted">Address</dt>
                            <dd class="col-8">
                                @if ($c->address)
                                    {{ $c->address }}@if ($c->apartment), {{ $c->apartment }}@endif<br>
                                    {{ $c->city }} {{ $c->postcode }}
                                @else
                                    -
                                @endif
                            </dd>
                            <dt class="col-4 text-muted">Birthday</dt><dd class="col-8">{{ $c->birthday ? \Illuminate\Support\Carbon::parse($c->birthday)->format('j M') : '-' }}</dd>
                            <dt class="col-4 text-muted">Referral</dt><dd class="col-8">{{ $c->referral_code ?: '-' }}</dd>
                        </dl>
                    @endif
                </div>
            </div>

            {{-- ===== points + vouchers ===== --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-1">Gift points &amp; vouchers</h5>
                    <div class="small text-muted mb-3">
                        Balance <strong>{{ number_format($balance) }}</strong> points
                        &middot; earned {{ number_format($lifetime) }} in total
                    </div>

                    @if ($vouchers->isEmpty())
                        <div class="small text-muted">No vouchers yet.</div>
                    @else
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Code</th><th>Worth</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($vouchers as $v)
                                    @php [$vl, $vc] = $this->statusOf($v); @endphp
                                    <tr wire:key="v-{{ $v->id }}">
                                        <td class="fw-semibold">{{ $v->code }}</td>
                                        <td>£{{ number_format((float) $v->discount_value, 2) }}</td>
                                        <td>
                                            <span class="badge bg-{{ $vc }}">{{ $vl }}</span>
                                            @if ($v->used_at)
                                                <div class="small text-muted">{{ \Illuminate\Support\Carbon::parse($v->used_at)->format('j M Y') }}</div>
                                            @elseif ($v->expires_at)
                                                <div class="small text-muted">until {{ $v->expires_at->format('j M Y') }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <div class="mt-3"><a href="{{ route('customer-points.index') }}" class="small">All customer points</a></div>
                </div>
            </div>

        </div>
    </div>

</div>
