@php
    $designOption = $designOption ?? null;
    $editing = $designOption !== null;
    $value = old('value_json', json_encode($designOption?->value ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
@endphp

<form action="{{ $editing ? route('admin.design-options.update', $designOption) : route('admin.design-options.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="widget-content widget-content-area ecommerce-create-section">
        <h4 class="mb-4">{{ __('menu.General Information') }}</h4>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="slug">Slug</label>
                <input id="slug" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $designOption?->slug) }}" required>
                @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6 mb-3">
                <label for="type">{{ __('menu.Type') }}</label>
                <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required @disabled($editing)>
                    @foreach($types as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $designOption?->type?->value) === $type->value)>{{ $type->label() }} ({{ $type->value }})</option>
                    @endforeach
                </select>
                @if($editing)<input type="hidden" name="type" value="{{ $designOption->type->value }}">@endif
                @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            @foreach(['ar' => 'Arabic', 'en' => 'English'] as $locale => $label)
                <div class="col-md-6 mb-3">
                    <label for="name_{{ $locale }}">Name ({{ $label }})</label>
                    <input id="name_{{ $locale }}" name="name[{{ $locale }}]" class="form-control @error('name.'.$locale) is-invalid @enderror" value="{{ old('name.'.$locale, $designOption?->getTranslation('name', $locale, false)) }}" required>
                    @error('name.'.$locale) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="title_{{ $locale }}">Title ({{ $label }})</label>
                    <input id="title_{{ $locale }}" name="title[{{ $locale }}]" class="form-control @error('title.'.$locale) is-invalid @enderror" value="{{ old('title.'.$locale, $designOption?->getTranslation('title', $locale, false)) }}" required>
                    @error('title.'.$locale) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="subtitle_{{ $locale }}">Subtitle ({{ $label }})</label>
                    <input id="subtitle_{{ $locale }}" name="subtitle[{{ $locale }}]" class="form-control" value="{{ old('subtitle.'.$locale, $designOption?->getTranslation('subtitle', $locale, false)) }}">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="description_{{ $locale }}">Description ({{ $label }})</label>
                    <textarea id="description_{{ $locale }}" name="description[{{ $locale }}]" rows="2" class="form-control">{{ old('description.'.$locale, $designOption?->getTranslation('description', $locale, false)) }}</textarea>
                </div>
            @endforeach
        </div>
    </div>

    <div class="widget-content widget-content-area ecommerce-create-section mt-4">
        <h4 class="mb-4">Display & Pricing</h4>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="price_adjustment">Price adjustment (AED)</label>
                <input id="price_adjustment" type="number" step="0.01" min="0" name="price_adjustment" class="form-control" value="{{ old('price_adjustment', $designOption?->price_adjustment ?? 0) }}">
            </div>
            <div class="col-md-4 mb-3">
                <label for="sort_order">Sort order</label>
                <input id="sort_order" type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $designOption?->sort_order ?? 0) }}">
            </div>
            <div class="col-md-4 mb-3">
                <label for="value_json">Value JSON (hex / style / texture)</label>
                <textarea id="value_json" name="value_json" rows="4" class="form-control font-monospace @error('value') is-invalid @enderror">{{ $value }}</textarea>
                @error('value') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6 mb-3">
                <label for="image">Option image</label>
                <input id="image" type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp" onchange="previewOptionImage(event)">
                @if($designOption?->image_url)
                    <img id="option-preview" src="{{ $designOption->image_url }}" alt="Option preview" class="mt-3 rounded" style="max-width:160px;max-height:160px;object-fit:cover">
                @else
                    <img id="option-preview" alt="Preview" class="mt-3 rounded d-none" style="max-width:160px;max-height:160px;object-fit:cover">
                @endif
            </div>
        </div>
    </div>

    <div class="widget-content widget-content-area ecommerce-create-section mt-4">
        <div class="d-flex gap-4 flex-wrap">
            <label class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $designOption?->is_active ?? true))>
                <span class="form-check-label">{{ __('menu.Is Active') }}</span>
            </label>
            <label class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $designOption?->is_featured ?? false))>
                <span class="form-check-label">Featured option</span>
            </label>
        </div>
    </div>

    <div class="mt-4">
        <button class="btn btn-primary w-100">{{ $editing ? __('menu.Update Design Option') : __('menu.Create Design Option') }}</button>
    </div>
</form>

<script>
function previewOptionImage(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    const output = document.getElementById('option-preview');
    output.src = URL.createObjectURL(file);
    output.classList.remove('d-none');
}
</script>
