@extends('layouts.register')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/question-text.css') }}?v=1">



    <div class="row container" id="questionContainer">
        <div class="col-3">&nbsp</div>
        <div class="col-6">
            <div class="centerText">{{$modelTest->name}}</div>

            <form method="post" id="question_paper" action="{{url('/answerQuestionModeltest')}}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" value="{{$modelTest->id}}" name="modeltest_id">
                <input type="hidden" value="{{$modelTest->exam_pattern}}" name="modeltest_exam_pattern">
                <input type="hidden" value="{{$modelTest->exam_in_minutes}}" name="modeltest_total_mark">                
                <div class="row">

                    @foreach($modelTest->questions as $key=> $data)
                        <div class="question">
                            <input type="text" hidden="" value="{{$data->id}}"
                                   name="questions[{{$key}}][questionId]">
                            <div id="{{$key}}">
                                @if($data->is_multi==1)
                                    <label><h3><b>MCQ</b></h3></label>
                                    <div class="q-line"><b>{{$key+1}}.</b><div class="q-rich">{!! \App\Support\RichText::question($data->question) !!}</div></div>
                                @else
                                    <label><h3><b>SBA</b></h3></label>
                                    <div class="q-line"><b>{{$key+1}}.</b><div class="q-rich">{!! \App\Support\RichText::question($data->question) !!}</div></div>
                                @endif
    
                                @php
                                    $options = App\Option::where('question_id',$data->id)->get();
                                @endphp
                                @foreach ($options as $keyOpt => $option)
                                    <div class="row">
                                        <div>
                                                <input type='{{$data->is_multi == 1 ? "checkbox" : "radio"}}'
                                                       name="questions[{{$key}}][option][{{$data->is_multi == 1 ? $keyOpt : $key }}]"
                                                       value="{{$option->id}}" id="option1" style="display: inline;">
                                                <label class="questionOption" style="display: inline;">{!! \App\Support\RichText::option($option->option) !!}</label>
                                        </div>
                                    </div>
                                @endforeach
    
                            </div>
                        </div>
                    @endforeach
                </div>
            </form>
            
            <div>
                <button onclick="plusQuestion(-1)" class="previousButton">
                    Previous
                </button>

                <button class="finishButton" onclick="confirmSubmit()">
                    Finish
                </button>
                
                <button onclick="plusQuestion(1)" class="nextButton">
                    Next
                </button>
            </div>
                        
                
        </div>
    </div>

    <div class="row container">
        <div class="col-3">&nbsp</div>
        <div id="submitModal" class="modal col-6">
        
          <div class="modalContent">
            <p>Do you want to finish the exam ?</p>
            <button class="finishButton" onclick="submit()">
                Yes
            </button>
            <button class="finishButton" onclick="cancel()">
                No
            </button>
          </div>
        
        </div> 
    </div>


    <script>

        let questionIndex = 1;
        showQuestions(questionIndex);
        
        
        function plusQuestion(n) {
          showQuestions(questionIndex += n);
        }
        
        function showQuestions(n) {
          let i;
          let questions = document.getElementsByClassName("question");
        
          if (n > questions.length) {questionIndex = 1}
          if (n < 1) {questionIndex = questions.length}
          for (i = 0; i < questions.length; i++) {
            questions[i].style.display = "none";
          }
        
          questions[questionIndex-1].style.display = "block";
        }


        function confirmSubmit() {
            document.getElementById("questionContainer").style.display = "none";
            document.getElementById("submitModal").style.display = "block";
        }
        

        function cancel() {
            document.getElementById("questionContainer").style.display = "block";
            document.getElementById("submitModal").style.display = "none";
        }
        
        function submit() {
            document.getElementById("question_paper").submit();
        }        

    
    </script>
@endsection
