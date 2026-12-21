{{-- A student's devices (one device per student). Needs $s and $devices (newest first). --}}
@php
    $canManageDevices = \App\Support\AdminAccess::can(Auth::user(), 'students.manage');
    $hasAllowed = $devices->contains('status', \App\Support\StudentDevice::ALLOWED);
    $seen = function ($t) { return $t ? \Carbon\Carbon::parse($t)->diffForHumans() : '—'; };
    $icon = function ($label) {
        return preg_match('/iPhone|Android/i', $label) ? 'fa-mobile-alt' : (preg_match('/iPad/i', $label) ? 'fa-tablet-alt' : 'fa-desktop');
    };
@endphp
<section class="ad-card" aria-labelledby="dev-title">
    <div class="ad-card__head">
        <h2 class="ad-card__title" id="dev-title">Devices</h2>
        @if(!\App\Support\StudentDevice::enabled())
            @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Rule off'])
        @endif
    </div>
    @if($devices->isEmpty())
        @include('admin.components.empty-state', ['icon' => 'fa-mobile-alt', 'title' => 'No device yet',
            'text' => 'The first device the student signs in from becomes their device.'])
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
                                   data-confirm="Make {{ $d->label }} this student’s device?{{ $hasAllowed ? ' The device they use now is signed out.' : '' }}" data-confirm-label="Allow">Allow</a>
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
               data-confirm="Let the student use a new device? They are signed out now, and the next device they sign in from becomes their device." data-confirm-label="Allow a new device">
                <i class="fas fa-exchange-alt" aria-hidden="true"></i> Allow a new device</a>
            <p class="ad-cell-sub mb-0 mt-2">For a new phone or browser: the next device the student signs in from becomes theirs.</p>
        </div>
    @endif
</section>
