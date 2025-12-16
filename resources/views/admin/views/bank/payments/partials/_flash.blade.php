@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-auto-dismiss]').forEach((el) => {
                const ms = parseInt(el.getAttribute('data-auto-dismiss') || '4000', 10);
                setTimeout(() => el.remove(), ms);
            });
        });

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-dismiss="alert"]');
            if (!btn) return;

            const alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    </script>
@endpush

@if ($errors->has('general'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert" data-auto-dismiss="5000">
        {{ $errors->first('general') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert" data-auto-dismiss="5000">
        {{ session('error') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss="4000">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
