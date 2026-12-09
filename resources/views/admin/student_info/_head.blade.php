{{-- Compact header for a student's sub-pages: photo, name, ID line, tabs. Needs $s and $tab. --}}
<header class="ad-profile ad-profile--compact">
    <img class="ad-profile__photo" alt="" src="{{ $s->photo ? asset('uploads/user/' . $s->photo) : asset('assets/images/placeholder.svg') }}">
    <div class="ad-profile__main">
        <h1 class="ad-page-header__title">{{ $s->name ?: 'Student #' . $s->id }}</h1>
        <p class="ad-page-header__sub tabular">
            #{{ $s->id }}@if($s->student_id) · {{ $s->student_id }}@endif
            @if($s->mobile) · <a href="tel:{{ $s->mobile }}">{{ $s->mobile }}</a>@endif
            @if((string) $s->status === '0') · archived @endif
        </p>
    </div>
    <div class="ad-page-header__actions">
        <a href="{{ url('/admin/updateProfile/user/' . $s->id) }}" class="btn btn-secondary btn-sm">Edit profile</a>
    </div>
</header>
@include('admin.student_info._tabs')
