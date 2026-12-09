{{-- Success / error message after an admin action (session keys "success" and "error"). --}}
@if (session('success') || session('error'))
    <div class="alert {{ session('error') ? 'alert-danger' : 'alert-success' }} alert-dismissible fade show mb-3" role="{{ session('error') ? 'alert' : 'status' }}">
        {{ session('error') ?: session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
@endif
