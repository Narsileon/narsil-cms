<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Templates;

#region USE

use Illuminate\Http\RedirectResponse;
use Narsil\Base\Http\Controllers\Models\ModelDestroyController;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Cms\Contracts\Requests\TemplateDestroyRequest;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;

#endregion

final class TemplateDestroyController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param TemplateDestroyRequest $request
     * @param string $template
     *
     * @return RedirectResponse
     */
    public function __invoke(TemplateDestroyRequest $request, string $template): RedirectResponse
    {
        $model = Template::query()->findOrFail($template);

        if (Page::query()->where(Page::TEMPLATE_ID, $model->getKey())->exists())
        {
            $response = back()->with('error', trans('narsil-cms::errors.descriptions.template_in_use'));
        }
        else
        {
            $response = app(ModelDestroyController::class)($request);
        }

        return $response;
    }

    #endregion
}
