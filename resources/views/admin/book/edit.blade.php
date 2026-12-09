@extends('layouts.admin')
@section('content')
<div id="content-wrapper">
  <div class="container-fluid">
    <div class="card mb-3">
      <div class="card-header">
        <a href="{{ route('book.index') }}">Books</a> / Edit book
      </div>
      <div class="card-body">
        @if (!empty($needsMigration))
          <div class="alert alert-warning">
            <strong>Database update needed.</strong> Book titles can be saved only after running
            <code>php artisan migrate</code> on this server.
          </div>
        @endif
        <form action="{{ route('book.update', $book->id) }}" method="post" enctype="multipart/form-data">
          @csrf
          <div class="row">
            <div class="col-md-8">
              <div class="form-group">
                <label for="book-title" class="form-control-label">Title <span class="text-danger">*</span></label>
                <input type="text" id="book-title" name="title" value="{{ old('title', $book->title) }}" maxlength="255" required
                    class="form-control{{ $errors->has('title') ? ' is-invalid' : '' }}" placeholder="e.g. Dental Basics Question Bank">
                @if ($errors->has('title'))
                  <span class="invalid-feedback" role="alert"><strong>{{ $errors->first('title') }}</strong></span>
                @endif
                <small class="form-text text-muted">Shown on the homepage book cards.</small>
              </div>

              <div class="form-group">
                <label for="book-photo" class="form-control-label">Replace photo</label>
                <input type="file" id="book-photo" name="photo" accept="image/*"
                    class="form-control{{ $errors->has('photo') ? ' is-invalid' : '' }}">
                @if ($errors->has('photo'))
                  <span class="invalid-feedback" role="alert"><strong>{{ $errors->first('photo') }}</strong></span>
                @endif
                <small class="form-text text-muted">Optional. Leave empty to keep the current photo. JPG, PNG, GIF or WebP, up to 2 MB.</small>
              </div>

              <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
              <a href="{{ route('book.index') }}" class="btn btn-light btn-sm">Cancel</a>
            </div>
            <div class="col-md-4">
              <label class="form-control-label d-block">Current photo</label>
              <img src="{{ $book->image_url }}" alt="{{ $book->display_name }}" class="img-fluid rounded border">
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
