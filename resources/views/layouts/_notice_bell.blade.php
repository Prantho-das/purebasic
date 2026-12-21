{{-- Header bell: the logged-in student's course notices. Needs $noticeBell (App\Support\StudentNotices::summary) and $where (desktop|mobile). --}}
@php
    $nb = $noticeBell;
    $count = $nb['unread'] > 99 ? '99+' : $nb['unread'];
@endphp
<div class="nb nb--{{ $where }}" data-nb>
    <button type="button" class="nb__btn" aria-haspopup="true" aria-expanded="false" data-nb-btn
            aria-label="Notices{{ $nb['unread'] ? ', ' . $nb['unread'] . ' unread' : '' }}">
        <i class="fa-regular fa-bell" aria-hidden="true"></i>
        @if($nb['unread'])<span class="nb__badge" data-nb-badge>{{ $count }}</span>@endif
    </button>
    <div class="nb__panel" role="dialog" aria-label="Notices" data-nb-panel>
        <div class="nb__head">
            <div>
                <p class="nb__title">Notices</p>
                <p class="nb__sub" data-nb-sub>{{ $nb['unread'] ? $nb['unread'] . ' unread' : 'You’re all caught up' }}</p>
            </div>
            @if($nb['unread'])
                <button type="button" class="nb__mark" data-nb-read="{{ route('notices.readAll') }}">
                    <i class="fa-regular fa-check-double" aria-hidden="true"></i> Mark all as read</button>
            @endif
        </div>
        @if($nb['items']->isEmpty())
            <div class="nb__empty">
                <span class="nb__empty-icon"><i class="fa-regular fa-bell-slash" aria-hidden="true"></i></span>
                <p class="nb__empty-title">No notices yet</p>
                <p class="nb__empty-text">Notices from your courses will appear here.</p>
            </div>
        @else
            <ul class="nb__list">
                @foreach($nb['items'] as $n)
                    <li>
                        <a href="{{ route('notice', $n->id) }}" class="nb__item {{ $n->unread ? 'is-unread' : '' }}">
                            <span class="nb__icon" aria-hidden="true"><i class="fa-regular fa-megaphone"></i></span>
                            <span class="nb__body">
                                <span class="nb__item-title">{{ $n->title }}</span>
                                @if($n->excerpt)<span class="nb__excerpt">{{ $n->excerpt }}</span>@endif
                                <span class="nb__meta">
                                    @if($n->course)<span class="nb__course">{{ $n->course }}</span>@endif
                                    @if($n->at)<span>{{ $n->at->diffForHumans() }}</span>@endif
                                </span>
                            </span>
                            @if($n->unread)<span class="nb__dot" aria-label="Unread"></span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('notices') }}" class="nb__all">See all notices @if($nb['total'] > $nb['items']->count())({{ $nb['total'] }})@endif <i class="fa-regular fa-arrow-right" aria-hidden="true"></i></a>
    </div>
</div>
