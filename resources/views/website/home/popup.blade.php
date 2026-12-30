{{-- Homepage popup notice (Admin → Website content → Popup notice): a picture only, optionally linked.
     Shown up to times_per_day times a day per visitor; the count lives in this browser (localStorage) and
     starts again each day, and when the notice is edited. It opens only once the picture has loaded. --}}
@php
    $popup = \App\Support\PopupNotice::current();
    $popupLink = $popup ? trim((string) $popup->button_link) : '';
    if (\Illuminate\Support\Str::startsWith($popupLink, '/')) $popupLink = url($popupLink);
    $popupExternal = $popupLink !== '' && preg_match('#^https?://#i', $popupLink) && parse_url($popupLink, PHP_URL_HOST) !== request()->getHost();
@endphp
@if ($popup)
    <div class="pb-pop" id="pbPopup" role="dialog" aria-modal="true" aria-label="{{ $popup->title }}" hidden
         data-key="pb_popup_{{ $popup->id }}_{{ strtotime($popup->updated_at) }}" data-times="{{ (int) $popup->times_per_day }}"
         data-src="{{ \App\Support\PopupNotice::imageUrl($popup) }}">
        <div class="pb-pop__frame" tabindex="-1" data-pop-frame>
            @if ($popupLink !== '')
                <a class="pb-pop__link" href="{{ $popupLink }}" @if ($popupExternal) target="_blank" rel="noopener" @endif>
                    <img class="pb-pop__img" alt="{{ $popup->title }}" data-pop-img>
                </a>
            @else
                <img class="pb-pop__img" alt="{{ $popup->title }}" data-pop-img>
            @endif
            <button type="button" class="pb-pop__close" data-pop-close aria-label="Close">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
            </button>
        </div>
    </div>
    <style>
        .pb-pop { position: fixed; inset: 0; z-index: 100000; display: flex; align-items: center; justify-content: center; padding: 24px;
            background: rgba(8, 20, 36, .72); -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px); animation: pbPopFade .25s ease-out; }
        .pb-pop[hidden] { display: none; }
        .pb-pop__frame { outline: 0; position: relative; display: inline-block; max-width: min(560px, 100%); animation: pbPopIn .3s cubic-bezier(.2, .8, .2, 1); }
        .pb-pop__img { display: block; max-width: 100%; max-height: calc(100vh - 48px); width: auto; height: auto; border-radius: 14px;
            box-shadow: 0 24px 70px rgba(0, 0, 0, .45), 0 0 0 1px rgba(255, 255, 255, .08); background: #fff; }
        .pb-pop .pb-pop__frame:focus, .pb-pop .pb-pop__frame:focus-visible { outline: none !important; box-shadow: none !important; }
        .pb-pop__link { display: block; border-radius: 14px; transition: transform .2s ease; }
        .pb-pop__link:hover { transform: translateY(-2px); }
        .pb-pop__link:focus-visible { outline: 3px solid #fff; outline-offset: 4px; }
        .pb-pop__close { position: absolute; top: -14px; right: -14px; width: 38px; height: 38px; border-radius: 50%; border: 0; padding: 0;
            display: grid; place-items: center; background: #fff !important; color: #0e2a47; cursor: pointer; border-radius: 50% !important; outline: 0; box-shadow: 0 4px 14px rgba(0, 0, 0, .3); transition: transform .15s ease, background .15s ease; }
        .pb-pop__close:hover { transform: scale(1.08); background: #f2f4f7; }
        .pb-pop__close:focus-visible { outline: 3px solid #4cc3f0; outline-offset: 2px; }
        html.pb-pop-open, html.pb-pop-open body { overflow: hidden; }
        @media (max-width: 575.98px) {
            .pb-pop { padding: 16px; }
            .pb-pop__img { max-height: calc(100vh - 32px); border-radius: 12px; }
            .pb-pop__close { top: 8px; right: 8px; width: 34px; height: 34px; background: rgba(255, 255, 255, .92); }
        }
        @keyframes pbPopFade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes pbPopIn { from { opacity: 0; transform: translateY(14px) scale(.96); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) { .pb-pop, .pb-pop__frame { animation: none; } .pb-pop__link:hover { transform: none; } }
    </style>
    <script>
        (function () {
            var pop = document.getElementById('pbPopup');
            if (!pop) return;
            var key = pop.getAttribute('data-key'), times = parseInt(pop.getAttribute('data-times'), 10) || 3;
            var d = new Date(), today = d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate();
            var seen = { day: today, n: 0 };
            try { var s = JSON.parse(localStorage.getItem(key) || 'null'); if (s && s.day === today) seen = s; } catch (e) {}
            if (seen.n >= times) return;

            var img = pop.querySelector('[data-pop-img]'), lastFocus;
            function close() {
                pop.hidden = true;
                document.documentElement.classList.remove('pb-pop-open');
                document.removeEventListener('keydown', onKey);
                if (lastFocus && lastFocus.focus) lastFocus.focus();
            }
            function onKey(e) {
                if (e.key === 'Escape') { close(); return; }
                if (e.key === 'Tab') {   // keep the focus inside the popup
                    var f = pop.querySelectorAll('a[href], button');
                    var first = f[0], last = f[f.length - 1];
                    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
                }
            }
            function open() {
                seen.n++;
                try { localStorage.setItem(key, JSON.stringify(seen)); } catch (e) {}
                lastFocus = document.activeElement;
                pop.hidden = false;
                document.documentElement.classList.add('pb-pop-open');
                // focus the popup itself (no ring on the close button until the visitor uses Tab)
                pop.querySelector('[data-pop-frame]').focus();
                document.addEventListener('keydown', onKey);
            }
            // open only once the picture is ready (a broken picture never shows an empty box)
            var shown = false, started = Date.now();
            img.onload = function () {
                if (shown) return; shown = true;
                setTimeout(open, Math.max(0, 800 - (Date.now() - started)));
            };
            img.src = pop.getAttribute('data-src');
            pop.addEventListener('click', function (e) {
                if (e.target === pop || e.target.closest('[data-pop-close]')) close();
            });
        })();
    </script>
@endif
