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
        'value' => old('webhook_access_token', $model->settings['webhook_access_token'] ?? ''),
    ])
@endif
