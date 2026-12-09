<style>
    /* =========================================================
   TABLE BOOKING (scoped under .rb) - Jpingo's
   Cream card on the dark chocolate page.
   Red = active/primary, deep red = headings, caramel = small accents.
   Paste inside your <style> tag, or save as public/css/booking.css
========================================================= */
.rb {
  --rb-red: #C8151B;
  --rb-red-hover: #E01E25;
  --rb-red-deep: #8E0F14;
  --rb-accent: #B8742A;
  --rb-card: #FBF6EE;
  --rb-panel: #FFFFFF;
  --rb-off: #EFE7DB;
  --rb-line: #E4D8C6;
  --rb-text: #2B1810;
  --rb-muted: #8A7560;
  --rb-ok: #1a9c5c;
  --rb-ok-text: #14703F;
  --rb-bad: #C0392B;
  color: var(--rb-text);
}

.rb button { font: inherit; cursor: pointer; }
.rb button:disabled { cursor: not-allowed; }
.rb-muted { color: var(--rb-muted); font-size: 13px; }
.rb-err { display: block; color: var(--rb-bad); font-size: 13px; margin-top: 4px; }
.rb-alert { background: #FDF0EE; border: 1px solid #F5C6C0; color: #A3241F; padding: 10px 14px; border-radius: 8px; margin: 10px 0; font-size: 14px; }

/* Intro panel */
.rb-intro { background: var(--rb-red-deep); border: 0; border-radius: 12px; padding: 20px 24px; color: #fff; margin-bottom: 20px; }
.rb-intro h2 { color: #FFD84D; margin: 0 0 4px; font-size: 26px; font-weight: 800; }
.rb-intro p { margin: 0; font-size: 14px; opacity: .95; color: #fff; }

/* Card */
.rb-card { background: var(--rb-card); border: 1px solid var(--rb-line); border-radius: 12px; overflow: hidden; box-shadow: 0 16px 40px rgba(0,0,0,.45); }

/* Step tabs */
.rb-steps { display: flex; list-style: none; margin: 0; padding: 0; border-bottom: 1px solid var(--rb-line); }
.rb-steps li { flex: 1; margin: 0; }
.rb-steps button { width: 100%; background: none; border: 0; border-bottom: 3px solid transparent; padding: 14px 6px; display: flex; flex-direction: column; align-items: center; gap: 3px; color: var(--rb-muted); }
.rb-steps button:disabled { opacity: .55; }
.rb-steps .is-active button { color: var(--rb-red-deep); border-bottom-color: var(--rb-red); font-weight: 700; }
.rb-steps .is-done button { color: var(--rb-ok-text); }
.rb-num { width: 26px; height: 26px; border-radius: 50%; background: var(--rb-off); display: grid; place-items: center; font-size: 13px; color: var(--rb-text); }
.rb-steps .is-active .rb-num { background: var(--rb-red); color: #fff; }
.rb-steps .is-done .rb-num { background: var(--rb-ok); color: #fff; }
.rb-lbl { font-size: 13px; text-transform: uppercase; letter-spacing: .02em; }
.rb-steps small { font-size: 11px; color: var(--rb-accent); }

.rb-panel { padding: 24px; }
.rb-panel h3 { font-size: 16px; font-weight: 800; text-transform: uppercase; letter-spacing: .02em; color: var(--rb-text); margin: 0 0 14px; }
.rb-panel h3:not(:first-child) { margin-top: 26px; }

/* Party size */
.rb-sizes { display: grid; grid-template-columns: repeat(auto-fill, minmax(86px, 1fr)); gap: 10px; margin-bottom: 14px; }
.rb-size { display: flex; flex-direction: column; align-items: center; padding: 14px 6px; border: 2px solid var(--rb-line); border-radius: 12px; background: var(--rb-panel); box-shadow: 0 1px 2px rgba(43,24,16,.06); transition: .2s; }
.rb-size strong { font-size: 24px; color: var(--rb-text); }
.rb-size small { color: var(--rb-muted); }
.rb-size em { font-style: normal; font-size: 11px; color: var(--rb-bad); margin-top: 3px; }
.rb-size:hover:not(:disabled) { border-color: var(--rb-red); transform: translateY(-2px); box-shadow: 0 8px 18px rgba(43,24,16,.12); }
.rb-size.is-selected { border-color: var(--rb-red); background: var(--rb-red); }
.rb-size.is-selected strong, .rb-size.is-selected small { color: #fff; }
.rb-size:disabled { background: var(--rb-off); opacity: .7; }
.rb-size:disabled strong { text-decoration: line-through; color: #A8978A; }

/* Dates */
.rb-dates { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 8px; }
.rb-date { flex: 0 0 68px; display: flex; flex-direction: column; align-items: center; padding: 9px 4px; border: 2px solid var(--rb-line); border-radius: 12px; background: var(--rb-panel); box-shadow: 0 1px 2px rgba(43,24,16,.06); }
.rb-date strong { font-size: 20px; color: var(--rb-text); }
.rb-date small { font-size: 11px; color: var(--rb-muted); }
.rb-date:hover:not(:disabled) { border-color: var(--rb-red); box-shadow: 0 8px 18px rgba(43,24,16,.12); }
.rb-date.is-selected { background: var(--rb-red); border-color: var(--rb-red); }
.rb-date.is-selected strong, .rb-date.is-selected small { color: #fff; }
.rb-date:disabled { background: var(--rb-off); opacity: .65; text-decoration: line-through; }

/* Times */
.rb-times { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px; margin-bottom: 10px; }
.rb-time { padding: 11px 6px; border: 2px solid var(--rb-line); border-radius: 10px; background: var(--rb-panel); box-shadow: 0 1px 2px rgba(43,24,16,.06); display: flex; flex-direction: column; align-items: center; font-weight: 700; color: var(--rb-text); }
.rb-time em { font-style: normal; font-size: 10px; font-weight: 400; color: var(--rb-bad); }
.rb-time:hover:not(:disabled) { border-color: var(--rb-red); box-shadow: 0 8px 18px rgba(43,24,16,.12); }
.rb-time.is-selected { background: var(--rb-red); border-color: var(--rb-red); color: #fff; }
.rb-time:disabled { background: var(--rb-off); opacity: .65; text-decoration: line-through; }
.rb-time:disabled em { text-decoration: none; }
.rb-times .rb-muted { grid-column: 1 / -1; }

/* "Show more" button */
.rb-more-wrap { grid-column: 1 / -1; display: flex; justify-content: center; padding-top: 4px; }
.rb-more { display: inline-flex; align-items: center; gap: 8px; background: transparent; color: var(--rb-red); border: 1.5px dashed var(--rb-red); border-radius: 999px; padding: 10px 24px; font-size: 14px; font-weight: 700; transition: background .15s ease, color .15s ease; }
.rb-more:hover { background: var(--rb-red); color: #fff; }

/* Details form */
.rb-chip { background: #fff; border: 1px solid var(--rb-red); color: var(--rb-red-deep); padding: 10px 14px; border-radius: 8px; font-weight: 700; margin-bottom: 18px; font-size: 14px; }
.rb-form label { display: block; font-weight: 700; font-size: 14px; margin-bottom: 14px; color: var(--rb-text); }
.rb-form input, .rb-form textarea, .rb-form select { width: 100%; margin-top: 5px; padding: 12px 14px; background: #fff; border: 1px solid var(--rb-line); border-radius: 8px; font: inherit; color: var(--rb-text); }
.rb-form input::placeholder, .rb-form textarea::placeholder { color: #B5A491; }
.rb-form input:focus, .rb-form textarea:focus, .rb-form select:focus { outline: none; border-color: var(--rb-red); box-shadow: 0 0 0 3px rgba(200,21,27,.15); }
.rb-hp { position: absolute; left: -9999px; opacity: 0; }

/* Buttons */
.rb-btn { width: 100%; height: 48px; border: 0; border-radius: 8px; background: var(--rb-red); color: #fff; font-weight: 700; letter-spacing: .02em; text-transform: uppercase; font-size: 13px; transition: background .2s ease; }
.rb-btn:hover:not(:disabled) { background: var(--rb-red-hover); }
.rb-btn:disabled { opacity: .6; }
.rb-btn-ghost { background: #fff; color: var(--rb-red); border: 1px solid var(--rb-red); margin-top: 16px; }
.rb-btn-ghost:hover:not(:disabled) { background: var(--rb-red) !important; color: #fff; }
.rb-btn-danger { background: #fff; color: var(--rb-bad); border: 1px solid var(--rb-bad); margin-top: 12px; }
.rb-btn-danger:hover:not(:disabled) { background: var(--rb-bad) !important; color: #fff; }
.rb-notice { background: #eefaf3; border: 1px solid #bfe5cf; color: var(--rb-ok-text); border-radius: 8px; padding: 12px 16px; margin-bottom: 18px; font-weight: 600; }

/* Confirmation */
.rb-done { padding: 32px 24px; text-align: center; }
.rb-tick { width: 62px; height: 62px; border-radius: 50%; background: var(--rb-ok); color: #fff; font-size: 32px; display: grid; place-items: center; margin: 0 auto 12px; }
.rb-done h3 { text-transform: none; font-size: 22px; color: var(--rb-red-deep); }
.rb-ref { font-size: 28px; font-weight: 800; letter-spacing: .12em; color: var(--rb-red); margin: 4px 0 18px; }
.rb-summary { text-align: left; background: #fff; border: 1px solid var(--rb-line); border-radius: 10px; padding: 6px 16px; margin: 0 0 16px; }
.rb-summary div { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f0e9df; }
.rb-summary div:last-child { border: 0; }
.rb-summary dt { color: var(--rb-muted); font-weight: 400; }
.rb-summary dd { margin: 0; font-weight: 700; color: var(--rb-text); }

/* Sidebar */
.rb-aside .widget_inner { background: var(--rb-card); border: 1px solid var(--rb-line); border-top: 3px solid var(--rb-red); border-radius: 12px; padding: 24px; box-shadow: 0 16px 40px rgba(0,0,0,.45); }
.rb-aside .widget-title { font-weight: 800; font-size: 18px; color: var(--rb-red-deep); margin-bottom: 14px; }
.rb-aside .widget-list + .widget-list { margin-top: 26px; }
.rb-hours { list-style: none; margin: 0; padding: 0; }
.rb-hours li { display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px solid var(--rb-line); font-size: 14px; color: var(--rb-text); }
.rb-hours li:last-child { border: 0; }
.rb-hours li.is-today { font-weight: 800; color: var(--rb-red); }
.rb-hours li.is-closed span:last-child { color: var(--rb-bad); }
.rb-mine { list-style: none; margin: 0; padding: 0; font-size: 14px; }
.rb-mine li { display: flex; justify-content: space-between; padding: 6px 0; }
.rb-mine li span:first-child { color: var(--rb-muted); }
.rb-mine li strong { color: var(--rb-text); }
.rb-call { display: block; text-align: center; background: var(--rb-red); color: #fff !important; border-radius: 8px; padding: 12px; font-weight: 700; margin-top: 8px; }
.rb-call:hover { background: var(--rb-red-hover); }

/* Tracking page */
.rb-linkbtn { display: block; text-align: center; text-decoration: none; height: 48px; line-height: 46px; border-radius: 8px; border: 1px solid var(--rb-red); color: var(--rb-red) !important; background: #fff; font-weight: 700; letter-spacing: .02em; text-transform: uppercase; font-size: 13px; margin-top: 12px; }
.rb-linkbtn:hover { background: var(--rb-red); color: #fff !important; }
.rb-status { border-radius: 10px; padding: 16px 18px; margin-bottom: 22px; border: 1px solid; }
.rb-status strong { display: block; font-size: 18px; margin-bottom: 2px; }
.rb-status.is-ok { background: #eefaf3; border-color: #bfe5cf; color: var(--rb-ok-text); }
.rb-status.is-warn { background: #fff8e8; border-color: #f1dba6; color: #8a6410; }
.rb-status.is-bad { background: #fdf0ee; border-color: #f5c6c0; color: #A3241F; }
.rb-status.is-muted { background: #f1ede7; border-color: #e0d7ca; color: #6b5d4d; }
.rb-timeline { display: flex; margin: 0 0 24px; padding: 0; list-style: none; }
.rb-timeline li { flex: 1; text-align: center; position: relative; font-size: 12px; color: var(--rb-muted); margin: 0; }
.rb-timeline li::before { content: ''; position: absolute; top: 13px; left: -50%; width: 100%; height: 3px; background: var(--rb-line); z-index: 0; }
.rb-timeline li:first-child::before { display: none; }
.rb-timeline li span { position: relative; z-index: 1; width: 28px; height: 28px; border-radius: 50%; background: var(--rb-off); display: grid; place-items: center; margin: 0 auto 6px; color: var(--rb-text); font-weight: 700; }
.rb-timeline li.is-done span { background: var(--rb-ok); color: #fff; }
.rb-timeline li.is-done::before { background: var(--rb-ok); }
.rb-timeline li.is-current span { background: var(--rb-red); color: #fff; }
.rb-timeline li.is-current::before { background: var(--rb-red); }
.rb-timeline li.is-current { color: var(--rb-red-deep); font-weight: 700; }

/* Mobile */
@media (max-width: 575.98px) {
  .rb-lbl { font-size: 11px; }
  .rb-panel { padding: 18px 16px; }
  .rb-intro h2 { font-size: 22px; }
}

/* Keyboard focus */
.rb button:focus-visible, .rb a:focus-visible { outline: 3px solid rgba(200,21,27,.35); outline-offset: 2px; }
</style>
