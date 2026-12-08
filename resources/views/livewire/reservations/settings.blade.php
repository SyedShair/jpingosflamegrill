<div>

    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Restaurant</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0)"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item"><a href="{{ route('reservations.index') }}">Table reservations</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tables &amp; settings</li>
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
        These settings control what customers see on the public booking page: which party sizes, dates and times they can pick.
    </p>

    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
        <span class="text-muted small me-1">Section:</span>
        @foreach (['tables' => 'Tables', 'rules' => 'Booking rules', 'hours' => 'Opening hours'] as $value => $label)
            <button type="button" class="btn btn-sm {{ $tab === $value ? 'btn-dark' : 'btn-outline-secondary' }}" wire:click="setTab('{{ $value }}')">{{ $label }}</button>
        @endforeach

        <a href="{{ route('reservations.index') }}" class="btn btn-sm btn-outline-secondary ms-auto">&larr; Reservations</a>
    </div>

    {{-- ================= TABLES ================= --}}
    @if ($tab === 'tables')
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-4">
                <div class="card h-100"><div class="card-body">
                    <p class="text-muted small mb-1">Total tables</p>
                    <h3 class="fw-bold mb-0">{{ number_format($tables->count()) }}</h3>
                    <span class="text-muted small">{{ $active->count() }} active</span>
                </div></div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="card h-100"><div class="card-body">
                    <p class="text-muted small mb-1">Seats (active tables)</p>
                    <h3 class="fw-bold mb-0 text-success">{{ number_format($active->sum('seats')) }}</h3>
                </div></div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card h-100"><div class="card-body">
                    <p class="text-muted small mb-1">Largest party bookable online</p>
                    <h3 class="fw-bold mb-0">{{ $active->max('seats') ?? 0 }}</h3>
                </div></div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">{{ $editingTableId ? 'Edit table' : 'Add a table' }}</h6>
                        <form wire:submit="saveTable">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" wire:model="tableName" placeholder="e.g. Table 7 or Window 2">
                                @error('tableName') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Seats <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" min="1" max="50" wire:model="tableSeats">
                                @error('tableSeats') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-dark" wire:loading.attr="disabled" wire:target="saveTable">{{ $editingTableId ? 'Update table' : 'Add table' }}</button>
                                @if ($editingTableId)
                                    <button type="button" class="btn btn-secondary" wire:click="cancelEdit">Cancel</button>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Quick add</h6>
                        <form wire:submit="bulkAdd">
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-semibold">How many</label>
                                    <input type="number" class="form-control" min="1" max="50" wire:model="bulkCount">
                                    @error('bulkCount') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold">Seats each</label>
                                    <input type="number" class="form-control" min="1" max="50" wire:model="bulkSeats">
                                    @error('bulkSeats') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-dark" wire:loading.attr="disabled" wire:target="bulkAdd">Add tables</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive white-space-nowrap">
                            <table class="table align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Table</th>
                                        <th>Seats</th>
                                        <th>Status</th>
                                        <th>Upcoming bookings</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($tables as $t)
                                        <tr wire:key="table-{{ $t->id }}" @if (! $t->is_active) style="opacity:.6" @endif>
                                            <td class="fw-semibold">{{ $t->name }}</td>
                                            <td>{{ $t->seats }}</td>
                                            <td>
                                                @if ($t->is_active)
                                                    <span class="lable-table bg-success-subtle text-success border-success-subtle rounded border font-text2 fw-bold">Active</span>
                                                @else
                                                    <span class="lable-table bg-secondary-subtle text-secondary border-secondary-subtle rounded border font-text2 fw-bold">Inactive</span>
                                                @endif
                                            </td>
                                            <td>{{ $t->upcoming_count }}</td>
                                            <td class="text-end text-nowrap">
                                                <button type="button" class="btn btn-sm btn-icon btn-outline-primary" wire:click="editTable({{ $t->id }})" title="Edit">
                                                    <i class="material-icons-outlined" style="font-size:16px;">edit</i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-icon {{ $t->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" wire:click="toggleTable({{ $t->id }})" title="{{ $t->is_active ? 'Deactivate' : 'Activate' }}">
                                                    <i class="material-icons-outlined" style="font-size:16px;">{{ $t->is_active ? 'block' : 'restore' }}</i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-icon btn-outline-danger"
                                                        wire:click="deleteTable({{ $t->id }})"
                                                        wire:confirm="Delete {{ $t->name }} permanently? This can't be undone."
                                                        title="Delete">
                                                    <i class="material-icons-outlined" style="font-size:16px;">delete</i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-5">
                                                No tables yet. Add your first table, or use Quick add. Customers can't book until at least one active table exists.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ================= BOOKING RULES ================= --}}
    @if ($tab === 'rules')
        <div class="card" style="max-width:560px;">
            <div class="card-body">
                <form wire:submit="saveRules">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="is-accepting" wire:model="is_accepting">
                        <label class="form-check-label fw-semibold" for="is-accepting">Accept online bookings</label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="send-email" wire:model="send_confirmation_email">
                        <label class="form-check-label fw-semibold" for="send-email">Email a confirmation to the customer</label>
                    </div>

                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="guestplan-on" wire:model="guestplan_enabled">
                            <label class="form-check-label fw-semibold" for="guestplan-on">Also send reservations to GuestPlan</label>
                        </div>
                        <div class="form-text">
                            ON: every website booking is also created in GuestPlan.
                            OFF: bookings are saved on the website only.
                            @if ($guestplanConfigured)
                                <span class="text-success fw-semibold">GuestPlan keys found.</span>
                            @else
                                <span class="text-danger fw-semibold">GuestPlan keys not found in .env.</span>
                            @endif
                        </div>
                        @error('guestplan_enabled') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Time between slots</label>
                        <select class="form-select" wire:model="slot_interval">
                            @foreach ([10, 15, 20, 30, 45, 60] as $m)
                                <option value="{{ $m }}">{{ $m }} minutes</option>
                            @endforeach
                        </select>
                        @error('slot_interval') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">How long a table is held (minutes)</label>
                        <input type="number" class="form-control" min="30" max="300" wire:model="dining_duration">
                        @error('dining_duration') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">How many days ahead guests can book</label>
                        <input type="number" class="form-control" min="1" max="365" wire:model="advance_days">
                        @error('advance_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Minimum notice (minutes)</label>
                        <input type="number" class="form-control" min="0" max="1440" wire:model="min_notice_minutes">
                        <div class="form-text">No online bookings closer to the start time than this.</div>
                        @error('min_notice_minutes') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Customers can change or cancel until (minutes before arrival)</label>
                        <input type="number" class="form-control" min="0" max="10080" wire:model="min_minutes_to_modify">
                        <div class="form-text">After this, the Track page asks them to call you instead.</div>
                        @error('min_minutes_to_modify') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Last booking before closing (minutes)</label>
                        <input type="number" class="form-control" min="0" max="240" wire:model="last_seating_before_close">
                        <div class="form-text">e.g. 60 with a 10:30 pm close makes 9:30 pm the last bookable time.</div>
                        @error('last_seating_before_close') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="btn btn-dark" wire:loading.attr="disabled" wire:target="saveRules">Save rules</button>
                </form>
            </div>
        </div>
    @endif

    {{-- ================= OPENING HOURS (read-only, from your main settings) ================= --}}
    @if ($tab === 'hours')
        <div class="card" style="max-width:560px;">
            <div class="card-body">
                <p class="text-muted small">
                    Booking times are generated from the restaurant's opening hours in your main settings.
                    Change them there and the booking page updates automatically.
                </p>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Day</th><th>Opens</th><th>Closes</th><th>Last booking</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($days as $dow => $label)
                                @php $h = $hours[$dow]; @endphp
                                <tr wire:key="hours-{{ $dow }}">
                                    <td class="fw-semibold">{{ $label }}</td>
                                    @if ($h['is_open'])
                                        <td>{{ \Carbon\Carbon::createFromFormat('H:i', $h['open_time'])->format('g:i a') }}</td>
                                        <td>{{ \Carbon\Carbon::createFromFormat('H:i', $h['close_time'])->format('g:i a') }}</td>
                                        <td class="text-muted">{{ \Carbon\Carbon::createFromFormat('H:i', $h['close_time'])->subMinutes($last_seating_before_close)->format('g:i a') }}</td>
                                    @else
                                        <td colspan="3"><span class="lable-table bg-secondary-subtle text-secondary border-secondary-subtle rounded border font-text2 fw-bold">Closed</span></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

</div>
