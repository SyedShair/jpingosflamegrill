<div>

    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Loyalty</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0)"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item"><a href="{{ route('customer-points.index') }}">Customer Points</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Points Rules</li>
                </ol>
            </nav>
        </div>
    </div>

    @if ($saved)
        <div class="alert alert-success" wire:key="rules-saved">Rules saved. They apply straight away.</div>
    @endif

    <form wire:submit="save">
        <div class="row">

            {{-- ===== earning + expiry ===== --}}
            <div class="col-12 col-lg-5">
                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Earning</h5>

                        <div class="mb-3">
                            <label class="form-label">Points for every £1 spent</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" wire:model.live="perPound">
                            <div class="form-text">
                                Counted on the food total after any discount (delivery fee not counted), when an order is marked completed.
                            </div>
                            @error('perPound') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        @php
                            $examplePounds = 40;
                            $examplePoints = (int) floor($examplePounds * (is_numeric($perPound) ? (float) $perPound : 0));
                        @endphp
                        <div class="alert alert-light border small">
                            Example: a <strong>£{{ $examplePounds }}</strong> food order earns <strong>{{ $examplePoints }} points</strong>.
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Voucher is valid for (days)</label>
                            <input type="number" min="1" class="form-control" wire:model="expiresDays">
                            @error('expiresDays') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-0">
                            <label class="form-label">Only count orders from this date (optional)</label>
                            <input type="date" class="form-control" wire:model="startsAt">
                            <div class="form-text">Leave empty and every completed order counts, including old ones.</div>
                            @error('startsAt') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===== vouchers ===== --}}
            <div class="col-12 col-lg-7">
                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-1">Vouchers customers can get</h5>
                        <p class="text-muted small mb-3">Each row is one voucher: how many points it costs and how many £ it is worth.</p>

                        @foreach ($tiers as $i => $tier)
                            <div class="row g-2 align-items-start mb-2" wire:key="tier-{{ $i }}">
                                <div class="col-5">
                                    <div class="input-group">
                                        <input type="number" min="1" class="form-control" placeholder="Points" wire:model.live="tiers.{{ $i }}.points">
                                        <span class="input-group-text">points</span>
                                    </div>
                                    @error("tiers.$i.points") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-5">
                                    <div class="input-group">
                                        <span class="input-group-text">£</span>
                                        <input type="number" step="0.01" min="0.01" class="form-control" placeholder="Worth" wire:model.live="tiers.{{ $i }}.value">
                                    </div>
                                    @error("tiers.$i.value") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-2 text-end">
                                    <button type="button" class="btn btn-outline-danger" wire:click="removeTier({{ $i }})"
                                            @disabled(count($tiers) <= 1) title="Remove">&times;</button>
                                </div>
                            </div>
                        @endforeach

                        @error('tiers') <div class="text-danger small mb-2">{{ $message }}</div> @enderror

                        <button type="button" class="btn btn-sm btn-outline-dark mt-2" wire:click="addTier" @disabled(count($tiers) >= 12)>
                            + Add a voucher
                        </button>

                        <hr>
                        <div class="small text-muted">
                            <strong>What changes when you save</strong><br>
                            New rules apply from now on. Points customers already have are kept, vouchers already issued keep their value,
                            and orders that already earned points are not recounted.
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-dark w-100" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Save Rules</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
            </div>

        </div>
    </form>

</div>
