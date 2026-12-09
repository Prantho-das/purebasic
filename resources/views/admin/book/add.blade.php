@extends('layouts.admin')
@section('content')
<div id="content-wrapper">

      <div class="container-fluid">
        <div class="card mb-3">
          <div class="card-header">
            <div class="row">
              <div class="col-md-10">
                <a href="{{url('/admin/all/books')}}">Books</a> / Add book
              </div>
            </div>
          </div>
          <div class="card-body">
            <form action="{{url('/admin/add/book')}}" method="post" enctype="multipart/form-data">
              @csrf
                  <div class="form-group">
                    <label for="book-title" class="form-control-label">Title <span class="text-danger">*</span></label>
                    <input type="text" id="book-title" name="title" value="{{ old('title') }}" maxlength="255" required
                        class="form-control{{ $errors->has('title') ? ' is-invalid' : '' }}" placeholder="e.g. Dental Basics Question Bank">
                    @if ($errors->has('title'))
                        <span class="invalid-feedback" role="alert"><strong>{{ $errors->first('title') }}</strong></span>
                    @endif
                  </div>
                  <div class="form-group">
                    <label for="book-photo" class="form-control-label">Photo <span class="text-danger">*</span></label>
                    <input type="file" id="book-photo" name="photo" accept="image/*" required class="form-control{{ $errors->has('photo') ? ' is-invalid' : '' }}">
                    <small class="form-text text-muted">JPG, PNG, GIF or WebP, up to 2 MB.</small>
                    @if ($errors->has('photo'))
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $errors->first('photo') }}</strong>
                        </span>
                    @endif
                  </div>

                  <button type="submit" class="btn btn-primary btn-sm">
                      <i class="fa fa-dot-circle-o"></i> Submit
                  </button>
              </form>
          </div>
          <div class="card-footer small text-muted">Updated yesterday at 11:59 PM</div>
        </div>

      </div>

    </div>

  </div>
  <a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
  </a>
@endsection



            
