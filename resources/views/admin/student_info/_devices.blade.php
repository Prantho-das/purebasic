{{-- A student's devices (up to StudentDevice::limit() allowed). Needs $s and $devices (newest first). --}}
@php
    $canManageDevices = \App\Support\AdminAccess::can(Auth::user(), 'students.manage');
    $hasAllowed = $devices->contains('status', \App\Support\StudentDevice::ALLOWED);
    $devLimit = \App\Support\StudentDevice::limit();
    $allowedNow = $devices->where('status', \App\Support\StudentDevice::ALLOWED);
    $full = $allowedNow->count() >= $devLimit;
    $oldest = $allowedNow->sortBy('last_seen_at')->first();
    $seen = function ($t) { return $t ? \Carbon\Carbon::parse($t)->diffForHumans() : '—'; };
    $icon = function ($label) {
        return preg_match('/iPhone|Android/i', $label) ? 'fa-mobile-alt' : (preg_match('/iPad/i', $label) ? 'fa-tablet-alt' : 'fa-desktop');
    };
@endphp
<section class="ad-card" aria-labelledby="dev-title">
    <div class="ad-card__head">
        <h2 class="ad-card__title" id="dev-title">Devices <span class="ad-cell-sub">{{ $allowedNow->count() }} of {{ $devLimit }} allowed</span></h2>
        @if(!\App\Support\StudentDevice::enabled())
            @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Rule off'])
        @endif
    </div>
    @if($devices->isEmpty())
        @include('admin.components.empty-state', ['icon' => 'fa-mobile-alt', 'title' => 'No device yet',
            'text' => 'The first ' . \App\Support\StudentDevice::limitText($devLimit) . ' the student signs in from become theirs.'])
    @else
        <ul class="ad-dev">
            @foreach($devices as $d)
                <li class="ad-dev__item ad-dev__item--{{ $d->status }}">
                    <i class="fas {{ $icon($d->label) }} ad-dev__icon" aria-hidden="true"></i>
                    <div class="ad-dev__main">
                        <div class="ad-dev__name">{{ $d->label ?: 'Unknown device' }}
                            @if($d->status === 'allowed')
                                @include('admin.components.chip', ['tone' => 'success', 'label' => 'Allowed'])
                            @elseif($d->status === 'blocked')
                                @include('admin.components.chip', ['tone' => 'danger', 'label' => 'Blocked'])
                            @elseif($d->last_refused_at)
                                @include('admin.components.chip', ['tone' => 'warning', 'label' => 'Refused'])
                            @endif
                        </div>
                        <div class="ad-cell-sub">
                            @if($d->status === 'blocked' || ($d->status === 'other' && $d->last_refused_at))
                                Last tried {{ $seen($d->last_refused_at ?: $d->last_seen_at) }}
                            @else
                                Last used {{ $seen($d->last_seen_at) }}
                            @endif
                            @if($d->ip) · IP {{ $d->ip }}@endif
                        </div>
                        <div class="ad-cell-sub" title="{{ $d->user_agent }}">First seen {{ $d->first_seen_at ? \Carbon\Carbon::parse($d->first_seen_at)->format('j M Y') : '—' }}</div>
                    </div>
                    @if($canManageDevices)
                        <div class="ad-dev__actions">
                            @if($d->status === 'other')
                                <a data-post href="{{ route('admin.devices.action', [$s->id, $d->id, 'allow']) }}" class="btn btn-primary btn-sm"
                                   data-confirm="Allow {{ $d->label }} for this student?{{ $full && $oldest ? ' All ' . $devLimit . ' slots are taken, so ' . $oldest->label . ' (used least recently) is signed out.' : '' }}" data-confirm-label="Allow">Allow</a>
                            @endif
                            @if($d->status === 'blocked')
                                <a data-post href="{{ route('admin.devices.action', [$s->id, $d->id, 'unblock']) }}" class="btn btn-secondary btn-sm"
                                   data-confirm="Unblock {{ $d->label }}?" data-confirm-label="Unblock">Unblock</a>
                            @else
                                <a data-post href="{{ route('admin.devices.action', [$s->id, $d->id, 'block']) }}" class="btn btn-secondary btn-sm"
                                   data-confirm="Block {{ $d->label }}? It can no longer sign in to this account.{{ $d->status === 'allowed' ? ' The student is signed out there.' : '' }}" data-confirm-label="Block">Block</a>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    @if($canManageDevices && $hasAllowed)
        <div class="ad-dev__foot">
            <a data-post href="{{ route('admin.devices.release', $s->id) }}" class="btn btn-secondary btn-sm btn-block"
               data-confirm="Free all device slots? The student is signed out on every device, and the next {{ \App\Support\StudentDevice::limitText($devLimit) }} they sign in from become theirs." data-confirm-label="Free the slots">
                <i class="fas fa-exchange-alt" aria-hidden="true"></i> Allow new devices</a>
            <p class="ad-cell-sub mb-0 mt-2">For new phones or browsers: the next devices the student signs in from (up to {{ $devLimit }}) become theirs.</p>
        </div>
    @endif
</section>
