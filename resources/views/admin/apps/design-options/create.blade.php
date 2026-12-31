@extends('layouts.app')

@section('styles')
    @vite(['resources/scss/light/assets/forms/switches.scss'])
    @vite(['resources/scss/dark/assets/forms/switches.scss'])
    @vite(['resources/scss/light/assets/apps/ecommerce-create.scss'])
    @vite(['resources/scss/dark/assets/apps/ecommerce-create.scss'])
@endsection

@section('content')
@include('admin.partials.page-intro', [
    'id' => 'ka-design-option-create-title',
    'title' => __('menu.Create Design Option'),
    'description' => __('menu.design_options_overview'),
    'action' => ['url' => route('admin.design-options.index'), 'label' => __('menu.Back')],
])

<div class="row mb-4 layout-spacing layout-top-spacing kandura-design-option-form">
    <div class="col-xxl-10 col-xl-12 col-lg-12">
        @include('admin.apps.design-options._form')
    </div>
</div>
@endsection
