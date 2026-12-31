@php
    $design = $design ?? null;
    $editing = $design !== null;
    $locales = ['ar' => 'Arabic', 'en' => 'English'];
    $selectedOptionIds = old('options', $editing ? $design->options->pluck('id')->all() : []);
@endphp

<form action="{{ $editing ? route('admin.designs.update', $design) : route('admin.designs.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="widget-content widget-content-area ecommerce-create-section">
        <h4 class="mb-4">Product identity</h4>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="slug">Slug</label>
                <input id="slug" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $design?->slug) }}" required>
                @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6 mb-3">
                <label for="sku">SKU</label>
                <input id="sku" name="sku" class="form-control @error('sku') is-invalid @enderror" value="{{ old('sku', $design?->sku) }}" required>
                @error('sku') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            @foreach($locales as $locale => $label)
                <div class="col-md-6 mb-3">
                    <label for="name_{{ $locale }}">Name ({{ $label }})</label>
                    <input id="name_{{ $locale }}" name="name[{{ $locale }}]" class="form-control @error('name.'.$locale) is-invalid @enderror" value="{{ old('name.'.$locale, $design?->getTranslation('name', $locale, false)) }}" required>
                    @error('name.'.$locale) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="title_{{ $locale }}">Title ({{ $label }})</label>
                    <input id="title_{{ $locale }}" name="title[{{ $locale }}]" class="form-control @error('title.'.$locale) is-invalid @enderror" value="{{ old('title.'.$locale, $design?->getTranslation('title', $locale, false)) }}" required>
                    @error('title.'.$locale) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="subtitle_{{ $locale }}">Subtitle ({{ $label }})</label>
                    <input id="subtitle_{{ $locale }}" name="subtitle[{{ $locale }}]" class="form-control" value="{{ old('subtitle.'.$locale, $design?->getTranslation('subtitle', $locale, false)) }}">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="description_{{ $locale }}">Description ({{ $label }})</label>
                    <textarea id="description_{{ $locale }}" name="description[{{ $locale }}]" rows="3" class="form-control @error('description.'.$locale) is-invalid @enderror" required>{{ old('description.'.$locale, $design?->getTranslation('description', $locale, false)) }}</textarea>
                    @error('description.'.$locale) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="badge_{{ $locale }}">Badge ({{ $label }})</label>
                    <input id="badge_{{ $locale }}" name="badge[{{ $locale }}]" class="form-control" value="{{ old('badge.'.$locale, $design?->getTranslation('badge', $locale, false)) }}">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="meta_title_{{ $locale }}">SEO title ({{ $label }})</label>
                    <input id="meta_title_{{ $locale }}" name="meta_title[{{ $locale }}]" class="form-control" value="{{ old('meta_title.'.$locale, $design?->getTranslation('meta_title', $locale, false)) }}">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="meta_description_{{ $locale }}">SEO description ({{ $label }})</label>
                    <textarea id="meta_description_{{ $locale }}" name="meta_description[{{ $locale }}]" rows="2" class="form-control">{{ old('meta_description.'.$locale, $design?->getTranslation('meta_description', $locale, false)) }}</textarea>
                </div>
            @endforeach
        </div>
    </div>

    <div class="widget-content widget-content-area ecommerce-create-section mt-4">
        <h4 class="mb-4">Price & collection</h4>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="total_price">Base price (AED)</label>
                <input id="total_price" type="number" min="0" step="0.01" name="total_price" class="form-control" value="{{ old('total_price', $design?->total_price ?? 0) }}" required>
            </div>
            <div class="col-md-4 mb-3">
                <label for="collection">Collection</label>
                <input id="collection" name="collection" class="form-control" value="{{ old('collection', $design?->collection) }}" placeholder="classic / formal / everyday">
            </div>
            <div class="col-md-4 mb-3">
                <label for="sort_order">Sort order</label>
                <input id="sort_order" type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $design?->sort_order ?? 0) }}">
            </div>
            <div class="col-md-6 mb-3">
                <label for="size_id">Default size (optional)</label>
                <select id="size_id" name="size_id" class="form-select">
                    <option value="">Made to measure / no default size</option>
                    @foreach($sizes as $size)
                        <option value="{{ $size->id }}" @selected((string) old('size_id', $design?->size_id) === (string) $size->id)>{{ $size->name }} ({{ $size->code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label for="images">Product photos (up to 8)</label>
                <input id="images" type="file" name="images[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
                @if($design?->media?->isNotEmpty())
                    <div class="d-flex gap-2 flex-wrap mt-2">
                        @foreach($design->media as $media)
                            <img src="{{ $media->getUrl() }}" alt="Current product image" style="width:72px;height:92px;object-fit:cover;border-radius:8px">
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="widget-content widget-content-area ecommerce-create-section mt-4">
        <h4 class="mb-3">Design options</h4>
        <p class="text-muted small">Select active options that define this showcase design.</p>
        <div class="row">
            @foreach($optionGroups as $type => $group)
                <div class="col-lg-6 mb-4">
                    <h6 class="fw-bold text-capitalize mb-2">{{ $type }}</h6>
                    <div class="row g-2">
                        @foreach($group as $option)
                            <div class="col-sm-6">
                                <label class="d-flex align-items-center gap-2 border rounded p-2 h-100">
                                    <input type="checkbox" name="options[]" value="{{ $option->id }}" @checked(in_array($option->id, $selectedOptionIds))>
                                    <span>
                                        <strong class="d-block">{{ $option->getTranslation('name', 'ar') }}</strong>
                                        <small class="text-muted">{{ $option->getTranslation('name', 'en') }}</small>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="widget-content widget-content-area ecommerce-create-section mt-4">
        <div class="d-flex flex-wrap gap-4">
            <label class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $design?->is_active ?? false))>
                <span class="form-check-label">Active</span>
            </label>
            <label class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_public" value="1" @checked(old('is_public', $design?->is_public ?? false))>
                <span class="form-check-label">Publish to public showcase</span>
            </label>
        </div>
        <small class="text-muted d-block mt-2">New records remain drafts by default. Publishing makes the design available through the public storefront API.</small>
    </div>

    <button class="btn btn-primary w-100 mt-4">{{ $editing ? 'Save design' : 'Create design' }}</button>
</form>
