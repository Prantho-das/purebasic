{{-- Styles for user.partials.exam_result_card --}}
<style>
    .eh-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .eh-item { margin-bottom: 0; display: flex; flex-direction: column; background: #fff; }
    .eh-item .course-actions { margin-top: auto; }
    .eh-marks { display: flex; flex-wrap: wrap; gap: 10px 26px; padding: 12px 14px; background: #f8fafc; border-radius: 8px; margin-bottom: 14px; }
    .eh-marks > div { display: flex; flex-direction: column; }
    .eh-label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; }
    .eh-value { font-size: 18px; font-weight: 700; color: #1a2b3c; font-variant-numeric: tabular-nums; }
    .eh-value small { font-size: 13px; font-weight: 500; color: #6c757d; }
    @media (max-width: 767px) { .eh-grid { grid-template-columns: 1fr; } }
</style>
