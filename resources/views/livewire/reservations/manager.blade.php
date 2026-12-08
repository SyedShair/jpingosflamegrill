<div wire:poll.30s>

    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Restaurant</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0)"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item active" aria-current="page">Table reservations</li>
                </ol>
            </nav>
        </div>
    </div>

    @if (session('status-message'))
        <div class="alert alert-success" wire:key="status-flash-{{ now()->timestamp }}">
            {{ session('status-message') }}
        </div>
    @endif
    @if (session('status-error'))
        <div class="alert alert-danger" wire:key="error-flash-{{ now()->timestamp }}">
            {{ session('status-error') }}
        </div>
    @endif

    <p class="text-muted small mb-3">
        Online bookings from the public booking page appear here automatically. A booking holds one table until it is
        completed, cancelled or marked no-show.
    </p>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card h-100"><div class="card-body">
                <p class="text-muted small mb-1">Today</p>
                <h3 class="fw-bold mb-0">{{ number_format($todayCount) }}</h3>
                <span class="text-muted small">{{ number_format($todayGuests) }} guests</span>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100"><div class="card-body">
                <p class="text-muted small mb-1">Still to arrive today</p>
                <h3 class="fw-bold mb-0 text-success">{{ number_format($waitingCount) }}</h3>
                <span class="text-muted small">confirmed / pending</span>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100"><div class="card-body">
                <p class="text-muted small mb-1">Next 7 days</p>
                <h3 class="fw-bold mb-0">{{ number_format($weekCount) }}</h3>
                <span class="text-muted small">bookings</span>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100"><div class="card-body d-flex flex-column justify-content-between">
                <p class="text-muted small mb-2">Quick links</p>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('storefront.booking') }}" target="_blank" class="btn btn-sm btn-outline-secondary">Booking page</a>
                        <a href="{{ route('reservations.settings') }}" class="btn btn-sm btn-dark">Tables &amp; settings</a>
                </div>
            </div></div>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
        <span class="text-muted small me-1">Show:</span>
        @foreach (['today' => 'Today', 'upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All dates'] as $value => $label)
            <button type="button" class="btn btn-sm {{ $scope === $value ? 'btn-dark' : 'btn-outline-secondary' }}" wire:click="setScope('{{ $value }}')">{{ $label }}</button>
        @endforeach

        <input type="date" class="form-control form-control-sm w-auto {{ $scope === 'date' ? 'border-dark' : '' }}" wire:model.live="dateFilter" title="Pick a day">

        <select class="form-select form-select-sm w-auto ms-auto" wire:model.live="statusFilter">
            <option value="">All statuses</option>
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-auto flex-grow-1">
            <div class="position-relative">
                <input class="form-control px-5" type="search" placeholder="Search by name, phone, email or reference..." wire:model.live.debounce.400ms="search">
                <span class="material-icons-outlined position-absolute ms-3 translate-middle-y start-0 top-50 fs-5">search</span>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive white-space-nowrap">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Time</th>
                            <th>Customer</th>
                            <th>Guests</th>
                            <th>Table</th>
                            <th>Status</th>
                            <th>Reference</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $statusClasses = [
                                'pending'   => 'bg-warning-subtle text-warning border-warning-subtle',
                                'confirmed' => 'bg-primary-subtle text-primary border-primary-subtle',
                                'seated'    => 'bg-success-subtle text-success border-success-subtle',
                                'completed' => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                                'cancelled' => 'bg-danger-subtle text-danger border-danger-subtle',
                                'no_show'   => 'bg-danger-subtle text-danger border-danger-subtle',
                            ];
                        @endphp

                        @forelse ($grouped as $dateKey => $rows)
                            @php
                                $d       = \Carbon\Carbon::parse($dateKey);
                                $isToday = $d->isToday();
                                $isPast  = $d->lt(\Carbon\Carbon::today());
                                $live    = $rows->whereNotIn('status', ['cancelled', 'no_show']);
                            @endphp

                            {{-- Day header: TODAY = amber, TOMORROW = blue, later days = grey, past = muted --}}
                            <tr wire:key="day-{{ $dateKey }}">
                                <td colspan="7" class="fw-bold py-2 {{ $isToday ? 'bg-warning-subtle' : ($d->isTomorrow() ? 'bg-info-subtle' : 'bg-light') }} {{ $isPast ? 'text-muted' : '' }}">
                                    @if ($isToday)
                                        <span class="badge bg-danger me-2">TODAY</span>
                                    @elseif ($d->isTomorrow())
                                        <span class="badge bg-info me-2">TOMORROW</span>
                                    @elseif ($isPast)
                                        <span class="badge bg-secondary me-2">{{ strtoupper($d->format('D')) }}</span>
                                    @else
                                        <span class="badge bg-dark me-2">{{ strtoupper($d->format('D')) }}</span>
                                    @endif
                                    {{ $d->format('j F Y') }}
                                    <span class="fw-normal text-muted small ms-2">
                                        {{ $live->count() }} {{ \Illuminate\Support\Str::plural('booking', $live->count()) }} · {{ $live->sum('party_size') }} guests on this page
                                    </span>
                                </td>
                            </tr>

                            @foreach ($rows as $r)
                                @php $isDead = in_array($r->status, ['cancelled', 'no_show', 'completed'], true); @endphp
                                <tr wire:key="reservation-{{ $r->id }}" class="{{ $r->status === 'seated' ? 'table-success' : '' }}" @if ($isDead) style="opacity:.65" @endif>
                                    <td class="fw-bold">{{ $r->start_label }}</td>
                                    <td>
                                        <span class="fw-semibold {{ in_array($r->status, ['cancelled', 'no_show'], true) ? 'text-decoration-line-through' : '' }}">{{ $r->name }}</span>
                                        @if ($r->customer_updated_at) <span class="badge bg-warning text-dark ms-1" title="Changed by the customer">Changed</span> @endif
                                        @if ($r->status === 'cancelled' && $r->cancelled_by === 'customer') <span class="badge bg-danger ms-1">By customer</span> @endif
                                        <br><span class="text-muted small">{{ $r->phone }}</span>
                                        @if ($r->notes)
                                            <br><span class="text-warning small" title="{{ $r->notes }}">📝 {{ \Illuminate\Support\Str::limit($r->notes, 40) }}</span>
                                        @endif
                                    </td>
                                    <td><span class="fw-bold">{{ $r->party_size }}</span></td>
                                    <td>{{ $r->table?->name ?? '—' }}</td>
                                    <td>
                                        <span class="lable-table {{ $statusClasses[$r->status] ?? '' }} rounded border font-text2 fw-bold text-capitalize">{{ $r->status_label }}</span>
                                    </td>
                                    <td><span class="text-muted small" style="letter-spacing:1px;">{{ $r->reference }}</span></td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-icon btn-outline-primary" wire:click="viewReservation({{ $r->id }})" title="View">
                                            <i class="material-icons-outlined" style="font-size:16px;">visibility</i>
                                        </button>

                                            @if (in_array($r->status, ['pending', 'confirmed']))
                                                <button type="button" class="btn btn-sm btn-icon btn-outline-success" wire:click="updateStatus({{ $r->id }}, 'seated')" title="Mark seated">
                                                    <i class="material-icons-outlined" style="font-size:16px;">event_seat</i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-icon btn-outline-warning"
                                                        wire:click="updateStatus({{ $r->id }}, 'cancelled')"
                                                        wire:confirm="Cancel the booking for {{ $r->name }}? Their table will be freed."
                                                        title="Cancel">
                                                    <i class="material-icons-outlined" style="font-size:16px;">block</i>
                                                </button>
                                            @elseif ($r->status === 'seated')
                                                <button type="button" class="btn btn-sm btn-icon btn-outline-success" wire:click="updateStatus({{ $r->id }}, 'completed')" title="Mark completed">
                                                    <i class="material-icons-outlined" style="font-size:16px;">check_circle</i>
                                                </button>
                                            @endif

                                            <button type="button" class="btn btn-sm btn-icon btn-outline-danger"
                                                    wire:click="delete({{ $r->id }})"
                                                    wire:confirm="Delete {{ $r->reference }} permanently? This can't be undone."
                                                    title="Delete">
                                                <i class="material-icons-outlined" style="font-size:16px;">delete</i>
                                            </button>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    {{ $search !== '' || $statusFilter !== '' ? 'No reservations match those filters.' : 'No reservations for this view yet.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $reservations->links() }}
            </div>
        </div>
    </div>

    {{-- =================================================
         RESERVATION DETAIL MODAL (Livewire-driven, same approach as the order detail modal)
    ================================================== --}}

    @if ($selected)
        <div class="modal d-block" tabindex="-1" style="background: rgba(0,0,0,.5);" wire:key="reservation-modal-{{ $selected->id }}">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">{{ $selected->name }}</h5>
                            <span class="text-muted small" style="letter-spacing:1px;">{{ $selected->reference }}</span>
                        </div>
                        <button type="button" class="btn-close" wire:click="closeDetail"></button>
                    </div>

                    <div class="modal-body">
                        <p class="mb-3">
                            <span class="lable-table {{ $statusClasses[$selected->status] ?? '' }} rounded border font-text2 fw-bold text-capitalize">{{ $selected->status_label }}</span>
                            @if ($selected->reservation_date->isToday())
                                <span class="badge bg-danger ms-1">TODAY</span>
                            @endif
                        </p>

                        <dl class="row mb-0">
                            <dt class="col-4 text-muted fw-normal">Date</dt>
                            <dd class="col-8 fw-semibold">{{ $selected->reservation_date->format('l, j F Y') }}</dd>

                            <dt class="col-4 text-muted fw-normal">Time</dt>
                            <dd class="col-8 fw-semibold">{{ $selected->start_label }} – {{ \Carbon\Carbon::parse($selected->end_time)->format('g:i a') }}</dd>

                            <dt class="col-4 text-muted fw-normal">Party size</dt>
                            <dd class="col-8 fw-semibold">{{ $selected->party_size }} {{ $selected->party_size === 1 ? 'guest' : 'guests' }}</dd>

                            <dt class="col-4 text-muted fw-normal">Table</dt>
                            <dd class="col-8 fw-semibold">{{ $selected->table ? $selected->table->name . ' (' . $selected->table->seats . ' seats)' : '—' }}</dd>

                            <dt class="col-4 text-muted fw-normal">Phone</dt>
                            <dd class="col-8 fw-semibold"><a href="tel:{{ $selected->phone }}">{{ $selected->phone }}</a></dd>

                            <dt class="col-4 text-muted fw-normal">Email</dt>
                            <dd class="col-8 fw-semibold"><a href="mailto:{{ $selected->email }}">{{ $selected->email }}</a></dd>

                            <dt class="col-4 text-muted fw-normal">Notes</dt>
                            <dd class="col-8">{{ $selected->notes ?: 'No notes' }}</dd>

                            <dt class="col-4 text-muted fw-normal">Booked on</dt>
                            <dd class="col-8">{{ $selected->created_at->format('d M Y, g:i A') }}</dd>

                            <dt class="col-4 text-muted fw-normal">GuestPlan</dt>
                            <dd class="col-8">
                                @if ($selected->guestplan_status === 'synced')
                                    <span class="badge bg-success">Sent</span>
                                    @if ($selected->guestplan_id) <span class="text-muted small">#{{ $selected->guestplan_id }}</span> @endif
                                @elseif ($selected->guestplan_status === 'failed')
                                    <span class="badge bg-danger">Failed</span>
                                    <div class="text-danger small">{{ $selected->guestplan_error }}</div>
                                @else
                                    <span class="badge bg-secondary">Website only</span>
                                @endif
                            </dd>

                            <dt class="col-4 text-muted fw-normal">Email</dt>
                            <dd class="col-8">
                                @if ($selected->confirmation_sent_at)
                                    <span class="badge bg-success">Sent</span>
                                    <span class="text-muted small">{{ $selected->confirmation_sent_at->format('d M, g:i A') }}</span>
                                @else
                                    <span class="badge bg-secondary">Not sent</span>
                                @endif
                            </dd>

                            @if ($selected->cancelled_by || $selected->customer_updated_at)
                                <dt class="col-4 text-muted fw-normal">Changes</dt>
                                <dd class="col-8">
                                    @if ($selected->status === 'cancelled' && $selected->cancelled_by)
                                        <span class="badge bg-danger">Cancelled by {{ $selected->cancelled_by }}</span>
                                        <span class="text-muted small">{{ $selected->cancelled_at?->format('d M, g:i A') }}</span>
                                    @endif
                                    @if ($selected->customer_updated_at)
                                        <span class="badge bg-warning text-dark">Changed by customer</span>
                                        <span class="text-muted small">{{ $selected->customer_updated_at->format('d M, g:i A') }}</span>
                                    @endif
                                    @if ($selected->guestplan_status === 'synced')
                                        <div class="text-danger small">Changes are not sent to GuestPlan automatically. Please update it there too.</div>
                                    @endif
                                </dd>
                            @endif
                        </dl>

                        <div class="d-flex gap-2 flex-wrap mt-3">
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="resendEmail({{ $selected->id }})" wire:loading.attr="disabled" wire:target="resendEmail">
                                Resend email
                            </button>
                            @if ($selected->guestplan_status !== 'synced')
                                <button type="button" class="btn btn-sm btn-outline-dark" wire:click="retryGuestplan({{ $selected->id }})" wire:loading.attr="disabled" wire:target="retryGuestplan">
                                    Send to GuestPlan
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="modal-footer justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <label class="form-label small text-muted mb-0" for="reservation-status">Status</label>
                                <select id="reservation-status" class="form-select form-select-sm w-auto"
                                        wire:change="updateStatus({{ $selected->id }}, $event.target.value)">
                                    @foreach ($statuses as $key => $label)
                                        <option value="{{ $key }}" @selected($selected->status === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        <button type="button" class="btn btn-secondary" wire:click="closeDetail">Close</button>
                    </div>

                </div>
            </div>
        </div>
    @endif

</div>
