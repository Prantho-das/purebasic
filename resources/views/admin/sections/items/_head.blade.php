{{-- Header bar of one repeatable item: "#n label" + move / remove buttons. Numbers are filled in by JS. --}}
<div class="cms-item-head">
    <strong>{{ $label }} <span class="cms-item-num"></span></strong>
    <button type="button" class="cms-icon-btn cms-up" title="Move up"><i class="fas fa-arrow-up"></i></button>
    <button type="button" class="cms-icon-btn cms-down" title="Move down"><i class="fas fa-arrow-down"></i></button>
    <button type="button" class="cms-icon-btn danger cms-remove" title="Remove"><i class="fas fa-trash-alt"></i></button>
</div>
