{{--
    CMS design system (Bootstrap 4 compatible).
    Minimal / Swiss style: neutral surfaces, 1px borders, one accent colour, semantic status colours,
    visible keyboard focus, reduced-motion support. Included once per CMS page.
--}}
<style>
    .cms-page {
        --cms-bg: var(--ad-bg, #f5f6f8);
        --cms-surface: var(--ad-surface, #ffffff);
        --cms-subtle: var(--ad-subtle, #f9fafb);
        --cms-border: var(--ad-border, #e4e7ec);
        --cms-border-strong: var(--ad-border-strong, #d0d5dd);
        --cms-text: var(--ad-text, #101828);
        --cms-text-2: var(--ad-text-2, #344054);
        --cms-muted: var(--ad-muted, #667085);
        --cms-faint: var(--ad-faint, #98a2b3);
        --cms-primary: var(--ad-primary, #3b5bdb);
        --cms-primary-hover: var(--ad-primary-hover, #2f4ac0);
        --cms-primary-soft: var(--ad-primary-soft, #eef2ff);
        --cms-success: var(--ad-success, #067647);
        --cms-success-soft: var(--ad-success-soft, #ecfdf3);
        --cms-warning: var(--ad-warning, #b54708);
        --cms-warning-soft: var(--ad-warning-soft, #fffaeb);
        --cms-danger: var(--ad-danger, #b42318);
        --cms-danger-soft: var(--ad-danger-soft, #fef3f2);
        --cms-ring: var(--ad-ring, 0 0 0 3px rgba(59, 91, 219, .22));
        --cms-shadow: var(--ad-shadow, 0 1px 2px rgba(16, 24, 40, .05));
        --cms-shadow-lg: var(--ad-shadow-lg, 0 12px 24px -6px rgba(16, 24, 40, .12), 0 4px 8px -4px rgba(16, 24, 40, .06));
        --cms-radius: var(--ad-radius, 10px);
        --cms-radius-sm: var(--ad-radius-sm, 8px);

        background: var(--cms-bg);
        color: var(--cms-text);
        width: 100%;
        min-height: calc(100vh - 56px);
        padding: 24px 28px 120px;
        font-size: 14px;
        line-height: 1.5;
        display: flex;
        flex-direction: column;
    }
    /* forms fill the page height so the save bar rests at the bottom on short pages */
    .cms-page > form { flex: 1 0 auto; display: flex; flex-direction: column; }
    .cms-page *, .cms-page *::before, .cms-page *::after { box-sizing: border-box; }
    .cms-page a { color: var(--cms-primary); }
    .cms-page a:hover { color: var(--cms-primary-hover); }
    .cms-page :focus-visible { outline: none; box-shadow: var(--cms-ring); }

    /* ---------- header ---------- */
    .cms-crumbs { font-size: 13px; color: var(--cms-muted); margin-bottom: 14px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .cms-crumbs a { color: var(--cms-muted); }
    .cms-crumbs a:hover { color: var(--cms-text); text-decoration: none; }
    .cms-crumbs .sep { color: var(--cms-faint); }
    .cms-crumbs .current { color: var(--cms-text-2); font-weight: 500; }

    .cms-nav { display: flex; gap: 2px; border-bottom: 1px solid var(--cms-border); margin-bottom: 22px; overflow-x: auto; scrollbar-width: thin; }
    .cms-nav a { white-space: nowrap; padding: 9px 12px; font-size: 13.5px; font-weight: 500; color: var(--cms-muted); border-bottom: 2px solid transparent; margin-bottom: -1px; display: inline-flex; gap: 7px; align-items: center; border-radius: 6px 6px 0 0; }
    .cms-nav a i { font-size: 12px; opacity: .8; }
    .cms-nav a:hover { color: var(--cms-text); text-decoration: none; background: rgba(16, 24, 40, .03); }
    .cms-nav a.active { color: var(--cms-primary); border-bottom-color: var(--cms-primary); }

    .cms-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
    .cms-head h1 { font-size: 22px; font-weight: 700; letter-spacing: -.01em; margin: 0; color: var(--cms-text); }
    .cms-head p { margin: 4px 0 0; color: var(--cms-muted); max-width: 760px; }
    .cms-head-actions { display: flex; gap: 8px; flex-wrap: wrap; }

    /* ---------- buttons (refines Bootstrap inside CMS pages) ---------- */
    .cms-page .btn { border-radius: var(--cms-radius-sm); font-weight: 600; font-size: 14px; padding: 8px 14px; line-height: 1.35; transition: background-color .15s, border-color .15s, color .15s, box-shadow .15s; display: inline-flex; align-items: center; gap: 7px; justify-content: center; }
    .cms-page .btn-sm { font-size: 13px; padding: 6px 11px; }
    .cms-page .btn i { font-size: .9em; }
    .cms-page .btn-primary { background: var(--cms-primary); border-color: var(--cms-primary); color: #fff; box-shadow: var(--cms-shadow); }
    .cms-page .btn-primary:hover, .cms-page .btn-primary:focus { background: var(--cms-primary-hover); border-color: var(--cms-primary-hover); color: #fff; }
    .cms-page .btn-secondary, .cms-page .btn-light, .cms-page .btn-outline-secondary, .cms-page .btn-outline-primary {
        background: var(--cms-surface); border: 1px solid var(--cms-border-strong); color: var(--cms-text-2); box-shadow: var(--cms-shadow);
    }
    .cms-page .btn-secondary:hover, .cms-page .btn-light:hover, .cms-page .btn-outline-secondary:hover, .cms-page .btn-outline-primary:hover { background: var(--cms-subtle); color: var(--cms-text); border-color: var(--cms-border-strong); }
    .cms-page .btn-danger { background: var(--cms-danger); border-color: var(--cms-danger); color: #fff; }
    .cms-page .btn-danger:hover { background: #912018; border-color: #912018; }
    .cms-page .btn:disabled { opacity: .6; cursor: not-allowed; }

    .cms-page .cms-icon-btn, .cms-icon-btn { border: 1px solid transparent; background: none; color: var(--cms-muted); width: 34px; height: 34px; border-radius: var(--cms-radius-sm); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: background-color .15s, color .15s; text-decoration: none !important; }
    .cms-page .cms-icon-btn:hover { background: #eef0f3; color: var(--cms-text); }
    .cms-page .cms-icon-btn.danger:hover { background: var(--cms-danger-soft); color: var(--cms-danger); }
    .cms-icon-btn:disabled { opacity: .3; cursor: default; background: none; }

    /* ---------- surfaces ---------- */
    .cms-card { background: var(--cms-surface); border: 1px solid var(--cms-border); border-radius: var(--cms-radius); box-shadow: var(--cms-shadow); padding: 20px; margin-bottom: 20px; }
    .cms-card.flush { padding: 0; overflow: hidden; }
    .cms-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 20px; border-bottom: 1px solid var(--cms-border); }
    .cms-card-title { font-size: 15px; font-weight: 650; margin: 0 0 14px; display: flex; align-items: center; gap: 8px; color: var(--cms-text); }
    .cms-card-head .cms-card-title { margin: 0; }
    .cms-card-title i { color: var(--cms-faint); font-size: 14px; }
    .cms-card-desc { color: var(--cms-muted); font-size: 13px; margin: -10px 0 16px; }
    .cms-card-foot { padding: 12px 20px; border-top: 1px solid var(--cms-border); background: var(--cms-subtle); display: flex; justify-content: space-between; align-items: center; gap: 10px; color: var(--cms-muted); font-size: 13px; }

    /* ---------- alerts / notices ---------- */
    .cms-alert { border-radius: var(--cms-radius); padding: 12px 14px; margin-bottom: 18px; display: flex; gap: 10px; align-items: flex-start; border: 1px solid; font-size: 14px; }
    .cms-alert > i { margin-top: 3px; }
    .cms-alert-success { background: var(--cms-success-soft); color: var(--cms-success); border-color: #abefc6; }
    .cms-alert-error { background: var(--cms-danger-soft); color: var(--cms-danger); border-color: #fecdca; }
    .cms-alert-warning { background: var(--cms-warning-soft); color: var(--cms-warning); border-color: #fedf89; }
    .cms-alert-info { background: var(--cms-primary-soft); color: #2d3fa0; border-color: #c7d2fe; }
    .cms-alert ul { margin: 4px 0 0; padding-left: 18px; }
    .cms-alert .cms-alert-close { margin-left: auto; border: 0; background: none; color: inherit; opacity: .6; cursor: pointer; padding: 0 4px; }
    .cms-alert .cms-alert-close:hover { opacity: 1; }
    .cms-help { background: var(--cms-surface); border: 1px solid var(--cms-border); border-left: 3px solid var(--cms-primary); color: var(--cms-text-2); border-radius: var(--cms-radius-sm); padding: 10px 14px; margin-bottom: 18px; font-size: 13.5px; }
    .cms-help i { color: var(--cms-primary); margin-right: 6px; }

    /* ---------- stats ---------- */
    .cms-stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin-bottom: 20px; }
    .cms-stat { background: var(--cms-surface); border: 1px solid var(--cms-border); border-radius: var(--cms-radius); box-shadow: var(--cms-shadow); padding: 14px 16px; }
    .cms-stat span { font-size: 12.5px; color: var(--cms-muted); font-weight: 500; display: flex; align-items: center; gap: 6px; }
    .cms-stat b { display: block; font-size: 26px; font-weight: 700; line-height: 1.2; margin-top: 4px; font-variant-numeric: tabular-nums; }
    .cms-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; background: var(--cms-faint); }
    .cms-dot.success { background: #17b26a; } .cms-dot.warning { background: #f79009; } .cms-dot.primary { background: var(--cms-primary); }

    /* ---------- tiles ---------- */
    .cms-tiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; }
    .cms-tile { display: flex; gap: 12px; align-items: flex-start; padding: 14px; border: 1px solid var(--cms-border); border-radius: var(--cms-radius); background: var(--cms-surface); color: inherit !important; transition: border-color .15s, box-shadow .15s, background-color .15s; cursor: pointer; height: 100%; text-decoration: none !important; }
    .cms-tile:hover { border-color: var(--cms-border-strong); box-shadow: var(--cms-shadow-lg); }
    .cms-tile-icon { flex: 0 0 36px; height: 36px; border-radius: 8px; background: var(--cms-subtle); border: 1px solid var(--cms-border); color: var(--cms-text-2); display: flex; align-items: center; justify-content: center; font-size: 15px; }
    .cms-tile strong { display: block; font-size: 14px; font-weight: 650; color: var(--cms-text); margin-bottom: 2px; }
    .cms-tile small { color: var(--cms-muted); display: block; line-height: 1.45; font-size: 12.5px; }
    .cms-type-input { position: absolute; opacity: 0; pointer-events: none; }
    .cms-type-input:checked + .cms-tile { border-color: var(--cms-primary); background: var(--cms-primary-soft); box-shadow: inset 0 0 0 1px var(--cms-primary); }
    .cms-type-input:checked + .cms-tile .cms-tile-icon { background: var(--cms-primary); border-color: var(--cms-primary); color: #fff; }
    .cms-type-input:focus-visible + .cms-tile { box-shadow: var(--cms-ring); }

    /* ---------- tables ---------- */
    .cms-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
    .cms-table th { background: var(--cms-subtle); color: var(--cms-muted); font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; padding: 10px 16px; border-bottom: 1px solid var(--cms-border); text-align: left; white-space: nowrap; }
    .cms-table td { padding: 12px 16px; border-bottom: 1px solid var(--cms-border); vertical-align: middle; color: var(--cms-text-2); }
    .cms-table tr:last-child td { border-bottom: 0; }
    .cms-table tbody tr { transition: background-color .12s; }
    .cms-table tbody tr:hover { background: #fafbfc; }
    .cms-table .cms-col-actions { width: 1%; white-space: nowrap; text-align: right; }
    .cms-table .strong { color: var(--cms-text); font-weight: 600; }
    .cms-table .muted { color: var(--cms-muted); font-size: 13px; }
    .cms-table-wrap { overflow-x: auto; }
    .cms-actions { display: inline-flex; gap: 2px; align-items: center; }
    .cms-actions form { margin: 0; display: inline; }

    .cms-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; background: var(--cms-subtle); border: 1px solid var(--cms-border); display: inline-flex; align-items: center; justify-content: center; color: var(--cms-faint); font-weight: 600; font-size: 14px; flex: 0 0 40px; overflow: hidden; }
    .cms-avatar { position: relative; }
    .cms-avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; background: var(--cms-subtle); }
    .cms-person { display: flex; align-items: center; gap: 12px; min-width: 0; }

    /* ---------- toolbar ---------- */
    .cms-toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid var(--cms-border); }
    .cms-search { position: relative; flex: 1; max-width: 340px; min-width: 200px; }
    .cms-search i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--cms-faint); font-size: 13px; }
    .cms-search input { padding-left: 32px !important; }
    .cms-count { color: var(--cms-muted); font-size: 13px; }

    /* ---------- badges & switch ---------- */
    .cms-badge { display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; line-height: 18px; border: 1px solid transparent; white-space: nowrap; }
    .cms-badge i { font-size: 10px; }
    .cms-badge-live { background: var(--cms-success-soft); color: var(--cms-success); border-color: #abefc6; }
    .cms-badge-hidden { background: #f2f4f7; color: var(--cms-muted); border-color: var(--cms-border); }
    .cms-badge-warn { background: var(--cms-warning-soft); color: var(--cms-warning); border-color: #fedf89; }
    .cms-badge-type { background: var(--cms-surface); color: var(--cms-text-2); border-color: var(--cms-border); }

    .cms-switch { border: 0; background: none; padding: 4px 2px; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; font-weight: 500; color: var(--cms-muted); border-radius: 6px; }
    .cms-switch i { width: 34px; height: 20px; border-radius: 20px; background: var(--cms-border-strong); position: relative; transition: background-color .15s; flex: 0 0 34px; }
    .cms-switch i::after { content: ""; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(16, 24, 40, .2); transition: left .15s; }
    .cms-switch.on { color: var(--cms-success); }
    .cms-switch.on i { background: #17b26a; }
    .cms-switch.on i::after { left: 16px; }

    /* ---------- section rows ---------- */
    .cms-section-row { display: flex; align-items: center; gap: 14px; padding: 12px 20px; border-bottom: 1px solid var(--cms-border); transition: background-color .12s; }
    .cms-section-row:hover { background: #fafbfc; }
    .cms-section-row:last-child { border-bottom: 0; }
    .cms-section-row.is-hidden .cms-section-main { opacity: .6; }
    .cms-order { display: flex; flex-direction: column; align-items: center; flex: 0 0 30px; }
    .cms-order form { margin: 0; }
    .cms-order button { border: 0; background: none; color: var(--cms-faint); width: 28px; height: 20px; line-height: 1; cursor: pointer; border-radius: 4px; font-size: 11px; }
    .cms-order button:hover:not(:disabled) { color: var(--cms-primary); background: var(--cms-primary-soft); }
    .cms-order button:disabled { opacity: .3; cursor: default; }
    .cms-order span { font-size: 12px; font-weight: 600; color: var(--cms-muted); font-variant-numeric: tabular-nums; }
    .cms-section-main { flex: 1; min-width: 0; display: flex; gap: 12px; align-items: center; }
    .cms-section-title { font-weight: 600; font-size: 14.5px; color: var(--cms-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cms-section-meta { font-size: 13px; color: var(--cms-muted); display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin-top: 3px; }
    .cms-section-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; justify-content: flex-end; }
    .cms-section-actions form { margin: 0; }

    /* ---------- forms ---------- */
    .cms-field { margin-bottom: 16px; }
    .cms-field > label, .cms-label { display: block; font-size: 13px; font-weight: 600; color: var(--cms-text-2); margin-bottom: 6px; }
    .cms-hint { font-size: 12.5px; color: var(--cms-muted); margin-top: 5px; }
    .cms-error { font-size: 12.5px; color: var(--cms-danger); margin-top: 5px; }
    .cms-req { color: var(--cms-danger); }
    .cms-page .form-control { border-radius: var(--cms-radius-sm); border-color: var(--cms-border-strong); color: var(--cms-text); font-size: 14px; min-height: 38px; box-shadow: var(--cms-shadow); transition: border-color .15s, box-shadow .15s; }
    .cms-page .form-control::placeholder { color: var(--cms-faint); }
    .cms-page .form-control:focus { border-color: var(--cms-primary); box-shadow: var(--cms-ring); }
    .cms-page .form-control.is-invalid { border-color: var(--cms-danger); }
    .cms-page textarea.form-control { min-height: 80px; }
    .cms-input-icon { position: relative; }
    .cms-input-icon > i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--cms-muted); width: 16px; text-align: center; }
    .cms-input-icon > .form-control { padding-left: 38px; }
    .cms-check { display: flex; gap: 10px; align-items: flex-start; cursor: pointer; margin: 0; font-weight: 500; color: var(--cms-text-2); }
    .cms-check input { margin-top: 3px; width: 16px; height: 16px; accent-color: var(--cms-primary); cursor: pointer; }
    .cms-check small { display: block; color: var(--cms-muted); font-weight: 400; }
    .cms-checks { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 8px 16px; padding: 10px 12px; border: 1px solid var(--cms-border); border-radius: 10px; }
    .cms-checks--ordered { grid-template-columns: 1fr; gap: 2px; max-width: 560px; }
    .cms-check-row { display: flex; align-items: center; gap: 4px; min-height: 34px; }
    .cms-check-row .cms-check { flex: 1; min-width: 0; }
    .cms-check-row:not(.is-on) .cms-icon-btn { visibility: hidden; }
    .cms-segmented { display: inline-flex; border: 1px solid var(--cms-border-strong); border-radius: var(--cms-radius-sm); overflow: hidden; box-shadow: var(--cms-shadow); }
    .cms-segmented label { margin: 0; cursor: pointer; }
    .cms-segmented input { position: absolute; opacity: 0; pointer-events: none; }
    .cms-segmented span { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; font-weight: 500; color: var(--cms-text-2); background: var(--cms-surface); border-right: 1px solid var(--cms-border-strong); }
    .cms-segmented label:last-child span { border-right: 0; }
    .cms-segmented input:checked + span { background: var(--cms-primary-soft); color: var(--cms-primary); }
    .cms-segmented input:focus-visible + span { box-shadow: inset var(--cms-ring); }

    /* ---------- repeatable items (section content editor) ---------- */
    .cms-list.is-empty::before { content: attr(data-empty); display: block; text-align: center; padding: 32px 16px; border: 1px dashed var(--cms-border-strong); border-radius: var(--cms-radius); color: var(--cms-muted); margin-bottom: 12px; background: var(--cms-surface); }
    .cms-item { background: var(--cms-surface); border: 1px solid var(--cms-border); border-radius: var(--cms-radius); margin-bottom: 12px; box-shadow: var(--cms-shadow); }
    .cms-item-head { display: flex; align-items: center; gap: 4px; padding: 8px 10px 8px 16px; border-bottom: 1px solid var(--cms-border); }
    .cms-item-head strong { flex: 1; font-size: 13.5px; font-weight: 600; color: var(--cms-text); }
    .cms-item-num { color: var(--cms-muted); font-weight: 500; }
    .cms-item-body { padding: 16px; }
    .cms-add { width: 100%; border: 1px dashed var(--cms-border-strong); background: var(--cms-surface); color: var(--cms-primary); font-weight: 600; border-radius: var(--cms-radius); padding: 12px; cursor: pointer; transition: border-color .15s, background-color .15s; }
    .cms-add:hover { border-color: var(--cms-primary); background: var(--cms-primary-soft); }
    .cms-add-sm { padding: 8px; font-size: 13px; }
    .cms-item .cms-item { box-shadow: none; margin-bottom: 8px; background: var(--cms-subtle); }
    .cms-item .cms-item .cms-item-head { padding: 4px 8px 4px 12px; }
    .cms-subtitle { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--cms-muted); margin: 4px 0 10px; padding-top: 14px; border-top: 1px solid var(--cms-border); }

    /* ---------- image picker ---------- */
    .cms-image { display: flex; gap: 12px; align-items: center; }
    .cms-image-preview { flex: 0 0 72px; height: 72px; border-radius: var(--cms-radius-sm); background: var(--cms-subtle); border: 1px solid var(--cms-border); display: flex; align-items: center; justify-content: center; color: var(--cms-faint); font-size: 20px; overflow: hidden; }
    .cms-image-preview.round { border-radius: 50%; }
    .cms-image-preview.lg { flex-basis: 96px; height: 96px; }
    .cms-image-preview img { width: 100%; height: 100%; object-fit: cover; }
    .cms-image-body { flex: 1; min-width: 0; }
    .cms-image-body input[type=file] { font-size: 13px; max-width: 100%; color: var(--cms-muted); }
    .cms-image-body input[type=file]::file-selector-button { border: 1px solid var(--cms-border-strong); background: var(--cms-surface); border-radius: 6px; padding: 5px 10px; margin-right: 10px; font-weight: 600; color: var(--cms-text-2); cursor: pointer; }

    /* ---------- empty state ---------- */
    .cms-empty { text-align: center; padding: 48px 20px; color: var(--cms-muted); }
    .cms-empty .icon { width: 48px; height: 48px; border-radius: 12px; background: var(--cms-subtle); border: 1px solid var(--cms-border); display: inline-flex; align-items: center; justify-content: center; font-size: 20px; color: var(--cms-faint); margin-bottom: 12px; }
    .cms-empty h3 { font-size: 15px; font-weight: 650; color: var(--cms-text); margin: 0 0 4px; }
    .cms-empty p { margin: 0 0 16px; }

    /* ---------- sticky save bar ---------- */
    /* sticky (not fixed) so it stays inside the content area and never covers the sidebar */
    .cms-savebar { position: sticky; bottom: 0; z-index: 1020; margin: auto -28px -120px; background: rgba(255, 255, 255, .96); border-top: 1px solid var(--cms-border); box-shadow: 0 -4px 12px rgba(16, 24, 40, .05); padding: 12px 28px; display: flex; align-items: center; justify-content: flex-end; gap: 10px; }
    .cms-savebar .cms-dirty { margin-right: auto; color: var(--cms-warning); font-size: 13.5px; font-weight: 500; display: none; align-items: center; gap: 8px; }
    .cms-savebar.dirty .cms-dirty { display: inline-flex; }
    .cms-savebar .btn { min-width: 110px; }

    /* ---------- pagination (Laravel default markup) ---------- */
    .cms-page .pagination { margin: 0; gap: 4px; }
    .cms-page .page-link { border-radius: 6px !important; border-color: var(--cms-border); color: var(--cms-text-2); min-width: 34px; text-align: center; }
    .cms-page .page-item.active .page-link { background: var(--cms-primary); border-color: var(--cms-primary); }

    /* ---------- confirm dialog ---------- */
    .cms-modal-backdrop { position: fixed; inset: 0; background: rgba(16, 24, 40, .45); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 16px; }
    .cms-modal-backdrop.open { display: flex; }
    .cms-modal { background: #fff; border-radius: 12px; box-shadow: var(--cms-shadow-lg); width: 100%; max-width: 420px; padding: 22px; animation: cms-pop .14s ease-out; color: #101828; }
    .cms-modal .icon { width: 40px; height: 40px; border-radius: 50%; background: #fef3f2; color: #b42318; display: flex; align-items: center; justify-content: center; margin-bottom: 12px; }
    .cms-modal h3 { font-size: 16px; font-weight: 650; margin: 0 0 6px; }
    .cms-modal p { color: #475467; margin: 0 0 20px; font-size: 14px; white-space: pre-line; }
    .cms-modal-actions { display: flex; gap: 10px; justify-content: flex-end; }
    .cms-modal-actions button { border-radius: 8px; font-weight: 600; padding: 8px 16px; font-size: 14px; cursor: pointer; border: 1px solid #d0d5dd; background: #fff; color: #344054; }
    .cms-modal-actions .danger { background: #d92d20; border-color: #d92d20; color: #fff; }
    .cms-modal-actions .danger:hover { background: #b42318; }
    @keyframes cms-pop { from { opacity: 0; transform: scale(.97); } to { opacity: 1; transform: none; } }

    @media (max-width: 768px) {
        .cms-page { padding: 16px 14px 120px; }
        .cms-section-row { flex-wrap: wrap; padding: 12px 14px; }
        .cms-section-actions { width: 100%; justify-content: flex-start; padding-left: 44px; }
        .cms-savebar { padding: 10px 14px; margin: auto -14px -120px; }
        .cms-savebar .cms-dirty { display: none !important; }
    }
    @media (prefers-reduced-motion: reduce) {
        .cms-page *, .cms-modal { transition: none !important; animation: none !important; scroll-behavior: auto !important; }
    }
</style>

{{-- Confirm dialog used by any <form data-confirm="..."> on CMS pages --}}
<div class="cms-modal-backdrop" id="cms-confirm" role="dialog" aria-modal="true" aria-labelledby="cms-confirm-title" aria-describedby="cms-confirm-text">
    <div class="cms-modal">
        <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
        <h3 id="cms-confirm-title">Are you sure?</h3>
        <p id="cms-confirm-text"></p>
        <div class="cms-modal-actions">
            <button type="button" data-cms-cancel>Cancel</button>
            <button type="button" class="danger" data-cms-ok>Delete</button>
        </div>
    </div>
</div>
<script>
    (function () {
        var modal, pendingForm, lastFocus;
        function close() {
            modal.classList.remove('open');
            pendingForm = null;
            if (lastFocus) lastFocus.focus();
        }
        document.addEventListener('DOMContentLoaded', function () {
            modal = document.getElementById('cms-confirm');
            if (!modal) return;
            document.body.appendChild(modal); // escape any overflow/stacking context

            // forms that need confirmation: <form data-confirm="message" data-confirm-title="..." data-confirm-button="...">
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!form.dataset || !form.dataset.confirm || form.dataset.confirmed) return;
                e.preventDefault();
                pendingForm = form;
                lastFocus = document.activeElement;
                modal.querySelector('#cms-confirm-title').textContent = form.dataset.confirmTitle || 'Are you sure?';
                modal.querySelector('#cms-confirm-text').textContent = form.dataset.confirm;
                modal.querySelector('[data-cms-ok]').textContent = form.dataset.confirmButton || 'Delete';
                modal.classList.add('open');
                modal.querySelector('[data-cms-cancel]').focus();
            }, true);

            modal.querySelector('[data-cms-ok]').addEventListener('click', function () {
                var form = pendingForm;
                if (!form) return;
                form.dataset.confirmed = '1';
                modal.classList.remove('open');
                form.submit();
            });
            modal.querySelector('[data-cms-cancel]').addEventListener('click', close);
            modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('open')) close(); });

            // live preview for any <input type=file data-preview="#selector">
            document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
                input.addEventListener('change', function () {
                    var box = document.querySelector(input.dataset.preview);
                    if (box && input.files && input.files[0]) {
                        box.innerHTML = '<img alt="" src="' + URL.createObjectURL(input.files[0]) + '">';
                    }
                });
            });

            // dismissible alerts
            document.querySelectorAll('.cms-alert-close').forEach(function (btn) {
                btn.addEventListener('click', function () { btn.closest('.cms-alert').remove(); });
            });
        });
    })();
</script>
