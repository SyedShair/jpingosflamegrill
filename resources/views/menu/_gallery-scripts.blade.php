{{--
  Shared Dropzone + gallery-management script, included by both
  menu/create.blade.php and menu/edit.blade.php.
  Save as: resources/views/menu/_gallery-scripts.blade.php (replace your current file)

  Expects from the including view:
    $galleryMode   - 'create' | 'edit'
    $draftToken    - present only in create mode
    $item          - the MenuItem (existing, with ->images loaded, in edit mode)

  Needs these elements in menu/_form.blade.php (unchanged):
    #dropzone-gallery, #gallery-thumbs, and (create mode) #image_order
--}}

@php
    // Every URL comes from a NAMED ROUTE, so the /admin prefix is always right.
    // (The old script hard-coded "/menu/images/..." which is a 404 under /admin.)
    $galleryConfig = [
        'mode' => $galleryMode,
        'csrf' => csrf_token(),
    ];

    if ($galleryMode === 'create') {
        $galleryConfig += [
            'uploadUrl'      => route('menu.images.temp.store', ['draftToken' => $draftToken]),
            'tempDestroyUrl' => route('menu.images.temp.destroy', ['draftToken' => $draftToken, 'filename' => '__FILE__']),
        ];
    } else {
        $galleryConfig += [
            'uploadUrl'  => route('menu.images.store', $item),
            'reorderUrl' => route('menu.images.reorder', $item),
            'primaryUrl' => route('menu.images.primary', ['image' => '__ID__']),
            'destroyUrl' => route('menu.images.destroy', ['image' => '__ID__']),
            'images'     => $item->images->sortBy('sort_order')->values()->map(fn ($i) => [
                'id'        => $i->id,
                'url'       => $i->url,
                'isPrimary' => (bool) $i->is_primary,
            ])->all(),
        ];
    }
@endphp

@push('styles')
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.css">
  <style>
    #dropzone-gallery {
      border: 2px dashed var(--bs-border-color, #dee2e6);
      background: rgba(0,0,0,.015);
      min-height: 160px;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      cursor: pointer;
      transition: border-color .15s ease;
    }
    #dropzone-gallery:hover,
    #dropzone-gallery.dz-drag-hover {
      border-color: var(--bs-primary, #0d6efd);
    }
    #dropzone-gallery .dz-message { margin: 0; color: #6c757d; }
    #dropzone-gallery .dz-preview { display: none; } /* we render our own thumbnail grid below */

    .gallery-thumb {
      position: relative;
      width: 110px;
      height: 110px;
      border-radius: 12px;
      overflow: hidden;
      border: 2px solid transparent;
      cursor: grab;
    }
    .gallery-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .gallery-thumb.is-primary { border-color: var(--bs-primary, #0d6efd); }
    .gallery-thumb .thumb-actions {
      position: absolute; inset: 0;
      background: rgba(0,0,0,.35);
      display: flex; align-items: flex-start; justify-content: space-between;
      padding: 4px;
      opacity: 0; transition: opacity .15s ease;
    }
    .gallery-thumb:hover .thumb-actions { opacity: 1; }
    /* Phones and tablets have no hover, so keep the buttons visible there. */
    @media (hover: none) {
      .gallery-thumb .thumb-actions { opacity: 1; background: transparent; }
    }
    .gallery-thumb .thumb-btn {
      background: rgba(255,255,255,.92);
      border: none; border-radius: 50%;
      width: 26px; height: 26px;
      display: flex; align-items: center; justify-content: center;
      font-size: 14px; line-height: 1; cursor: pointer;
      box-shadow: 0 1px 3px rgba(0,0,0,.35);
    }
    .gallery-thumb .thumb-btn.star.active { color: #fd7e14; }
    .gallery-thumb .cover-badge {
      position: absolute; bottom: 4px; left: 4px;
      background: var(--bs-primary, #0d6efd); color: #fff;
      font-size: 10px; padding: 1px 6px; border-radius: 10px;
    }
    .gallery-thumb.is-busy { opacity: .55; pointer-events: none; }
    .gallery-thumb.sortable-ghost { opacity: .4; }
  </style>
@endpush

@push('scripts')
  <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
  <script>
    Dropzone.autoDiscover = false;

    (function () {
      const CFG = @json($galleryConfig);
      const isCreate = CFG.mode === 'create';

      function boot() {
        const thumbsContainer = document.getElementById('gallery-thumbs');
        const zoneEl = document.getElementById('dropzone-gallery');
        const orderInput = document.getElementById('image_order');   // create mode only

        if (!thumbsContainer || !zoneEl) {
          console.warn('Gallery: #gallery-thumbs or #dropzone-gallery is missing from the page.');
          return;
        }

        // In create mode we remember photos by FILENAME (that is what the server needs).
        // In edit mode we remember them by database id.
        let uploadOrder = [];

        // ---- tiny helpers ------------------------------------------------

        function notify(type, message) {
          if (window.JpToast && typeof window.JpToast[type] === 'function') {
            window.JpToast[type](message);
          } else if (type === 'error') {
            alert(message);
          }
        }

        /**
         * Call the server and THROW if it did not work, so the screen never shows
         * a change (new cover, removed photo) that was not really saved.
         */
        async function api(url, method, body) {
          const headers = {
            'X-CSRF-TOKEN': CFG.csrf,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          };
          if (body) headers['Content-Type'] = 'application/json';

          let res;
          try {
            res = await fetch(url, {
              method,
              headers,
              body: body ? JSON.stringify(body) : undefined,
              credentials: 'same-origin',
            });
          } catch (e) {
            throw new Error('Could not reach the server. Check your connection and try again.');
          }

          let data = null;
          try { data = await res.json(); } catch (e) { /* no JSON body */ }

          if (!res.ok) {
            if (res.status === 419) throw new Error('Your session expired. Refresh the page and try again.');
            if (res.status === 401 || res.status === 403) throw new Error('You are not allowed to do that. Please log in again.');
            if (res.status === 404) throw new Error('That photo no longer exists. Refresh the page.');
            throw new Error((data && data.message) || 'Something went wrong (' + res.status + ').');
          }

          return data || {};
        }

        function syncOrderInput() {
          if (orderInput) orderInput.value = uploadOrder.join(',');
        }

        function thumbByKey(key) {
          return Array.from(thumbsContainer.children).find(t => t.dataset.key === String(key)) || null;
        }

        function renderThumb({ key, url, isPrimary }) {
          const el = document.createElement('div');
          el.className = 'gallery-thumb' + (isPrimary ? ' is-primary' : '');
          el.dataset.key = String(key);
          el.innerHTML =
            '<img alt="">' +
            '<div class="thumb-actions">' +
              '<button type="button" class="thumb-btn star' + (isPrimary ? ' active' : '') + '" title="Set as cover photo">\u2605</button>' +
              '<button type="button" class="thumb-btn remove" title="Remove">\u2715</button>' +
            '</div>' +
            (isPrimary ? '<span class="cover-badge">Cover</span>' : '');
          el.querySelector('img').src = url;
          thumbsContainer.appendChild(el);
          return el;
        }

        function clearCover() {
          thumbsContainer.querySelectorAll('.gallery-thumb').forEach(t => {
            t.classList.remove('is-primary');
            t.querySelector('.star')?.classList.remove('active');
            t.querySelector('.cover-badge')?.remove();
          });
        }

        function showCover(thumb) {
          clearCover();
          thumb.classList.add('is-primary');
          thumb.querySelector('.star')?.classList.add('active');
          thumb.insertAdjacentHTML('beforeend', '<span class="cover-badge">Cover</span>');
        }

        // ---- start-up: show the photos the dish already has (edit) ---------

        if (!isCreate) {
          (CFG.images || []).forEach(img => renderThumb({ key: img.id, url: img.url, isPrimary: img.isPrimary }));
        }

        // ---- uploading -----------------------------------------------------

        const dropzone = new Dropzone(zoneEl, {
          url: CFG.uploadUrl,
          paramName: 'file',
          maxFilesize: 4, // MB
          acceptedFiles: 'image/*',
          addRemoveLinks: false,
          // One at a time: two parallel uploads could both be saved as the cover.
          parallelUploads: 1,
          headers: { 'X-CSRF-TOKEN': CFG.csrf, 'Accept': 'application/json' },
          dictDefaultMessage: 'Drop dish photos here or click to upload<br><small class="text-muted">JPG or PNG, up to 4MB each</small>',
        });

        dropzone.on('success', function (file, response) {
          if (isCreate) {
            uploadOrder.push(response.filename);
            syncOrderInput();
            const isFirst = thumbsContainer.children.length === 0;
            renderThumb({ key: response.filename, url: response.url, isPrimary: isFirst });
          } else {
            const thumb = renderThumb({ key: response.id, url: response.url, isPrimary: response.is_primary });
            if (response.is_primary) showCover(thumb);
          }
          dropzone.removeFile(file); // we render our own thumb
        });

        dropzone.on('error', function (file, message, xhr) {
          let text = 'Upload failed. Please try a smaller image.';
          if (typeof message === 'string') text = message;
          else if (message && message.errors && message.errors.file) text = message.errors.file[0];
          else if (message && message.message) text = message.message;
          if (xhr && xhr.status === 419) text = 'Your session expired. Refresh the page and try again.';
          notify('error', text);
          dropzone.removeFile(file);
        });

        // ---- set cover / remove -------------------------------------------

        async function setCover(thumb) {
          if (thumb.classList.contains('is-primary')) return;

          if (isCreate) {
            // Nothing is saved yet: the first photo in the list becomes the cover.
            showCover(thumb);
            uploadOrder = [thumb.dataset.key, ...uploadOrder.filter(f => f !== thumb.dataset.key)];
            syncOrderInput();
            return;
          }

          thumb.classList.add('is-busy');
          try {
            await api(CFG.primaryUrl.replace('__ID__', encodeURIComponent(thumb.dataset.key)), 'PATCH');
            showCover(thumb);                 // only after the server confirmed it
            notify('success', 'Cover photo updated.');
          } catch (e) {
            notify('error', e.message);
          } finally {
            thumb.classList.remove('is-busy');
          }
        }

        async function removeThumb(thumb) {
          if (!confirm('Remove this photo?')) return;

          const key = thumb.dataset.key;
          const wasCover = thumb.classList.contains('is-primary');

          thumb.classList.add('is-busy');
          try {
            if (isCreate) {
              await api(CFG.tempDestroyUrl.replace('__FILE__', encodeURIComponent(key)), 'DELETE');
              uploadOrder = uploadOrder.filter(f => f !== key);
              syncOrderInput();
              thumb.remove();
              // The first remaining photo becomes the cover when the dish is saved.
              if (wasCover && uploadOrder.length) {
                const next = thumbByKey(uploadOrder[0]);
                if (next) showCover(next);
              }
            } else {
              const data = await api(CFG.destroyUrl.replace('__ID__', encodeURIComponent(key)), 'DELETE');
              thumb.remove();
              // The server picks a new cover when the cover is deleted - show it.
              if (wasCover) {
                const nextId = data.new_primary_id;
                const next = nextId ? thumbByKey(nextId) : thumbsContainer.querySelector('.gallery-thumb');
                if (next) showCover(next);
              }
            }
          } catch (e) {
            thumb.classList.remove('is-busy');
            notify('error', e.message);
          }
        }

        thumbsContainer.addEventListener('click', function (e) {
          const thumb = e.target.closest('.gallery-thumb');
          if (!thumb) return;

          if (e.target.closest('.star'))   { setCover(thumb);   return; }
          if (e.target.closest('.remove')) { removeThumb(thumb); }
        });

        // ---- drag to reorder (edit mode, saved immediately) ----------------

        if (!isCreate) {
          Sortable.create(thumbsContainer, {
            animation: 150,
            filter: '.thumb-btn',          // pressing a button never starts a drag
            preventOnFilter: false,
            delay: 150,                    // on touch screens, press and hold to drag
            delayOnTouchOnly: true,
            ghostClass: 'sortable-ghost',
            onEnd: async function () {
              const order = Array.from(thumbsContainer.children).map(el => Number(el.dataset.key));
              try {
                await api(CFG.reorderUrl, 'POST', { order });
              } catch (e) {
                notify('error', 'The new order was not saved: ' + e.message);
              }
            },
          });
        }
      }

      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
      } else {
        boot();
      }
    })();
  </script>
@endpush