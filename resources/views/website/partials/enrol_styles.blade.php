{{-- Shared look of the enrolment steps: Your details (updateInfo) and Payment (membership). --}}
    <style>
        .ui-page .profile-body { padding: 28px 0 48px; background: #f4f7fb; }
        .ui-wrap { max-width: 620px; margin: 0 auto; }
        .ui-back { display: inline-flex; align-items: center; gap: 8px; color: #4a5b6c; font-weight: 600; font-size: 14px; text-decoration: none; margin-bottom: 14px; }
        .ui-back:hover { color: #0196c0; }

        .ui-steps { display: flex; gap: 8px; list-style: none; margin: 0 0 16px; padding: 0; counter-reset: none; }
        .ui-steps li { flex: 1; display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 12px; background: #fff; color: #8a97a5; font-size: 13px; font-weight: 600; box-shadow: 0 1px 6px rgba(0,0,0,.05); }
        .ui-steps li span { width: 24px; height: 24px; flex: 0 0 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: #eef2f6; color: #6c7a89; font-size: 12px; }
        .ui-steps li.is-done { color: #157347; }
        .ui-steps li.is-done span { background: #d1f0df; color: #157347; }
        .ui-steps li.is-current { color: #0b1f33; box-shadow: 0 0 0 2px #02b3e4; }
        .ui-steps li.is-current span { background: #02b3e4; color: #fff; }

        .ui-card { overflow: hidden; }
        .ui-course { display: flex; align-items: center; gap: 14px; padding: 18px 22px; background: linear-gradient(135deg, #e8f8fd 0%, #f2fbfe 100%); border-bottom: 1px solid #e3eef3; }
        .ui-course-icon { width: 46px; height: 46px; flex: 0 0 46px; border-radius: 12px; background: #fff; color: #0196c0; display: flex; align-items: center; justify-content: center; font-size: 20px; box-shadow: 0 2px 8px rgba(2,179,228,.15); }
        .ui-course-text { flex: 1; min-width: 0; }
        .ui-course-text span, .ui-fee span { display: block; font-size: 12px; color: #6c7a89; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; }
        .ui-course-text strong { display: block; font-size: 16px; color: #0b1f33; line-height: 1.35; }
        .ui-fee { text-align: right; }
        .ui-fee strong { font-size: 18px; color: #0b1f33; white-space: nowrap; }

        .ui-note { margin: 16px 22px 0; padding: 10px 14px; border-radius: 10px; font-size: 14px; display: flex; gap: 8px; align-items: flex-start; }
        .ui-note i { margin-top: 3px; }
        .ui-note-ok { background: #e7f6ee; color: #146c43; }
        .ui-note-warn { background: #fff6e0; color: #8a5a00; }

        .ui-form { padding: 22px; }
        .ui-title { font-size: 20px; font-weight: 700; color: #0b1f33; margin: 0 0 4px; }
        .ui-sub { color: #6c7a89; font-size: 14px; margin: 0 0 20px; }
        .ui-form .form-group { margin-bottom: 16px; }
        .ui-form .form-label { display: block; margin-bottom: 6px; }
        .ui-form .form-control { width: 100%; }
        .ui-form .form-control.is-invalid { border-color: #dc3545; }
        .ui-hint { display: block; margin-top: 5px; color: #8a97a5; font-size: 12.5px; }
        .ui-hint-top { margin: -8px 0 16px; }
        .ui-error { margin-top: 5px; color: #dc3545; font-size: 13px; font-weight: 500; }
        .ui-optional { text-transform: none; font-weight: 500; color: #9aa6b2; letter-spacing: 0; }
        .ui-input-icon { position: relative; }
        .ui-input-icon i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #25d366; font-size: 18px; pointer-events: none; }
        .ui-input-icon .form-control { padding-left: 42px; }
        .ui-split { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }
        .ui-submit { width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 10px; padding: 13px 20px; font-size: 15px; margin-top: 6px; }

        /* Payment step: package choices */
        .ui-options { display: grid; gap: 10px; margin: 0 0 18px; padding: 0; border: 0; }
        .ui-options legend { font-size: 12px; font-weight: 600; color: #6c757d; text-transform: uppercase; margin-bottom: 8px; }
        .ui-option { position: relative; display: flex; align-items: center; gap: 14px; padding: 14px 16px; border: 1.5px solid #e3e9ef; border-radius: 12px; background: #fff; cursor: pointer; margin: 0; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .ui-option:hover { border-color: #9fdcef; }
        .ui-option input { position: absolute; opacity: 0; pointer-events: none; }
        .ui-radio { width: 20px; height: 20px; flex: 0 0 20px; border-radius: 50%; border: 2px solid #c3ccd5; display: inline-flex; align-items: center; justify-content: center; transition: border-color .15s; }
        .ui-radio::after { content: ""; width: 10px; height: 10px; border-radius: 50%; background: #02b3e4; transform: scale(0); transition: transform .15s; }
        .ui-option input:checked ~ .ui-radio { border-color: #02b3e4; }
        .ui-option input:checked ~ .ui-radio::after { transform: scale(1); }
        .ui-option.is-checked { border-color: #02b3e4; background: #f2fbfe; box-shadow: 0 0 0 3px rgba(2,179,228,.12); }
        .ui-option:has(input:checked) { border-color: #02b3e4; background: #f2fbfe; box-shadow: 0 0 0 3px rgba(2,179,228,.12); }
        .ui-option input:focus-visible ~ .ui-radio { box-shadow: 0 0 0 3px rgba(2,179,228,.35); }
        .ui-option-text { flex: 1; min-width: 0; }
        .ui-option-text strong { display: block; font-size: 15px; color: #0b1f33; }
        .ui-option-text small { display: block; color: #6c7a89; font-size: 13px; margin-top: 2px; }
        .ui-option-price { font-size: 17px; font-weight: 700; color: #0b1f33; white-space: nowrap; }
        .ui-option.is-disabled { opacity: .55; cursor: not-allowed; }
        .ui-total { display: flex; justify-content: space-between; align-items: baseline; padding: 14px 0 4px; border-top: 1px dashed #dfe6ec; margin-bottom: 14px; color: #4a5b6c; font-weight: 600; }
        .ui-total strong { font-size: 22px; color: #0b1f33; }
        .ui-bkash { background: linear-gradient(135deg, #e2136e 0%, #c40f5f 100%); }
        .ui-bkash:hover, .ui-bkash:focus { color: #fff; filter: brightness(1.05); }
        .ui-bkash:disabled { opacity: .5; cursor: not-allowed; filter: none; }
        .ui-secure { display: flex; gap: 8px; align-items: flex-start; margin-top: 12px; color: #6c7a89; font-size: 13px; }
        .ui-secure i { color: #157347; margin-top: 3px; }
        .ui-empty { text-align: center; padding: 26px 10px; color: #6c7a89; }
        .ui-empty i { font-size: 30px; color: #b5c1cc; margin-bottom: 10px; display: block; }
        @media (max-width: 575.98px) {
            .ui-page .profile-body { padding: 16px 0 32px; }
            .ui-steps li { padding: 8px; font-size: 12px; gap: 6px; }
            .ui-course { padding: 16px; flex-wrap: wrap; }
            .ui-fee { text-align: left; width: 100%; padding-left: 60px; }
            .ui-form { padding: 18px 16px; }
            .ui-split { grid-template-columns: 1fr; }
            .ui-option { padding: 12px 14px; gap: 12px; }
        }
    </style>
