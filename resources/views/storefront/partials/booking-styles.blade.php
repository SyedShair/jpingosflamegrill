<style>
    /* =========================================================
       TABLE BOOKING (scoped under .rb) - uses the same palette as
       the menu page: #A78360 brand, #F8F3EC cream, 12px radius.
    ========================================================= */
    .rb button { font: inherit; cursor: pointer; }
    .rb button:disabled { cursor: not-allowed; }
    .rb-muted { color: #8a7a68; font-size: 13px; }
    .rb-err { display: block; color: #c0392b; font-size: 13px; margin-top: 4px; }
    .rb-alert { background: #fdf0ee; border: 1px solid #f5c6c0; color: #c0392b; padding: 10px 14px; border-radius: 8px; margin: 10px 0; font-size: 14px; }

    /* Intro panel (same look as .menu-toolbar-panel) */
    .rb-intro { background: #A78360; border: 1px solid #fef0e6; border-radius: 12px; padding: 20px 24px; color: #fff; margin-bottom: 20px; }
    .rb-intro h2 { color: #fff; margin: 0 0 4px; font-size: 26px; font-weight: 800; }
    .rb-intro p { margin: 0; font-size: 14px; opacity: .95; }

    .rb-card { background: #F8F3EC; border: 1px solid #F8F3EC; border-radius: 12px; overflow: hidden; }

    /* Step tabs */
    .rb-steps { display: flex; list-style: none; margin: 0; padding: 0; border-bottom: 1px solid #e6dccf; }
    .rb-steps li { flex: 1; margin: 0; }
    .rb-steps button { width: 100%; background: none; border: 0; border-bottom: 3px solid transparent; padding: 14px 6px; display: flex; flex-direction: column; align-items: center; gap: 3px; color: #8a7a68; }
    .rb-steps button:disabled { opacity: .45; }
    .rb-steps .is-active button { color: #A78360; border-bottom-color: #A78360; font-weight: 700; }
    .rb-steps .is-done button { color: #1a9c5c; }
    .rb-num { width: 26px; height: 26px; border-radius: 50%; background: #e6dccf; display: grid; place-items: center; font-size: 13px; color: #1a1a1a; }
    .rb-steps .is-active .rb-num { background: #A78360; color: #fff; }
    .rb-steps .is-done .rb-num { background: #1a9c5c; color: #fff; }
    .rb-lbl { font-size: 13px; text-transform: uppercase; letter-spacing: .02em; }
    .rb-steps small { font-size: 11px; color: #8a7a68; }

    .rb-panel { padding: 24px; }
    .rb-panel h3 { font-size: 16px; font-weight: 800; text-transform: uppercase; letter-spacing: .02em; color: #1a1a1a; margin: 0 0 14px; }
    .rb-panel h3:not(:first-child) { margin-top: 26px; }

    /* Party size */
    .rb-sizes { display: grid; grid-template-columns: repeat(auto-fill, minmax(86px, 1fr)); gap: 10px; margin-bottom: 14px; }
    .rb-size { display: flex; flex-direction: column; align-items: center; padding: 14px 6px; border: 2px solid #e3e3e6; border-radius: 12px; background: #fff; transition: .2s; }
    .rb-size strong { font-size: 24px; color: #1a1a1a; }
    .rb-size small { color: #8a7a68; }
    .rb-size em { font-style: normal; font-size: 11px; color: #c0392b; margin-top: 3px; }
    .rb-size:hover:not(:disabled) { border-color: #A78360; transform: translateY(-2px); box-shadow: 0 8px 18px rgba(0,0,0,.07); }
    .rb-size.is-selected { border-color: #A78360; background: #A78360; }
    .rb-size.is-selected strong, .rb-size.is-selected small { color: #fff; }
    .rb-size:disabled { background: #efe9e1; opacity: .65; }
    .rb-size:disabled strong { text-decoration: line-through; }

    /* Dates */
    .rb-dates { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 8px; }
    .rb-date { flex: 0 0 68px; display: flex; flex-direction: column; align-items: center; padding: 9px 4px; border: 2px solid #e3e3e6; border-radius: 12px; background: #fff; }
    .rb-date strong { font-size: 20px; color: #1a1a1a; }
    .rb-date small { font-size: 11px; color: #8a7a68; }
    .rb-date:hover:not(:disabled) { border-color: #A78360; }
    .rb-date.is-selected { background: #A78360; border-color: #A78360; }
    .rb-date.is-selected strong, .rb-date.is-selected small { color: #fff; }
    .rb-date:disabled { background: #efe9e1; opacity: .6; text-decoration: line-through; }

    /* Times */
    .rb-times { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px; margin-bottom: 10px; }
    .rb-time { padding: 11px 6px; border: 2px solid #e3e3e6; border-radius: 10px; background: #fff; display: flex; flex-direction: column; align-items: center; font-weight: 700; color: #1a1a1a; }
    .rb-time em { font-style: normal; font-size: 10px; font-weight: 400; color: #c0392b; }
    .rb-time:hover:not(:disabled) { border-color: #A78360; }
    .rb-time.is-selected { background: #A78360; border-color: #A78360; color: #fff; }
    .rb-time:disabled { background: #efe9e1; opacity: .6; text-decoration: line-through; }
    .rb-time:disabled em { text-decoration: none; }
    .rb-times .rb-muted { grid-column: 1 / -1; }

    /* Details form */
    .rb-chip { background: #fff; border: 1px solid #A78360; color: #A78360; padding: 10px 14px; border-radius: 8px; font-weight: 700; margin-bottom: 18px; font-size: 14px; }
    .rb-form label { display: block; font-weight: 700; font-size: 14px; margin-bottom: 14px; color: #1a1a1a; }
    .rb-form input, .rb-form textarea { width: 100%; margin-top: 5px; padding: 12px 14px; background: #fff; border: 1px solid #e3e3e6; border-radius: 8px; font: inherit; color: #333; }
    .rb-form input:focus, .rb-form textarea:focus { outline: none; border-color: #A78360; }
    .rb-hp { position: absolute; left: -9999px; opacity: 0; }
    .rb-btn { width: 100%; height: 48px; border: 0; border-radius: 8px; background: #A78360; color: #fff; font-weight: 700; letter-spacing: .02em; text-transform: uppercase; font-size: 13px; transition: background .2s ease; }
    .rb-btn:hover:not(:disabled) { background: #8c6b49; }
    .rb-btn:disabled { opacity: .6; }
    .rb-btn-ghost { background: #fff; color: #A78360; border: 1px solid #A78360; margin-top: 16px; }
    .rb-btn-ghost:hover:not(:disabled) { background: #A78360 !important; color: #fff; }

    /* Confirmation */
    .rb-done { padding: 32px 24px; text-align: center; }
    .rb-tick { width: 62px; height: 62px; border-radius: 50%; background: #1a9c5c; color: #fff; font-size: 32px; display: grid; place-items: center; margin: 0 auto 12px; }
    .rb-done h3 { text-transform: none; font-size: 22px; }
    .rb-ref { font-size: 28px; font-weight: 800; letter-spacing: .12em; color: #A78360; margin: 4px 0 18px; }
    .rb-summary { text-align: left; background: #fff; border-radius: 10px; padding: 6px 16px; margin: 0 0 16px; }
    .rb-summary div { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f0e9df; }
    .rb-summary div:last-child { border: 0; }
    .rb-summary dt { color: #8a7a68; font-weight: 400; }
    .rb-summary dd { margin: 0; font-weight: 700; }

    /* Sidebar widget (same look as .sidebar_widget .widget_inner) */
    .rb-aside .widget_inner { background: #F8F3EC; border: 1px solid #A78360; border-radius: 12px; padding: 24px; }
    .rb-aside .widget-title { font-weight: 800; font-size: 18px; color: #A78360; margin-bottom: 14px; }
    .rb-aside .widget-list + .widget-list { margin-top: 26px; }
    .rb-hours { list-style: none; margin: 0; padding: 0; }
    .rb-hours li { display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px solid #ececec; font-size: 14px; color: #1a1a1a; }
    .rb-hours li:last-child { border: 0; }
    .rb-hours li.is-today { font-weight: 800; color: #A78360; }
    .rb-hours li.is-closed span:last-child { color: #c0392b; }
    .rb-mine { list-style: none; margin: 0; padding: 0; font-size: 14px; }
    .rb-mine li { display: flex; justify-content: space-between; padding: 6px 0; }
    .rb-mine li span:first-child { color: #8a7a68; }
    .rb-mine li strong { color: #1a1a1a; }
    .rb-call { display: block; text-align: center; background: #A78360; color: #fff !important; border-radius: 8px; padding: 12px; font-weight: 700; margin-top: 8px; }

    @media (max-width: 575.98px) {
        .rb-lbl { font-size: 11px; }
        .rb-panel { padding: 18px 16px; }
        .rb-intro h2 { font-size: 22px; }
    }

    .rb-form select { width: 100%; margin-top: 5px; padding: 12px 14px; background: #fff; border: 1px solid #e3e3e6; border-radius: 8px; font: inherit; color: #333; }
    .rb-btn-danger { background: #fff; color: #c0392b; border: 1px solid #c0392b; margin-top: 12px; }
    .rb-btn-danger:hover:not(:disabled) { background: #c0392b !important; color: #fff; }
    .rb-notice { background: #eefaf3; border: 1px solid #bfe5cf; color: #14703f; border-radius: 8px; padding: 12px 16px; margin-bottom: 18px; font-weight: 600; }

    /* ---- Tracking page ---- */
    .rb-linkbtn { display: block; text-align: center; text-decoration: none; height: 48px; line-height: 46px; border-radius: 8px; border: 1px solid #A78360; color: #A78360 !important; background: #fff; font-weight: 700; letter-spacing: .02em; text-transform: uppercase; font-size: 13px; margin-top: 12px; }
    .rb-linkbtn:hover { background: #A78360; color: #fff !important; }
    .rb-status { border-radius: 10px; padding: 16px 18px; margin-bottom: 22px; border: 1px solid; }
    .rb-status strong { display: block; font-size: 18px; margin-bottom: 2px; }
    .rb-status.is-ok { background: #eefaf3; border-color: #bfe5cf; color: #14703f; }
    .rb-status.is-warn { background: #fff8e8; border-color: #f1dba6; color: #8a6410; }
    .rb-status.is-bad { background: #fdf0ee; border-color: #f5c6c0; color: #c0392b; }
    .rb-status.is-muted { background: #f1ede7; border-color: #e0d7ca; color: #6b5d4d; }
    .rb-timeline { display: flex; margin: 0 0 24px; padding: 0; list-style: none; }
    .rb-timeline li { flex: 1; text-align: center; position: relative; font-size: 12px; color: #8a7a68; margin: 0; }
    .rb-timeline li::before { content: ''; position: absolute; top: 13px; left: -50%; width: 100%; height: 3px; background: #e6dccf; z-index: 0; }
    .rb-timeline li:first-child::before { display: none; }
    .rb-timeline li span { position: relative; z-index: 1; width: 28px; height: 28px; border-radius: 50%; background: #e6dccf; display: grid; place-items: center; margin: 0 auto 6px; color: #1a1a1a; font-weight: 700; }
    .rb-timeline li.is-done span { background: #1a9c5c; color: #fff; }
    .rb-timeline li.is-done::before { background: #1a9c5c; }
    .rb-timeline li.is-current span { background: #A78360; color: #fff; }
    .rb-timeline li.is-current::before { background: #A78360; }
    .rb-timeline li.is-current { color: #A78360; font-weight: 700; }
</style>
