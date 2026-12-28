{{--
    Video protection on pages that play lectures. Include after the player is created.
    A website cannot stop screen recording (the operating system or a second phone can always record),
    so this deters and traces instead:
      - a watermark with the student's ID (the number on their profile) moves over the video (also in full screen),
        so a recording shows who made it;
      - the video pauses and is covered when the page is hidden or loses focus (most recorders and
        screenshot tools take the focus), and on the PrintScreen key;
      - right-click, selecting, dragging, printing and the save / view-source / developer-tools
        shortcuts are switched off on the page;
      - YouTube's own links stay covered (Plyr), so the video cannot be opened on YouTube from here.
--}}
@php
    $vgStudent = session('id') ? \App\Student::find(session('id')) : null;
    // only the student ID (as on the profile, e.g. 005902; made the same way when it isn't set yet)
    $vgMark = $vgStudent
        ? 'ID ' . (trim((string) $vgStudent->student_id) !== '' ? trim($vgStudent->student_id) : sprintf('%06d', $vgStudent->id))
        : 'purebasic.com.bd';
@endphp
<style>
    .vg-mark {
        position: absolute; z-index: 30; pointer-events: none; user-select: none;
        padding: 3px 8px; border-radius: 4px;
        font: 600 13px/1.3 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        color: rgba(255, 255, 255, .85); background: rgba(0, 0, 0, .38);
        text-shadow: 0 1px 2px rgba(0, 0, 0, .6); white-space: nowrap;
        transition: top 1.2s ease, left 1.2s ease;
    }
    .plyr:fullscreen .vg-mark, .plyr--fullscreen-fallback .vg-mark { font-size: 16px; }
    .vg-cover {
        position: absolute; inset: 0; z-index: 40; display: none;
        align-items: center; justify-content: center; flex-direction: column; gap: 6px;
        padding: 16px; text-align: center; cursor: pointer;
        background: rgba(8, 15, 28, .96); color: #fff;
        font: 500 14px/1.45 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }
    .vg-cover strong { font-size: 16px; }
    .vg-cover.is-on { display: flex; }
    .vg-page, .vg-page .plyr { -webkit-user-select: none; user-select: none; -webkit-touch-callout: none; }
    .vg-page input, .vg-page textarea, .vg-page [contenteditable] { -webkit-user-select: text; user-select: text; }
    @@media print { body { display: none !important; } }
</style>
<script>
(function () {
    var MARK = @json($vgMark);
    var COVER = '<strong>Video paused</strong><span>Screen recording, screenshots and downloads are not allowed.<br>Tap to continue.</span>';
    document.documentElement.classList.add('vg-page');

    function players() { return Array.prototype.slice.call(document.querySelectorAll('.plyr')); }

    // ── Watermark and cover inside each player (inside .plyr, so they stay in full screen)
    function decorate() {
        players().forEach(function (p) {
            if (p.querySelector('.vg-mark')) return;
            var mark = document.createElement('div');
            mark.className = 'vg-mark';
            mark.textContent = MARK;
            mark.setAttribute('aria-hidden', 'true');
            p.appendChild(mark);
            var cover = document.createElement('div');
            cover.className = 'vg-cover';
            cover.innerHTML = COVER;
            cover.addEventListener('click', function () { cover.classList.remove('is-on'); });
            p.appendChild(cover);
            move(mark);
        });
    }
    function move(mark) {
        mark.style.top = (5 + Math.random() * 78) + '%';
        mark.style.left = (3 + Math.random() * 60) + '%';
    }
    setInterval(function () { document.querySelectorAll('.vg-mark').forEach(move); }, 6000);
    // Plyr builds its container after load: keep looking for new players, and put back a removed watermark
    setInterval(decorate, 1000);
    decorate();

    // ── Pause every player (YouTube through its iframe API, HTML5 video directly) and cover it
    function pauseAll() {
        document.querySelectorAll('video').forEach(function (v) { try { v.pause(); } catch (e) {} });
        document.querySelectorAll('.plyr iframe, iframe[src*="youtube"]').forEach(function (f) {
            try { f.contentWindow.postMessage(JSON.stringify({ event: 'command', func: 'pauseVideo', args: [] }), '*'); } catch (e) {}
        });
        document.querySelectorAll('.vg-cover').forEach(function (c) { c.classList.add('is-on'); });
    }
    document.addEventListener('visibilitychange', function () { if (document.hidden) pauseAll(); });
    window.addEventListener('blur', function () {
        // Focus moving into the player's own iframe is not leaving the page
        setTimeout(function () {
            var a = document.activeElement;
            if (!a || a.tagName !== 'IFRAME') pauseAll();
        }, 0);
    });

    // ── Right-click, dragging, selecting
    ['contextmenu', 'dragstart', 'selectstart', 'copy'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            var t = e.target;
            if (t && t.closest && t.closest('input, textarea, [contenteditable]')) return;
            e.preventDefault();
        });
    });

    // ── Save, print, view source, developer tools, PrintScreen
    document.addEventListener('keydown', function (e) {
        var k = (e.key || '').toLowerCase(), mod = e.ctrlKey || e.metaKey;
        if (k === 'f12'
            || (mod && ['s', 'p', 'u'].indexOf(k) !== -1)
            || (mod && e.shiftKey && ['i', 'j', 'c'].indexOf(k) !== -1)
            || (e.metaKey && e.altKey && ['i', 'j', 'c'].indexOf(k) !== -1)) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true);
    document.addEventListener('keyup', function (e) {
        if ((e.key || '').toLowerCase() === 'printscreen') {
            pauseAll();
            try { navigator.clipboard && navigator.clipboard.writeText(''); } catch (err) {}
        }
    }, true);
})();
</script>
