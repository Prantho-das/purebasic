{{-- Shared behaviour for the auth pages: password show/hide, no double submit. --}}
<script>
(function () {
    document.querySelectorAll('[data-au-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-au-toggle'));
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });
    document.querySelectorAll('form[data-au-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var b = form.querySelector('[type=submit]');
            if (b) { setTimeout(function () { b.disabled = true; }, 0); }
        });
    });
})();
</script>
