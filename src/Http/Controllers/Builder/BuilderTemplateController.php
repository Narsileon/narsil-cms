<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Builder;

#region USE

use Illuminate\View\View;
use Narsil\Cms\Contracts\Requests\BuilderTemplateRequest;
use Narsil\Cms\Http\Data\Forms\FieldsetData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\View\Components\Blocks\Input\InputBuilderItem;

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

        $component = new InputBuilderItem(
            block: FieldsetData::fromBlock($block),
            builderId: '__BUILDER_NAME__.__BUILDER_PATH__',
            builderName: '__BUILDER_NAME__[__BUILDER_PATH__]',
            item: [],
            itemIndex: '__BUILDER_INDEX_0__',
            itemUuid: '__BUILDER_UUID_0__',
            languages: $attributes[HostLocale::RELATION_LANGUAGES],
        );

        return $component->render()->with($component->data());
    }

    #endregion
}
