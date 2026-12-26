@extends('layouts.user')
@section('content')
    <!--begin::Subheader-->
    <div class="subheader py-2 py-lg-6 subheader-transparent" id="kt_subheader">
        <div class="container d-flex align-items-center justify-content-between flex-wrap flex-sm-nowrap">
            <!--begin::Info-->
            <div class="d-flex align-items-center flex-wrap mr-1">
                <!--begin::Page Heading-->
                <div class="d-flex align-items-baseline flex-wrap mr-5">
                    <!--begin::Page Title-->
                    <h5 class="text-dark font-weight-bold my-1 mr-5">Question Answer</h5>
                    <!--end::Page Title-->
                    <!--begin::Breadcrumb-->
                    <ul class="breadcrumb breadcrumb-transparent breadcrumb-dot font-weight-bold p-0 my-2 font-size-sm">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{route('profile',session()->get('id'))}}" class="text-muted">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item text-muted">
                            <span  class="text-muted text-hover-info">Question Answer</span>
                        </li>
                    </ul>
                    <!--end::Breadcrumb-->
                </div>
                <!--end::Page Heading-->
            </div>
            <!--end::Info-->
            <!--begin::Toolbar-->
{{--            <div class="d-flex align-items-center">--}}
{{--                <!--begin::Actions-->--}}
{{--                <a href="#" class="btn btn-light-primary font-weight-bolder btn-sm">Actions</a>--}}
{{--                <!--end::Actions-->--}}
{{--                <!--begin::Dropdown-->--}}
{{--                <div class="dropdown dropdown-inline" data-toggle="tooltip" title="" data-placement="left" data-original-title="Quick actions">--}}
{{--                    <a href="#" class="btn btn-icon" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">--}}
{{--											<span class="svg-icon svg-icon-success svg-icon-2x">--}}
{{--												<!--begin::Svg Icon | path:/metronic/theme/html/demo7/dist/assets/media/svg/icons/Files/File-plus.svg-->--}}
{{--												<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24px" height="24px" viewBox="0 0 24 24" version="1.1">--}}
{{--													<g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">--}}
{{--														<polygon points="0 0 24 0 24 24 0 24"></polygon>--}}
{{--														<path d="M5.85714286,2 L13.7364114,2 C14.0910962,2 14.4343066,2.12568431 14.7051108,2.35473959 L19.4686994,6.3839416 C19.8056532,6.66894833 20,7.08787823 20,7.52920201 L20,20.0833333 C20,21.8738751 19.9795521,22 18.1428571,22 L5.85714286,22 C4.02044787,22 4,21.8738751 4,20.0833333 L4,3.91666667 C4,2.12612489 4.02044787,2 5.85714286,2 Z" fill="#000000" fill-rule="nonzero" opacity="0.3"></path>--}}
{{--														<path d="M11,14 L9,14 C8.44771525,14 8,13.5522847 8,13 C8,12.4477153 8.44771525,12 9,12 L11,12 L11,10 C11,9.44771525 11.4477153,9 12,9 C12.5522847,9 13,9.44771525 13,10 L13,12 L15,12 C15.5522847,12 16,12.4477153 16,13 C16,13.5522847 15.5522847,14 15,14 L13,14 L13,16 C13,16.5522847 12.5522847,17 12,17 C11.4477153,17 11,16.5522847 11,16 L11,14 Z" fill="#000000"></path>--}}
{{--													</g>--}}
{{--												</svg>--}}
{{--                                                <!--end::Svg Icon-->--}}
{{--											</span>--}}
{{--                    </a>--}}
{{--                    <div class="dropdown-menu dropdown-menu-md dropdown-menu-right p-0 m-0">--}}
{{--                        <!--begin::Navigation-->--}}
{{--                        <ul class="navi navi-hover">--}}
{{--                            <li class="navi-header font-weight-bold py-4">--}}
{{--                                <span class="font-size-lg">Choose Label:</span>--}}
{{--                                <i class="flaticon2-information icon-md text-muted" data-toggle="tooltip" data-placement="right" title="" data-original-title="Click to learn more..."></i>--}}
{{--                            </li>--}}
{{--                            <li class="navi-separator mb-3 opacity-70"></li>--}}
{{--                            <li class="navi-item">--}}
{{--                                <a href="#" class="navi-link">--}}
{{--														<span class="navi-text">--}}
{{--															<span class="label label-xl label-inline label-light-success">Customer</span>--}}
{{--														</span>--}}
{{--                                </a>--}}
{{--                            </li>--}}
{{--                            <li class="navi-item">--}}
{{--                                <a href="#" class="navi-link">--}}
{{--														<span class="navi-text">--}}
{{--															<span class="label label-xl label-inline label-light-danger">Partner</span>--}}
{{--														</span>--}}
{{--                                </a>--}}
{{--                            </li>--}}
{{--                            <li class="navi-item">--}}
{{--                                <a href="#" class="navi-link">--}}
{{--														<span class="navi-text">--}}
{{--															<span class="label label-xl label-inline label-light-warning">Suplier</span>--}}
{{--														</span>--}}
{{--                                </a>--}}
{{--                            </li>--}}
{{--                            <li class="navi-item">--}}
{{--                                <a href="#" class="navi-link">--}}
{{--														<span class="navi-text">--}}
{{--															<span class="label label-xl label-inline label-light-primary">Member</span>--}}
{{--														</span>--}}
{{--                                </a>--}}
{{--                            </li>--}}
{{--                            <li class="navi-item">--}}
{{--                                <a href="#" class="navi-link">--}}
{{--														<span class="navi-text">--}}
{{--															<span class="label label-xl label-inline label-light-dark">Staff</span>--}}
{{--														</span>--}}
{{--                                </a>--}}
{{--                            </li>--}}
{{--                            <li class="navi-separator mt-3 opacity-70"></li>--}}
{{--                            <li class="navi-footer py-4">--}}
{{--                                <a class="btn btn-clean font-weight-bold btn-sm" href="#">--}}
{{--                                    <i class="ki ki-plus icon-sm"></i>Add new</a>--}}
{{--                            </li>--}}
{{--                        </ul>--}}
{{--                        <!--end::Navigation-->--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--                <!--end::Dropdown-->--}}
{{--            </div>--}}
            <!--end::Toolbar-->
        </div>
    </div>
    <!--end::Subheader-->

    <!--begin::Entry-->
    <div class="d-flex flex-column-fluid">
        <!--begin::Container-->
        <div class="container">
            <div class="card card-custom">
                <div class="card-body">
                    <!--begin: Datatable-->
                    <style>
                        .green_text {
                            color: green;
                        }

                        .red_text {
                            color: red;
                        }

                        .bold {
                            font-weight: bold;
                        }

                        .text-center {
                            text-align: center;
                        }

                        .result_text {
                            line-height: 25px;
                            font-size: 16px;
                            margin: 0px;
                        }

                        .result_column {
                            padding: 8px 0px;
                            border-bottom: 3px solid #cfcfcf;
                        }

                        .answer_details {
                            margin: 15px 0px 0px 0px;
                        }

                        .alert {
                            position: relative;
                            padding: 0.05rem 1.25rem;
                            margin-bottom: 1rem;
                            border: 1px solid transparent;
                            border-radius: .25rem;
                        }

                        .alert-danger {
                            background-color: #fef4f4 !important;
                            border-color: #f3817f !important;
                            color: #ef5350;
                            margin-top: 0px;
                        }

                    </style>
                    <div class="container">
                        <div class="row">
                            <div class="col-md-12">
                                <form method="post" action="{{url('/answerQuestionModeltest')}}">
                                    @csrf
                                    <div id="accordion" role="tablist" aria-multiselectable="true" class="m-b-20">
                                        <div class="card-box">
                                            <div class="takkkk text-center" style="margin-top:80px">

                                                <h2>Total Marks:
                                                    <button type="button" class="btn btn-primary">{{$modelTest->exam_in_minutes}}</button>
                                                </h2>
                                                <h2>Obtained Marks:
                                                    <button type="button" class="btn btn-danger">{{$modelTestAnswer->point}}</button>
                                                </h2>
                                                <hr>
                                            </div>
                                            <div class="row">
                                                {{--@if($modelTest->questions->count() > 0) --}}

                                                @foreach($modelTest->questions as $key=> $data)
                                                    <input type="text" hidden="" value="{{$data->id}}"
                                                           name="questions[{{$key}}][questionId]">
                                                    <div class="col-md-6" style="margin-bottom: 25px;">
                                                        <label><h5><b style="font-family: SutonnyMJ">{{$key+1}}. </b>{{$data->question}}
                                                            </h5></label>
                                                        @php
                                                            $options = App\Option::where('question_id',$data->id)->get();
                                                        @endphp

                                                        @foreach ($options as $keyOpt => $option)
                                                            @php
                                                                $check_right_ans = App\Modeltest_answer_detail::where('modeltest_id',$modelTest->id)->where('modeltest_answer_id',$modelTestAnswer->id)->where('question_id',$data->id)->where('answered_option_id',$option->id)->first();
                                                            @endphp

                                                            <div class="row">
                                                                <div class="col-md-12" style=" margin-bottom: -16px;">
                                                                    <div
                                                                        class="radio radio-primary alert   {{$check_right_ans['answered_option_id'] == $option->id ?  $option->correct_or_not == 1 ? 'alert-success' : 'alert-danger' :'' }}">
                                                                        <input type='{{$data->is_multi == 1 ? "checkbox" : 'radio'}}'
                                                                               {{$check_right_ans['answered_option_id'] == $option->id ? 'checked disabled':'disabled' }}  class="option_radio"
                                                                               name="questions[{{$key}}][option][{{$data->is_multi == 1 ? $keyOpt : $key }}]"
                                                                               value="{{$option->id}}" id="option1">
                                                                        <label
                                                                            style="margin: 0px;">{!! \App\Support\RichText::option($option->option) !!} {{$check_right_ans['answered_option_id'] == $option->id ? '*':'' }}</label>
                                                                    </div>

                                                                </div>
                                                            </div>
                                                        @endforeach
                                                        @php
                                                            $options_right_ans = App\Option::where('question_id',$data->id)->where('correct_or_not',1)->get();
                                                        @endphp
                                                        <p>Details- {{$data->detailss}}</p>
                                                        <h5 style="font-size: 14px; font-weight: 800;margin-top: 21px;">Correct Ans</h5>
                                                        @foreach ($options_right_ans as $rightKey => $right_ans)
                                                            <div class="row">
                                                                <div class="col-md-12 ">
                                                                    <div class="radio radio-primary"
                                                                         style="margin-left: 14px; font-size: 16px;">
                                                                        {{$rightKey+1}}. {!! \App\Support\RichText::option($right_ans->option) !!}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </div>
                                            {{--@endif--}}
                                        </div>
                                    </div>

                                </form>
                            </div>
                        </div>
                    </div>
                    <!--end: Datatable-->
                </div>
            </div>

        </div>
        <!--end::Container-->
    </div>
    <!--end::Entry-->

@endsection
