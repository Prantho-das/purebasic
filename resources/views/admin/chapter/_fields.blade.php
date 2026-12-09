{{-- Chapter fields shared by add and edit. $data is null when adding. --}}
<div class="form-group">
    <label for="c-name">Name</label>
    <input id="c-name" type="text" name="name" maxlength="255" required value="{{ old('name', $data->name ?? '') }}"
           class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}">
    @if($errors->has('name'))<div class="invalid-feedback">{{ $errors->first('name') }}</div>@endif
</div>
<div class="form-group">
    <label for="c-lit">Literature <span class="text-muted">(optional)</span></label>
    <input id="c-lit" type="text" name="literature" maxlength="1000" value="{{ old('literature', $data->literature ?? '') }}" class="form-control">
</div>
<div class="form-row">
    <div class="form-group col-4">
        <label for="c-serial">Order</label>
        <input id="c-serial" type="number" min="0" step="1" name="serial" value="{{ old('serial', $data->serial ?? '') }}" class="form-control {{ $errors->has('serial') ? 'is-invalid' : '' }}">
    </div>
    <div class="form-group col-4">
        <label for="c-qb">QB order</label>
        <input id="c-qb" type="number" min="0" step="any" name="qb_serial" value="{{ old('qb_serial', $data->qb_serial ?? '') }}" class="form-control">
    </div>
    <div class="form-group col-4">
        <label for="c-price">Price ৳</label>
        <input id="c-price" type="number" min="0" step="any" name="price" value="{{ old('price', $data->price ?? '') }}" class="form-control">
    </div>
</div>
