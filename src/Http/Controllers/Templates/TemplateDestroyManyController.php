<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Templates;

#region USE

use Illuminate\Http\RedirectResponse;
use Narsil\Base\Http\Controllers\Models\ModelDestroyManyController;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Cms\Contracts\Requests\TemplateDestroyManyRequest;
use Narsil\Cms\Models\Pages\Page;

#endregion

final class TemplateDestroyManyController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param TemplateDestroyManyRequest $request
     *
     * @return RedirectResponse
     */
    public function __invoke(TemplateDestroyManyRequest $request): RedirectResponse
    {
        $ids = $request->validated(TemplateDestroyManyRequest::IDS);

        if (Page::query()->whereIn(Page::TEMPLATE_ID, $ids)->exists())
        {
            $response = back()->with('error', trans('narsil-cms::errors.descriptions.template_in_use'));
        }
        else
        {
            $response = app(ModelDestroyManyController::class)($request);
        }

        return $response;
    }

    #endregion
}
