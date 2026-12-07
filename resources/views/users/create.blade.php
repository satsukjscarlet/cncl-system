@extends('adminlte::page')

@section('title', 'Thêm người dùng')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/cncl-ui.css?v=20260725-1') }}">
    <link rel="stylesheet" href="{{ asset('css/user-editor.css?v=20261113') }}">
@stop

@section('content_header')
<div>
    <h1 class="m-0">Thêm người dùng</h1>
    <small class="text-muted">Tạo tài khoản và gán vai trò sử dụng hệ thống</small>
</div>
@stop

@section('content')
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if(session('error'))
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
    </div>
@endif

<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-user-plus"></i> Thông tin tài khoản
        </h3>
    </div>

    <form method="POST" action="{{ route('users.store') }}" class="cncl-form user-editor" data-loading-lock="1">
        <div class="card-body">
            @include('users._form')
        </div>
    </form>
</div>
@stop

@section('js')
    <script src="{{ asset('js/user-editor.js?v=20261113') }}"></script>
@stop
