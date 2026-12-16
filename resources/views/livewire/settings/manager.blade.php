<div>

    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Settings</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0)"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item active" aria-current="page">Settings</li>
                </ol>
            </nav>
        </div>
    </div>

    @if (session('status-message'))
        <div class="alert alert-success" wire:key="status-flash-{{ now()->timestamp }}">
            {{ session('status-message') }}
        </div>
    @endif

    <form wire:submit="save">

        <div class="row">

            {{-- =================================================
                 GENERAL
            ================================================== --}}

            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">General</h5>

                        <div class="mb-3">
                            <label class="form-label">Site Name</label>
                            <input type="text" class="form-control" wire:model="siteName">
                            @error('siteName') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">VAT Number</label>
                            <input type="text" class="form-control" wire:model="vatNumber">
                            @error('vatNumber') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" wire:model="email">
                            @error('email') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Postal Address</label>
                            <textarea class="form-control" rows="2" wire:model="address"></textarea>
                            @error('address') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Google Maps Embed URL</label>
                            <input type="text" class="form-control" wire:model="mapUrl" placeholder="https://www.google.com/maps/embed?pb=...">
                            <div class="form-text">
                                In Google Maps: Share → Embed a map → copy the URL inside <code>src="..."</code>.
                            </div>
                            @error('mapUrl') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Telephone</label>
                                <input type="text" class="form-control" wire:model="phone">
                                @error('phone') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">WhatsApp</label>
                                <input type="text" class="form-control" wire:model="whatsapp">
                                @error('whatsapp') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Instagram URL</label>
                                <input type="text" class="form-control" wire:model="instagram" placeholder="https://instagram.com/...">
                                @error('instagram') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Facebook URL</label>
                                <input type="text" class="form-control" wire:model="facebook" placeholder="https://facebook.com/...">
                                @error('facebook') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">TikTok URL</label>
                                <input type="text" class="form-control" wire:model="tiktok" placeholder="https://www.tiktok.com/@... or @handle">
                                @error('tiktok') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>

                    </div>
                </div>

                {{-- =================================================
                     OPENING HOURS
                ================================================== --}}

                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Opening Hours</h5>

                        @foreach ($days as $day)
                            <div class="row align-items-center mb-2" wire:key="hours-{{ $day }}">
                                <div class="col-3 col-md-2 text-capitalize fw-semibold">
                                    {{ $day }}
                                </div>
                                <div class="col-3 col-md-2">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            wire:model="openingHours.{{ $day }}.closed"
                                            id="closed-{{ $day }}"
                                        >
                                        <label class="form-check-label" for="closed-{{ $day }}">Closed</label>
                                    </div>
                                </div>
                                <div class="col-3 col-md-4">
                                    <input
                                        type="time"
                                        class="form-control"
                                        wire:model="openingHours.{{ $day }}.open"
                                        @disabled($openingHours[$day]['closed'] ?? false)
                                    >
                                </div>
                                <div class="col-3 col-md-4">
                                    <input
                                        type="time"
                                        class="form-control"
                                        wire:model="openingHours.{{ $day }}.close"
                                        @disabled($openingHours[$day]['closed'] ?? false)
                                    >
                                </div>
                            </div>
                        @endforeach

                        @error('openingHours') <div class="text-danger small mt-2">{{ $message }}</div> @enderror

                    </div>
                </div>
            </div>

            {{-- =================================================
                 LOGO / BANNERS / TOGGLES
            ================================================== --}}

            <div class="col-12 col-lg-4">

                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Logo</h5>

                        @if ($existingLogo && ! $newLogo)
                            <img src="{{ Storage::disk('public')->url($existingLogo) }}" class="img-fluid rounded mb-3" style="max-height: 100px;">
                        @endif

                        @if ($newLogo)
                            <img src="{{ $newLogo->temporaryUrl() }}" class="img-fluid rounded mb-3" style="max-height: 100px;">
                        @endif

                        <input type="file" class="form-control" wire:model="newLogo" accept="image/*">
                        @error('newLogo') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div wire:loading wire:target="newLogo" class="small text-muted mt-1">Uploading...</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Banner 1</h5>

                        @if ($existingBannerOne && ! $newBannerOne)
                            <img src="{{ Storage::disk('public')->url($existingBannerOne) }}" class="img-fluid rounded mb-3">
                        @endif

                        @if ($newBannerOne)
                            <img src="{{ $newBannerOne->temporaryUrl() }}" class="img-fluid rounded mb-3">
                        @endif

                        <input type="file" class="form-control" wire:model="newBannerOne" accept="image/*">
                        @error('newBannerOne') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div wire:loading wire:target="newBannerOne" class="small text-muted mt-1">Uploading...</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Banner 2</h5>

                        @if ($existingBannerTwo && ! $newBannerTwo)
                            <img src="{{ Storage::disk('public')->url($existingBannerTwo) }}" class="img-fluid rounded mb-3">
                        @endif

                        @if ($newBannerTwo)
                            <img src="{{ $newBannerTwo->temporaryUrl() }}" class="img-fluid rounded mb-3">
                        @endif

                        <input type="file" class="form-control" wire:model="newBannerTwo" accept="image/*">
                        @error('newBannerTwo') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div wire:loading wire:target="newBannerTwo" class="small text-muted mt-1">Uploading...</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Storefront</h5>

                        <div class="mb-3">
                            <label class="form-label" for="minimum-order">Minimum order</label>
                            <div class="input-group">
                                <span class="input-group-text">£</span>
                                <input type="number" step="0.01" min="0" class="form-control" id="minimum-order"
                                       wire:model="minimumOrder" placeholder="0.00">
                            </div>
                            <div class="form-text">Customers can't check out below this amount. Leave blank for no minimum.</div>
                            @error('minimumOrder') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="show-delivery-checker" wire:model="showDeliveryChecker">
                            <label class="form-check-label" for="show-delivery-checker">
                                Show delivery-area checker on checkout
                            </label>
                        </div>
                    </div>
                </div>

                {{-- =================================================
                     MENU QR CODE — opens the popup below.
                     type="button" so it never submits the settings form.
                ================================================== --}}

                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-2">Menu QR Code</h5>
                        <p class="text-muted small mb-3">Print it for tables, windows or flyers so customers can scan and open your menu.</p>

                        <button type="button" class="btn btn-outline-dark w-100"
                                data-bs-toggle="modal" data-bs-target="#menuQrModal">
                            <i class="bx bx-qr me-1"></i> Show Menu QR Code
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-dark w-100" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Save Settings</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>

            </div>

        </div>

    </form>

    {{-- =================================================
         MENU QR POPUP
         wire:ignore keeps Livewire from re-rendering (and breaking)
         the modal and the drawn QR code.
    ================================================== --}}

    <div class="modal fade" id="menuQrModal" tabindex="-1" aria-labelledby="menuQrModalLabel" aria-hidden="true" wire:ignore>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="menuQrModalLabel">Menu QR Code</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body text-center">
                    <p class="text-muted small mb-3">Customers scan this to open your menu.</p>

                    <div id="menuQrWrap" data-url="{{ route('storefront.menu.index') }}"
                         class="d-flex justify-content-center mb-3" style="min-height: 200px;"></div>

                    <a href="{{ route('storefront.menu.index') }}" target="_blank" rel="noopener" class="small text-break">
                        {{ route('storefront.menu.index') }}
                    </a>
                </div>

                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-light" id="menuQrCopy">
                        <i class="bx bx-copy me-1"></i> Copy link
                    </button>
                    <button type="button" class="btn btn-dark" id="menuQrDownload">
                        <i class="bx bx-download me-1"></i> Download PNG
                    </button>
                </div>

            </div>
        </div>
    </div>

    {{-- QR library: loaded once by Livewire, before the script below runs --}}
    @assets
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @endassets

    @script
    <script>
        const modalEl = document.getElementById('menuQrModal');
        const wrap    = document.getElementById('menuQrWrap');
        let finalCanvas = null;

        // Draw the QR (with a white margin so phones can scan it) each time the popup opens
        function renderMenuQr() {
            if (typeof QRCode === 'undefined') {
                wrap.textContent = 'QR library failed to load. Check your internet connection.';
                return;
            }

            wrap.innerHTML = '';

            const tmp = document.createElement('div');
            new QRCode(tmp, {
                text: wrap.dataset.url,
                width: 512,
                height: 512,
                colorDark: '#000000',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H,
            });

            const source = tmp.querySelector('canvas');
            const pad = 40;
            const size = 512 + pad * 2;

            finalCanvas = document.createElement('canvas');
            finalCanvas.width = size;
            finalCanvas.height = size;

            const ctx = finalCanvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, size, size);
            ctx.drawImage(source, pad, pad);

            finalCanvas.style.width = '100%';
            finalCanvas.style.maxWidth = '300px';
            finalCanvas.style.height = 'auto';
            wrap.appendChild(finalCanvas);
        }

        if (modalEl && !modalEl.dataset.qrBound) {
            modalEl.dataset.qrBound = '1';

            modalEl.addEventListener('shown.bs.modal', renderMenuQr);

            document.getElementById('menuQrDownload').addEventListener('click', function () {
                if (!finalCanvas) return;

                const link = document.createElement('a');
                link.href = finalCanvas.toDataURL('image/png');
                link.download = 'menu-qr-code.png';
                document.body.appendChild(link);
                link.click();
                link.remove();
            });

            document.getElementById('menuQrCopy').addEventListener('click', function () {
                const btn = this;
                navigator.clipboard.writeText(wrap.dataset.url).then(function () {
                    const old = btn.innerHTML;
                    btn.textContent = 'Copied!';
                    setTimeout(function () { btn.innerHTML = old; }, 1500);
                });
            });
        }
    </script>
    @endscript

</div>