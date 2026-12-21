/* Purebasic admin shell: sidebar toggle, confirm dialog for data-post links, toasts. */
(function ($) {
    'use strict';

    // ---- mobile sidebar ----
    function setNav(open) {
        $('body').toggleClass('ad-nav-open', open);
        $('[data-ad-nav-toggle]').attr('aria-expanded', open ? 'true' : 'false');
    }
    $(document).on('click', '[data-ad-nav-toggle]', function () { setNav(!$('body').hasClass('ad-nav-open')); });
    $(document).on('click', '[data-ad-nav-close]', function () { setNav(false); });
    $(document).on('keydown', function (e) { if (e.key === 'Escape') { setNav(false); } });

    // ---- toasts: window.adToast('Saved', 'success'|'error') ----
    window.adToast = function (message, type) {
        type = type === 'error' ? 'error' : 'success';
        var icon = type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle';
        var $t = $('<div class="ad-toast" role="status"></div>').addClass('ad-toast--' + type);
        $t.append($('<i class="fas" aria-hidden="true"></i>').addClass(icon));
        $t.append($('<div></div>').text(message));
        var $close = $('<button type="button" class="ad-toast__close" aria-label="Dismiss">&times;</button>');
        $close.on('click', function () { $t.remove(); });
        $t.append($close);
        $('.ad-toasts').append($t);
        if (type === 'success') { setTimeout(function () { $t.fadeOut(200, function () { $t.remove(); }); }, 5000); }
    };

    // ---- data-post links ----
    // Links marked data-post change data, so they are sent as a POST form with the CSRF token
    // (the server does not accept them as GET). data-confirm asks first in a dialog; links that
    // already confirm with an inline onclick (and were cancelled) are respected.
    function submitAsPost(href) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = href;
        form.style.display = 'none';
        var token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        form.appendChild(token);
        document.body.appendChild(form);
        form.submit();
    }

    // pending: the link or form waiting for the dialog's answer.
    var pending = null;
    function go(target) {
        if (typeof target === 'function') { $('#ad-confirm').modal('hide'); target(); return; }
        if (target.tagName === 'FORM') { target.setAttribute('data-confirmed', '1'); target.submit(); }
        else { submitAsPost(target.href); }
    }

    // Forms (e.g. DELETE forms) can ask too: <form data-confirm="...">.
    $(document).on('submit', 'form[data-confirm]', function (e) {
        if (this.getAttribute('data-confirmed')) { return; }
        e.preventDefault();
        ask(this, this.getAttribute('data-confirm'));
    });

    $(document).on('click', 'a[data-post]', function (e) {
        if (e.isDefaultPrevented()) { return; }
        e.preventDefault();
        var link = this;
        var message = link.getAttribute('data-confirm');
        if (!message) { submitAsPost(link.href); return; }
        ask(link, message);
    });

    // The same dialog from a script: adAsk('Send 40 messages?', 'Send', function () { ... }).
    window.adAsk = function (message, label, onOk) {
        if (!$('#ad-confirm').length || !$.fn.modal) {      // no dialog on this page: fall back
            if (window.confirm(message)) { onOk(); }
            return;
        }
        ask({ textContent: label || '', title: '', getAttribute: function (n) { return n === 'data-confirm-label' ? label : null; } }, message);
        pending = onOk;
    };

    function ask(link, message) {

        var $dlg = $('#ad-confirm');
        if (!$dlg.length || !$.fn.modal) {           // no dialog on this page: fall back
            if (window.confirm(message)) { go(link); }
            return;
        }
        pending = link;
        var danger = /delete|remove|archive|reject|deactivate/i.test(message + ' ' + link.textContent + ' ' + (link.title || ''));
        $dlg.find('.ad-dialog__icon').toggleClass('ad-dialog__icon--neutral', !danger)
            .find('i').attr('class', danger ? 'fas fa-exclamation-triangle' : 'fas fa-question');
        $dlg.find('[data-ad-confirm-text]').text(message);
        $dlg.find('[data-ad-confirm-ok]')
            .toggleClass('ad-btn-danger-solid', danger).toggleClass('btn-primary', !danger)
            .text(link.getAttribute('data-confirm-label') || (danger ? 'Yes, continue' : 'Continue'))
            .prop('disabled', false);
        $dlg.modal('show');
    }
    $(document).on('click', '[data-ad-confirm-ok]', function () {
        if (!pending) { return; }
        $(this).prop('disabled', true);              // no double submits
        go(pending);
    });
    $(document).on('hidden.bs.modal', '#ad-confirm', function () { pending = null; });
    $(document).on('shown.bs.modal', '#ad-confirm', function () { $(this).find('[data-ad-confirm-ok]').trigger('focus'); });

    // ---- rich text: <textarea data-rich-text> ----
    // One editor for the whole admin (Summernote, already on every page) with a short toolbar.
    // The server cleans what is saved (App\Support\RichText), so pasted Word/web formatting is
    // reduced to headings, lists, bold/italic, links and tables. window.adRichText(el) sets up
    // editors added to the page later.
    var richToolbar = [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
        ['para', ['ul', 'ol']],
        ['insert', ['link', 'table', 'hr']],
        ['misc', ['undo', 'redo']]
    ];
    // data-rich-scripts: also superscript and subscript (Ca²⁺, H₂O)
    var richToolbarScripts = richToolbar.map(function (g) {
        return g[0] === 'font' ? ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']] : g;
    });
    window.adRichText = function (root) {
        if (!$.fn.summernote) { return; }
        $(root || document).find('textarea[data-rich-text]').addBack('textarea[data-rich-text]').each(function () {
            var $t = $(this);
            if ($t.data('rt-ready')) { return; }
            $t.data('rt-ready', true);
            $t.summernote({
                height: parseInt($t.attr('data-rich-text'), 10) || 180,
                toolbar: $t.is('[data-rich-scripts]') ? richToolbarScripts : richToolbar,
                styleTags: ['p', 'h3', 'h4', 'blockquote'],
                placeholder: $t.attr('placeholder') || '',
                disableDragAndDrop: true,           // no pasted images: they would be stored inline
                callbacks: {
                    onChange: function (html) { $t.val(html); },
                    onImageUpload: function () { window.adToast && window.adToast('Images aren’t supported here. Add a Google Drive link instead.', 'error'); }
                }
            });
            var $editor = $t.next('.note-editor');
            $editor.find('.note-editable').attr({ 'aria-label': $('label[for="' + this.id + '"]').text() || 'Text', 'role': 'textbox', 'aria-multiline': 'true' });
        });
    };
    // keep the textarea in step when the form is sent
    $(document).on('submit', 'form', function () {
        $(this).find('textarea[data-rich-text]').each(function () {
            var $t = $(this);
            if ($t.data('rt-ready')) { $t.val($t.summernote('isEmpty') ? '' : $t.summernote('code')); }
        });
    });
    $(function () { window.adRichText(document); });
})(jQuery);

// ---- searchable dropdowns: type to filter a <select> ----
// Every single-choice <select> with 10+ options (or any with data-searchable) gets a text box that
// filters its options as you type. The real <select> stays in the form (hidden), keeps its name,
// value, `required` and change events, so existing scripts and the server see no difference.
// Opt out with data-no-search. window.adCombo(root) sets up selects added later (also automatic).
(function () {
    var MIN_OPTIONS = 10, MAX_SHOWN = 300, uid = 0;

    function norm(t) {
        return String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
    }

    function wanted(sel) {
        if (sel.dataset.comboReady || sel.multiple || sel.size > 1) return false;
        if (sel.hasAttribute('data-no-search') || sel.classList.contains('select2-hidden-accessible')) return false;
        if (sel.closest('template, .dataTables_wrapper, .note-editor, .ad-combo')) return false;
        return sel.hasAttribute('data-searchable') || sel.options.length >= MIN_OPTIONS;
    }

    function enhance(sel) {
        if (!wanted(sel)) return;
        sel.dataset.comboReady = '1';
        var n = ++uid, listId = 'ad-combo-list-' + n;

        var wrap = document.createElement('div');
        wrap.className = 'ad-combo';
        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);

        var input = document.createElement('input');
        input.type = 'text';
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.className = sel.className.replace(/\bcustom-select\b/, 'form-control') + ' ad-combo__input';
        if (!/\bform-control\b/.test(input.className)) input.className += ' form-control';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', listId);
        input.id = (sel.id || 'ad-combo-' + n) + '-search';
        var label = sel.id ? document.querySelector('label[for="' + sel.id + '"]') : null;
        if (label) label.htmlFor = input.id;
        else if (sel.getAttribute('aria-label')) input.setAttribute('aria-label', sel.getAttribute('aria-label'));
        wrap.insertBefore(input, sel);

        sel.classList.add('ad-combo__native');
        sel.tabIndex = -1;
        sel.setAttribute('aria-hidden', 'true');

        var list = document.createElement('ul');
        list.className = 'ad-combo__list';
        list.id = listId;
        list.setAttribute('role', 'listbox');
        list.hidden = true;
        wrap.appendChild(list);

        var shown = [], active = -1;

        function selectedText() {
            var o = sel.options[sel.selectedIndex];
            return o && o.value !== '' ? o.text.trim() : '';
        }
        function placeholder() {
            var o = sel.options[0];
            return o && o.value === '' ? o.text.trim() : 'Type to search…';
        }
        function syncText() {
            input.value = selectedText();
            input.placeholder = placeholder();
            input.disabled = sel.disabled;
            wrap.style.display = sel.style.display === 'none' ? 'none' : '';
        }

        function render(query) {
            var words = norm(query).split(' ').filter(Boolean);
            list.innerHTML = '';
            shown = [];
            var lastGroup = null, count = 0;
            for (var i = 0; i < sel.options.length && count < MAX_SHOWN; i++) {
                var o = sel.options[i], text = o.text.trim();
                if (o.hidden) continue;
                var hay = norm(text);
                if (words.length && !words.every(function (w) { return hay.indexOf(w) !== -1; })) continue;
                var group = o.parentNode.tagName === 'OPTGROUP' ? o.parentNode.label : null;
                if (group && group !== lastGroup) {
                    var g = document.createElement('li');
                    g.className = 'ad-combo__group';
                    g.setAttribute('role', 'presentation');
                    g.textContent = group;
                    list.appendChild(g);
                }
                lastGroup = group;
                var li = document.createElement('li');
                li.className = 'ad-combo__opt' + (i === sel.selectedIndex ? ' is-selected' : '') + (o.disabled ? ' is-disabled' : '');
                li.id = listId + '-' + i;
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', i === sel.selectedIndex ? 'true' : 'false');
                if (o.disabled) li.setAttribute('aria-disabled', 'true');
                li.dataset.index = i;
                li.textContent = text || '\u00a0';
                list.appendChild(li);
                shown.push(li);
                count++;
            }
            if (!shown.length) {
                var none = document.createElement('li');
                none.className = 'ad-combo__none';
                none.setAttribute('role', 'presentation');
                none.textContent = 'No match';
                list.appendChild(none);
            }
            var start = shown.findIndex ? shown.findIndex(function (li) { return li.classList.contains('is-selected'); }) : -1;
            setActive(words.length ? 0 : start);
        }

        function setActive(i) {
            shown.forEach(function (li) { li.classList.remove('is-active'); });
            active = shown.length ? Math.max(-1, Math.min(i, shown.length - 1)) : -1;
            if (active >= 0) {
                shown[active].classList.add('is-active');
                input.setAttribute('aria-activedescendant', shown[active].id);
                var li = shown[active], top = li.offsetTop, bottom = top + li.offsetHeight;
                if (top < list.scrollTop) list.scrollTop = top;
                else if (bottom > list.scrollTop + list.clientHeight) list.scrollTop = bottom - list.clientHeight;
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        }

        function open(query) {
            render(query);
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }
        function close() {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        }
        function choose(li) {
            if (!li || li.classList.contains('is-disabled')) return;
            var i = +li.dataset.index;
            if (sel.selectedIndex !== i) {
                sel.selectedIndex = i;
                sel.dispatchEvent(new Event('input', { bubbles: true }));
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            }
            close();
            syncText();
        }

        input.addEventListener('focus', function () { syncText(); input.select(); });
        input.addEventListener('click', function () { if (list.hidden) open(''); });
        input.addEventListener('input', function () { open(input.value); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (list.hidden) { open(''); return; }
                setActive(active + (e.key === 'ArrowDown' ? 1 : -1));
            } else if (e.key === 'Enter') {
                if (!list.hidden) { e.preventDefault(); choose(shown[active]); }
            } else if (e.key === 'Escape') {
                if (!list.hidden) { e.preventDefault(); close(); syncText(); }
            } else if (e.key === 'Tab') {
                close();
            }
        });
        input.addEventListener('blur', function () {
            // Clearing the box picks the empty choice ("All", "— Choose —") when there is one.
            if (input.value.trim() === '' && sel.options[0] && sel.options[0].value === '' && sel.selectedIndex !== 0) {
                choose({ dataset: { index: 0 }, classList: { contains: function () { return false; } } });
            }
            close();
            syncText();
        });
        list.addEventListener('mousedown', function (e) { e.preventDefault(); });
        list.addEventListener('click', function (e) { choose(e.target.closest('.ad-combo__opt')); });

        sel.addEventListener('change', syncText);
        sel.addEventListener('invalid', function () { input.focus(); });
        if (sel.form) sel.form.addEventListener('reset', function () { setTimeout(syncText, 0); });
        new MutationObserver(syncText).observe(sel, { attributes: true, attributeFilter: ['style', 'disabled'], childList: true, subtree: true });
        syncText();
    }

    window.adCombo = function (root) {
        (root || document).querySelectorAll('select').forEach(enhance);
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.adCombo(document);
        // Selects added later (repeatable rows, AJAX content).
        new MutationObserver(function (records) {
            records.forEach(function (r) {
                r.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.tagName === 'SELECT') enhance(node);
                    else if (node.querySelectorAll) node.querySelectorAll('select').forEach(enhance);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    });
})();

// ---- date & time picker ----
// <input type="text" data-picker="date|datetime"> gets a calendar popover (and a time row for
// datetime). The field stays a plain text box: the value is written as "18/04/2021" or
// "18/04/2021, 9:00 PM" (the style most saved records already use), and can still be typed by hand.
// Nothing is changed until a day is picked. Native <input type="date"> fields open their own
// calendar on a click anywhere in the box.
(function () {
    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var DAYS = ['Sa', 'Su', 'Mo', 'Tu', 'We', 'Th', 'Fr'];   // week starts on Saturday (Bangladesh)
    var openPicker = null;

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function sameDay(a, b) { return a && b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate(); }

    // Reads "18/04/21", "18-04-2021", "2021-04-18" and an optional "9 pm" / "21:30" / "9:00 PM".
    function parse(text) {
        var t = String(text || '').trim(), m, d = null;
        if ((m = t.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/))) d = new Date(+m[1], m[2] - 1, +m[3]);
        else if ((m = t.match(/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{2}|\d{4})\b/))) {
            var y = +m[3]; if (y < 100) y += y < 70 ? 2000 : 1900;
            d = new Date(y, m[2] - 1, +m[1]);
            if (d.getMonth() !== m[2] - 1) d = null;            // 03/14/95 is not a valid day/month date
        }
        var time = null, tm = t.match(/(\d{1,2})(?::(\d{2}))?\s*([ap])\.?m\.?\s*$/i) || t.match(/\b(\d{1,2}):(\d{2})\s*$/);
        if (tm && (tm[3] || t.indexOf(',') !== -1 || /\s\d{1,2}:\d{2}$/.test(t))) {
            var h = +tm[1], min = +(tm[2] || 0);
            if (tm[3]) { h = h % 12 + (/p/i.test(tm[3]) ? 12 : 0); }
            if (h < 24 && min < 60) time = { h: h, m: min };
        }
        return { date: d && !isNaN(d) ? d : null, time: time };
    }

    function format(d, time) {
        var s = pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear();
        if (time) {
            var h12 = time.h % 12 || 12;
            s += ', ' + h12 + ':' + pad(time.m) + ' ' + (time.h < 12 ? 'AM' : 'PM');
        }
        return s;
    }

    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text != null) e.textContent = text;
        return e;
    }

    function enhance(input) {
        if (input.dataset.pickerReady) return;
        input.dataset.pickerReady = '1';
        var mode = input.dataset.picker === 'datetime' ? 'datetime' : 'date';
        input.autocomplete = 'off';
        input.setAttribute('aria-haspopup', 'dialog');

        var wrap = el('div', 'ad-picker');
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        var btn = el('button', 'ad-picker__btn');
        btn.type = 'button';
        btn.setAttribute('aria-label', mode === 'datetime' ? 'Pick date and time' : 'Pick a date');
        btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';
        wrap.appendChild(btn);

        var pop = el('div', 'ad-picker__pop');
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-label', btn.getAttribute('aria-label'));
        pop.hidden = true;
        wrap.appendChild(pop);

        var view, picked, time, withTime;

        function load() {
            var p = parse(input.value);
            picked = p.date;
            withTime = mode === 'datetime' && (p.time !== null || !input.value.trim());
            time = p.time || { h: 10, m: 0 };
            var base = picked || new Date();
            view = new Date(base.getFullYear(), base.getMonth(), 1);
        }

        function write() {
            if (!picked) return;
            input.value = format(picked, mode === 'datetime' && withTime ? time : null);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function render() {
            pop.innerHTML = '';
            var head = el('div', 'ad-picker__head');
            var prev = el('button', 'ad-picker__nav', '‹'); prev.type = 'button'; prev.setAttribute('aria-label', 'Previous month');
            var next = el('button', 'ad-picker__nav', '›'); next.type = 'button'; next.setAttribute('aria-label', 'Next month');
            var month = el('select', 'ad-picker__sel'); month.setAttribute('aria-label', 'Month'); month.dataset.noSearch = '';
            MONTHS.forEach(function (name, i) { var o = el('option', null, name); o.value = i; month.appendChild(o); });
            month.value = view.getMonth();
            var year = el('select', 'ad-picker__sel'); year.setAttribute('aria-label', 'Year'); year.dataset.noSearch = '';
            var thisYear = new Date().getFullYear();
            for (var y = Math.max(view.getFullYear(), thisYear + 5); y >= Math.min(view.getFullYear(), 1940); y--) {
                var o = el('option', null, y); o.value = y; year.appendChild(o);
            }
            year.value = view.getFullYear();
            head.appendChild(prev); head.appendChild(month); head.appendChild(year); head.appendChild(next);
            pop.appendChild(head);
            prev.onclick = function () { view.setMonth(view.getMonth() - 1); render(); };
            next.onclick = function () { view.setMonth(view.getMonth() + 1); render(); };
            month.onchange = function () { view.setMonth(+month.value); render(); };
            year.onchange = function () { view.setFullYear(+year.value); render(); };

            var grid = el('div', 'ad-picker__grid');
            grid.setAttribute('role', 'grid');
            DAYS.forEach(function (d) { grid.appendChild(el('span', 'ad-picker__dow', d)); });
            var first = (view.getDay() + 1) % 7;                 // Saturday = column 0
            for (var i = 0; i < first; i++) grid.appendChild(el('span'));
            var days = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate(), today = new Date();
            for (var day = 1; day <= days; day++) {
                var date = new Date(view.getFullYear(), view.getMonth(), day);
                var b = el('button', 'ad-picker__day', day);
                b.type = 'button';
                b.dataset.day = day;
                b.setAttribute('aria-label', day + ' ' + MONTHS[view.getMonth()] + ' ' + view.getFullYear());
                if (sameDay(date, today)) b.classList.add('is-today');
                if (sameDay(date, picked)) { b.classList.add('is-picked'); b.setAttribute('aria-pressed', 'true'); }
                b.tabIndex = sameDay(date, picked) || (!picked && sameDay(date, today)) ? 0 : -1;
                grid.appendChild(b);
            }
            grid.onclick = function (e) {
                var b = e.target.closest('.ad-picker__day');
                if (!b) return;
                picked = new Date(view.getFullYear(), view.getMonth(), +b.dataset.day);
                write();
                if (mode === 'date') { close(); input.focus(); } else render();
            };
            grid.onkeydown = function (e) {
                var b = e.target.closest('.ad-picker__day'), step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
                if (!b || !step) return;
                e.preventDefault();
                var d = new Date(view.getFullYear(), view.getMonth(), +b.dataset.day + step);
                if (d.getMonth() !== view.getMonth()) { view = new Date(d.getFullYear(), d.getMonth(), 1); render(); }
                var t = pop.querySelector('.ad-picker__day[data-day="' + d.getDate() + '"]');
                if (t) t.focus();
            };
            pop.appendChild(grid);

            if (mode === 'datetime') {
                var row = el('div', 'ad-picker__time');
                var lbl = el('label', 'ad-picker__check');
                var cb = el('input'); cb.type = 'checkbox'; cb.checked = withTime;
                lbl.appendChild(cb); lbl.appendChild(document.createTextNode(' Time'));
                row.appendChild(lbl);
                var hour = el('select', 'ad-picker__sel'); hour.setAttribute('aria-label', 'Hour'); hour.dataset.noSearch = '';
                for (var h = 1; h <= 12; h++) { var ho = el('option', null, h); ho.value = h; hour.appendChild(ho); }
                hour.value = time.h % 12 || 12;
                var min = el('select', 'ad-picker__sel'); min.setAttribute('aria-label', 'Minute'); min.dataset.noSearch = '';
                for (var m = 0; m < 60; m += 5) { var mo = el('option', null, pad(m)); mo.value = m; min.appendChild(mo); }
                if (time.m % 5) { var odd = el('option', null, pad(time.m)); odd.value = time.m; min.appendChild(odd); }
                min.value = time.m;
                var ap = el('select', 'ad-picker__sel'); ap.setAttribute('aria-label', 'AM or PM'); ap.dataset.noSearch = '';
                ['AM', 'PM'].forEach(function (x) { var o = el('option', null, x); o.value = x; ap.appendChild(o); });
                ap.value = time.h < 12 ? 'AM' : 'PM';
                [hour, min, ap].forEach(function (s) { s.disabled = !withTime; row.appendChild(s); });
                var upd = function () {
                    withTime = cb.checked;
                    time = { h: (+hour.value % 12) + (ap.value === 'PM' ? 12 : 0), m: +min.value };
                    [hour, min, ap].forEach(function (s) { s.disabled = !withTime; });
                    write();
                };
                [cb, hour, min, ap].forEach(function (s) { s.onchange = upd; });
                pop.appendChild(row);
            }

            var foot = el('div', 'ad-picker__foot');
            var todayBtn = el('button', 'ad-picker__link', 'Today'); todayBtn.type = 'button';
            todayBtn.onclick = function () {
                var n = new Date(); picked = new Date(n.getFullYear(), n.getMonth(), n.getDate());
                view = new Date(n.getFullYear(), n.getMonth(), 1); write(); render();
            };
            var clear = el('button', 'ad-picker__link', 'Clear'); clear.type = 'button';
            clear.onclick = function () {
                picked = null; input.value = '';
                input.dispatchEvent(new Event('change', { bubbles: true }));
                render();
            };
            var done = el('button', 'btn btn-primary btn-sm', 'Done'); done.type = 'button';
            done.onclick = function () { close(); input.focus(); };
            foot.appendChild(todayBtn); foot.appendChild(clear); foot.appendChild(done);
            pop.appendChild(foot);
        }

        function open() {
            if (input.disabled || input.readOnly) return;
            if (openPicker && openPicker !== close) openPicker();
            load(); render();
            pop.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            openPicker = close;
        }
        function close() {
            pop.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            if (openPicker === close) openPicker = null;
        }

        btn.addEventListener('click', function () { pop.hidden ? open() : close(); });
        input.addEventListener('click', function () { if (pop.hidden) open(); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' && pop.hidden) { e.preventDefault(); open(); var f = pop.querySelector('.ad-picker__day[tabindex="0"]'); if (f) f.focus(); }
            else if (e.key === 'Escape' || e.key === 'Tab') close();
        });
        input.addEventListener('input', function (e) { if (e.isTrusted && !pop.hidden) { load(); render(); } });
        pop.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.preventDefault(); close(); input.focus(); } });
        document.addEventListener('mousedown', function (e) { if (!pop.hidden && !wrap.contains(e.target)) close(); });
    }

    window.adPickers = function (root) {
        (root || document).querySelectorAll('input[data-picker]').forEach(enhance);
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.adPickers(document);
        // Native date fields: a click anywhere opens the browser's calendar, not only the small icon.
        document.addEventListener('click', function (e) {
            var i = e.target;
            if (i.tagName === 'INPUT' && /^(date|time|datetime-local|month)$/.test(i.type) && !i.readOnly && !i.disabled && i.showPicker) {
                try { i.showPicker(); } catch (err) { /* not allowed here; the icon still works */ }
            }
        });
    });
})();
