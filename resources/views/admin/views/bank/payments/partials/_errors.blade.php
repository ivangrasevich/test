@php
    /** @var MagmaPaymentRequest|null $magma */
    use App\Models\MagmaPaymentRequest;$errors = $magma?->errors;

    $hasErrors = is_array($errors) && count($errors) > 0;
@endphp

@if($hasErrors)
    <div class="card mb-3 border-danger">
        <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
            <span>Errors</span>
        </div>

        <div class="card-body">
            <ul class="mb-3">
                @foreach ($errors as $key => $value)
                    @php
                        if (is_string($value)) {
                            $text = $value;
                        } elseif (is_array($value)) {
                            $text = $value['message'] ?? $value['error'] ?? $value['title'] ?? json_encode($value, JSON_UNESCAPED_UNICODE);
                        } else {
                            $text = json_encode($value, JSON_UNESCAPED_UNICODE);
                        }
                    @endphp

                    <li>
                         {{ $text }}
                    </li>
                @endforeach
            </ul>

            <details>
                <summary class="text-muted" style="cursor:pointer;">Show raw JSON</summary>
                <pre class="mt-2 p-2 bg-light rounded small mb-0"
                     style="white-space: pre-wrap;">{{ json_encode($errors, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            </details>
        </div>
    </div>
@endif
