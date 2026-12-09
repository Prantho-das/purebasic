@extends('layouts.admin')
@section('content')
<div id="content-wrapper">
      <div class="container-fluid">
        <div class="card mb-3">
          <div class="card-header">
            <div class="row">
              <div class="col-md-10">
                Model test
              </div>
              <div class="col-md-2 align-right btn btn-primary">
                <a href="{{url('/admin/add/model')}}" style="color: #fff;">Add Modeltest</a>
              </div>
            </div>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-12">
                   @if(session()->has('update'))
              <script>
                Swal.fire({
                  position: 'top-end',
                  icon: 'success',
                  title: 'Modeltest Updateed',
                  showConfirmButton: false,
                  timer: 1500
                    })
              </script>
              @endif

              @if(session()->has('delete'))
              <script>
                Swal.fire({
                  position: 'top-end',
                  icon: 'success',
                  title: 'Modeltest daleted',
                  showConfirmButton: false,
                  timer: 1500
                    })
              </script>
              @endif
              <div class="table-responsive">
                <table class="table table-bordered dataTable"  width="100%">
                    <thead>
                        <tr role="row">
                            <th>Model test</th>
                            <th>time</th>
                            <th style="width:200px;">Manage</th>
                        </tr>
                    </thead>
                    <tbody>
                      @foreach($model as $data)
                        <tr>
                            <td>{{str_limit($data->name,70)}}</td>
                            <td>{{$data->created_at}}</td>
                            <td>
                              <a href="{{url('/admin/add_questions/'.$data->id)}}" class="btn btn-info" title="add"><i class="fas fa-clipboard-list"></i></a>
                               <a href="{{url('/admin/view/modeltest/'.$data->id)}}" class="btn btn-success" title="view"></a>
                            <a href="{{url('/admin/edit/modeltest/'.$data->id)}}" class="btn btn-info" title="edit"><i class="fas fa-pencil-alt"></i></a>
                            <a data-post data-confirm="Delete this exam? This cannot be undone." href="{{url('/admin/delete/modeltest/'.$data->id)}}" class="btn btn-danger" title="trash"><i class="fas fa-trash"></i></a>
                            
                            
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
              </div>
              </div>
            </div>
          </div>
          <div class="card-footer small text-muted"></div>
        </div>
      </div>
    </div>
  </div>
  <a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
  </a>
@endsection
