<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\LiveEditor;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

interface CreatePageBlockNode extends Action
{
    #region PUBLIC METHODS

    /**
     * @param PageNode $parent
     * @param integer $blockId
     * @param integer|null $position
     *
     * @return PageNode
     */
    public function run(PageNode $parent, int $blockId, ?int $position = null): PageNode;

    #endregion
}
