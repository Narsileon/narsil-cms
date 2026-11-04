<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\LiveEditor;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

interface ReorderPageNodes extends Action
{
    #region PUBLIC METHODS

    /**
     * @param PageNode $parent
     * @param array $orderedUuids
     *
     * @return void
     */
    public function run(PageNode $parent, array $orderedUuids): void;

    #endregion
}
