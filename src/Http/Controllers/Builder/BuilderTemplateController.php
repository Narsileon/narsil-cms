<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Builder;

#region USE

use Illuminate\View\View;
use Narsil\Cms\Contracts\Requests\BuilderTemplateRequest;
use Narsil\Cms\Http\Data\Forms\FieldsetData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Hosts\HostLocale;

#endregion

final class BuilderTemplateController
{
    #region PUBLIC METHODS

    /**
     * @param BuilderTemplateRequest $request
     * @param Block $block
     *
     * @return View
     */
    public function __invoke(BuilderTemplateRequest $request, Block $block): View
    {
        $attributes = $request->validated();

        return view('narsil-cms::builder.template', [
            'block' => FieldsetData::fromBlock($block),
            'languages' => $attributes[HostLocale::RELATION_LANGUAGES],
        ]);
    }

    #endregion
}
