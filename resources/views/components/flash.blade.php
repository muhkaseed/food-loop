@foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $type)
    @if (session($key))
        <div class="alert alert-{{ $type }} alert-dismissible fade show d-flex align-items-start gap-2" role="alert" @if($key === 'success') data-autohide @endif>
            <i class="bi {{ $key === 'success' ? 'bi-check-circle-fill' : ($key === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-x-octagon-fill') }}"></i>
            <div class="flex-grow-1">{{ session($key) }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
@endforeach
