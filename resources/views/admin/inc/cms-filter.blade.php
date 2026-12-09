{{-- Instant client-side filtering: <input data-filter="#table-id">, optional <span data-count-for="#table-id">. --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[data-filter]').forEach(function (input) {
        var table = document.querySelector(input.dataset.filter);
        if (!table) return;
        var rows = table.querySelectorAll('tbody tr');
        var counter = document.querySelector('[data-count-for="' + input.dataset.filter + '"]');
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase(), shown = 0;
            rows.forEach(function (row) {
                var hit = !q || row.textContent.toLowerCase().indexOf(q) !== -1;
                row.style.display = hit ? '' : 'none';
                if (hit) shown++;
            });
            if (counter) counter.textContent = shown;
        });
    });
});
</script>
