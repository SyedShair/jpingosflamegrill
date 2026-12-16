@extends('storefront.layouts.app')

@section('title', config('app.name', 'Restaurant') . ' — Menu & Online Ordering')
@push('styles')

<style>


/* =========================================================
   PRODUCT LIST - IMAGE FIX
========================================================= */

.product-list-wrapper .single-product-list {
    display: flex;
    align-items: flex-start;
    width: 100%;
}

.product-list-wrapper .single-product-list .thumb {
    flex: 0 0 125px;
    width: 125px;
    height: 125px;
    overflow: hidden;
    position: relative;
}

.product-list-wrapper .single-product-list .thumb .image {
    display: block;
    width: 125px;
    height: 125px;
    overflow: hidden;
    position: relative;
}

/* FIRST IMAGE */
.product-list-wrapper .single-product-list .thumb img.first-image {
    width: 125px !important;
    height: 125px !important;
    max-width: 125px !important;
    max-height: 125px !important;
    object-fit: cover !important;
    display: block !important;
    opacity: 1 !important;
    visibility: visible !important;
    position: relative;
    z-index: 1;
}

/* SECOND IMAGE - only use when it actually exists */
.product-list-wrapper .single-product-list .thumb img.second-image {
    width: 125px !important;
    height: 125px !important;
    max-width: 125px !important;
    max-height: 125px !important;
    object-fit: cover !important;
}

/*
|--------------------------------------------------------------------------
| IMPORTANT
|--------------------------------------------------------------------------
| If there is no second image, NEVER allow the theme hover CSS
| to hide the first image.
*/

.product-list-wrapper .single-product-list:hover
.thumb img.first-image {
    opacity: 1 !important;
    visibility: visible !important;
}

/* If there is no second image, keep first image visible */
.product-list-wrapper .single-product-list .thumb:not(:has(img.second-image))
img.first-image {
    opacity: 1 !important;
    visibility: visible !important;
}

/* Content */
.product-list-wrapper .single-product-list .content {
    flex: 1;
    min-width: 0;
    padding-left: 25px;
}

.product-list-wrapper .single-product-list .content .title {
    margin-top: 0;
    margin-bottom: 10px;
}

.product-list-wrapper .single-product-list .content .price {
    display: block;
}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 575px) {

    .product-list-wrapper .single-product-list .thumb {
        flex: 0 0 100px;
        width: 100px;
        height: 100px;
    }

    .product-list-wrapper .single-product-list .thumb .image {
        width: 100px;
        height: 100px;
    }

    .product-list-wrapper .single-product-list .thumb img.first-image,
    .product-list-wrapper .single-product-list .thumb img.second-image {
        width: 100px !important;
        height: 100px !important;
        max-width: 100px !important;
        max-height: 100px !important;
        object-fit: cover !important;
    }

    .product-list-wrapper .single-product-list .content {
        padding-left: 15px;
    }

}

/* =========================================================
   PRODUCT SECTION - NEVER HIDE SINGLE IMAGE ON HOVER
========================================================= */

.product .thumb .image {
    display: block;
    position: relative;
    overflow: hidden;
}

.product .thumb .image img.first-image {
    display: block !important;
    opacity: 1 !important;
    visibility: visible !important;
    width: 100% !important;
    height: auto !important;
}

/* There is only ONE image, so keep it visible on hover */
.product .thumb:hover .first-image {
    opacity: 1 !important;
    visibility: visible !important;
}

/* Prevent theme hover from hiding the only image */
.product .thumb .image:only-child img.first-image {
    opacity: 1 !important;
    visibility: visible !important;
}
/* =========================================================
   PRODUCT LIST SWIPER - FAMILY DEALS
========================================================= */

.product-list-carousel-4 {
    position: relative;
    width: 100%;
}

.product-list-carousel-4 .swiper-container {
    width: 100%;
    overflow: hidden;
}

.product-list-carousel-4 .swiper-wrapper {
    display: flex;
}

.product-list-carousel-4 .swiper-slide {
    width: 100%;
    flex-shrink: 0;
}

/* Navigation buttons */
.product-list-carousel-4 .swiper-button-next,
.product-list-carousel-4 .swiper-button-prev {
    z-index: 10;
}

.product-list-carousel-4 .swiper-button-next {
    right: 0;
}

.product-list-carousel-4 .swiper-button-prev {
    left: 0;
}
    </style>
@endpush
@section('content')

  <!-- Hero Slider — static promotional copy for now; swap images/text here
       whenever you want, or later make this admin-editable the same way
       Deals are. -->
 <div class="section">
  <div class="hero-slider">
    <div class="swiper-container">
      <div class="swiper-wrapper">

        @forelse ($sliders ?? [] as $slide)
          <div class="hero-slide-item swiper-slide">
            <div class="hero-slide-bg">
              <img src="{{ $slide->image_url }}" alt="{{ $slide->title }}" />
            </div>
            <!-- <div class="container">
              <div class="hero-slide-content">
               
               
              </div>
            </div> -->
          </div>
        @empty
          {{-- No slides configured yet — fall back to these two defaults
               so the homepage never shows an empty/broken slider. --}}
          <div class="hero-slide-item swiper-slide">
            <div class="hero-slide-bg">
              <img src="{{ asset('storefront/assets/images/slider/slide-1.jpg') }}" alt="Slider Image" />
            </div>
            <div class="container">
              <div class="hero-slide-content">
                <h2 class="title">Fresh, Made<br />to Order</h2>
                <p>Explore today's menu — new dishes added every week</p>
                <a href="#menu" class="btn btn-lg btn-primary btn-hover-dark">View Menu</a>
              </div>
            </div>
          </div>

          <div class="hero-slide-item swiper-slide">
            <div class="hero-slide-bg">
              <img src="{{ asset('storefront/assets/images/slider/slide-1-2.jpg') }}" alt="Slider Image" />
            </div>
            <div class="container">
              <div class="hero-slide-content">
                <h2 class="title">Today's<br />Specials</h2>
                <p>Limited-time offers, while they last</p>
                <a href="#deals" class="btn btn-lg btn-primary btn-hover-dark">See Deals</a>
              </div>
            </div>
          </div>
        @endforelse

      </div>
      <div class="swiper-pagination d-md-none"></div>
      <div class="home-slider-prev swiper-button-prev main-slider-nav d-md-flex d-none"><i class="pe-7s-angle-left"></i></div>
      <div class="home-slider-next swiper-button-next main-slider-nav d-md-flex d-none"><i class="pe-7s-angle-right"></i></div>
    </div>
  </div>
</div>

<!-- Banner Section Start -->
<div class="section section-margin">
    <div class="container">

        <!-- Banners Start -->
        <div class="row mb-n6">

            @forelse ($categoryBanners ?? [] as $category)
                <!-- Banner Start -->
                <div class="col-lg-4 col-md-6 col-12 mb-6">
                    <div class="banner" data-aos="fade-up" data-aos-delay="{{ 300 + ($loop->index * 200) }}">
                        <div class="banner-image">
                            <a href="{{ route('storefront.category', $category->slug) }}">
                                <img loading="lazy" decoding="async" src="{{ $category->media->image_url }}" alt="{{ $category->name }}">
                            </a>
                        </div>
                        <div class="info">
                            <div class="small-banner-content">
                                
                                @if ($category->media->hasPdfMenu())
                                    <a href="{{ $category->media->pdf_menu_url }}" target="_blank"
                                        class="btn btn-dark btn-sm">
                                        <i class="material-icons-outlined align-middle" style="font-size:14px;"></i>
                                        View PDF
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Banner End -->
            @empty
                {{-- No categories have a banner image configured yet — nothing
                     renders rather than showing broken/placeholder banners. --}}
            @endforelse

        </div>
        <!-- Banners End -->
    </div>
</div>
<!-- Banner Section End -->
 <!-- Banner Fullwidth Start -->
    <div class="section">
        <div class="container">
            <div class="row">
                <div class="col-12" data-aos="fade-up" data-aos-delay="300">
                    <div class="banner">
                        <div class="banner-image">
                            <a href="{{ route('storefront.menu.index') }}"><img loading="lazy" decoding="async" src="{{ Storage::url($setting->banner_one ?? asset('storefront/assets/images/banner/big-banner2.png')) }}" alt="Banner"></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Banner Fullwidth End -->

<!-- Category Slider Start : every main category, the centre one is highlighted -->
@php
    $jpCats = \App\Models\Category::topLevel()->active()->ordered()->with('media')->get();
@endphp
@if ($jpCats->isNotEmpty())
<div class="section jp-cats-section">
    <style>
        .jp-cats-section { --jp-red:#D22027; --jp-red-dark:#B01A20; --jp-cream:#F6EFE4; --jp-slate:#1C2224; --jp-slate-2:#283033; --jp-d:150px; padding: 20px 0 10px; overflow: hidden; }
        .jp-cat-head { text-align:center; margin-bottom: 6px; }
        .jp-cat-kicker { display:inline-block; font-size:12px; font-weight:700; letter-spacing:.28em; text-transform:uppercase; color:var(--jp-red); }
        .jp-cat-title { margin:6px 0 0; font-size:34px; font-weight:800; color:var(--jp-cream); text-transform:uppercase; letter-spacing:.03em; }
        .jp-cat-rule { display:block; width:64px; height:4px; margin:14px auto 0; border-radius:4px; background:var(--jp-red); animation: jpRule 2.8s ease-in-out infinite; }
        @keyframes jpRule { 0%,100% { width:44px; } 50% { width:96px; } }

        .jp-cat-stage { position:relative; height:340px; user-select:none; touch-action:pan-y; outline:none; }
        .jp-cat-stage::before { content:""; position:absolute; left:50%; top:46%; width:520px; height:520px; max-width:100%; transform:translate(-50%,-50%); border-radius:50%; background:radial-gradient(circle, rgba(210,32,39,.20) 0%, rgba(210,32,39,0) 66%); pointer-events:none; }
        .jp-cat-track { position:absolute; inset:0; }

        .jp-cat-item { position:absolute; left:50%; top:46%; width:var(--jp-d); height:var(--jp-d); margin:calc(var(--jp-d) / -2) 0 0 calc(var(--jp-d) / -2);
            display:block; text-decoration:none !important; color:var(--jp-cream) !important; cursor:pointer;
            transform: translateX(calc(var(--x, 0) * 1px)) scale(var(--s, 0.5)); opacity:var(--o, 0);
            transition: transform .75s cubic-bezier(.22,.9,.28,1), opacity .6s ease, filter .6s ease;
            filter: saturate(.65) brightness(.72); will-change: transform, opacity; }
        .jp-cat-item.is-active { filter:none; }
        .jp-cat-item.is-hidden { pointer-events:none; }
        .jp-cat-item.no-anim { transition:none !important; }

        .jp-cat-badge { position:relative; display:flex; align-items:center; justify-content:center; width:100%; height:100%; border-radius:50%; overflow:visible;
            background: linear-gradient(165deg, rgba(28,34,36,.30) 0%, rgba(28,34,36,.82) 100%), var(--jp-img, radial-gradient(circle at 30% 25%, #3b464a 0%, #1C2224 80%));
            background-size:cover; background-position:center;
            border:3px solid rgba(246,239,228,.28); box-shadow: 0 14px 30px rgba(0,0,0,.45), inset 0 0 0 2px rgba(0,0,0,.25);
            transition: border-color .5s ease, box-shadow .5s ease; }
        .jp-cat-item:not(.is-active):hover .jp-cat-badge { border-color:rgba(246,239,228,.6); }
        .jp-cat-item.is-active .jp-cat-badge { border-color:var(--jp-red); border-width:4px; animation: jpPulse 2.4s ease-in-out infinite; }
        @keyframes jpPulse { 0%,100% { box-shadow:0 0 0 0 rgba(210,32,39,.55), 0 18px 40px rgba(0,0,0,.55); } 50% { box-shadow:0 0 0 16px rgba(210,32,39,0), 0 18px 40px rgba(0,0,0,.55); } }

        .jp-cat-ring { position:absolute; inset:-12px; border-radius:50%; border:2px dashed rgba(210,32,39,.9); opacity:0; transform:scale(.88); transition: opacity .5s ease, transform .6s ease; pointer-events:none; }
        .jp-cat-item.is-active .jp-cat-ring { opacity:1; transform:scale(1); animation: jpSpin 16s linear infinite; }
        @keyframes jpSpin { to { transform: rotate(360deg); } }

        .jp-cat-name { position:relative; z-index:1; display:block; max-width:80%; text-align:center; font-size:14px; line-height:1.18; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:#fff; text-shadow:0 2px 8px rgba(0,0,0,.85); overflow-wrap:anywhere; }
        .jp-cat-item.is-active .jp-cat-name { letter-spacing:.07em; }

        .jp-cat-cta { position:absolute; left:50%; top:100%; margin-top:20px; transform:translate(-50%, 8px); white-space:nowrap; padding:6px 16px; border-radius:30px; background:var(--jp-red); color:#fff; font-size:11px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; opacity:0; transition: opacity .5s ease .15s, transform .5s ease .15s; box-shadow:0 8px 18px rgba(210,32,39,.35); }
        .jp-cat-item.is-active .jp-cat-cta { opacity:1; transform:translate(-50%, 0); }
        .jp-cat-cta i { margin-left:6px; }

        .jp-cat-nav { position:absolute; top:46%; z-index:30; width:46px; height:46px; margin-top:-23px; border:0; border-radius:50%; background:var(--jp-slate-2); color:var(--jp-cream); font-size:26px; line-height:1; display:flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:0 8px 18px rgba(0,0,0,.4); transition: background .25s ease, transform .25s ease; }
        .jp-cat-nav:hover, .jp-cat-nav:focus-visible { background:var(--jp-red); transform:scale(1.08); outline:none; }
        .jp-cat-nav.prev { left:6px; } .jp-cat-nav.next { right:6px; }

        .jp-cat-progress { position:relative; width:160px; height:3px; margin:0 auto; border-radius:3px; background:rgba(246,239,228,.15); overflow:hidden; }
        .jp-cat-progress > span { position:absolute; left:0; top:0; bottom:0; width:0; background:var(--jp-red); }
        .jp-cat-progress.run > span { animation: jpProg var(--jp-ms, 3200ms) linear forwards; }
        .jp-cat-progress.paused > span { animation-play-state: paused; }
        @keyframes jpProg { from { width:0; } to { width:100%; } }

        @media (max-width: 991px) { .jp-cat-title { font-size:28px; } .jp-cat-stage { height:320px; } }
        @media (max-width: 575px) {
            .jp-cats-section { --jp-d:132px; }
            .jp-cat-title { font-size:23px; } .jp-cat-kicker { font-size:11px; }
            .jp-cat-stage { height:300px; }
            .jp-cat-nav { display:none; }   /* phones: swipe, or tap the side badge */
        }
        @media (max-width: 575px) {
            .jp-cat-item { filter:none !important; will-change:auto; }
            .jp-cat-item:not(.is-active) { opacity:calc(var(--o, 0) * .75); }
            .jp-cat-item.is-active .jp-cat-badge,
            .jp-cat-item.is-active .jp-cat-ring,
            .jp-cat-rule { animation:none !important; }
            .jp-cat-badge { box-shadow:0 8px 16px rgba(0,0,0,.4); }
        }
        @media (prefers-reduced-motion: reduce) {
            .jp-cat-item.is-active .jp-cat-badge, .jp-cat-item.is-active .jp-cat-ring, .jp-cat-rule { animation:none; }
        }
    </style>

    <div class="container">
        <div class="jp-cat-head" data-aos="fade-up">
            <span class="jp-cat-kicker">Our Menu</span>
            <h2 class="jp-cat-title">Browse by Category</h2>
            <span class="jp-cat-rule"></span>
        </div>

        <div class="jp-cat-stage" id="jpCatStage" tabindex="0" role="region" aria-roledescription="carousel" aria-label="Menu categories">
            <div class="jp-cat-track">
                @foreach ($jpCats as $i => $cat)
                    @php
                        $jpImg   = $cat->media?->image_url;
                        $jpStyle = $jpImg ? '--jp-img:url(' . json_encode($jpImg) . ')' : '';
                    @endphp
                    <a class="jp-cat-item" href="{{ route('storefront.category', $cat->slug) }}" data-i="{{ $i }}" aria-label="{{ $cat->name }}">
                        <span class="jp-cat-badge" style="{{ $jpStyle }}">
                            <span class="jp-cat-ring"></span>
                            <span class="jp-cat-name">{{ $cat->name }}</span>
                        </span>
                        <span class="jp-cat-cta">Explore <i class="fa fa-long-arrow-right"></i></span>
                    </a>
                @endforeach
            </div>
            @if ($jpCats->count() > 1)
                <button type="button" class="jp-cat-nav prev" aria-label="Previous category"><i class="fa fa-angle-left"></i></button>
                <button type="button" class="jp-cat-nav next" aria-label="Next category"><i class="fa fa-angle-right"></i></button>
            @endif
        </div>
        <div class="jp-cat-progress" id="jpCatProgress"><span></span></div>
    </div>

    <script>
    (function () {
        var stage = document.getElementById('jpCatStage');
        if (!stage) return;
        var items = Array.prototype.slice.call(stage.querySelectorAll('.jp-cat-item'));
        var n = items.length, active = 0, visible = 3, step = 170, timer = null, hover = false, dragging = false;
        var AUTO = 3200, prevOff = [];
        var bar = document.getElementById('jpCatProgress');
        var prevBtn = stage.querySelector('.jp-cat-nav.prev'), nextBtn = stage.querySelector('.jp-cat-nav.next');
        bar.style.setProperty('--jp-ms', AUTO + 'ms');

        var SCALE = [1.28, 0.96, 0.78, 0.62];
        var OPAC  = [1, 0.92, 0.6, 0.32];

        function measure() {
            var w = stage.clientWidth;
            visible = w >= 992 ? 3 : (w >= 640 ? 2 : 1);
            visible = Math.max(1, Math.min(visible, Math.floor(n / 2)));
            /* keep the outer badges clear of the arrow buttons */
            step = Math.min(190, Math.max(110, (w - 200) / (2 * visible)));
            if (w < 576) step = Math.max(105, w * 0.40);
        }

        function offsetOf(i) {
            var o = (((i - active) % n) + n) % n;
            if (o > n / 2) o -= n;
            return o;
        }

        function place() {
            items.forEach(function (el, i) {
                var o = offsetOf(i), a = Math.abs(o), show = a <= visible;
                var idx = Math.min(a, 3);
                if (prevOff[i] !== undefined && Math.abs(o - prevOff[i]) > 1 && n > 2 * visible + 1) {
                    el.classList.add('no-anim');
                }
                el.style.setProperty('--x', (o * step).toFixed(1));
                el.style.setProperty('--s', show ? SCALE[idx] : 0.5);
                el.style.setProperty('--o', show ? OPAC[idx] : 0);
                el.style.zIndex = String(20 - a);
                el.classList.toggle('is-active', o === 0);
                el.classList.toggle('is-hidden', !show);
                el.setAttribute('aria-hidden', show ? 'false' : 'true');
                el.tabIndex = show ? 0 : -1;
                prevOff[i] = o;
            });
            void stage.offsetWidth;
            items.forEach(function (el) { el.classList.remove('no-anim'); });
            restartBar();
        }

        function restartBar() {
            bar.classList.remove('run');
            void bar.offsetWidth;
            if (n > 1 && !paused()) bar.classList.add('run');
        }
        function paused() { return hover || dragging || document.hidden; }
        function setPaused() { bar.classList.toggle('paused', paused()); }

        function go(to) { active = ((to % n) + n) % n; place(); schedule(); }
        function next() { go(active + 1); }
        function prev() { go(active - 1); }

        function schedule() {
            clearTimeout(timer);
            if (n < 2) return;
            timer = setTimeout(function tick() {
                if (paused()) { timer = setTimeout(tick, 400); return; }
                next();
            }, AUTO);
        }

        stage.addEventListener('mouseenter', function () { hover = true; setPaused(); });
        stage.addEventListener('mouseleave', function () { hover = false; setPaused(); restartBar(); schedule(); });
        document.addEventListener('visibilitychange', function () { setPaused(); if (!document.hidden) { restartBar(); schedule(); } });
        if (prevBtn) prevBtn.addEventListener('click', prev);
        if (nextBtn) nextBtn.addEventListener('click', next);
        stage.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') { e.preventDefault(); next(); }
            if (e.key === 'ArrowLeft')  { e.preventDefault(); prev(); }
        });

        /* click a side badge: bring it to the centre. click the centre one: open the category */
        items.forEach(function (el, i) {
            el.addEventListener('click', function (e) {
                if (stage.__moved) { e.preventDefault(); return; }
                if (!el.classList.contains('is-active')) { e.preventDefault(); go(i); }
            });
        });

        /* swipe / drag */
        var sx = 0, sy = 0, id = null;
        stage.addEventListener('pointerdown', function (e) {
            if (e.target.closest('.jp-cat-nav')) return;
            sx = e.clientX; sy = e.clientY; id = e.pointerId; dragging = true; stage.__moved = false; setPaused();
        });
        stage.addEventListener('pointermove', function (e) {
            if (!dragging || e.pointerId !== id) return;
            var dx = e.clientX - sx;
            if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(e.clientY - sy)) {
                stage.__moved = true; dragging = false; setPaused();
                if (dx < 0) next(); else prev();
            }
        });
        function endDrag() { dragging = false; setPaused(); setTimeout(function () { stage.__moved = false; }, 60); }
        stage.addEventListener('pointerup', endDrag);
        stage.addEventListener('pointercancel', endDrag);

        var rt;
        window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { measure(); place(); }, 120); });

        measure(); place(); schedule();
    })();
    </script>
</div>
@endif
<!-- Category Slider End -->

<!-- Product Section Start -->
<div class="section section-padding mt-0">
    <div class="container">
        <!-- Section Title & Tab Start -->
        <div class="row">
            <!-- Tab Start -->
            <div class="col-12">
                <ul class="product-tab-nav nav justify-content-center mb-10 title-border-bottom mt-n3">
                    <li class="nav-item" data-aos="fade-up" data-aos-delay="300"><a class="nav-link active mt-3" data-bs-toggle="tab" href="#tab-product-all">All Menu</a></li>
                    <li class="nav-item" data-aos="fade-up" data-aos-delay="400"><a class="nav-link mt-3" data-bs-toggle="tab" href="#tab-product-featured">Featured Dishes</a></li>
                    <!-- <li class="nav-item" data-aos="fade-up" data-aos-delay="500"><a class="nav-link mt-3" data-bs-toggle="tab" href="#tab-product-family"> Deals</a></li> -->
                </ul>
            </div>
            <!-- Tab End -->
        </div>
        <!-- Section Title & Tab End -->

        <!-- Products Tab Start -->
        <div class="row">
            <div class="col">
                <div class="tab-content position-relative">

                    <!-- All Menu Tab -->
                    <div class="tab-pane fade show active" id="tab-product-all">
                        <div class="product-carousel">
                            <div class="swiper-container">
                                <div class="swiper-wrapper mb-n10">

                                    @php $delay = 300; @endphp
                                    @foreach ($newArrivals->sortBy('created_at')->chunk(2) as $pair)
                                        <!-- Product Start -->
                                        <div class="swiper-slide product-wrapper">
                                            @foreach ($pair as $item)
                                                <!-- Single Product Start -->
                                                <div class="product product-border-left mb-10" data-aos="fade-up" data-aos-delay="{{ $delay }}">
                                                    <div class="thumb">
                                                        <a href="{{ route('storefront.dish', $item->slug) }}" class="image">
                                                            <img loading="lazy" decoding="async" class="first-image" src="{{ $item->image_url }}" alt="{{ $item->name }}" />
                                                        </a>
                                                        @if ($item->is_featured || $dealItemIds->contains($item->id))
                                                            <span class="badges">
                                                                @if ($dealItemIds->contains($item->id))
                                                                    <span class="sale">Deal</span>
                                                                @endif
                                                                @if ($item->is_featured)
                                                                    <span class="sale">Featured</span>
                                                                @endif
                                                            </span>
                                                        @endif
                                                        <div class="actions">
                                                            <a href="javascript:void(0)" class="action quickview" data-bs-toggle="modal" data-bs-target="#exampleModalCenter" data-slug="{{ $item->slug }}"><i class="pe-7s-search"></i></a>
                                                        </div>
                                                    </div>
                                                    <div class="content">
                                                        <h4 class="sub-title"><a href="{{ $item->category ? route('storefront.category', $item->category->slug) : '#' }}">{{ $item->category->name ?? 'Menu' }}</a></h4>
                                                        <h5 class="title"><a href="{{ route('storefront.dish', $item->slug) }}" class="text-uppercase">{{ $item->name }}</a></h5>
                                                        <span class="ratings">
                                                            <span class="rating-wrap">
                                                                <span class="star" style="width: 100%"></span>
                                                            </span>
                                                            <span class="rating-num">(5)</span>
                                                        </span>
                                                        <span class="price">
                                                            @if ($item->is_on_sale)
                                                                <span class="new">£{{ number_format($item->discount_price, 2) }}</span>
                                                                <span class="old">£{{ number_format($item->price, 2) }}</span>
                                                            @else
                                                                <span class="new">£{{ number_format($item->price, 2) }}</span>
                                                            @endif
                                                        </span>
                                                        @include('storefront.partials.add-to-cart-button', ['item' => $item])
                                                    </div>
                                                </div>
                                                <!-- Single Product End -->
                                                @php $delay += 100; @endphp
                                            @endforeach
                                        </div>
                                        <!-- Product End -->
                                    @endforeach

                                    @if ($newArrivals->isEmpty())
                                        <div class="swiper-slide product-wrapper">
                                            <p class="text-muted text-center w-100">No dishes available yet.</p>
                                        </div>
                                    @endif

                                </div>

                                <!-- Swiper Pagination Start -->
                                <div class="swiper-pagination d-md-none"></div>
                                <!-- Swiper Pagination End -->

                                <!-- Next Previous Button Start -->
                                <div class="swiper-product-button-next swiper-button-next swiper-button-white d-md-flex d-none"><i class="pe-7s-angle-right"></i></div>
                                <div class="swiper-product-button-prev swiper-button-prev swiper-button-white d-md-flex d-none"><i class="pe-7s-angle-left"></i></div>
                                <!-- Next Previous Button End -->
                            </div>
                        </div>
                    </div>

                    <!-- Featured Dishes Tab -->
                    <div class="tab-pane fade" id="tab-product-featured">
                        <div class="product-carousel">
                            <div class="swiper-container">
                                <div class="swiper-wrapper mb-n10">

                                    @php $delay = 300; @endphp
                                    @foreach ($featured->chunk(2) as $pair)
                                        <!-- Product Start -->
                                        <div class="swiper-slide product-wrapper">
                                            @foreach ($pair as $item)
                                                <!-- Single Product Start -->
                                                <div class="product product-border-left mb-10" data-aos="fade-up" data-aos-delay="{{ $delay }}">
                                                    <div class="thumb">
                                                        <a href="{{ route('storefront.dish', $item->slug) }}" class="image">
                                                            <img loading="lazy" decoding="async" class="first-image" src="{{ $item->image_url }}" alt="{{ $item->name }}" />
                                                        </a>
                                                        @if ($item->is_featured || $dealItemIds->contains($item->id))
                                                            <span class="badges">
                                                                @if ($dealItemIds->contains($item->id))
                                                                    <span class="sale">Deal</span>
                                                                @endif
                                                                @if ($item->is_featured)
                                                                    <span class="sale">Featured</span>
                                                                @endif
                                                            </span>
                                                        @endif
                                                        <div class="actions">
                                                            <a href="javascript:void(0)" class="action quickview" data-bs-toggle="modal" data-bs-target="#exampleModalCenter" data-slug="{{ $item->slug }}"><i class="pe-7s-search"></i></a>
                                                        </div>
                                                    </div>
                                                    <div class="content">
                                                        <h4 class="sub-title"><a href="{{ $item->category ? route('storefront.category', $item->category->slug) : '#' }}">{{ $item->category->name ?? 'Menu' }}</a></h4>
                                                        <h5 class="title"><a href="{{ route('storefront.dish', $item->slug) }}" class="text-uppercase">{{ $item->name }}</a></h5>
                                                        <span class="ratings">
                                                            <span class="rating-wrap">
                                                                <span class="star" style="width: 100%"></span>
                                                            </span>
                                                            <span class="rating-num">(5)</span>
                                                        </span>
                                                        <span class="price">
                                                            @if ($item->is_on_sale)
                                                                <span class="new">£{{ number_format($item->discount_price, 2) }}</span>
                                                                <span class="old">£{{ number_format($item->price, 2) }}</span>
                                                            @else
                                                                <span class="new">£{{ number_format($item->price, 2) }}</span>
                                                            @endif
                                                        </span>
                                                        @include('storefront.partials.add-to-cart-button', ['item' => $item])
                                                    </div>
                                                </div>
                                                <!-- Single Product End -->
                                                @php $delay += 100; @endphp
                                            @endforeach
                                        </div>
                                        <!-- Product End -->
                                    @endforeach

                                    @if ($featured->isEmpty())
                                        <div class="swiper-slide product-wrapper">
                                            <p class="text-muted text-center w-100">No featured dishes yet.</p>
                                        </div>
                                    @endif

                                </div>

                                <!-- Swiper Pagination Start -->
                                <div class="swiper-pagination d-md-none"></div>
                                <!-- Swiper Pagination End -->

                                <!-- Next Previous Button Start -->
                                <div class="swiper-product-button-next swiper-button-next swiper-button-white d-md-flex d-none"><i class="pe-7s-angle-right"></i></div>
                                <div class="swiper-product-button-prev swiper-button-prev swiper-button-white d-md-flex d-none"><i class="pe-7s-angle-left"></i></div>
                                <!-- Next Previous Button End -->
                            </div>
                        </div>
                    </div>

                  <!-- Family Deals Tab -->
                    <div class="tab-pane fade" id="tab-product-family">
                        <div class="product-carousel">
                            <div class="swiper-container">
                                <div class="swiper-wrapper mb-n10">

                                    @php $delay = 300; @endphp
                                    @foreach ($familyDealProducts->chunk(2) as $pair)
                                        <!-- Product Start -->
                                        <div class="swiper-slide product-wrapper">
                                            @foreach ($pair as $deal)
                                                @php
                                                    // A combo/bundle deal is one fixed-price unit, not a
                                                    // per-item discount — so the card represents the
                                                    // whole bundle (thumbnail, item list, combo price),
                                                    // using the bundle-level helpers on the Deal model.
                                                    $bundlePrice = (float) $deal->combo_price;
                                                    $originalPrice = $deal->bundleOriginalPrice();

                                                    // No "add whole bundle to cart" action exists yet, so
                                                    // this falls back to the first component dish for the
                                                    // Add to Cart button — it's a stand-in, not really
                                                    // "add the combo". Wire this to a proper bundle-cart
                                                    // route once one exists.
                                                    //
                                                    // Quick View is different: HomeController now has a
                                                    // dedicated quickviewBundle(Deal $deal) endpoint, so
                                                    // the quickview link below targets the deal itself via
                                                    // data-deal-id, with $firstComponent->slug kept only as
                                                    // a fallback for JS that doesn't check for it yet.
                                                    $firstComponent = $deal->bundleComponents
                                                        ->first(fn ($c) => $c->menuItem)
                                                        ?->menuItem;
                                                @endphp
                                                <!-- Single Product Start -->
                                                <div class="product product-border-left mb-10" data-aos="fade-up" data-aos-delay="{{ $delay }}">
                                                    <div class="thumb">
                                                        <a href="{{ route('storefront.deals.index', ['type' => $deal->type]) }}" class="image">
                                                            <img loading="lazy" decoding="async" class="first-image" src="{{ Storage::url($deal->image) }}" alt="{{ $deal->name }}" />
                                                        </a>
                                                        <span class="badges">
                                                            <span class="sale">Deal</span>
                                                        </span>
                                                        <div class="actions">
                                                            <a href="javascript:void(0)" class="action quickview" data-bs-toggle="modal" data-bs-target="#exampleModalCenter" data-slug="{{ $firstComponent?->slug }}" data-deal-id="{{ $deal->id }}"><i class="pe-7s-search"></i></a>
                                                        </div>
                                                    </div>
                                                    <div class="content">
                                                        <h4 class="sub-title">{{ \App\Models\Deal::typeLabel($deal->type) }}</h4>
                                                        <h5 class="title">
                                                            <a href="{{ route('storefront.deals.index', ['type' => $deal->type]) }}" class="text-uppercase">{{ $deal->name }}</a>
                                                        </h5>
                                                        <span class="ratings">
                                                            <span class="rating-wrap">
                                                                <span class="star" style="width: 100%"></span>
                                                            </span>
                                                            <span class="rating-num">(5)</span>
                                                        </span>
                                                        <p class="mb-2 small text-muted">{{ $deal->bundleItemNames() }}</p>
                                                        <span class="price">
                                                            @if ($originalPrice > $bundlePrice)
                                                                <span class="new">£{{ number_format($bundlePrice, 2) }}</span>
                                                                <span class="old">£{{ number_format($originalPrice, 2) }}</span>
                                                            @else
                                                                <span class="new">£{{ number_format($bundlePrice, 2) }}</span>
                                                            @endif
                                                        </span>
                                                        @if ($firstComponent)
                                                         @include('storefront.partials.add-bundle-to-cart-button', ['deal' => $deal])                                                        @endif
                                                    </div>
                                                </div>
                                                <!-- Single Product End -->
                                                @php $delay += 100; @endphp
                                            @endforeach
                                        </div>
                                        <!-- Product End -->
                                    @endforeach

                                    @if ($familyDealProducts->isEmpty())
                                        <div class="swiper-slide product-wrapper">
                                            <p class="text-muted text-center w-100">No family deals right now.</p>
                                        </div>
                                    @endif

                                </div>

                                <!-- Swiper Pagination Start -->
                                <div class="swiper-pagination d-md-none"></div>
                                <!-- Swiper Pagination End -->

                                <!-- Next Previous Button Start -->
                                <div class="swiper-product-button-next swiper-button-next swiper-button-white d-md-flex d-none"><i class="pe-7s-angle-right"></i></div>
                                <div class="swiper-product-button-prev swiper-button-prev swiper-button-white d-md-flex d-none"><i class="pe-7s-angle-left"></i></div>
                                <!-- Next Previous Button End -->
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
        <!-- Products Tab End -->
    </div>
</div>
<!-- Product Section End -->

 <!-- Banner Fullwidth Start -->
    <div class="section">
        <div class="container">
            <div class="row">
                <div class="col-12" data-aos="fade-up" data-aos-delay="300">
                    <div class="banner">
                        <div class="banner-image">
                            <a href="{{ route('storefront.menu.index') }}"><img loading="lazy" decoding="async" src="{{ Storage::url($setting->banner_two) ?? asset('storefront/assets/images/banner/big-banner2.png') }}" alt="Banner"></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Banner Fullwidth End -->

  <!-- Product Deal Section Start -->
<div class="section section-padding mt-0 overflow-hidden">
    <div class="container">

        @if ($dailyDealCards->isNotEmpty())
            <!-- Section Title & Tab Start -->
            <div class="row">
                <div class="col-12">
                    <div class="section-title-produt-tab-wrapper">
                        <div class="section-title m-0" data-aos="fade-right" data-aos-delay="300">
                            <h1 class="title">Daily Deals</h1>
                        </div>
                        <ul class="product-tab-nav nav mt-n3" data-aos="fade-left" data-aos-delay="300">
                            @foreach ($dailyDealCards as $type => $cards)
                                <li class="nav-item">
                                    <a class="nav-link mt-3 @if ($loop->first) active @endif"
                                        data-bs-toggle="tab" href="#product-deal-{{ $type }}">
                                        {{ \App\Models\Deal::typeLabel($type) }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            <!-- Section Title & Tab End -->

            <!-- Products Tab Start -->
            <div class="row">
                <div class="col">
                    <div class="tab-content position-relative">
                        @foreach ($dailyDealCards as $type => $cards)
                            <div class="tab-pane fade @if ($loop->first) show active @endif" id="product-deal-{{ $type }}">
                                <div class="product-deal-carousel">
                                    <div class="swiper-container">
                                        <div class="swiper-wrapper">

                                            @foreach ($cards as $card)
                                                @php
                                                    $deal = $card['deal'];
                                                    $item = $card['item'];
                                                    $discountedPrice = $deal->discountedPriceFor((float) $item->price);
                                                    $countdown = $deal->countdownTarget();
                                                @endphp

                                                <!-- Product Start -->
                                                <div class="swiper-slide product-wrapper">
                                                    <!-- Single Product Deal Start -->
                                                    <div class="product single-deal-product product-border-left">
                                                        <div class="thumb">
                                                            <a href="{{ route('storefront.dish', $item->slug) }}" class="image">
                                                                <img loading="lazy" decoding="async" src="{{ $item->image_url }}" alt="{{ $item->name }}" />
                                                            </a>
                                                            @if ($deal->discountBadgeLabel())
                                                                <span class="badges">
                                                                    <span class="sale">{{ $deal->discountBadgeLabel() }}</span>
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="content">
                                                            <p class="inner-desc">Hurry Up! Offer Ends In:</p>
                                                            <div class="countdown-area">
                                                                @if ($countdown)
                                                                    <div class="countdown-wrapper d-flex" data-countdown="{{ $countdown->format('Y/m/d H:i:s') }}"></div>
                                                                @else
                                                                    <p class="mb-0 small text-muted">{{ $deal->scheduleSummary() }}</p>
                                                                @endif
                                                            </div>
                                                            <h4 class="sub-title"><a href="{{ $item->category ? route('storefront.category', $item->category->slug) : '#' }}">{{ $item->category->name ?? 'Menu' }}</a></h4>
                                                            <h5 class="title"><a href="{{ route('storefront.dish', $item->slug) }}">{{ $item->name }}</a></h5>
                                                            <span class="price">
                                                                <span class="new">£{{ number_format($discountedPrice, 2) }}</span>
                                                                <span class="old">£{{ number_format($item->price, 2) }}</span>
                                                            </span>
                                                            @include('storefront.partials.add-to-cart-button', ['item' => $item, 'deal' => $deal])
                                                        </div>
                                                    </div>
                                                    <!-- Single Product Deal End -->
                                                </div>
                                                <!-- Product End -->
                                            @endforeach

                                        </div>

                                        <!-- Swiper Pagination Start -->
                                        <div class="swiper-pagination d-md-none"></div>
                                        <!-- Swiper Pagination End -->

                                        <!-- Next Previous Button Start -->
                                        <div class="swiper-product-deal-next swiper-button-next swiper-button-white d-md-flex d-none"><i class="pe-7s-angle-right"></i></div>
                                        <div class="swiper-product-deal-prev swiper-button-prev swiper-button-white d-md-flex d-none"><i class="pe-7s-angle-left"></i></div>
                                        <!-- Next Previous Button End -->
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <!-- Products Tab End -->
        @endif

    </div>
</div>
<!-- Product List Start -->
<div class="section section-padding jp-product-list-section">
    <div class="container">
        <div class="row mb-n8">

            {{-- =========================================================
                 FEATURED DISHES
            ========================================================== --}}
            <div class="col-md-6 col-lg-4 col-12 mb-8" data-aos="fade-up" data-aos-delay="300">
                <div class="product-list-title">
                    <h2 class="title pb-3 mb-0">Featured Dishes</h2>
                    <span></span>
                </div>

                <div class="product-list-carousel">
                    <div class="swiper-container">
                        <div class="swiper-wrapper">

                            @forelse($featured->chunk(3) as $products)
                                <div class="swiper-slide product-list-wrapper">
                                    @foreach($products as $item)
                                        <div class="single-product-list jp-single-product product-hover mb-6">
                                            <div class="thumb">
                                                <a href="{{ route('storefront.dish', $item->slug) }}" class="image">
                                                    <img loading="lazy" decoding="async" class="first-image" src="{{ $item->image_url }}" alt="{{ $item->name }}">
                                                </a>
                                            </div>
                                            <div class="content">
                                                <h5 class="title">
                                                    <a href="{{ route('storefront.dish', $item->slug) }}" style="text-transform: capitalize;">{{ $item->name }}</a>
                                                </h5>
                                                <span class="price">
                                                    @if(!is_null($item->discount_price))
                                                        <span class="new">£{{ number_format((float)$item->discount_price, 2) }}</span>
                                                        @if(!is_null($item->price))
                                                            <span class="old">£{{ number_format((float)$item->price, 2) }}</span>
                                                        @endif
                                                    @else
                                                        <span class="new">£{{ number_format((float)$item->price, 2) }}</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <div class="swiper-slide product-list-wrapper">
                                    <p class="text-muted">No featured dishes available.</p>
                                </div>
                            @endforelse

                        </div>

                        <div class="swiper-product-list-next swiper-button-next"><i class="pe-7s-angle-right"></i></div>
                        <div class="swiper-product-list-prev swiper-button-prev"><i class="pe-7s-angle-left"></i></div>
                    </div>
                </div>
            </div>

            {{-- =========================================================
                 NEW DISHES
            ========================================================== --}}
            <div class="col-md-6 col-lg-4 col-12 mb-8" data-aos="fade-up" data-aos-delay="400">
                <div class="product-list-title">
                    <h2 class="title pb-3 mb-0">New Dishes</h2>
                    <span></span>
                </div>

                <div class="product-list-carousel-2">
                    <div class="swiper-container">
                        <div class="swiper-wrapper">

                            @forelse($newArrivals->chunk(3) as $products)
                                <div class="swiper-slide product-list-wrapper">
                                    @foreach($products as $item)
                                        <div class="single-product-list jp-single-product product-hover mb-6">
                                            <div class="thumb">
                                                <a href="{{ route('storefront.dish', $item->slug) }}" class="image">
                                                    <img loading="lazy" decoding="async" class="first-image" src="{{ $item->image_url }}" alt="{{ $item->name }}">
                                                </a>
                                            </div>
                                            <div class="content">
                                                <h5 class="title">
                                                    <a href="{{ route('storefront.dish', $item->slug) }}" style="text-transform: capitalize;">{{ $item->name }}</a>
                                                </h5>
                                                <span class="price">
                                                    @if(!is_null($item->discount_price))
                                                        <span class="new">£{{ number_format((float)$item->discount_price, 2) }}</span>
                                                        <span class="old">£{{ number_format((float)$item->price, 2) }}</span>
                                                    @else
                                                        <span class="new">£{{ number_format((float)$item->price, 2) }}</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <div class="swiper-slide product-list-wrapper">
                                    <p class="text-muted">No new dishes available.</p>
                                </div>
                            @endforelse

                        </div>

                        <div class="swiper-product-list-next swiper-button-next"><i class="pe-7s-angle-right"></i></div>
                        <div class="swiper-product-list-prev swiper-button-prev"><i class="pe-7s-angle-left"></i></div>
                    </div>
                </div>
            </div>

            {{-- =========================================================
                 ON SALE
            ========================================================== --}}
            <div class="col-md-6 col-lg-4 col-12 mb-8" data-aos="fade-up" data-aos-delay="500">
                <div class="product-list-title">
                    <h2 class="title pb-3 mb-0">Best Sale</h2>
                    <span></span>
                </div>

                <div class="product-list-carousel-3">
                    <div class="swiper-container">
                        <div class="swiper-wrapper">

                            @forelse($onSale->chunk(3) as $products)
                                <div class="swiper-slide product-list-wrapper">
                                    @foreach($products as $item)
                                        <div class="single-product-list jp-single-product product-hover mb-6">
                                            <div class="thumb">
                                                <a href="{{ route('storefront.dish', $item->slug) }}" class="image">
                                                    <img loading="lazy" decoding="async" class="first-image" src="{{ $item->image_url }}" alt="{{ $item->name }}">
                                                </a>

                                                {{-- SALE BADGE --}}
                                                <span class="badges">
                                                    <span class="sale">Sale</span>
                                                </span>
                                            </div>
                                            <div class="content">
                                                <h5 class="title">
                                                    <a href="{{ route('storefront.dish', $item->slug) }}" style="text-transform: capitalize;">{{ $item->name }}</a>
                                                </h5>
                                                <span class="price">
                                                    <span class="new">£{{ number_format((float)$item->discount_price, 2) }}</span>
                                                    @if(!is_null($item->price))
                                                        <span class="old">£{{ number_format((float)$item->price, 2) }}</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <div class="swiper-slide product-list-wrapper">
                                    <p class="text-muted">No sale dishes available.</p>
                                </div>
                            @endforelse

                        </div>

                        <div class="swiper-product-list-next swiper-button-next"><i class="pe-7s-angle-right"></i></div>
                        <div class="swiper-product-list-prev swiper-button-prev"><i class="pe-7s-angle-left"></i></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<!-- Product List End -->
@endsection

@push('scripts')

@endpush