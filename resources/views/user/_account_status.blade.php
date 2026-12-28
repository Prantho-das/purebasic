{{-- The student's account status as a badge (profile: Quick Overview and Personal Information). --}}
@if ($profile->status == 1)
    <span class="profile-status-badge badge-active"><span class="dot"></span> Active</span>
@elseif ($profile->is_approve == 0)
    <span class="profile-status-badge badge-pending"><span class="dot"></span> Pending</span>
@else
    <span class="profile-status-badge badge-inactive"><span class="dot"></span> Inactive</span>
@endif
