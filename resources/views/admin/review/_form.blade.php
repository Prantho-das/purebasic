{{-- Shared by add/edit. Needs $data (Problem, may be unsaved). --}}
@php $isNew = !$data->exists; @endphp
<div class="row">
    <div class="col-lg-8">
        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-comment-dots"></i> Review</h2>
            <div class="cms-field">
                <label for="name">Student name <span class="cms-req">*</span></label>
                <input type="text" id="name" name="name" class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" value="{{ old('name', $data->name) }}" required maxlength="255" autofocus>
                @if ($errors->has('name'))<div class="cms-error">{{ $errors->first('name') }}</div>@endif
            </div>
            <div class="cms-field mb-0">
                <label for="review">What they said <span class="cms-req">*</span></label>
                <textarea id="review" name="review" rows="6" maxlength="5000" class="form-control {{ $errors->has('review') ? 'is-invalid' : '' }}" required>{{ old('review', $data->review) }}</textarea>
                @if ($errors->has('review'))<div class="cms-error">{{ $errors->first('review') }}</div>@else<div class="cms-hint">Keep it short and genuine — 2 to 4 sentences read best.</div>@endif
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-image"></i> Photo</h2>
            <div class="cms-image">
                <div class="cms-image-preview round lg" id="photo-preview">
                    @if ($data->photo)<img src="{{ asset('uploads/review/' . $data->photo) }}" alt="">@else<i class="fas fa-user"></i>@endif
                </div>
                <div class="cms-image-body">
                    <input type="file" name="photo" accept="image/*" data-preview="#photo-preview" aria-label="Photo">
                    <div class="cms-hint">Optional. JPG or PNG, up to 2 MB.</div>
                    @if ($errors->has('photo'))<div class="cms-error">{{ $errors->first('photo') }}</div>@endif
                </div>
            </div>
        </div>
    </div>
</div>
<div class="cms-savebar">
    <a href="{{ url('/admin/all/review') }}" class="btn btn-light">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> {{ $isNew ? 'Add review' : 'Save changes' }}</button>
</div>
