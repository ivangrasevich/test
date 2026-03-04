@extends('admin.layouts.master')

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <form action="{{ route('admin.' . $module . '.update', $model) }}"
                  method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('admin.helpers.save_buttons')

                <div class="card">
                    <div class="card-header">
                        {{ __('admin.modules.update', ['module' => $module]) }}
                        @if(config('app.env') === 'local')
                            @dump($errors)
                        @endif
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="pill"
                                   href="#tab_general" role="tab">
                                    {{ __('tabs.general') }}
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="pill"
                                   href="#tab_bank_access" role="tab">
                                    {{ __('tabs.bank_access') }}
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content pt-4 pb-4 pl-2 pr-2">
                            <div class="tab-pane fade active show"
                                 id="tab_general" role="tabpanel">
                                @include('admin.views.users.tabs.general')
                            </div>
                            <div class="tab-pane fade"
                                 id="tab_bank_access" role="tabpanel">
                                @include('admin.views.users.partials.bank_access')
                            </div>
                        </div>
                    </div>
                </div>

                @include('admin.helpers.save_buttons')
            </form>
        </div>
    </div>
@endsection
