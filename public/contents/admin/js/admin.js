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
    window.adRichText = function (root) {
        if (!$.fn.summernote) { return; }
        $(root || document).find('textarea[data-rich-text]').addBack('textarea[data-rich-text]').each(function () {
            var $t = $(this);
            if ($t.data('rt-ready')) { return; }
            $t.data('rt-ready', true);
            $t.summernote({
                height: parseInt($t.attr('data-rich-text'), 10) || 180,
                toolbar: richToolbar,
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
