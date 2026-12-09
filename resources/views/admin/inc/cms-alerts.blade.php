{{-- Flash + validation messages for CMS pages. Also understands the older session keys (update/delete). --}}
@php
    $flash = session('success') ?: null;
    if (!$flash && session()->has('update')) $flash = 'Changes saved.';
    if (!$flash && session()->has('delete')) $flash = 'Deleted.';
    $flash = ($flash === 'value') ? 'Saved.' : $flash;
    $flashError = session('error');
    $flashError = ($flashError === 'value') ? 'Something went wrong. Please try again.' : $flashError;
@endphp
@if ($flash)
    <div class="cms-alert cms-alert-success" role="status">
        <i class="fas fa-check-circle" aria-hidden="true"></i><div>{{ $flash }}</div>
        <button type="button" class="cms-alert-close" aria-label="Dismiss"><i class="fas fa-times"></i></button>
    </div>
@endif
@if ($flashError)
    <div class="cms-alert cms-alert-error" role="alert">
        <i class="fas fa-exclamation-circle" aria-hidden="true"></i><div>{{ $flashError }}</div>
        <button type="button" class="cms-alert-close" aria-label="Dismiss"><i class="fas fa-times"></i></button>
    </div>
@endif
@if ($errors->any())
    <div class="cms-alert cms-alert-error" role="alert">
        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
        <div>
            <strong>Nothing was saved. Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
