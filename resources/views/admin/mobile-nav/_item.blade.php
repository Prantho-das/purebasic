{{-- One bar item in the Mobile bar editor. Field names are set by the page script (data-f), in screen order. --}}
@php $uid = 'mn' . substr(md5(json_encode($it) . mt_rand()), 0, 8); @endphp
<div class="cms-item mn-item{{ $it['active'] ? '' : ' is-off' }}">
    <div class="cms-item-head">
        <span class="mn-item-icon" aria-hidden="true"></span>
        <strong><span class="cms-item-num"></span> <span class="mn-item-title">{{ $it['label'] ?: 'New item' }}</span><small class="mn-item-sub"></small></strong>
        <label class="cms-check mb-0 mr-2" title="Show this item">
            <input type="hidden" data-f="active" value="0">
            <input type="checkbox" data-f="active" value="1" @if ($it['active']) checked @endif> <span>Show</span>
        </label>
        <button type="button" class="cms-icon-btn" data-move="up" title="Move up" aria-label="Move up"><i class="fas fa-arrow-up"></i></button>
        <button type="button" class="cms-icon-btn" data-move="down" title="Move down" aria-label="Move down"><i class="fas fa-arrow-down"></i></button>
        <button type="button" class="cms-icon-btn" data-remove title="Remove" aria-label="Remove item"><i class="fas fa-trash-alt"></i></button>
    </div>
    <div class="cms-item-body">
        <div class="mn-grid">
            <div class="cms-field">
                <label class="cms-label" for="{{ $uid }}-dest">Opens</label>
                <select id="{{ $uid }}-dest" class="form-control" data-f="dest">
                    @foreach (\App\Support\MobileNav::DESTINATIONS as $key => $d)
                        <option value="{{ $key }}" @if ($it['dest'] === $key) selected @endif>{{ $d[0] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cms-field">
                <label class="cms-label" for="{{ $uid }}-show">Show to</label>
                <select id="{{ $uid }}-show" class="form-control" data-f="show">
                    @foreach (\App\Support\MobileNav::AUDIENCES as $key => $label)
                        <option value="{{ $key }}" @if ($it['show'] === $key) selected @endif>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cms-field mn-wide mn-url-field" @if ($it['dest'] !== 'custom') hidden @endif>
                <label class="cms-label" for="{{ $uid }}-url">Link</label>
                <input id="{{ $uid }}-url" type="text" class="form-control" data-f="url" maxlength="500" value="{{ $it['url'] }}" placeholder="/books or https://…">
            </div>
            <div class="cms-field">
                <label class="cms-label" for="{{ $uid }}-label">Label</label>
                <input id="{{ $uid }}-label" type="text" class="form-control" data-f="label" maxlength="16" value="{{ $it['label'] }}" placeholder="Exams" required>
            </div>
            <div class="cms-field">
                <label class="cms-label" for="{{ $uid }}-icon">Icon</label>
                <div class="mn-icon-pick">
                    <span class="mn-ico" data-ico="icon"></span>
                    <select id="{{ $uid }}-icon" class="form-control" data-f="icon">
                        @foreach (\App\Support\MobileNav::ICONS as $key => $icon)
                            <option value="{{ $key }}" @if ($it['icon'] === $key) selected @endif>{{ $icon[0] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="cms-field">
                <label class="cms-label" for="{{ $uid }}-label_in">Label after login <span class="cms-hint d-inline">(optional)</span></label>
                <input id="{{ $uid }}-label_in" type="text" class="form-control" data-f="label_in" maxlength="16" value="{{ $it['label_in'] }}" placeholder="Same label">
            </div>
            <div class="cms-field">
                <label class="cms-label" for="{{ $uid }}-icon_in">Icon after login</label>
                <div class="mn-icon-pick">
                    <span class="mn-ico" data-ico="icon_in"></span>
                    <select id="{{ $uid }}-icon_in" class="form-control" data-f="icon_in">
                        <option value="">Same icon</option>
                        @foreach (\App\Support\MobileNav::ICONS as $key => $icon)
                            <option value="{{ $key }}" @if ($it['icon_in'] === $key) selected @endif>{{ $icon[0] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>
