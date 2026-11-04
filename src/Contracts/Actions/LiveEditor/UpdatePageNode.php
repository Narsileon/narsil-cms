<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\LiveEditor;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

interface UpdatePageNode extends Action
{
    #region PUBLIC METHODS

    /**
     * @param PageNode $node
     * @param array $attributes
     *
     * @return PageNode
     */
    public function run(PageNode $node, array $attributes): PageNode;

    #endregion
}
