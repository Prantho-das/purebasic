/* Homepage, new design: mobile menu, Batch finder tabs and chips, hero track card. No dependencies. */
(function () {
    // Mobile menu
    var nav = document.querySelector('.pbh-nav');
    var menuBtn = document.querySelector('.pbh-menu-btn');
    if (nav && menuBtn) {
        var setMenu = function (open) {
            nav.classList.toggle('is-open', open);
            document.documentElement.classList.toggle('pbh-menu-open', open);
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        menuBtn.addEventListener('click', function () { setMenu(!nav.classList.contains('is-open')); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && nav.classList.contains('is-open')) { setMenu(false); menuBtn.focus(); }
        });

        // Arrow next to a menu item: show its links, one group open at a time
        nav.querySelectorAll('.pbh-sub-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var expand = btn.getAttribute('aria-expanded') !== 'true';
                nav.querySelectorAll('.pbh-sub-btn').forEach(function (b) {
                    var on = b === btn && expand;
                    b.setAttribute('aria-expanded', on ? 'true' : 'false');
                    b.parentNode.classList.toggle('is-expanded', on);
                });
            });
        });
        nav.querySelectorAll('.pbh-links a[href^="#"], .pbh-nav-actions a[href^="#"]').forEach(function (a) {
            a.addEventListener('click', function () { setMenu(false); });
        });
    }

    var finder = document.querySelector('[data-finder]');
    if (!finder) return;

    function apply() {
        var track = finder.dataset.track;
        var level = finder.dataset.level || 'all';

        finder.querySelectorAll('[data-set-track]').forEach(function (b) {
            b.setAttribute('aria-selected', b.dataset.setTrack === track ? 'true' : 'false');
        });
        finder.querySelectorAll('[data-for-track]').forEach(function (el) {
            el.hidden = el.dataset.forTrack !== track;
        });
        finder.querySelectorAll('.pbh-chips[data-for-track="' + track + '"] [data-set-level]').forEach(function (b) {
            b.setAttribute('aria-pressed', b.dataset.setLevel === level ? 'true' : 'false');
        });
        finder.querySelectorAll('.pbh-course').forEach(function (card) {
            var inTrack = (' ' + card.dataset.tracks + ' ').indexOf(' ' + track + ' ') !== -1;
            card.hidden = !(inTrack && (level === 'all' || card.dataset.level === level));
        });
        document.querySelectorAll('[data-pick-track]').forEach(function (a) {
            a.classList.toggle('is-on', a.dataset.pickTrack === track);
        });
    }

    function setTrack(key) {
        finder.dataset.track = key;
        finder.dataset.level = 'all';
        apply();
    }

    finder.addEventListener('click', function (e) {
        var tab = e.target.closest('[data-set-track]');
        if (tab) { setTrack(tab.dataset.setTrack); return; }
        var chip = e.target.closest('[data-set-level]');
        if (chip) { finder.dataset.level = chip.dataset.setLevel; apply(); }
    });

    document.querySelectorAll('[data-pick-track]').forEach(function (a) {
        a.addEventListener('click', function () { setTrack(a.dataset.pickTrack); });
    });
})();
