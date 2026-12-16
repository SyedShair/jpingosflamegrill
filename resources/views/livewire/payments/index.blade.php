{{-- Save as: resources/views/livewire/payments/index.blade.php (new file) --}}
{{-- Polling pauses while the refund form is open, so a refresh can never wipe what staff are typing. --}}
<div @unless ($showRefundForm) wire:poll.15s @endunless>

    @php
        $badge = [
            'paid'      => 'bg-success-subtle text-success border-success-subtle',
            'pending'   => 'bg-secondary-subtle text-secondary border-secondary-subtle',
            'failed'    => 'bg-danger-subtle text-danger border-danger-subtle',
            'refunded'  => 'bg-warning-subtle text-warning border-warning-subtle',
            'cancelled' => 'bg-dark-subtle text-dark border-dark-subtle',
        ];
        $statusText = [
            'pending' => 'Awaiting payment',
        ];
    @endphp

    {{-- PAGE HEADER --}}
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Payments</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0)"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item active" aria-current="page">Card payments (Dojo)</li>
                </ol>
            </nav>
        </div>
    </div>

    @if (session('status-message'))
        <div class="alert alert-success" wire:key="status-flash-{{ now()->timestamp }}">
            {{ session('status-message') }}
        </div>
    @endif

    {{-- TODAY: taken = payments Dojo confirmed today. Refunds count on the day they are made. --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card mb-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="mb-1 text-muted small">Dojo card payments today</p>
                            <h3 class="mb-0 fw-bold">£{{ number_format($dojoToday['taken_total'], 2) }}</h3>
                            <span class="text-muted small">
                                {{ $dojoToday['taken_count'] }} {{ \Illuminate\Support\Str::plural('payment', $dojoToday['taken_count']) }}
                            </span>
                        </div>
                        <div class="rounded-circle bg-light-success text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                            <i class="material-icons-outlined">credit_card</i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card mb-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="mb-1 text-muted small">Refunded today</p>
                            <h3 class="mb-0 fw-bold {{ $dojoToday['refunded_total'] > 0 ? 'text-danger' : '' }}">
                                £{{ number_format($dojoToday['refunded_total'], 2) }}
                            </h3>
                            <span class="text-muted small">
                                {{ $dojoToday['refunded_count'] }} {{ \Illuminate\Support\Str::plural('refund', $dojoToday['refunded_count']) }}
                            </span>
                        </div>
                        <div class="rounded-circle bg-light-danger text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                            <i class="material-icons-outlined">undo</i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card mb-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="mb-1 text-muted small">Net card takings today</p>
                            <h3 class="mb-0 fw-bold text-primary">£{{ number_format($dojoToday['net'], 2) }}</h3>
                            <span class="text-muted small">After refunds</span>
                        </div>
                        <div class="rounded-circle bg-light-primary text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                            <i class="material-icons-outlined">account_balance_wallet</i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card mb-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="mb-1 text-muted small">Waiting for card payment</p>
                            <h3 class="mb-0 fw-bold {{ $dojoToday['awaiting'] > 0 ? 'text-warning' : '' }}">{{ $dojoToday['awaiting'] }}</h3>
                            <span class="text-muted small">Started today, not paid</span>
                        </div>
                        <div class="rounded-circle bg-light-warning text-warning d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                            <i class="material-icons-outlined">hourglass_empty</i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- FILTERS --}}
    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
        <span class="text-muted small me-1">Period:</span>
        @foreach (['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'all' => 'All time'] as $val => $label)
            <button type="button" class="btn btn-sm {{ $period === $val ? 'btn-dark' : 'btn-outline-secondary' }}" wire:click="setPeriod('{{ $val }}')">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
        <span class="text-muted small me-1">Status:</span>
        @foreach (['' => 'All', 'paid' => 'Paid', 'partial' => 'Part refunded', 'refunded' => 'Refunded', 'pending' => 'Awaiting payment', 'failed' => 'Failed', 'cancelled' => 'Cancelled'] as $val => $label)
            <button type="button" class="btn btn-sm {{ $statusFilter === $val ? 'btn-dark' : 'btn-outline-secondary' }}" wire:click="$set('statusFilter', '{{ $val }}')">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-auto flex-grow-1">
            <div class="position-relative">
                <input
                    class="form-control px-5"
                    type="search"
                    placeholder="Search order number, name, email, last 4 digits or Dojo reference..."
                    wire:model.live.debounce.400ms="search"
                >
                <span class="material-icons-outlined position-absolute ms-3 translate-middle-y start-0 top-50 fs-5">search</span>
            </div>
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-outline-dark" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv">
                <i class="material-icons-outlined" style="font-size:18px; vertical-align: text-bottom;">download</i>
                Export CSV
            </button>
        </div>
    </div>

    {{-- TABLE --}}
    <div class="card mt-4">
        <div class="card-body">
            <div class="table-responsive white-space-nowrap">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Card</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Refunded</th>
                            <th>Date</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $p)
                            <tr wire:key="pay-row-{{ $p->id }}">
                                <td>
                                    <a href="javascript:void(0)" wire:click="viewPayment({{ $p->id }})" class="fw-semibold">{{ $p->order_number }}</a>
                                </td>
                                <td>
                                    <p class="mb-0 fw-bold">{{ $p->first_name }} {{ $p->last_name }}</p>
                                    <span class="text-muted small">{{ $p->email }}</span>
                                </td>
                                <td class="small">
                                    @if ($p->card_last4)
                                        {{ $p->card_brand ? ucfirst(strtolower($p->card_brand)) . ' ' : '' }}&bull;&bull;{{ $p->card_last4 }}
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="fw-semibold">£{{ number_format((float) $p->total, 2) }}</td>
                                <td>
                                    <span class="lable-table {{ $badge[$p->status] ?? $badge['pending'] }} rounded border font-text2 fw-bold">
                                        {{ $statusText[$p->status] ?? ucfirst($p->status) }}
                                    </span>
                                </td>
                                <td>
                                    @if ((float) $p->refunded_amount > 0)
                                        <span class="text-danger fw-semibold">£{{ number_format((float) $p->refunded_amount, 2) }}</span>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-muted small">
                                        {{ \Illuminate\Support\Carbon::parse($p->paid_at ?? $p->started_at)->format('d M, g:i A') }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-icon btn-outline-primary" wire:click="viewPayment({{ $p->id }})" title="View payment">
                                        <i class="material-icons-outlined" style="font-size: 16px;">visibility</i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">No card payments found for these filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

           <div class="mt-4 d-flex justify-content-center overflow-auto">
    {{ $payments->links() }}
</div>
        </div>
    </div>

    {{-- PAYMENT POPUP (Livewire-driven, like your order popup) --}}
    @if ($detail)
        @php
            $left = $refundable;
            $refundedSoFar = (float) $detail->refunded_amount;
            $eventLabels = [
                'intent_created'  => 'Card payment started',
                'webhook'         => 'Dojo notification received',
                'sync'            => 'Checked with Dojo',
                'paid'            => 'Payment captured',
                'cancelled'       => 'Cancelled (not paid)',
                'amount_mismatch' => 'Amount did not match - held back',
                'refund'          => 'Refund issued',
                'refund_failed'   => 'Refund rejected by Dojo',
            ];
        @endphp

        <div class="modal d-block" tabindex="-1" style="background: rgba(0,0,0,.5);" wire:key="pay-detail-{{ $detail->id }}">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">

                    <div class="modal-header">
                        <div>
                            <h4 class="fw-bold mb-0">Payment for order {{ $detail->order_number }}</h4>
                            <p class="mb-0 text-muted small">Started {{ \Illuminate\Support\Carbon::parse($detail->started_at)->format('d M Y, g:i A') }}</p>
                        </div>
                        <button type="button" class="btn-close" wire:click="closeDetail"></button>
                    </div>

                    <div class="modal-body">
                        <div class="row g-3">

                            {{-- LEFT: the payment record --}}
                            <div class="col-12 col-lg-6">
                                <div class="card mb-0 h-100">
                                    <div class="card-body">
                                        <h5 class="fw-bold mb-3">Dojo record</h5>

                                        @php
                                            $rows = [
                                            'Amount'         => '£' . number_format((float) $detail->total, 2),
                                            'Status'         => $statusText[$detail->status] ?? ucfirst($detail->status),
                                            'Dojo status'    => $detail->provider_status ?? '—',
                                            'Dojo reference' => $detail->provider_reference ?? '—',
                                            'Card'           => $detail->card_last4
                                                                ? (($detail->card_brand ? ucfirst(strtolower($detail->card_brand)) . ' ' : '') . '•••• ' . $detail->card_last4)
                                                                : '—',
                                            'Auth code'      => $detail->auth_code ?? '—',
                                            'Paid at'        => $detail->paid_at ? \Illuminate\Support\Carbon::parse($detail->paid_at)->format('d M Y, g:i A') : '—',
                                            'Refunded so far' => $refundedSoFar > 0 ? '£' . number_format($refundedSoFar, 2) : '—',
                                        ];
                                        @endphp
                                        @foreach ($rows as $label => $value)
                                            <div class="d-flex justify-content-between mb-2 gap-3">
                                                <p class="mb-0 text-muted">{{ $label }}</p>
                                                <p class="mb-0 fw-semibold text-truncate text-end" style="max-width: 260px;" title="{{ $value }}">{{ $value }}</p>
                                            </div>
                                        @endforeach

                                        @if ($detail->failure_reason)
                                            <div class="alert alert-warning py-2 small mt-3 mb-0">{{ $detail->failure_reason }}</div>
                                        @endif

                                        <hr>
                                        <p class="fw-semibold mb-2">Customer</p>
                                        <p class="mb-1">{{ $detail->first_name }} {{ $detail->last_name }}</p>
                                        <p class="mb-1"><a href="mailto:{{ $detail->email }}">{{ $detail->email }}</a></p>
                                        @if ($detail->phone)
                                            <p class="mb-0"><a href="tel:{{ $detail->phone }}">{{ $detail->phone }}</a></p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- RIGHT: refund --}}
                            <div class="col-12 col-lg-6">
                                <div class="card mb-0 h-100">
                                    <div class="card-body">
                                        <h5 class="fw-bold mb-3">Refund</h5>

                                        @if ($refundError !== '')
                                            <div class="alert alert-danger py-2 small">{{ $refundError }}</div>
                                        @endif

                                        @if ($showRefundForm && $confirmingRefund)
                                            {{-- STEP 2: are you sure? --}}
                                            <div class="border border-danger rounded p-3">
                                                <p class="fw-bold mb-1 text-danger">Confirm refund</p>
                                                <p class="mb-1">
                                                    Refund <strong>£{{ number_format((float) str_replace(['£', ' '], '', $refundAmount), 2) }}</strong>
                                                    to the card
                                                    @if ($detail->card_last4) ending <strong>{{ $detail->card_last4 }}</strong>@endif?
                                                </p>
                                                <p class="small text-muted mb-3">
                                                    Reason: {{ $refundReason }}.
                                                    This sends the money back through Dojo and cannot be undone.
                                                </p>
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-danger" wire:click="processRefund" wire:loading.attr="disabled" wire:target="processRefund">
                                                        <span wire:loading.remove wire:target="processRefund">Yes, refund now</span>
                                                        <span wire:loading wire:target="processRefund">Refunding...</span>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary" wire:click="backToRefundForm" wire:loading.attr="disabled" wire:target="processRefund">Back</button>
                                                </div>
                                            </div>

                                        @elseif ($showRefundForm)
                                            {{-- STEP 1: amount + reason --}}
                                            <label class="form-label small text-muted mb-1">Amount (up to £{{ number_format($left, 2) }})</label>
                                            <div class="input-group mb-3">
                                                <span class="input-group-text">£</span>
                                                <input type="text" inputmode="decimal" class="form-control" wire:model="refundAmount" placeholder="0.00">
                                                <button type="button" class="btn btn-outline-secondary" wire:click="fillFullRefund">Full</button>
                                            </div>

                                            <label class="form-label small text-muted mb-1">Reason</label>
                                            <select class="form-select mb-3" wire:model="refundReason">
                                                @foreach ($refundReasons as $r)
                                                    <option value="{{ $r }}">{{ $r }}</option>
                                                @endforeach
                                            </select>

                                            <label class="form-label small text-muted mb-1">Note (optional)</label>
                                            <textarea class="form-control mb-3" rows="2" maxlength="200" wire:model="refundNotes" placeholder="Visible to staff and sent to Dojo"></textarea>

                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="refund-cancel-order" wire:model="refundCancelOrder">
                                                <label class="form-check-label small" for="refund-cancel-order">Also cancel the order (only when fully refunded)</label>
                                            </div>

                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-danger" wire:click="reviewRefund">Review refund</button>
                                                <button type="button" class="btn btn-outline-secondary" wire:click="cancelRefundForm">Cancel</button>
                                            </div>

                                        @elseif ($left > 0 && $canRefund)
                                            <p class="text-muted small">£{{ number_format($left, 2) }} can still be refunded to the customer's card.</p>
                                            <button type="button" class="btn btn-outline-danger" wire:click="openRefundForm">
                                                <i class="material-icons-outlined" style="font-size:18px; vertical-align: text-bottom;">undo</i>
                                                Refund this payment
                                            </button>

                                        @elseif ($left > 0)
                                            <p class="small text-muted mb-0">You do not have permission to refund payments.</p>

                                        @elseif ($detail->status === 'refunded')
                                            <p class="small text-muted mb-0">This payment has been fully refunded.</p>

                                        @else
                                            <p class="small text-muted mb-0">Only a paid card payment can be refunded.</p>
                                        @endif

                                        <hr>
                                        <p class="fw-semibold mb-2">Refund history</p>
                                        @forelse ($refunds as $rf)
                                            @php
                                                $rfClass = ['succeeded' => 'bg-success-subtle text-success border-success-subtle', 'failed' => 'bg-danger-subtle text-danger border-danger-subtle'][$rf->status] ?? 'bg-warning-subtle text-warning border-warning-subtle';
                                                $rfLabel = ['succeeded' => 'Refunded', 'failed' => 'Failed', 'pending' => 'Waiting for Dojo'][$rf->status] ?? ucfirst($rf->status);
                                            @endphp
                                            <div class="border rounded p-2 mb-2" wire:key="refund-{{ $rf->id }}">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="fw-bold">£{{ number_format((float) $rf->amount, 2) }}</span>
                                                    <span class="lable-table {{ $rfClass }} rounded border font-text2 fw-bold">{{ $rfLabel }}</span>
                                                </div>
                                                <div class="small text-muted">
                                                    {{ $rf->created_at->format('d M Y, g:i A') }}
                                                    &middot; {{ $rf->admin?->name ?? 'Unknown user' }}
                                                    &middot; {{ $rf->reason }}
                                                </div>
                                                @if ($rf->notes)<div class="small">{{ $rf->notes }}</div>@endif
                                                @if ($rf->provider_refund_id)<div class="small text-muted text-truncate">Dojo: {{ $rf->provider_refund_id }}</div>@endif
                                                @if ($rf->error)<div class="small text-danger">{{ $rf->error }}</div>@endif
                                            </div>
                                        @empty
                                            <p class="text-muted small mb-0">No refunds on this payment.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            {{-- Payment history --}}
                            <div class="col-12">
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <details>
                                            <summary class="fw-semibold" style="cursor:pointer;">Payment history ({{ $events->count() }})</summary>
                                            <div class="table-responsive mt-2">
                                                <table class="table table-sm mb-0">
                                                    <tbody>
                                                        @forelse ($events as $ev)
                                                            <tr>
                                                                <td class="small text-muted text-nowrap">{{ \Illuminate\Support\Carbon::parse($ev->created_at)->format('d M, g:i:s A') }}</td>
                                                                <td class="small">{{ $eventLabels[$ev->type] ?? ucfirst(str_replace('_', ' ', $ev->type)) }}</td>
                                                                <td class="small text-muted">{{ $ev->status }}</td>
                                                            </tr>
                                                        @empty
                                                            <tr><td class="small text-muted">No events recorded.</td></tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </details>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('orders.index', ['search' => $detail->order_number, 'dateFilter' => '']) }}" class="btn btn-outline-dark me-auto">
                            Open in Orders
                        </a>
                        <button type="button" class="btn btn-secondary" wire:click="closeDetail">Close</button>
                    </div>

                </div>
            </div>
        </div>
    @endif

</div>
