{{-- One menu item row + its children (recursive). Needs $item, $depth, $isFirst, $isLast (position among its siblings). --}}
@php
    $kids = $item->allChildren;
    $isLink = $item->link_type === 'custom';
    $target = $isLink ? ($item->custom_url ?: '#') : ($item->model_name ?: 'Page');
@endphp
<tr id="menu-{{ $item->id }}" class="{{ $item->is_active ? '' : 'cms-row-off' }}">
    <td class="cms-col-order">
        {{-- Move among siblings (same menu, same parent) --}}
        <div class="menu-move" style="padding-left: {{ $depth * 14 }}px">
            <form method="POST" action="{{ route('admin.menus.move', [$item->id, 'up']) }}">
                @csrf
                <button type="submit" class="cms-icon-btn" title="Move up" aria-label="Move {{ $item->name }} up" {{ $isFirst ? 'disabled' : '' }}><i class="fas fa-arrow-up"></i></button>
            </form>
            <form method="POST" action="{{ route('admin.menus.move', [$item->id, 'down']) }}">
                @csrf
                <button type="submit" class="cms-icon-btn" title="Move down" aria-label="Move {{ $item->name }} down" {{ $isLast ? 'disabled' : '' }}><i class="fas fa-arrow-down"></i></button>
            </form>
        </div>
    </td>
    <td>
        <div style="padding-left: {{ $depth * 26 }}px" class="d-flex align-items-center">
            @if ($depth)<i class="fas fa-level-up-alt fa-rotate-90 mr-2" style="color:var(--cms-faint);font-size:11px" aria-hidden="true"></i>@endif
            <div>
                <div class="strong">{{ $item->name }}</div>
                <div class="muted text-truncate" style="max-width:360px">
                    @if ($isLink)
                        <i class="fas fa-link" aria-hidden="true"></i> {{ $item->custom_url ?: 'No link' }}
                    @else
                        <i class="fas fa-file-alt" aria-hidden="true"></i> {{ $item->model_name }} page
                        @if ($item->url === '#')<span class="cms-badge cms-badge-warn ml-1">No page yet</span>@endif
                    @endif
                </div>
            </div>
        </div>
    </td>
    <td class="muted">{{ $kids->count() ? $kids->count() . ' sub-item' . ($kids->count() > 1 ? 's' : '') : '—' }}</td>
    <td>
        {{-- Who sees it: saved as soon as it is changed --}}
        <form method="POST" action="{{ route('admin.menus.visibility', $item->id) }}" class="menu-vis-form">
            @csrf
            <select name="visibility" class="form-control form-control-sm menu-vis-select is-{{ $item->visibility ?: 'all' }}" aria-label="Who sees {{ $item->name }}" onchange="this.form.submit()">
                @foreach (\App\Menu::VISIBILITY as $key => $v)
                    <option value="{{ $key }}" {{ ($item->visibility ?: 'all') === $key ? 'selected' : '' }}>{{ $v['short'] }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="btn btn-light btn-sm">Save</button></noscript>
        </form>
    </td>
    <td>
        <form method="POST" action="{{ route('admin.menus.toggle', $item->id) }}">
            @csrf
            <button type="submit" class="cms-switch {{ $item->is_active ? 'on' : '' }}" aria-pressed="{{ $item->is_active ? 'true' : 'false' }}"
                title="{{ $item->is_active ? 'Click to hide from the website' : 'Click to show on the website' }}">
                <i></i>{{ $item->is_active ? 'Shown' : 'Hidden' }}
            </button>
        </form>
    </td>
    <td class="cms-col-actions">
        <div class="cms-actions">
            @if ($depth < 2)
                <a href="{{ route('admin.menus.create', ['type' => $item->menu_type, 'parent' => $item->id]) }}" class="cms-icon-btn" title="Add sub-item" aria-label="Add sub-item to {{ $item->name }}"><i class="fas fa-plus"></i></a>
            @endif
            <a href="{{ route('admin.menus.edit', $item->id) }}" class="cms-icon-btn" title="Edit" aria-label="Edit {{ $item->name }}"><i class="fas fa-pen"></i></a>
            <form method="POST" action="{{ route('admin.menus.destroy', $item->id) }}"
                data-confirm-title="Delete menu item?"
                data-confirm="“{{ $item->name }}”{{ $kids->count() ? ' and its ' . $kids->count() . ' sub-item(s)' : '' }} will be removed from the website.">
                @csrf @method('DELETE')
                <button type="submit" class="cms-icon-btn danger" title="Delete" aria-label="Delete {{ $item->name }}"><i class="fas fa-trash-alt"></i></button>
            </form>
        </div>
    </td>
</tr>
@foreach ($kids as $child)
    @include('admin.menus._row', ['item' => $child, 'depth' => $depth + 1, 'isFirst' => $loop->first, 'isLast' => $loop->last])
@endforeach
