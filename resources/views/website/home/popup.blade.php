{{-- Homepage popup notice (Admin → Website content → Popup notice). Shown up to times_per_day times a day
     per visitor; the count lives in this browser (localStorage) and starts again each day, and when the
     notice is edited. --}}
@php
    $popup = \App\Support\PopupNotice::current();
    $popupLink = function ($l) {
        $l = trim((string) $l);
        return \Illuminate\Support\Str::startsWith($l, '/') ? url($l) : $l;
    };
@endphp
@if ($popup)
    <div class="pb-pop" id="pbPopup" role="dialog" aria-modal="true" aria-labelledby="pbPopupTitle" hidden
         data-key="pb_popup_{{ $popup->id }}_{{ strtotime($popup->updated_at) }}" data-times="{{ (int) $popup->times_per_day }}">
        <div class="pb-pop__box">
            <button type="button" class="pb-pop__close" data-pop-close aria-label="Close">&times;</button>
            @if ($popup->image)
                <img class="pb-pop__img" src="{{ \App\Support\PopupNotice::imageUrl($popup) }}" alt="">
            @endif
            <div class="pb-pop__body">
                <h2 class="pb-pop__title" id="pbPopupTitle">{{ $popup->title }}</h2>
                @if ($popup->body)
                    <div class="pb-pop__text">{!! \App\Support\RichText::show($popup->body) !!}</div>
                @endif
                <div class="pb-pop__actions">
                    @if ($popup->button_text && $popup->button_link)
                        <a href="{{ $popupLink($popup->button_link) }}" class="pb-pop__btn" data-pop-close-later>{{ $popup->button_text }}</a>
                    @endif
                    <button type="button" class="pb-pop__later" data-pop-close>Close</button>
                </div>
            </div>
        </div>
    </div>
    <style>
        .pb-pop { position: fixed; inset: 0; z-index: 100000; background: rgba(14, 42, 71, .55); display: flex; align-items: center; justify-content: center; padding: 16px; }
        .pb-pop[hidden] { display: none; }
        .pb-pop__box { position: relative; background: #fff; border-radius: 16px; width: 100%; max-width: 520px; max-height: calc(100vh - 32px); overflow: auto; box-shadow: 0 20px 60px rgba(0,0,0,.3); animation: pbPopIn .2s ease-out; }
        .pb-pop__img { display: block; width: 100%; height: auto; border-radius: 16px 16px 0 0; }
        .pb-pop__body { padding: 22px 24px 24px; }
        .pb-pop__title { font-size: 20px; font-weight: 700; color: #0e2a47; margin: 0 0 10px; padding-right: 24px; line-height: 1.3; }
        .pb-pop__text { color: #344054; font-size: 15px; line-height: 1.6; }
        .pb-pop__text p:last-child { margin-bottom: 0; }
        .pb-pop__actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
        .pb-pop__btn { background: #0378a6; color: #fff !important; border-radius: 8px; padding: 10px 18px; font-weight: 600; text-decoration: none !important; }
        .pb-pop__btn:hover { background: #02628a; }
        .pb-pop__later { background: #f2f4f7; color: #344054; border: 0; border-radius: 8px; padding: 10px 18px; font-weight: 600; cursor: pointer; }
        .pb-pop__close { position: absolute; top: 8px; right: 10px; width: 34px; height: 34px; border-radius: 50%; border: 0; background: rgba(255,255,255,.92); color: #0e2a47; font-size: 24px; line-height: 1; cursor: pointer; box-shadow: 0 1px 4px rgba(0,0,0,.15); }
        @keyframes pbPopIn { from { transform: translateY(12px); opacity: 0; } to { transform: none; opacity: 1; } }
        @media (prefers-reduced-motion: reduce) { .pb-pop__box { animation: none; } }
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
            var lastFocus;
            function close() {
                pop.hidden = true;
                document.removeEventListener('keydown', onKey);
                if (lastFocus && lastFocus.focus) lastFocus.focus();
            }
            function onKey(e) { if (e.key === 'Escape') close(); }
            setTimeout(function () {
                seen.n++;
                try { localStorage.setItem(key, JSON.stringify(seen)); } catch (e) {}
                lastFocus = document.activeElement;
                pop.hidden = false;
                pop.querySelector('[data-pop-close]').focus();
                document.addEventListener('keydown', onKey);
            }, 800);
            pop.addEventListener('click', function (e) {
                if (e.target === pop || e.target.closest('[data-pop-close]')) close();
            });
        })();
    </script>
@endif
