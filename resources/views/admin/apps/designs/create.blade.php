@extends('layouts.app')

@section('content')
<div class="layout-px-spacing">
    @include('admin.partials.page-intro', [
        'id' => 'ka-design-create-title',
        'title' => 'Create Showcase Design',
        'description' => 'Build a bilingual product design and choose its customization options.',
        'action' => ['url' => route('admin.designs.index'), 'label' => __('menu.Back')],
    ])
    <div class="row layout-top-spacing">
        <div class="col-12">
            @include('admin.apps.designs._form')
        </div>
    </div>
</div>
@endsection
