{{-- Styles for user.partials.exam_result_card and exam_result_summary --}}
<style>
    /* Summary */
    .eh-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 18px; }
    .eh-stat { display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #e9edf2; border-radius: 12px; padding: 14px 16px; }
    .eh-stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex: none; font-size: 16px; }
    .eh-ic-blue { background: rgba(2,179,228,.1); color: #0187ad; }
    .eh-ic-amber { background: #fff4e0; color: #c77700; }
    .eh-ic-green { background: #e8f7ee; color: #1f8a4c; }
    .eh-ic-violet { background: #f3ecfb; color: #7b3fb8; }
    .eh-stat-value { display: block; font-size: 20px; font-weight: 700; color: #1a2b3c; line-height: 1.2; font-variant-numeric: tabular-nums; }
    .eh-stat-value small { font-size: 13px; font-weight: 500; color: #6c757d; }
    .eh-stat-label { display: block; font-size: 12px; color: #6c757d; }

    /* Result rows */
    .eh-list-title { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #8a94a6; margin: 4px 0 10px; }
    .eh-list { display: flex; flex-direction: column; border: 1px solid #e9edf2; border-radius: 12px; background: #fff; }
    .eh-row { display: grid; grid-template-columns: 76px minmax(0, 1fr) auto; align-items: center; gap: 18px; padding: 16px 18px; border-top: 1px solid #eef1f5; }
    .eh-row:first-child { border-top: 0; }
    .eh-row:hover { background: #fafcfe; }
    .eh-score { border-radius: 10px; padding: 10px 8px 8px; text-align: center; }
    .eh-score-num { display: block; font-size: 22px; font-weight: 700; line-height: 1; font-variant-numeric: tabular-nums; }
    .eh-score-num small { font-size: 12px; font-weight: 600; margin-left: 1px; }
    .eh-score-bar { display: block; height: 4px; border-radius: 4px; background: rgba(0,0,0,.08); margin-top: 8px; overflow: hidden; }
    .eh-score-bar span { display: block; height: 100%; border-radius: 4px; background: currentColor; }
    .eh-tone-good { background: #e8f7ee; color: #1f8a4c; }
    .eh-tone-mid { background: #fff4e0; color: #c77700; }
    .eh-tone-low { background: #fdecea; color: #c62828; }
    .eh-tone-none { background: #f1f4f8; color: #8a94a6; }
    .eh-main { min-width: 0; }
    .eh-name-line { display: flex; align-items: center; flex-wrap: wrap; gap: 6px 10px; }
    .eh-name { font-size: 15px; font-weight: 600; color: #1a2b3c; margin: 0; line-height: 1.35; }
    .eh-meta { display: flex; flex-wrap: wrap; gap: 4px 14px; font-size: 12px; color: #6c757d; margin: 4px 0 0; }
    .eh-meta i { margin-right: 3px; color: #a0a9b8; }
    .eh-marks { display: flex; flex-wrap: wrap; gap: 4px 22px; margin: 8px 0 0; }
    .eh-marks > div { display: flex; align-items: baseline; gap: 6px; }
    .eh-marks dt { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #8a94a6; }
    .eh-marks dd { margin: 0; font-size: 14px; font-weight: 700; color: #1a2b3c; font-variant-numeric: tabular-nums; }
    .eh-marks dd small { font-size: 12px; font-weight: 500; color: #6c757d; }

    /* Actions */
    .eh-actions { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 8px; }
    .eh-btn { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #344054; background: #fff; border: 1px solid #d9dee5; border-radius: 8px; padding: 7px 12px; white-space: nowrap; cursor: pointer; transition: border-color .15s, color .15s, background-color .15s; text-decoration: none; }
    .eh-btn:hover { border-color: #02b3e4; color: #0187ad; text-decoration: none; }
    .eh-btn-primary { background: #02b3e4; border-color: #02b3e4; color: #fff; }
    .eh-btn-primary:hover { background: #0187ad; border-color: #0187ad; color: #fff; }
    .eh-btn:focus-visible, .eh-menu-list a:focus-visible { outline: 3px solid rgba(2,179,228,.4); outline-offset: 2px; }
    .eh-menu { position: relative; }
    .eh-menu > summary { list-style: none; }
    .eh-menu > summary::-webkit-details-marker { display: none; }
    .eh-caret { font-size: 10px; transition: transform .15s; }
    .eh-menu[open] .eh-caret { transform: rotate(180deg); }
    .eh-menu-list { position: absolute; right: 0; top: calc(100% + 6px); z-index: 30; min-width: 230px; background: #fff; border: 1px solid #e3e8ee; border-radius: 10px; box-shadow: 0 12px 30px rgba(16,24,40,.12); padding: 6px; display: flex; flex-direction: column; }
    .eh-menu-list a { padding: 9px 12px; border-radius: 7px; font-size: 13px; font-weight: 500; color: #1a2b3c; text-decoration: none; }
    .eh-menu-list a:hover { background: rgba(2,179,228,.08); color: #0187ad; }
    .eh-card-open { overflow: visible !important; }

    @media (max-width: 991px) {
        .eh-row { grid-template-columns: 64px minmax(0, 1fr); }
        .eh-actions { grid-column: 1 / -1; justify-content: flex-start; }
    }
    @media (max-width: 575px) {
        .eh-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .eh-stat { padding: 12px; gap: 10px; }
        .eh-stat-icon { width: 34px; height: 34px; font-size: 14px; }
        .eh-stat-value { font-size: 17px; }
        .eh-row { gap: 12px 14px; padding: 14px; }
        .eh-score-num { font-size: 18px; }
        .eh-actions .eh-btn, .eh-actions .eh-menu { flex: 1 1 auto; }
        .eh-actions .eh-btn { justify-content: center; }
        .eh-menu > summary { width: 100%; }
        .eh-menu-list { left: 0; right: auto; }
    }
</style>
<script>
    // Merit-list menus: one open at a time; close on outside click or Esc
    (function () {
        if (window.__ehMenus) return;
        window.__ehMenus = true;
        document.addEventListener('click', function (e) {
            document.querySelectorAll('.eh-menu[open]').forEach(function (m) { if (!m.contains(e.target)) m.open = false; });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            document.querySelectorAll('.eh-menu[open]').forEach(function (m) { m.open = false; m.querySelector('summary').focus(); });
        });
    })();
</script>
