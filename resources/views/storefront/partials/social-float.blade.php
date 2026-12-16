{{--
    Floating social links on the right edge of the screen (stay in place while scrolling).
    Save as: resources/views/storefront/partials/social-float.blade.php
    Include once in your storefront layout or footer:
        @include('storefront.partials.social-float')
    Links come from Settings (WhatsApp, Instagram, TikTok). An empty field hides its icon.
--}}
@php
    $socialSettings = $settings ?? \App\Models\Setting::current();

    $whatsappDigits = preg_replace('/\D/', '', (string) $socialSettings->whatsapp);
    $instagram      = trim((string) $socialSettings->instagram);
    $tiktok         = trim((string) ($socialSettings->tiktok ?? ''));

    // Settings may hold a full link or just a handle (with or without @).
    $isUrl = fn (string $v) => (bool) preg_match('#^https?://#i', $v);

    $socialLinks = array_values(array_filter([
        [
            'key'   => 'whatsapp',
            'label' => 'Chat on WhatsApp',
            'url'   => $whatsappDigits !== '' ? 'https://wa.me/' . $whatsappDigits : null,
        ],
        [
            'key'   => 'instagram',
            'label' => 'Follow us on Instagram',
            'url'   => $instagram === '' ? null : ($isUrl($instagram) ? $instagram : 'https://www.instagram.com/' . ltrim($instagram, '@/')),
        ],
        [
            'key'   => 'tiktok',
            'label' => 'Follow us on TikTok',
            'url'   => $tiktok === '' ? null : ($isUrl($tiktok) ? $tiktok : 'https://www.tiktok.com/@' . ltrim($tiktok, '@/')),
        ],
    ], fn ($link) => $link['url']));
@endphp

@if (count($socialLinks))
    <style>
    .social-float {
        position: fixed;
        top: 50%;
        right: 0;
        transform: translateY(-50%);
        z-index: 990;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    /* Theme colours for the buttons - change these to match the site */
    .social-float {
        --sf-bg:     #15161a;   /* dark header/footer colour */
        --sf-accent: #d9232d;   /* red edge */
    }

    .social-float__link {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 46px;
        height: 46px;
        background: var(--sf-bg);
        border: 1px solid rgba(255, 255, 255, .12);
        border-right: 0;
        border-left: 3px solid var(--sf-accent);
        border-radius: 12px 0 0 12px;
        box-shadow: -2px 3px 10px rgba(0, 0, 0, .35);
        transition: width .2s ease, background .2s ease, box-shadow .2s ease;
        text-decoration: none;
    }

    .social-float__link:hover,
    .social-float__link:focus-visible {
        width: 56px;
        background: #24262c;
        box-shadow: -3px 4px 14px rgba(0, 0, 0, .45);
    }

    /* Each icon keeps its own brand colour */
    .social-float__link--whatsapp  { color: #25D366 !important; }
    .social-float__link--instagram { color: #e1306c !important; }
    .social-float__link--tiktok    { color: #fff !important; }
    .social-float__link--tiktok svg { filter: drop-shadow(-1.5px -1px 0 #25f4ee) drop-shadow(1.5px 1px 0 #fe2c55); }

    .social-float__link svg { width: 24px; height: 24px; display: block; }

    @media (max-width: 575px) {
        .social-float { gap: 6px; }
        .social-float__link { width: 40px; height: 40px; }
        .social-float__link:hover,
        .social-float__link:focus-visible { width: 46px; }
        .social-float__link svg { width: 21px; height: 21px; }
    }

    @media print { .social-float { display: none; } }
    </style>

    <nav class="social-float" aria-label="Social media links">
        @foreach ($socialLinks as $link)
            <a class="social-float__link social-float__link--{{ $link['key'] }}"
               href="{{ $link['url'] }}"
               target="_blank"
               rel="noopener"
               title="{{ $link['label'] }}"
               aria-label="{{ $link['label'] }}">
                @if ($link['key'] === 'whatsapp')
                    <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="#25D366" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                @elseif ($link['key'] === 'instagram')
                    <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><defs><linearGradient id="sf-ig" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#feda75"/><stop offset=".35" stop-color="#fa7e1e"/><stop offset=".6" stop-color="#d62976"/><stop offset="1" stop-color="#962fbf"/></linearGradient></defs><rect x="3" y="3" width="18" height="18" rx="5" ry="5" fill="none" stroke="url(#sf-ig)" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="url(#sf-ig)" stroke-width="2"/><circle cx="17.3" cy="6.7" r="1.2" fill="#d62976"/></svg>
                @else
                    <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="#ffffff" d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                @endif
            </a>
        @endforeach
    </nav>
@endif