<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\DesignOptionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Design\FilterDesignOptionRequest;
use App\Http\Requests\Design\StoreDesignOptionRequest;
use App\Http\Requests\Design\UpdateDesignOptionRequest;
use App\Models\DesignOption;
use App\Services\DesignOptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DesignOptionController extends Controller
{
    public function __construct(protected DesignOptionService $designOptionService)
    {
    }

    public function index(FilterDesignOptionRequest $request): View
    {
        $options = $this->designOptionService->list($request->validated());

        return view('admin.apps.design-options.index', [
            'catName' => 'design-options',
            'Options' => $options,
            'types' => DesignOptionType::cases(),
            'scrollspy' => 0,
            'simplePage' => 0,
            'title' => 'Design Options',
        ]);
    }

    public function create(): View
    {
        return view('admin.apps.design-options.create', [
            'catName' => 'design-options',
            'types' => DesignOptionType::cases(),
            'title' => 'Create Design Option',
            'scrollspy' => 0,
            'simplePage' => 0,
        ]);
    }

    public function store(StoreDesignOptionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['value_json']);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        $this->designOptionService->createDesignOption($data, $request->file('image'));

        return redirect()->route('admin.design-options.index')
            ->with('success', __('messages.design_option_created'));
    }

    public function edit(DesignOption $designOption): View
    {
        return view('admin.apps.design-options.edit', [
            'catName' => 'design-options',
            'designOption' => $designOption->load('media'),
            'types' => DesignOptionType::cases(),
            'title' => 'Edit Design Option',
            'scrollspy' => 0,
            'simplePage' => 0,
        ]);
    }

    public function update(UpdateDesignOptionRequest $request, DesignOption $designOption): RedirectResponse
    {
        $data = $request->validated();
        unset($data['value_json']);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        $this->designOptionService->updateDesignOption(
            $designOption,
            $data,
            $request->file('image'),
        );

        return redirect()->route('admin.design-options.index')
            ->with('success', __('messages.design_option_updated'));
    }

    public function destroy(DesignOption $designOption): RedirectResponse
    {
        $this->designOptionService->deleteDesignOption($designOption);

        return redirect()->route('admin.design-options.index')
            ->with('success', __('messages.design_option_deleted'));
    }
}
