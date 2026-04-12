@extends('admin.layouts.master')

@section('content')
    <div class="row">
        <div class="col-lg-12">

            {{-- Main client form --}}
            <form action="{{ route('admin.' . $module . '.update', $model) }}"
                  method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('admin.helpers.save_buttons')

                <div class="card">
                    <div class="card-header">
                        Edit Client: {{ $model->name }}
                        @if(config('app.env') === 'local')
                            @dump($errors)
                        @endif
                    </div>
                    <div class="card-body">
                        @include('admin.views.clients.tabs.general')
                    </div>
                </div>

                @include('admin.helpers.save_buttons')
            </form>

            {{-- Provider Configurations --}}
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Provider Configurations</span>
                    <a href="{{ route('admin.clients.configs.create', $model) }}"
                       class="btn btn-sm btn-success">
                        + Add Provider
                    </a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Provider</th>
                                <th>Environment</th>
                                <th>Active</th>
                                <th>Updated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($model->providerConfigs as $config)
                                <tr>
                                    <td><strong>{{ strtoupper($config->provider) }}</strong></td>
                                    <td>{{ $config->environment }}</td>
                                    <td>
                                        @if($config->is_active)
                                            <span class="badge badge-success">Yes</span>
                                        @else
                                            <span class="badge badge-secondary">No</span>
                                        @endif
                                    </td>
                                    <td>{{ $config->updated_at?->format('Y-m-d H:i') }}</td>
                                    <td>
                                        <a href="{{ route('admin.clients.configs.edit', [$model, $config]) }}"
                                           class="btn btn-xs btn-warning">Edit</a>

                                        <form action="{{ route('admin.clients.configs.destroy', [$model, $config]) }}"
                                              method="POST" style="display:inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-danger"
                                                    onclick="return confirm('Delete this provider config?')">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">
                                        No provider configurations yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Access Key Regeneration --}}
            <div class="card mt-4">
                <div class="card-header">Access Key</div>
                <div class="card-body">
                    @if(session('generated_access_key'))
                        <div class="alert alert-warning">
                            <strong>New access key — copy it now, it will not be shown again:</strong><br>
                            <code style="font-size: 1.1em; word-break: break-all;">{{ session('generated_access_key') }}</code>
                        </div>
                    @endif

                    <p class="text-muted">
                        The access key is stored as a SHA-256 hash and cannot be retrieved.
                        Use regenerate only if the current key has been compromised.
                    </p>

                    <button type="button" class="btn btn-warning" data-toggle="modal" data-target="#regenerateKeyModal">
                        Regenerate Access Key
                    </button>
                </div>
            </div>

        </div>
    </div>

    {{-- Regenerate Key Modal --}}
    <div class="modal fade" id="regenerateKeyModal" tabindex="-1" role="dialog" aria-labelledby="regenerateKeyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="regenerateKeyModalLabel">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Confirm Key Regeneration
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>You are about to <strong>permanently invalidate</strong> the current access key for <strong>{{ $model->name }}</strong>.</p>
                    <p class="text-danger mb-0">
                        <i class="fas fa-ban mr-1"></i>
                        The service using this client will stop working immediately until you update their key.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Cancel
                    </button>
                    <form action="{{ route('admin.clients.regenerate-key', $model) }}" method="POST" style="display:inline">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-sync-alt mr-1"></i> Yes, Regenerate Key
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
