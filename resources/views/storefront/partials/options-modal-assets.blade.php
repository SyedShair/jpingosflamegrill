{{-- Styles + script for the "choose your options" pop-up. Included once per page by add-to-cart-button. --}}
<style>
    /* ---------- trigger button (menu cards) ---------- */
    button.jp-view-btn {
        display: flex; align-items: center; justify-content: center; gap: 10px;
        width: 100%; padding: 15px 22px; border: 0; border-radius: 6px;
        background: #D22027; color: #fff; cursor: pointer;
        font-weight: 700; font-size: 17px; letter-spacing: .02em; line-height: 1.2;
        text-transform: uppercase; font-family: inherit;
        box-shadow: 0 6px 16px rgba(210, 32, 39, .28);
        transition: background .2s ease, transform .15s ease, box-shadow .2s ease;
    }
    button.jp-view-btn:hover, button.jp-view-btn:focus-visible {
        background: #B01A20; transform: translateY(-2px); box-shadow: 0 10px 22px rgba(210, 32, 39, .38);
    }
    button.jp-view-btn:active { transform: translateY(0); }
    button.jp-view-btn:focus-visible { outline: 2px solid #F6EFE4; outline-offset: 2px; }
    button.jp-view-btn[disabled] { opacity: .75; cursor: progress; transform: none; }
    button.jp-view-btn i { margin: 0; font-size: 1.05em; }

    /* ---------- pop-up ---------- */
    body.jpo-lock { overflow: hidden; }
    .jpo, .jpo *, .jpo *::before, .jpo *::after, .jpo-toast, .jpo-toast * { box-sizing: border-box; }
    .jpo { position: fixed; inset: 0; z-index: 99990; display: none; align-items: center; justify-content: center; padding: 16px;
           font-family: inherit; }
    .jpo.is-open { display: flex; }
    .jpo-backdrop { position: absolute; inset: 0; background: rgba(8, 10, 12, .72); backdrop-filter: blur(3px); opacity: 0; transition: opacity .25s ease; }
    .jpo.is-open .jpo-backdrop { opacity: 1; }
    .jpo-dialog {
        position: relative; display: flex; flex-direction: column;
        width: 100%; max-width: 580px; max-height: min(88vh, 860px); max-height: min(88dvh, 860px);
        background: #23282b; color: #f1ece3; border: 1px solid #394045; border-radius: 16px;
        box-shadow: 0 30px 80px rgba(0, 0, 0, .55); overflow: hidden;
        transform: translateY(18px) scale(.98); opacity: 0; transition: transform .28s cubic-bezier(.2, .8, .2, 1), opacity .25s ease;
    }
    .jpo.is-open .jpo-dialog { transform: none; opacity: 1; }
    .jpo-dialog:focus { outline: none; }

    .jpo-head { display: flex; align-items: center; gap: 14px; padding: 16px 52px 14px 18px; border-bottom: 1px solid #333a3f; background: #1d2124; }
    .jpo-thumb { flex: 0 0 64px; width: 64px; height: 64px; border-radius: 10px; object-fit: cover; background: #2c3236; }
    .jpo-title { margin: 0; font-size: 19px; line-height: 1.25; font-weight: 700; color: #fff; }
    .jpo-sub { margin: 3px 0 0; font-size: 14px; color: #f6a229; font-weight: 600; }
    .jpo-sub del { color: #8d969c; font-weight: 400; margin-left: 6px; }
    .jpo-close {
        position: absolute; top: 12px; right: 12px; width: 36px; height: 36px; border: 0; border-radius: 50%;
        background: #2f363a; color: #f1ece3; font-size: 20px; line-height: 1; cursor: pointer; transition: background .15s;
    }
    .jpo-close:hover, .jpo-close:focus-visible { background: #D22027; outline: none; }

    .jpo-body {
        flex: 1 1 auto; overflow-y: auto; -webkit-overflow-scrolling: touch; overscroll-behavior: contain; padding: 14px 18px 6px;
        scroll-behavior: smooth;
        /* soft fade at the top and bottom edge shows there is more to scroll */
        background:
            linear-gradient(#23282b 30%, rgba(35, 40, 43, 0)) center top / 100% 22px no-repeat local,
            linear-gradient(rgba(35, 40, 43, 0), #23282b 70%) center bottom / 100% 22px no-repeat local,
            linear-gradient(rgba(0, 0, 0, .35), rgba(0, 0, 0, 0)) center top / 100% 10px no-repeat scroll,
            linear-gradient(rgba(0, 0, 0, 0), rgba(0, 0, 0, .35)) center bottom / 100% 10px no-repeat scroll;
    }
    .jpo-body::-webkit-scrollbar { display: none; }
    .jpo-scroll { position: relative; flex: 1 1 auto; min-height: 0; display: flex; }
    .jpo-scroll .jpo-body { flex: 1 1 auto; min-width: 0; scrollbar-width: none; }
    /* custom scroll bar: always visible while there is more to scroll, also on phones */
    .jpo-bar { position: absolute; top: 8px; bottom: 8px; right: 4px; width: 8px; border-radius: 8px; background: rgba(255, 255, 255, .07); opacity: 0; pointer-events: none; transition: opacity .2s, width .15s; }
    .jpo-bar.on { opacity: 1; pointer-events: auto; }
    .jpo-bar:hover, .jpo-bar.drag { width: 12px; background: rgba(255, 255, 255, .12); }
    .jpo-bar-thumb { position: absolute; left: 0; right: 0; top: 0; min-height: 36px; border-radius: 8px; background: linear-gradient(#e0343b, #B01A20); box-shadow: 0 0 0 1px rgba(0, 0, 0, .25); cursor: grab; touch-action: none; }
    .jpo-bar.drag .jpo-bar-thumb { cursor: grabbing; background: #ff4a52; }
    .jpo-group { border: 1px solid #333a3f; border-radius: 12px; padding: 12px 14px 14px; margin: 0 0 12px; min-width: 0; background: #272d30; transition: border-color .2s, box-shadow .2s; }
    .jpo-group.jpo-err { border-color: #D22027; box-shadow: 0 0 0 3px rgba(210, 32, 39, .25); }
    .jpo-legend { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; width: 100%; padding: 0; margin: 0 0 10px; font-size: 15px; font-weight: 700; color: #fff; float: none; }
    .jpo-hint { font-size: 12.5px; font-weight: 400; color: #9aa3a9; }
    .jpo-tag { margin-left: auto; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; padding: 3px 8px; border-radius: 99px; background: #343b40; color: #b9c1c6; }
    .jpo-tag.req { background: rgba(210, 32, 39, .18); color: #ff8d92; }
    .jpo-msg { display: none; margin: 8px 0 0; font-size: 13px; color: #ff8d92; }
    .jpo-group.jpo-err .jpo-msg { display: block; }

    .jpo-opts { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 8px; }
    .jpo-opt { position: relative; display: flex; align-items: center; gap: 10px; min-height: 46px; padding: 9px 12px; margin: 0; cursor: pointer;
               border: 1px solid #3a4348; border-radius: 10px; background: #1f2427; color: #e8e2d8; font-size: 14.5px; line-height: 1.25;
               transition: border-color .15s, background .15s, transform .1s; user-select: none; -webkit-tap-highlight-color: transparent; }
    .jpo-opt:hover { border-color: #5a666d; }
    .jpo-opt:active { transform: scale(.985); }
    .jpo-opt input { position: absolute; opacity: 0; pointer-events: none; }
    .jpo-mark { flex: 0 0 20px; width: 20px; height: 20px; border: 2px solid #6b767d; border-radius: 50%; display: grid; place-items: center; transition: all .15s; }
    .jpo-opt.multi .jpo-mark { border-radius: 5px; }
    .jpo-mark::after { content: ""; width: 9px; height: 9px; border-radius: 50%; background: #fff; transform: scale(0); transition: transform .15s; }
    .jpo-opt.multi .jpo-mark::after { width: 10px; height: 6px; border-radius: 0; background: none; border: solid #fff; border-width: 0 0 2px 2px; transform: rotate(-45deg) scale(0); margin-top: -2px; }
    .jpo-opt.on { border-color: #D22027; background: rgba(210, 32, 39, .14); }
    .jpo-opt.on .jpo-mark { background: #D22027; border-color: #D22027; }
    .jpo-opt.on .jpo-mark::after { transform: scale(1); }
    .jpo-opt.multi.on .jpo-mark::after { transform: rotate(-45deg) scale(1); }
    .jpo-opt:focus-within { box-shadow: 0 0 0 2px #F6EFE4; }
    .jpo-opt-name { flex: 1 1 auto; min-width: 0; overflow-wrap: break-word; }
    .jpo-opt-price { flex: 0 0 auto; font-size: 13px; font-weight: 700; color: #f6a229; white-space: nowrap; }
    .jpo-opt.shake { animation: jpo-shake .3s; }
    @keyframes jpo-shake { 25% { transform: translateX(-4px); } 75% { transform: translateX(4px); } }

    .jpo-foot { flex: 0 0 auto; display: flex; align-items: center; gap: 12px; padding: 12px 18px 8px; border-top: 1px solid #333a3f; background: #1d2124; }
    .jpo-qty { flex: 0 0 auto; display: flex; align-items: center; border: 1px solid #3a4348; border-radius: 10px; background: #14171a; overflow: hidden; }
    .jpo-qty button { width: 40px; height: 46px; border: 0; background: transparent; color: #fff; font-size: 20px; cursor: pointer; touch-action: manipulation; }
    .jpo-qty button:hover, .jpo-qty button:focus-visible { background: #2c3236; outline: none; }
    .jpo-qty input { width: 52px; height: 46px; border: 0; background: transparent; color: #fff; text-align: center; font-size: 16px; font-weight: 700; padding: 0; -moz-appearance: textfield; }
    .jpo-qty input:focus { outline: none; background: #1d2124; }
    .jpo-qty input::-webkit-outer-spin-button, .jpo-qty input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .jpo-add { flex: 1 1 auto; min-width: 0; display: flex; align-items: center; justify-content: center; gap: 10px; height: 46px; padding: 0 16px; border: 0; border-radius: 10px;
               background: #D22027; color: #fff; font-size: 15.5px; font-weight: 700; letter-spacing: .02em; text-transform: uppercase; cursor: pointer; transition: background .2s, transform .1s; font-family: inherit; }
    .jpo-add:hover, .jpo-add:focus-visible { background: #B01A20; outline: none; }
    .jpo-add:active { transform: scale(.985); }
    .jpo-add[disabled] { opacity: .7; cursor: progress; }
    .jpo-add .jpo-total { padding-left: 10px; border-left: 1px solid rgba(255, 255, 255, .4); }
    .jpo-full { display: block; padding: 0 18px calc(12px + env(safe-area-inset-bottom, 0px)); background: #1d2124; margin-top: -2px; text-align: center; font-size: 13px; }
    .jpo-full a { color: #9aa3a9; text-decoration: underline; }
    .jpo-full a:hover { color: #fff; }
    .jpo-error { margin: 0 18px 10px; padding: 9px 12px; border-radius: 8px; background: rgba(210, 32, 39, .15); color: #ff9da1; font-size: 13.5px; display: none; }
    .jpo-error.show { display: block; }

    /* ---------- built-in cart panel (used only if the page has no cart-offcanvas of its own) ---------- */
    .jpo-drawer { position: fixed; inset: 0; z-index: 99992; visibility: hidden; }
    .jpo-drawer.open { visibility: visible; }
    .jpo-drawer, .jpo-drawer * { box-sizing: border-box; }
    .jpo-drawer-bg { position: absolute; inset: 0; background: rgba(8, 10, 12, .6); opacity: 0; transition: opacity .25s; }
    .jpo-drawer.open .jpo-drawer-bg { opacity: 1; }
    .jpo-drawer-panel { position: absolute; top: 0; right: 0; bottom: 0; width: min(420px, 100vw); background: #23282b; color: #f1ece3; padding: 22px 20px; overflow-y: auto;
                        transform: translateX(100%); transition: transform .3s cubic-bezier(.2, .8, .2, 1); box-shadow: -20px 0 60px rgba(0, 0, 0, .5); scrollbar-width: thin; scrollbar-color: #D22027 #1d2124; }
    .jpo-drawer.open .jpo-drawer-panel { transform: none; }
    .jpo-drawer-body a { color: inherit; }
    .jpo-drawer-body img { width: 64px; height: 64px; object-fit: cover; border-radius: 8px; }
    .jpo-drawer-body .single-cart-product { display: flex; gap: 12px; }
    .jpo-drawer-body .cart-product-wrapper { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 16px; }
    .jpo-drawer-body .btn { display: block; padding: 12px; text-align: center; background: #D22027; color: #fff; text-decoration: none; margin-top: 10px; border-radius: 6px; }

    .jpo-ready .jpc-edit { display: grid; }

    /* ---------- confirmation toast ---------- */
    .jpo-toast { position: fixed; z-index: 99995; left: 50%; bottom: 24px; transform: translate(-50%, 30px); opacity: 0; pointer-events: none;
                 display: flex; align-items: center; gap: 14px; max-width: calc(100vw - 24px); padding: 12px 16px; border-radius: 12px;
                 background: #23282b; border: 1px solid #394045; color: #f1ece3; font-size: 14.5px; box-shadow: 0 14px 40px rgba(0, 0, 0, .5);
                 transition: transform .3s cubic-bezier(.2, .8, .2, 1), opacity .25s; }
    .jpo-toast.show { transform: translate(-50%, 0); opacity: 1; pointer-events: auto; }
    .jpo-toast i { color: #4cc27a; }
    .jpo-toast a { color: #f6a229; font-weight: 700; text-decoration: none; white-space: nowrap; }
    .jpo-toast.bad i { color: #ff6b70; }

    /* ---------- phones: bottom sheet ---------- */
    @media (max-width: 575.98px) {
        .jpo { padding: 0; align-items: flex-end; }
        .jpo-dialog { max-width: none; max-height: 92vh; max-height: 92dvh; border-radius: 18px 18px 0 0; border-bottom: 0; transform: translateY(100%); opacity: 1; }
        .jpo.is-open .jpo-dialog { transform: none; }
        .jpo-opts { grid-template-columns: 1fr; }
        .jpo-opt { min-height: 50px; }
        .jpo-head { padding: 14px 52px 12px 14px; }
        .jpo-thumb { flex-basis: 52px; width: 52px; height: 52px; }
        .jpo-body { padding: 12px 14px 4px; }
        .jpo-foot { padding-left: 14px; padding-right: 14px; gap: 10px; }
        .jpo-full { padding-left: 14px; padding-right: 14px; }
        .jpo-add .jpo-lbl { display: none; }
        .jpo-add .jpo-total { border: 0; padding: 0; font-size: 17px; }
        .jpo-add::before { content: attr(data-label); }
        .jpo-toast { bottom: 14px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .jpo-dialog, .jpo-backdrop, .jpo-toast, .jpo-opt, .jpo-mark, .jpo-mark::after { transition: none !important; animation: none !important; }
    }
</style>

<script>
(function () {
    'use strict';
    var MAX_QTY = 999;
    var cache = {};
    var root, dlg, els = {}, state = null, lastBtn = null, toastTimer = null;

    function csrf() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ''; }
    function money(n) { return '£' + (Math.round(n * 100) / 100).toFixed(2); }
    function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

    /* ---------- build the shell once ---------- */
    function build() {
        if (root) return;
        root = el('div', 'jpo'); root.setAttribute('aria-hidden', 'true');
        root.innerHTML =
            '<div class="jpo-backdrop" data-close></div>' +
            '<div class="jpo-dialog" role="dialog" aria-modal="true" aria-labelledby="jpo-title" tabindex="-1">' +
              '<button type="button" class="jpo-close" data-close aria-label="Close">&times;</button>' +
              '<div class="jpo-head"><img class="jpo-thumb" alt="" hidden><div><h3 class="jpo-title" id="jpo-title"></h3><p class="jpo-sub"></p></div></div>' +
              '<div class="jpo-scroll"><div class="jpo-body"></div><div class="jpo-bar" aria-hidden="true"><div class="jpo-bar-thumb"></div></div></div>' +
              '<div class="jpo-error" role="alert"></div>' +
              '<div class="jpo-foot">' +
                '<div class="jpo-qty"><button type="button" data-dec aria-label="Decrease quantity">&minus;</button>' +
                  '<input type="text" inputmode="numeric" value="1" aria-label="Quantity"><button type="button" data-inc aria-label="Increase quantity">+</button></div>' +
                '<button type="button" class="jpo-add" data-label="Add to cart"><span class="jpo-lbl">Add to cart</span><span class="jpo-total"></span></button>' +
              '</div>' +
              '<div class="jpo-full"><a href="#" class="jpo-link">View full details</a></div>' +
            '</div>';
        document.body.appendChild(root);
        dlg = root.querySelector('.jpo-dialog');
        els = {
            thumb: root.querySelector('.jpo-thumb'), title: root.querySelector('.jpo-title'), sub: root.querySelector('.jpo-sub'),
            body: root.querySelector('.jpo-body'), err: root.querySelector('.jpo-error'), qty: root.querySelector('.jpo-qty input'),
            bar: root.querySelector('.jpo-bar'), barThumb: root.querySelector('.jpo-bar-thumb'),
            add: root.querySelector('.jpo-add'), lbl: root.querySelector('.jpo-lbl'), total: root.querySelector('.jpo-total'), link: root.querySelector('.jpo-link')
        };
        root.addEventListener('click', function (e) {
            if (e.target.closest('[data-close]')) close();
            else if (e.target.closest('[data-dec]')) setQty(state.qty - 1);
            else if (e.target.closest('[data-inc]')) setQty(state.qty + 1);
        });
        els.qty.addEventListener('input', function () {
            var v = parseInt(els.qty.value.replace(/\D/g, ''), 10);
            if (!isNaN(v)) { state.qty = Math.min(MAX_QTY, Math.max(1, v)); }
            refreshTotal();
        });
        els.qty.addEventListener('blur', function () { els.qty.value = state.qty; });
        els.add.addEventListener('click', submit);
        els.body.addEventListener('scroll', syncBar, { passive: true });
        window.addEventListener('resize', syncBar);
        if (window.ResizeObserver) new ResizeObserver(syncBar).observe(els.body);
        els.barThumb.addEventListener('pointerdown', function (e) {
            e.preventDefault();
            var startY = e.clientY, startTop = els.body.scrollTop, b = els.body;
            var ratio = (b.scrollHeight - b.clientHeight) / Math.max(1, els.bar.clientHeight - els.barThumb.offsetHeight);
            els.bar.classList.add('drag'); els.barThumb.setPointerCapture(e.pointerId);
            function mv(ev) { b.style.scrollBehavior = 'auto'; b.scrollTop = startTop + (ev.clientY - startY) * ratio; }
            function up() { els.bar.classList.remove('drag'); b.style.scrollBehavior = ''; els.barThumb.removeEventListener('pointermove', mv); els.barThumb.removeEventListener('pointerup', up); els.barThumb.removeEventListener('pointercancel', up); }
            els.barThumb.addEventListener('pointermove', mv); els.barThumb.addEventListener('pointerup', up); els.barThumb.addEventListener('pointercancel', up);
        });
        els.bar.addEventListener('pointerdown', function (e) {
            if (e.target !== els.bar) return;
            var r = els.bar.getBoundingClientRect(); els.body.scrollTop = ((e.clientY - r.top) / r.height) * (els.body.scrollHeight - els.body.clientHeight);
        });
        document.addEventListener('keydown', onKey);
    }

    function syncBar() {
        if (!els.body || !els.bar) return;
        var b = els.body, h = b.clientHeight, sh = b.scrollHeight;
        if (sh <= h + 1) { els.bar.classList.remove('on'); return; }
        var trackH = els.bar.clientHeight, th = Math.max(36, trackH * h / sh);
        els.barThumb.style.height = th + 'px';
        els.barThumb.style.transform = 'translateY(' + ((trackH - th) * b.scrollTop / (sh - h)) + 'px)';
        els.bar.classList.add('on');
    }

    function onKey(e) {
        if (!root || !root.classList.contains('is-open')) return;
        if (e.key === 'Escape') { e.preventDefault(); close(); return; }
        if (e.key !== 'Tab') return;
        var f = dlg.querySelectorAll('button:not([disabled]), input:not([disabled]), a[href]');
        f = Array.prototype.filter.call(f, function (n) { return n.offsetParent !== null || n === document.activeElement; });
        if (!f.length) return;
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && (document.activeElement === first || document.activeElement === dlg)) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }

    /* ---------- render ---------- */
    function render(d, pre) {
        state = { data: d, qty: 1, sel: {}, edit: pre ? pre.rowId : null, orig: pre ? pre.opts.slice() : null, origQty: pre ? pre.qty : 1 };
        var lblText = pre ? 'Update item' : 'Add to cart';
        els.lbl.textContent = lblText; els.add.setAttribute('data-label', lblText);
        els.title.textContent = (pre ? 'Edit: ' : '') + d.name;
        els.sub.textContent = ''; els.sub.appendChild(document.createTextNode(money(d.price)));
        if (d.old) { var del = el('del', null, money(d.old)); els.sub.appendChild(del); }
        if (d.image) { els.thumb.src = d.image; els.thumb.hidden = false; } else { els.thumb.hidden = true; }
        els.link.href = d.url;
        els.qty.value = 1; els.err.classList.remove('show'); els.body.scrollTop = 0; els.body.textContent = '';

        d.groups.forEach(function (g) {
            state.sel[g.id] = [];
            var fs = el('div', 'jpo-group'); fs.dataset.group = g.id; fs.setAttribute('role', 'group');
            g.max = null;                                   // no cap on ticks: customers can choose as many as they like
            g.multi = g.values.some(function (v) { return v.delta > 0; });   // priced extras: tick any number; free choices: pick one
            var lg = el('div', 'jpo-legend'); lg.id = 'jpo-lg' + g.id; fs.setAttribute('aria-labelledby', lg.id);
            lg.appendChild(document.createTextNode(g.name + ' '));
            var hint = g.multi ? (g.max ? 'Choose up to ' + g.max : (g.required ? 'Choose at least ' + Math.max(1, g.min) : 'Choose any')) : 'Choose one';
            lg.appendChild(el('span', 'jpo-hint', hint));
            lg.appendChild(el('span', 'jpo-tag' + (g.required ? ' req' : ''), g.required ? 'Required' : 'Optional'));
            fs.appendChild(lg);

            var grid = el('div', 'jpo-opts');
            g.values.forEach(function (v, i) {
                var lab = el('label', 'jpo-opt' + (g.multi ? ' multi' : ''));
                var inp = document.createElement('input');
                inp.type = g.multi ? 'checkbox' : 'radio'; inp.name = 'jpo_g' + g.id; inp.value = v.id;
                inp.addEventListener('click', function () { choose(g, v, inp, lab); });
                lab.appendChild(inp); lab.appendChild(el('span', 'jpo-mark'));
                lab.appendChild(el('span', 'jpo-opt-name', v.name));
                if (v.delta > 0) lab.appendChild(el('span', 'jpo-opt-price', '+' + money(v.delta)));
                grid.appendChild(lab);
                if (!g.multi && g.required && i === 0) { state.sel[g.id] = [v.id]; inp.checked = true; lab.classList.add('on'); }
            });
            fs.appendChild(grid);
            fs.appendChild(el('p', 'jpo-msg', g.multi ? 'Please choose at least ' + Math.max(1, g.min) + '.' : 'Please choose one.'));
            els.body.appendChild(fs);
        });
        if (pre) {                                        // editing a cart line: tick what the customer chose before
            d.groups.forEach(function (g) {
                var ids = g.values.map(function (v) { return v.id; }).filter(function (id) { return pre.opts.indexOf(id) > -1; });
                if (!g.multi && ids.length > 1) ids = [ids[0]];
                state.sel[g.id] = ids;
                Array.prototype.forEach.call(els.body.querySelectorAll('[data-group="' + g.id + '"] .jpo-opt'), function (l) {
                    var i = l.querySelector('input'), on = ids.indexOf(parseInt(i.value, 10)) > -1; i.checked = on; l.classList.toggle('on', on);
                });
            });
            state.qty = pre.qty; els.qty.value = pre.qty;
        }
        refreshTotal(); syncBar();
    }

    function choose(g, v, inp, lab) {
        var cur = state.sel[g.id], has = cur.indexOf(v.id) > -1;
        if (g.multi) {
            if (has) cur.splice(cur.indexOf(v.id), 1);
            else if (g.max && cur.length >= g.max) {
                inp.checked = false; lab.classList.add('shake'); setTimeout(function () { lab.classList.remove('shake'); }, 320); return;
            } else cur.push(v.id);
        } else {
            state.sel[g.id] = (has && !g.required) ? [] : [v.id];           // free choice: only one; tap again to un-pick if optional
        }
        // sync every option in this group from state
        var grp = inp.closest('.jpo-group');
        Array.prototype.forEach.call(grp.querySelectorAll('.jpo-opt'), function (l) {
            var i = l.querySelector('input'), on = state.sel[g.id].indexOf(parseInt(i.value, 10)) > -1;
            i.checked = on; l.classList.toggle('on', on);
        });
        grp.classList.remove('jpo-err'); els.err.classList.remove('show');
        refreshTotal();
    }

    function unitPrice() {
        var p = state.data.price;
        state.data.groups.forEach(function (g) {
            g.values.forEach(function (v) { if (state.sel[g.id].indexOf(v.id) > -1) p += v.delta; });
        });
        return p;
    }
    function refreshTotal() { els.total.textContent = money(unitPrice() * state.qty); }
    function setQty(n) { state.qty = Math.min(MAX_QTY, Math.max(1, n)); els.qty.value = state.qty; refreshTotal(); }

    /* ---------- open / close ---------- */
    function open() {
        build(); root.classList.add('is-open'); root.setAttribute('aria-hidden', 'false'); document.body.classList.add('jpo-lock');
        requestAnimationFrame(function () { dlg.focus(); syncBar(); });
    }
    function close() {
        if (!root) return;
        root.classList.remove('is-open'); root.setAttribute('aria-hidden', 'true'); document.body.classList.remove('jpo-lock');
        if (lastBtn) { try { lastBtn.focus({ preventScroll: true }); } catch (e) {} }
    }

    /* ---------- add to cart ---------- */
    function send(method, url, payload) {
        return fetch(url, {
            method: method, credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
            body: payload ? JSON.stringify(payload) : undefined
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) {
                if (!r.ok) { var m = (j && j.message) || 'Sorry, that could not be added. Please try again.'; var e = new Error(m); throw e; }
                return j;
            });
        });
    }

    /* Opens the cart panel on the right (the site's own one if the page has it, otherwise a built-in one). */
    function showCart(data) {
        if (!data || !data.html) return false;
        var wrap = document.querySelector('.cart-offcanvas-wrapper');
        if (wrap) {
            var title = wrap.querySelector('.offcanvas-cart-title');
            var box = title ? title.parentElement : wrap.querySelector('.offcanvas-cart-content, .minicart-inner');
            if (!box) return false;
            box.innerHTML = data.html;
            wrap.classList.add('open');
            return true;
        }
        var d = document.querySelector('.jpo-drawer');
        if (!d) {
            d = el('aside', 'jpo-drawer'); d.setAttribute('role', 'dialog'); d.setAttribute('aria-label', 'Your order');
            d.innerHTML = '<div class="jpo-drawer-bg" data-dc></div><div class="jpo-drawer-panel"><button type="button" class="jpo-close" data-dc aria-label="Close">&times;</button><div class="jpo-drawer-body"></div></div>';
            d.addEventListener('click', function (e) { if (e.target.closest('[data-dc]')) { d.classList.remove('open'); document.body.classList.remove('jpo-lock'); } });
            document.body.appendChild(d);
        }
        d.querySelector('.jpo-drawer-body').innerHTML = data.html;
        d.classList.add('open'); document.body.classList.add('jpo-lock');
        return true;
    }

    function post(payload) { return send('POST', '/cart/add', payload); }

    function cartUpdated(data, name, qty, edited) {
        if (data && data.count != null) {
            Array.prototype.forEach.call(document.querySelectorAll('.header-action-btn-cart .header-action-num, .jp-cart-count'), function (n) { n.textContent = data.count; });
        }
        document.dispatchEvent(new CustomEvent('jp:cart-updated', { detail: data }));
        if (!showCart(data)) toast(edited ? name + ' updated' : qty + ' × ' + name + ' added to your cart', true);
    }

    function submit() {
        if (els.add.disabled) return;
        var bad = null;
        state.data.groups.forEach(function (g) {
            var grp = els.body.querySelector('[data-group="' + g.id + '"]');
            var need = g.required ? Math.max(1, g.min) : 0, ok = state.sel[g.id].length >= need;
            grp.classList.toggle('jpo-err', !ok);
            if (!ok && !bad) bad = grp;
        });
        if (bad) {
            els.err.textContent = 'Please complete the required choices highlighted below.'; els.err.classList.add('show');
            bad.scrollIntoView({ behavior: 'smooth', block: 'center' }); return;
        }
        els.err.classList.remove('show');
        var opts = []; Object.keys(state.sel).forEach(function (k) { opts = opts.concat(state.sel[k]); });
        var payload = { menu_item_id: state.data.id, quantity: state.qty, options: opts };
        if (state.data.deal) payload.deal_id = state.data.deal;
        els.add.disabled = true;
        var name = state.data.name, qty = state.qty;
        if (state.edit) {
            var same = opts.length === state.orig.length && opts.every(function (id) { return state.orig.indexOf(id) > -1; });
            var rowId = state.edit, orig = { menu_item_id: state.data.id, quantity: state.origQty, options: state.orig };
            if (state.data.deal) orig.deal_id = state.data.deal;
            var job = same
                ? send('PATCH', '/cart/' + encodeURIComponent(rowId), { quantity: qty })                       // only the quantity changed
                : send('DELETE', '/cart/' + encodeURIComponent(rowId))                                        // options changed: replace the line
                    .then(function () { return post(payload).catch(function (e) { return post(orig).then(function () { throw e; }, function () { throw e; }); }); });
            job.then(function (data) { close(); cartUpdated(data, name, qty, true); })
                .catch(function (e) { els.err.textContent = e.message; els.err.classList.add('show'); })
                .then(function () { els.add.disabled = false; });
            return;
        }
        post(payload).then(function (data) { close(); cartUpdated(data, name, qty); })
            .catch(function (e) { els.err.textContent = e.message; els.err.classList.add('show'); })
            .then(function () { els.add.disabled = false; });
    }

    /* ---------- toast ---------- */
    function toast(msg, good) {
        var t = document.querySelector('.jpo-toast');
        if (!t) { t = el('div', 'jpo-toast'); t.setAttribute('role', 'status'); document.body.appendChild(t); }
        t.className = 'jpo-toast' + (good ? '' : ' bad'); t.textContent = '';
        var ic = el('i', 'fa ' + (good ? 'fa-check-circle' : 'fa-exclamation-circle')); ic.setAttribute('aria-hidden', 'true');
        t.appendChild(ic); t.appendChild(el('span', null, msg));
        if (good) { var a = el('a', null, 'View cart'); a.href = '{{ route('storefront.cart') }}'; t.appendChild(a); }
        void t.offsetWidth; t.classList.add('show');
        clearTimeout(toastTimer); toastTimer = setTimeout(function () { t.classList.remove('show'); }, 4200);
    }

    /* ---------- edit a line in the cart panel ---------- */
    document.documentElement.classList.add('jpo-ready');          // lets the cart panel show its Edit buttons
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.jpc-edit');
        if (!b || b.disabled) return;
        e.preventDefault(); e.stopPropagation();
        lastBtn = b; b.disabled = true;
        var url = b.dataset.optionsUrl + (b.dataset.dealId ? '?deal=' + encodeURIComponent(b.dataset.dealId) : '');
        var pre = { rowId: b.dataset.rowId, qty: Math.max(1, parseInt(b.dataset.qty, 10) || 1),
                    opts: (b.dataset.opts || '').split(',').filter(Boolean).map(function (n) { return parseInt(n, 10); }) };
        (cache[url] ? Promise.resolve(cache[url]) : fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error('load'); return r.json(); }).then(function (d) { cache[url] = d; return d; }))
            .then(function (d) {
                var d2 = JSON.parse(JSON.stringify(d));
                // the cart panel sits above the pop-up: close it first
                var wrap = document.querySelector('.cart-offcanvas-wrapper'); if (wrap) wrap.classList.remove('open');
                var dr = document.querySelector('.jpo-drawer'); if (dr) dr.classList.remove('open');
                build(); render(d2, pre); open();
            })
            .catch(function () { toast('Could not load the options. Please try again.', false); })
            .then(function () { b.disabled = false; });
    }, true);

    /* ---------- card button ---------- */
    function busy(btn, on) {
        btn.disabled = on;
        var lab = btn.querySelector('.jp-cart-label');
        if (lab) { if (on) { btn.dataset.l = lab.textContent; lab.textContent = 'Loading…'; } else if (btn.dataset.l) { lab.textContent = btn.dataset.l; } }
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.jp-opt-open');
        if (!btn || btn.disabled) return;
        e.preventDefault();
        lastBtn = btn;
        var url = btn.dataset.optionsUrl + (btn.dataset.dealId ? '?deal=' + encodeURIComponent(btn.dataset.dealId) : '');
        var got = cache[url] ? Promise.resolve(cache[url]) :
            (busy(btn, true), fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) throw new Error('load'); return r.json(); })
                .then(function (d) { cache[url] = d; return d; }));
        got.then(function (d) {
            busy(btn, false);
            if (!d.groups.length) {                                     // nothing to choose: add straight away
                busy(btn, true);
                var p = { menu_item_id: d.id, quantity: 1, options: [] }; if (d.deal) p.deal_id = d.deal;
                return post(p).then(function (data) { cartUpdated(data, d.name, 1); })
                    .catch(function (er) { toast(er.message, false); })
                    .then(function () { busy(btn, false); });
            }
            build(); render(d); open();
        }).catch(function () { busy(btn, false); toast('Could not load the options. Please try again.', false); });
    });
})();
</script>
