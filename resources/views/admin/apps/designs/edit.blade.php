@extends('layouts.app')

@section('content')
<div class="layout-px-spacing">
    @include('admin.partials.page-intro', [
        'id' => 'ka-design-edit-title',
        'title' => 'Edit Showcase Design',
        'description' => ($design->sku ?? 'Design').' · '.$design->name,
        'action' => ['url' => route('admin.designs.show', $design), 'label' => __('menu.Back')],
    ])
    <div class="row layout-top-spacing">
        <div class="col-12">
            @include('admin.apps.designs._form')
        </div>
    </div>
</div>
@endsection
