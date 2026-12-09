{{-- Tabs across one student's admin pages. Needs $s and $tab (overview, subscriptions, access, exams). --}}
<nav class="ad-tabs" aria-label="Student record">
    @foreach([
        'overview' => ['Overview', route('admin.student', $s->id)],
        'subscriptions' => ['Subscriptions', route('admin.student.subscriptions', $s->id)],
        'access' => ['Course access', route('admin.student.access', $s->id)],
        'exams' => ['Exams', route('admin.student.exams', $s->id)],
    ] as $key => $t)
        <a href="{{ $t[1] }}" @if($tab === $key) aria-current="page" @endif>{{ $t[0] }}</a>
    @endforeach
</nav>
