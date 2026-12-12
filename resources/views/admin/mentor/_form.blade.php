{{-- Shared by add/edit. Needs $data (Mentor, may be unsaved). --}}
@php $isNew = !$data->exists; @endphp
<div class="row">
    <div class="col-lg-8">
        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-user"></i> Profile</h2>
            <p class="cms-card-desc">Shown on mentor cards on the website.</p>
            <div class="cms-field">
                <label for="name">Full name <span class="cms-req">*</span></label>
                <input type="text" id="name" name="name" class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" value="{{ old('name', $data->name) }}" placeholder="e.g. Dr. Ayesha Rahman" required maxlength="255" autofocus>
                @if ($errors->has('name'))<div class="cms-error">{{ $errors->first('name') }}</div>@endif
            </div>
            <div class="cms-field{{ \App\Mentor::hasSerial() ? '' : ' mb-0' }}">
                <label for="designation">Designation <span class="cms-req">*</span></label>
                <textarea id="designation" name="designation" rows="3" data-rich-text="140" class="form-control {{ $errors->has('designation') ? 'is-invalid' : '' }}" placeholder="e.g. BDS, FCPS Part II, Oral &amp; Maxillofacial Surgery">{{ old('designation', \App\Support\RichText::show($data->designation)) }}</textarea>
                <div class="cms-hint">Bold, italic, lists and links are kept. Use a new line for each degree or post.</div>
                @if ($errors->has('designation'))<div class="cms-error">{{ $errors->first('designation') }}</div>@endif
            </div>
            @if (\App\Mentor::hasSerial())
                <div class="cms-field mb-0 mt-3">
                    <label for="serial">Order <span class="muted">(optional)</span></label>
                    <input type="number" id="serial" name="serial" min="1" max="9999" step="1" inputmode="numeric" style="max-width:140px"
                        class="form-control {{ $errors->has('serial') ? 'is-invalid' : '' }}" value="{{ old('serial', $data->serial) }}" aria-describedby="serial-hint">
                    <div class="cms-hint" id="serial-hint">1 is shown first on the website. Mentors without a number come after the numbered ones.</div>
                    @if ($errors->has('serial'))<div class="cms-error">{{ $errors->first('serial') }}</div>@endif
                </div>
            @endif
        </div>
    </div>
    <div class="col-lg-4">
        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-image"></i> Photo @if ($isNew)<span class="cms-req">*</span>@endif</h2>
            <div class="cms-image">
                <div class="cms-image-preview round lg" id="photo-preview">
                    @if ($data->image)<img src="{{ asset('uploads/mentor/' . $data->image) }}" alt="">@else<i class="fas fa-user"></i>@endif
                </div>
                <div class="cms-image-body">
                    <input type="file" name="image" accept="image/*" data-preview="#photo-preview" {{ $isNew ? 'required' : '' }} aria-label="Photo">
                    <div class="cms-hint">Square photo, JPG or PNG, up to 2 MB.{{ $isNew ? '' : ' Leave empty to keep the current photo.' }}</div>
                    @if ($errors->has('image'))<div class="cms-error">{{ $errors->first('image') }}</div>@endif
                </div>
            </div>
        </div>
    </div>
</div>
<div class="cms-savebar">
    <a href="{{ url('/admin/all/mentors') }}" class="btn btn-light">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> {{ $isNew ? 'Add mentor' : 'Save changes' }}</button>
</div>
