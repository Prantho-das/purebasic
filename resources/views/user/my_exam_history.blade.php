@extends('layouts.register')

{{--
    Exam history, styled like the student profile page (student-profile.css).
    Data from WebsiteController@my_exam_history: $point (paginated results with ->modeltest), $studentId.
--}}

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/css/student-profile.css') }}">

    <div class="student-profile-page exam-history-page">
        <div class="profile-body">
            <div class="container">

                <div class="eh-head">
                    <div>
                        <a class="eh-back" href="{{ url('/student/profile/' . $studentId) }}"><i class="fa-regular fa-arrow-left"></i> Dashboard</a>
                        <h1 class="eh-title">Exam history</h1>
                        <p class="eh-sub">
                            @if ($point->total())
                                {{ $point->total() }} {{ \Illuminate\Support\Str::plural('exam', $point->total()) }} · newest first
                            @else
                                Your results show here after you submit an exam.
                            @endif
                        </p>
                    </div>
                    <a class="course-action-btn btn-lecture eh-take" href="{{ url('/exam/user/' . $studentId) }}"><i class="fa-regular fa-file-pen"></i> Take an exam</a>
                </div>

                @if ($point->total() === 0)
                    <div class="profile-card">
                        <div class="profile-card-body eh-empty">
                            <i class="fa-regular fa-file-pen"></i>
                            <h5>No exam results yet</h5>
                            <p>Take an exam and your marks, solve sheet and merit list will be here.</p>
                        </div>
                    </div>
                @else
                    @include('user.partials.exam_result_summary')
                    <div class="eh-list">
                        @foreach ($point as $data)
                            @include('user.partials.exam_result_card', ['data' => $data])
                        @endforeach
                    </div>

                    @if ($point->hasPages())
                        <div class="eh-pages">{{ $point->links() }}</div>
                    @endif
                @endif

            </div>
        </div>
    </div>

    @include('user.partials.exam_result_styles')
    <style>
        .exam-history-page .eh-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; margin-bottom: 22px; }
        .exam-history-page .eh-back { font-size: 13px; font-weight: 600; color: #02b3e4; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 6px; }
        .exam-history-page .eh-back:hover { color: #0187ad; }
        .exam-history-page .eh-title { font-size: 26px; font-weight: 700; color: #1a2b3c; margin: 0; }
        .exam-history-page .eh-sub { font-size: 13px; color: #6c757d; margin: 4px 0 0; }
        .exam-history-page .eh-take { padding: 9px 16px; font-size: 14px; }
        .exam-history-page .eh-empty { text-align: center; padding: 40px 20px; }
        .exam-history-page .eh-empty i { font-size: 34px; color: #02b3e4; margin-bottom: 10px; }
        .exam-history-page .eh-empty p { color: #6c757d; margin: 6px 0 0; }
        .exam-history-page .eh-pages { margin-top: 22px; display: flex; justify-content: center; }
        @media (max-width: 767px) {
            .exam-history-page .eh-take { width: 100%; justify-content: center; }
            .exam-history-page .eh-title { font-size: 22px; }
        }
    </style>
@endsection
