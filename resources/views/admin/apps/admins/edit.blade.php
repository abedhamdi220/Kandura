@extends('layouts.app')

@section('content')
<div class="layout-px-spacing">
@include('admin.partials.page-intro', [
    'id' => 'ka-admin-edit-title',
    'title' => __('menu.Edit Admin'),
    'description' => __('menu.Editing') . ': ' . ($admin->profile?->name ?? $admin->email),
    'action' => [
        'url' => route('admin.admins.index'),
        'label' => __('menu.Back'),
    ],
])


    <div class="row layout-top-spacing">
        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">

                <form action="{{ route('admin.admins.update', $admin->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label>{{ __('menu.Name') }}</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $admin->profile?->name ?? '') }}" required>
                            @error('name')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label>{{ __('menu.Email') }}</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $admin->email) }}" required>
                            @error('email')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label>{{ __('menu.New Password (Leave blank to keep current)') }}</label>
                            <input type="password" name="password" class="form-control">
                            @error('password')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label>{{ __('menu.Confirm New Password') }}</label>
                            <input type="password" name="password_confirmation" class="form-control">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3">{{ __('menu.Update Admin') }}</button>
                    <a href="{{ route('admin.admins.index') }}" class="btn btn-dark mt-3">{{ __('menu.Cancel') }}</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
