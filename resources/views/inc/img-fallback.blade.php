{{-- Shows a placeholder for any image that fails to load (missing file, empty src, broken URL).
     Placed in <head> so it also catches images that fail while the page is still loading. --}}
<script>
    (function () {
        var placeholder = @json(asset('assets/images/placeholder.svg'));

        function useFallback(img) {
            if (!img || img.tagName !== 'IMG' || img.dataset.fallbackApplied) return;
            img.dataset.fallbackApplied = '1'; // stop a loop if the placeholder itself fails
            img.removeAttribute('srcset');
            img.src = placeholder;
        }

        // Image errors don't bubble, so listen in the capture phase. This also covers images added later (sliders, AJAX).
        window.addEventListener('error', function (e) { useFallback(e.target); }, true);

        // Catch images with no src at all, or ones that broke before the listener was ready.
        document.addEventListener('DOMContentLoaded', function () {
            var imgs = document.getElementsByTagName('img');
            for (var i = 0; i < imgs.length; i++) {
                var img = imgs[i], src = img.getAttribute('src');
                if (!src || !src.trim()) { useFallback(img); continue; }
                // SVGs without a width can report 0 even when they loaded fine, so skip them here.
                if (img.complete && img.naturalWidth === 0 && !/\.svg(\?|#|$)/i.test(src)) useFallback(img);
            }
        });
    })();
</script>
