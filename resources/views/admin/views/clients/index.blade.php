@extends('admin.layouts.master')

@section('content_header')
    <div class="row">
        <a class="btn btn-success" href="{{ route('admin.' . $module . '.create') }}">
            {{ __('buttons.create') }}
        </a>
    </div>
@endsection

@section('content')
    @if(session('generated_access_key'))
        <div class="alert alert-warning alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <strong>New client access key — copy it now, it will not be shown again:</strong><br>
            <code style="font-size: 1.1em; word-break: break-all;">{{ session('generated_access_key') }}</code>
        </div>
    @endif

    <div class="form-group row">
        <div class="table">
            <livewire:tables.client-table/>
        </div>
    </div>
@endsection
