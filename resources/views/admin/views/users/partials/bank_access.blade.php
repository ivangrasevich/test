@php
    $currentBanks = $model->bankAccesses->pluck('bank')->toArray();
@endphp

<style>
    .bank-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 14px;
    }

    .bank-card {
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 16px;
        cursor: pointer;
        background: #ffffff;
        transition: all .15s ease;
    }

    .bank-card:hover {
        box-shadow: 0 4px 14px rgba(0,0,0,0.06);
    }

    .bank-card.checked {
        background: #f0fdf4;
        border-color: #86efac;
    }

    .bank-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #eef2ff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        color: #1d4ed8;
    }

    .bank-info {
        margin-left: 12px;
    }

    .bank-name {
        font-weight: 600;
        letter-spacing: .02em;
    }

    .bank-sub {
        font-size: 13px;
        color: #6b7280;
    }

    .bank-badge {
        font-size: 12px;
    }

    .bank-card.checked .bank-badge {
        background: #16a34a;
        color: white;
    }

    .bank-card input {
        display: none;
    }
</style>

<div class="row">
    <div class="col-12">

        <div class="d-flex align-items-start justify-content-between mb-3">
            <div>
                <h6 class="mb-1">Bank access</h6>
                <p class="text-muted mb-0">
                    Select which banks this user can access and manage payments for.
                </p>
            </div>

            <div class="d-flex gap-2">
                <button type="button"
                        class="btn btn-sm btn-outline-secondary"
                        id="banks_select_all">
                    Select all
                </button>

                <button type="button"
                        class="btn btn-sm btn-outline-secondary"
                        id="banks_clear_all">
                    Clear
                </button>
            </div>
        </div>

        <div class="bank-grid" id="bank_grid">

            @foreach($banks as $bank)

                @php
                    $id = 'bank_'.$bank->value;
                    $checked = in_array($bank->value, $currentBanks, true);
                    $title = strtoupper($bank->value);
                @endphp

                <label class="bank-card {{ $checked ? 'checked' : '' }}" for="{{ $id }}">

                    <input
                        class="bank-checkbox"
                        type="checkbox"
                        name="bank_accesses[]"
                        id="{{ $id }}"
                        value="{{ $bank->value }}"
                        {{ $checked ? 'checked' : '' }}
                    />

                    <div class="d-flex justify-content-between align-items-start">

                        <div class="d-flex align-items-start">

                            <div class="bank-icon">
                                {{ mb_substr($title, 0, 1) }}
                            </div>

                            <div class="bank-info">
                                <div class="bank-name">
                                    {{ $title }}
                                </div>

                                <div class="bank-sub">
                                    Manage payments & operations
                                </div>
                            </div>

                        </div>

                        <span class="badge bank-badge {{ $checked ? 'bg-success' : 'bg-light text-dark' }}">
                            {{ $checked ? 'Allowed' : 'No access' }}
                        </span>

                    </div>

                    <div class="mt-3 d-flex justify-content-between small">
                        <span class="text-muted">
                            Click to toggle
                        </span>

                        <span class="{{ $checked ? 'text-success' : 'text-primary' }} bank-action">
                            {{ $checked ? 'Remove' : 'Grant' }}
                        </span>
                    </div>

                </label>

            @endforeach

        </div>

    </div>
</div>

<script>
    (function () {

        const grid = document.getElementById('bank_grid')
        const selectAllBtn = document.getElementById('banks_select_all')
        const clearAllBtn = document.getElementById('banks_clear_all')

        function syncCard(card, checked) {

            card.classList.toggle('checked', checked)

            const badge = card.querySelector('.bank-badge')
            const action = card.querySelector('.bank-action')

            if (checked) {

                badge.className = 'badge bank-badge bg-success'
                badge.textContent = 'Allowed'

                action.textContent = 'Remove'
                action.className = 'text-success bank-action'

            } else {

                badge.className = 'badge bank-badge bg-light text-dark'
                badge.textContent = 'No access'

                action.textContent = 'Grant'
                action.className = 'text-primary bank-action'
            }
        }

        grid.querySelectorAll('.bank-checkbox').forEach(cb => {

            const card = cb.closest('.bank-card')

            syncCard(card, cb.checked)

            cb.addEventListener('change', () => {
                syncCard(card, cb.checked)
            })
        })

        selectAllBtn.addEventListener('click', () => {

            grid.querySelectorAll('.bank-checkbox').forEach(cb => {

                cb.checked = true
                cb.dispatchEvent(new Event('change', { bubbles: true }))
            })
        })

        clearAllBtn.addEventListener('click', () => {

            grid.querySelectorAll('.bank-checkbox').forEach(cb => {

                cb.checked = false
                cb.dispatchEvent(new Event('change', { bubbles: true }))
            })
        })

    })()
</script>
