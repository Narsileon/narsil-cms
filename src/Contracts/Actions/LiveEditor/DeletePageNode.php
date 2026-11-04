<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\LiveEditor;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

interface DeletePageNode extends Action
{
    #region PUBLIC METHODS

    /**
     * @param PageNode $node
     *
     * @return void
     */
    public function run(PageNode $node): void;

    #endregion
}
