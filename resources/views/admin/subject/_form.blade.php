{{-- Shared add / edit subject form. $data is null when adding. --}}
@php($locked = $data && ($data->chapters + $data->lectures) > 0)
<form action="{{ $data ? url('/admin/update/subject') : url('/admin/upload/subject') }}" method="post" class="ad-form">
    @csrf
    @if($data)<input type="hidden" name="id" value="{{ $data->id }}">@endif
    <div class="form-group">
        <label for="s-name">Name</label>
        <input id="s-name" type="text" name="name" maxlength="100" required value="{{ old('name', $data->name ?? '') }}"
               class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" @if($locked) readonly aria-describedby="s-name-help" @endif>
        @if($locked)
            <small id="s-name-help" class="form-text text-muted">Used by {{ $data->chapters }} chapters and {{ $data->lectures }} lectures, which store this name, so it can't be renamed here.</small>
        @endif
        @if($errors->has('name'))<div class="invalid-feedback">{{ $errors->first('name') }}</div>@endif
    </div>
    <div class="form-row">
        <div class="form-group col-sm-4">
            <label for="s-serial">Order on website <span class="text-muted">(optional)</span></label>
            <input id="s-serial" type="number" step="any" min="0" name="serial" class="form-control" value="{{ old('serial', $data->serial ?? '') }}">
        </div>
        <div class="form-group col-sm-4">
            <label for="s-qb">Order in question bank <span class="text-muted">(optional)</span></label>
            <input id="s-qb" type="number" step="any" min="0" name="qb_serial" class="form-control" value="{{ old('qb_serial', $data->qb_serial ?? '') }}">
        </div>
        <div class="form-group col-sm-4">
            <label for="s-price">Price ৳ <span class="text-muted">(optional)</span></label>
            <input id="s-price" type="number" step="any" min="0" name="price" class="form-control" value="{{ old('price', $data->price ?? '') }}">
        </div>
    </div>
    <button type="submit" class="btn btn-primary">{{ $data ? 'Save subject' : 'Add subject' }}</button>
    <a href="{{ url('/admin/all/subject') }}" class="btn btn-secondary">Cancel</a>
</form>
