/*!
 * Jpingo's Toast - animated toast notifications for the kiosk / admin screens.
 * No dependencies. One file: CSS is injected automatically.
 *
 *   JpToast.success('Receipt printed', 'Order #1042')
 *   JpToast.error('Printer is offline. Check power and paper.')
 *   JpToast.info('...') / JpToast.warning('...')
 *
 *   // Printer flow: animated printer while sending, then success / failure
 *   const t = JpToast.printing('Order #1042', '80 mm');
 *   t.success('Receipt printed');      // or t.error('Printer offline');
 *
 *   // Wrap any promise
 *   JpToast.promise(fetch(url), { loading: 'Sending to printer...', success: 'Printed', error: 'Print failed' });
 *
 *   // Replace every browser alert() with a toast
 *   JpToast.replaceAlert();
 *
 *   // From Livewire (PHP):  $this->dispatch('toast', type: 'success', message: 'Saved');
 */
(function (global) {
  'use strict';

  var CSS = [
    ':root{--jpt-bg:#1d2124;--jpt-text:#F6EFE4;--jpt-muted:#9BA7AB;--jpt-border:#343c40;',
    '--jpt-success:#1a9c5c;--jpt-error:#D22027;--jpt-warning:#D9A441;--jpt-info:#3B9AE1;--jpt-print:#E8782A}',

    '.jpt-wrap{position:fixed;top:18px;right:18px;z-index:2147483000;display:flex;flex-direction:column;gap:12px;',
    'width:min(390px,calc(100vw - 24px));pointer-events:none;font-family:Poppins,system-ui,-apple-system,"Segoe UI",sans-serif}',

    '.jpt{--c:var(--jpt-info);position:relative;display:flex;align-items:flex-start;gap:14px;padding:15px 40px 17px 14px;',
    'background:linear-gradient(135deg,rgba(255,255,255,.05),transparent 55%),var(--jpt-bg);color:var(--jpt-text);',
    'border:1px solid var(--jpt-border);border-radius:16px;overflow:hidden;pointer-events:auto;cursor:default;',
    'box-shadow:0 18px 40px rgba(0,0,0,.45),0 0 0 1px rgba(255,255,255,.02) inset,0 0 28px -8px var(--c);',
    'animation:jpt-in .55s cubic-bezier(.2,.9,.25,1.15) both;transition:height .35s ease,margin .35s ease,opacity .3s ease,transform .35s ease}',
    '.jpt::before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--c)}',
    '.jpt::after{content:"";position:absolute;inset:0;background:radial-gradient(120% 90% at 0% 0%,var(--c),transparent 55%);opacity:.14;pointer-events:none}',
    '.jpt-success{--c:var(--jpt-success)}.jpt-error{--c:var(--jpt-error)}.jpt-warning{--c:var(--jpt-warning)}',
    '.jpt-info{--c:var(--jpt-info)}.jpt-print{--c:var(--jpt-print)}',

    '@keyframes jpt-in{0%{opacity:0;transform:translateX(120%) scale(.92)}60%{opacity:1}100%{opacity:1;transform:none}}',
    '.jpt.jpt-leaving{opacity:0;transform:translateX(115%) scale(.96);height:0!important;margin-top:-12px;padding-top:0;padding-bottom:0;border-width:0}',

    '.jpt-ico{position:relative;z-index:1;flex:0 0 auto;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;',
    'background:color-mix(in srgb,var(--c) 18%,transparent);color:var(--c);animation:jpt-pop .6s .12s cubic-bezier(.2,1.4,.4,1) both}',
    '.jpt-ico svg{width:26px;height:26px;overflow:visible}',
    '@keyframes jpt-pop{0%{transform:scale(.3);opacity:0}100%{transform:scale(1);opacity:1}}',
    '.jpt-ico::after{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid var(--c);opacity:0;animation:jpt-ring 1s .25s ease-out 1}',
    '@keyframes jpt-ring{0%{transform:scale(.8);opacity:.7}100%{transform:scale(1.7);opacity:0}}',

    '.jpt-draw{fill:none;stroke:currentColor;stroke-width:2.6;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:64;stroke-dashoffset:64;animation:jpt-draw .5s .3s ease forwards}',
    '.jpt-draw.d2{animation-delay:.45s}',
    '@keyframes jpt-draw{to{stroke-dashoffset:0}}',
    '.jpt-error .jpt-ico{animation:jpt-pop .6s .12s cubic-bezier(.2,1.4,.4,1) both,jpt-shake .5s .55s ease 1}',
    '@keyframes jpt-shake{0%,100%{transform:translateX(0)}20%{transform:translateX(-5px)}40%{transform:translateX(5px)}60%{transform:translateX(-3px)}80%{transform:translateX(3px)}}',

    /* printer icon */
    '.jpt-printer .body{fill:none;stroke:currentColor;stroke-width:2;stroke-linejoin:round}',
    '.jpt-printer .tray{fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}',
    '.jpt-printer .paper{fill:#F6EFE4;stroke:currentColor;stroke-width:1.4;animation:jpt-paper 1.3s ease-in-out infinite}',
    '.jpt-printer .line{stroke:var(--c);stroke-width:1.4;stroke-linecap:round;animation:jpt-paper 1.3s ease-in-out infinite}',
    '@keyframes jpt-paper{0%{transform:translateY(-7px)}60%,100%{transform:translateY(2px)}}',
    '.jpt-printer .led{fill:#1a9c5c;animation:jpt-blink 1s steps(2) infinite}',
    '@keyframes jpt-blink{50%{opacity:.2}}',

    '.jpt-body{position:relative;z-index:1;min-width:0;padding-top:1px}',
    '.jpt-title{font-weight:700;font-size:14.5px;line-height:1.3;letter-spacing:.01em}',
    '.jpt-msg{font-size:13px;line-height:1.45;color:var(--jpt-muted);margin-top:2px;word-wrap:break-word}',
    '.jpt-title:empty{display:none}.jpt-title:empty+.jpt-msg{color:var(--jpt-text);margin-top:0;font-size:14px}',

    '.jpt-x{position:absolute;z-index:2;top:10px;right:10px;width:26px;height:26px;border:0;border-radius:50%;background:transparent;',
    'color:var(--jpt-muted);cursor:pointer;display:grid;place-items:center;transition:background .15s,color .15s}',
    '.jpt-x:hover{background:rgba(255,255,255,.1);color:#fff}.jpt-x svg{width:14px;height:14px}',

    '.jpt-bar{position:absolute;left:0;right:0;bottom:0;height:3px;background:rgba(255,255,255,.06);z-index:2}',
    '.jpt-bar i{display:block;height:100%;width:100%;background:var(--c);transform-origin:left;animation:jpt-bar linear forwards;animation-duration:var(--d,4s)}',
    '.jpt:hover .jpt-bar i{animation-play-state:paused}',
    '@keyframes jpt-bar{to{transform:scaleX(0)}}',
    '.jpt-busy .jpt-bar i{animation:jpt-busy 1.2s ease-in-out infinite;width:40%}',
    '@keyframes jpt-busy{0%{transform:translateX(-100%)}100%{transform:translateX(260%)}}',

    '@media (max-width:600px){.jpt-wrap{top:auto;bottom:14px;right:12px;left:12px;width:auto;flex-direction:column-reverse}',
    '.jpt{animation-name:jpt-in-m}@keyframes jpt-in-m{0%{opacity:0;transform:translateY(60px) scale(.94)}100%{opacity:1;transform:none}}',
    '.jpt.jpt-leaving{transform:translateY(40px) scale(.96)}}',

    '@media (prefers-reduced-motion:reduce){.jpt,.jpt-ico,.jpt-ico::after,.jpt-draw,.jpt-printer .paper,.jpt-printer .line,.jpt-printer .led{animation:none!important}',
    '.jpt-draw{stroke-dashoffset:0}.jpt{transition:opacity .2s}}'
  ].join('');

  var ICONS = {
    success: '<svg viewBox="0 0 24 24"><path class="jpt-draw" d="M5 12.5l4.5 4.5L19 7.5"/></svg>',
    error: '<svg viewBox="0 0 24 24"><path class="jpt-draw" d="M6.5 6.5l11 11"/><path class="jpt-draw d2" d="M17.5 6.5l-11 11"/></svg>',
    warning: '<svg viewBox="0 0 24 24"><path class="jpt-draw" d="M12 4L2.8 19.5h18.4z"/><path class="jpt-draw d2" d="M12 10v4.5M12 17.2v.1"/></svg>',
    info: '<svg viewBox="0 0 24 24"><path class="jpt-draw" d="M12 11v6"/><path class="jpt-draw d2" d="M12 7.3v.1"/></svg>',
    print: '<svg class="jpt-printer" viewBox="0 0 24 24">' +
      '<g style="clip-path:inset(0 0 9px 0)"><rect class="paper" x="7" y="2.5" width="10" height="9" rx="1"/>' +
      '<line class="line" x1="9.5" y1="6" x2="14.5" y2="6"/><line class="line" x1="9.5" y1="8.5" x2="13" y2="8.5"/></g>' +
      '<rect class="body" x="3" y="10" width="18" height="8" rx="2.2"/><path class="tray" d="M7 18v2.5h10V18"/>' +
      '<circle class="led" cx="17.6" cy="13.2" r=".9"/></svg>'
  };
  var CLOSE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>';

  var wrap, MAX = 5, DEFAULT_MS = { success: 3500, info: 4500, warning: 6000, error: 7000 };

  function ready(fn) {
    if (document.body) fn(); else document.addEventListener('DOMContentLoaded', fn);
  }

  function boot() {
    if (wrap) return;
    if (!document.getElementById('jpt-css')) {
      var s = document.createElement('style'); s.id = 'jpt-css'; s.textContent = CSS; document.head.appendChild(s);
    }
    wrap = document.createElement('div');
    wrap.className = 'jpt-wrap'; wrap.setAttribute('aria-live', 'polite'); wrap.setAttribute('role', 'status');
    document.body.appendChild(wrap);
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function paint(el, o) {
    var type = o.type || 'info';
    el.className = 'jpt jpt-' + type + (o.busy ? ' jpt-busy' : '');
    el.querySelector('.jpt-ico').innerHTML = ICONS[o.icon || type] || ICONS.info;
    el.querySelector('.jpt-title').textContent = o.title || '';
    el.querySelector('.jpt-msg').textContent = o.message || '';
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    var bar = el.querySelector('.jpt-bar'); bar.innerHTML = '';
    var ms = o.busy ? 0 : (o.duration == null ? DEFAULT_MS[type] || 4000 : o.duration);
    if (o.busy || ms > 0) {
      var i = document.createElement('i');
      if (!o.busy) { i.style.setProperty('--d', ms + 'ms'); i.addEventListener('animationend', function () { close(el); }); }
      bar.appendChild(i);
    }
  }

  function close(el) {
    if (!el || el._closing) return;
    el._closing = true;
    el.style.height = el.offsetHeight + 'px';
    void el.offsetHeight;
    el.classList.add('jpt-leaving');
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 420);
  }

  function show(o) {
    if (typeof o === 'string') o = { message: o };
    o = o || {};
    boot();
    var live = wrap.querySelectorAll('.jpt:not(.jpt-leaving)');
    if (live.length >= MAX) close(live[0]);

    var el = document.createElement('div');
    el.innerHTML = '<div class="jpt-ico"></div><div class="jpt-body"><div class="jpt-title"></div><div class="jpt-msg"></div></div>' +
      '<button type="button" class="jpt-x" aria-label="Dismiss">' + CLOSE + '</button><div class="jpt-bar"></div>';
    var node = el; // wrapper div becomes the toast itself
    node.addEventListener('click', function (e) { if (e.target.closest('.jpt-x')) close(node); });
    paint(node, o);
    wrap.appendChild(node);

    var handle = {
      el: node,
      close: function () { close(node); },
      update: function (n) {
        if (node._closing) return handle;
        paint(node, n);
        return handle;
      },
      success: function (m, t) { return handle.update({ type: 'success', message: m, title: t }); },
      error: function (m, t) { return handle.update({ type: 'error', message: m, title: t }); }
    };
    return handle;
  }

  function mk(type) {
    return function (message, title, duration) {
      var o = (message && typeof message === 'object') ? message : { message: message, title: title, duration: duration };
      o.type = type; return show(o);
    };
  }

  var api = {
    show: show,
    success: mk('success'), error: mk('error'), info: mk('info'), warning: mk('warning'),
    clear: function () { if (wrap) [].forEach.call(wrap.querySelectorAll('.jpt'), close); },

    loading: function (message, title) {
      return show({ type: 'info', message: message, title: title, busy: true, duration: 0 });
    },

    /* Animated printer toast. Returns a handle: .success(msg) / .error(msg) / .close() */
    printing: function (orderLabel, width) {
      var h = show({
        type: 'print', icon: 'print', busy: true, duration: 0,
        title: 'Printing receipt' + (orderLabel ? ' - ' + orderLabel : ''),
        message: 'Sending to the Star printer' + (width ? ' (' + width + ' mm)' : '') + '...'
      });
      var ok = h.success, bad = h.error;
      h.success = function (m, t) { return ok(m || 'Receipt printed', t || 'Printed' + (orderLabel ? ' - ' + orderLabel : '')); };
      h.error = function (m, t) { return bad(m || 'Could not reach the printer. Check power, paper and network.', t || 'Print failed'); };
      return h;
    },

    promise: function (p, m) {
      m = m || {};
      var h = show({ type: 'info', busy: true, duration: 0, message: m.loading || 'Working...' });
      return Promise.resolve(p).then(function (r) {
        h.update({ type: 'success', message: typeof m.success === 'function' ? m.success(r) : (m.success || 'Done') });
        return r;
      }, function (e) {
        h.update({ type: 'error', message: typeof m.error === 'function' ? m.error(e) : (m.error || (e && e.message) || 'Something went wrong') });
        throw e;
      });
    },

    /* Turn every window.alert('...') into a toast (type guessed from the words). */
    replaceAlert: function () {
      if (global.__jptNativeAlert) return;
      global.__jptNativeAlert = global.alert;
      global.alert = function (msg) {
        var s = String(msg == null ? '' : msg);
        var type = /fail|error|unable|cannot|can't|could not|offline|not connected|timeout|refused|denied|invalid|wrong/i.test(s) ? 'error'
          : /success|printed|sent|saved|done|complete|ok\b/i.test(s) ? 'success'
          : /warn|check|please|no printer|not found/i.test(s) ? 'warning' : 'info';
        show({ type: type, message: s });
      };
    },
    restoreAlert: function () { if (global.__jptNativeAlert) { global.alert = global.__jptNativeAlert; delete global.__jptNativeAlert; } }
  };

  global.JpToast = api;

  /* Livewire / any code:  window.dispatchEvent(new CustomEvent('toast', {detail:{type:'success',message:'Saved'}})) */
  global.addEventListener('toast', function (e) {
    var d = e.detail; if (Array.isArray(d)) d = d[0];
    if (d) show(typeof d === 'string' ? { message: d } : d);
  });

  ready(function () {
    boot();
    var tag = document.currentScript || document.querySelector('script[src*="jpingos-toast"]');
    if (tag && tag.hasAttribute('data-replace-alert')) api.replaceAlert();
  });
})(window);
