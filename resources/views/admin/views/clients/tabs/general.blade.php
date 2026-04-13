@include('admin.helpers.elements.text', [
    'label' => 'Name',
    'name'  => 'name',
    'value' => $model->name ?? null,
])

@include('admin.helpers.elements.text', [
    'label' => 'Slug',
    'name'  => 'slug',
    'value' => $model->slug ?? null,
])

@include('admin.helpers.elements.select', [
    'label'   => 'Active',
    'name'    => 'is_active',
    'current' => $model->is_active ?? true,
    'options' => [1 => 'Yes', 0 => 'No'],
])

@if(!empty($model->id))
    <hr>
    <h6 class="text-muted">Webhook Settings</h6>
    <small class="text-muted d-block mb-3">
        How this service receives payment status notifications from us.
        Leave empty to use defaults (Botswana legacy endpoint).
    </small>

    @include('admin.helpers.elements.text', [
        'label' => 'Webhook Path',
        'name'  => 'webhook_path',
        'value' => old('webhook_path', $model->settings['webhook_path'] ?? ''),
    ])

    @include('admin.helpers.elements.text', [
        'label' => 'Webhook Access Token',
        'name'  => 'webhook_access_token',
        'type'  => 'password',
        'value' => '',  {{-- никогда не показываем — оставить пустым = сохранить текущий --}}
    ])
    @if($model->webhook_secret !== null)
        <small class="text-muted d-block mb-2">
            <i class="fas fa-lock mr-1"></i> Token is set. Leave blank to keep current.
        </small>
    @endif
@endif
