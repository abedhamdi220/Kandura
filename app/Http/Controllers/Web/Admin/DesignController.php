<?php

namespace App\\Http\\Controllers\\Web\\Admin;

use App\\Enums\\DesignOptionType;
use App\\Http\\Controllers\\Controller;
use App\\Http\\Requests\\Design\\FilterDesignRequest;
use App\\Http\\Requests\\Design\\StoreShowcaseDesignRequest;
use App\\Http\\Requests\\Design\\UpdateShowcaseDesignRequest;
use App\\Models\\Design;
use App\\Models\\DesignOption;
use App\\Models\\Size;
use App\\Services\\DesignService;
use App\\Services\\ShowcaseDesignService;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Support\\Facades\\Auth;
use Illuminate\\View\\View;

class DesignController extends Controller
{
    public function __construct(
        protected DesignService $designService,
        protected ShowcaseDesignService $showcaseDesignService,
    ) {
    }

    public function index(FilterDesignRequest $request): View
    {
        $filters = $request->validated();
        $designs = $this->designService->getDesigns(
            filters: $filters,
            includeInactive: true,
        );

        return view('admin.apps.designs.index', [
            'catName' => 'designs',
            'submenu' => 'designs',
            'designs' => $designs,
            'sizes' => Size::all(),
            'designOptions' => DesignOption::where('is_active', true)->orderBy('sort_order')->get(),
            'title' => 'Design List',
            'breadcrumbs' => ['Apps', 'Design', 'List'],
            'scrollspy' => 0,
            'simplePage' => 0,
        ]);
    }

    public function create(): View
    {
        return view('admin.apps.designs.create', $this->formData());
    }

    public function store(StoreShowcaseDesignRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['is_public'] = $request->boolean('is_public');
        $data['images'] = $request->file('images', []);

        $design = $this->showcaseDesignService->create(
            $data,
            (int) Auth::guard('admin')->id(),
        );

        return redirect()
            ->route('admin.designs.show', $design)
            ->with('success', __('messages.design_created'));
    }

    public function show($id): View
    {
        $design = Design::with([
            'customer.profile', 'size', 'media', 'options.media', 'reviews',
        ])->findOrFail($id);

        return view('admin.apps.designs.show', [
            'design' => $design,
            'currentDesignId' => $design->id,
            'catName' => 'designs',
            'submenu' => 'designs',
            'title' => 'Design Details',
            'breadcrumbs' => ['Apps', 'Design', 'Show'],
            'scrollspy' => 0,
            'simplePage' => 0,
        ]);
    }

    public function edit(Design $design): View
    {
        $design->load(['options', 'media']);

        return view('admin.apps.designs.edit', array_merge(
            $this->formData(),
            ['design' => $design],
        ));
    }

    public function update(UpdateShowcaseDesignRequest $request, Design $design): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['is_public'] = $request->boolean('is_public');

        if ($request->hasFile('images')) {
            $data['images'] = $request->file('images');
        }

        $this->showcaseDesignService->update(
            $design,
            $data,
            (int) Auth::guard('admin')->id(),
        );

        return redirect()
            ->route('admin.designs.show', $design)
            ->with('success', __('messages.design_updated'));
    }

    public function destroy(Design $design): RedirectResponse
    {
        $design->delete();

        return redirect()
            ->route('admin.designs.index')
            ->with('success', __('messages.design_deleted'));
    }

    protected function formData(): array
    {
        return [
            'catName' => 'designs',
            'title' => 'Design Studio',
            'sizes' => Size::all(),
            'optionGroups' => DesignOption::active()->with('media')->get()->groupBy(fn ($option) => $option->type->value),
            'optionTypes' => DesignOptionType::cases(),
            'breadcrumbs' => ['Apps', 'Design Studio'],
            'scrollspy' => 0,
            'simplePage' => 0,
        ];
    }
}
