<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="row">
            <input type="hidden" name="group" value="{{ $currentGroup }}">

            {{-- Status --}}
            <div class="col-12 col-md-3 mb-2">
                <label class="form-label mb-1">Status</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">Any</option>
                    @foreach ($groupStatuses as $statusEnum)
                        <option value="{{ $statusEnum->value }}" @selected(($filters['status'] ?? '') === $statusEnum->value)>
                            {{ $statusEnum->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Beneficiary --}}
            <div class="col-12 col-md-3 mb-2">
                <label class="form-label mb-1">Beneficiary</label>
                <input type="text"
                       name="beneficiary_name"
                       class="form-control form-control-sm"
                       placeholder="Name"
                       value="{{ $filters['beneficiary_name'] ?? '' }}">
            </div>

            {{-- IBAN --}}
            <div class="col-12 col-md-3 mb-2">
                <label class="form-label mb-1">IBAN</label>
                <input type="text"
                       name="iban"
                       class="form-control form-control-sm"
                       placeholder="Exact IBAN"
                       value="{{ $filters['iban'] ?? '' }}">
            </div>

            {{-- Account number --}}
            <div class="col-12 col-md-3 mb-2">
                <label class="form-label mb-1">Account number</label>
                <input type="text"
                       name="account_number"
                       class="form-control form-control-sm"
                       placeholder="Exact account #"
                       value="{{ $filters['account_number'] ?? '' }}">
            </div>

            {{-- Transaction ID --}}
            <div class="col-12 col-md-3 mb-2">
                <label class="form-label mb-1">Transaction ID</label>
                <input type="text"
                       name="transaction_id"
                       class="form-control form-control-sm"
                       placeholder="Exact match"
                       value="{{ $filters['transaction_id'] ?? '' }}">
            </div>

            {{-- Buttons: отдельной строкой (и с отступом), чтобы не прилипали --}}
            <div class="col-12 mt-2 d-flex justify-content-end">
                <button type="submit" class="btn btn-sm btn-primary mr-2">
                    Apply
                </button>

                <a href="{{ route('admin.payments.index', ['group' => $currentGroup]) }}"
                   class="btn btn-sm btn-outline-secondary">
                    Reset
                </a>
            </div>
        </form>
    </div>
</div>
