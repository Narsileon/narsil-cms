<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\Pages;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Pages\Page;

#endregion

interface ReplicatePage extends Action
{
    #region PUBLIC METHODS

    /**
     * @param Page $page
     *
     * @return Page
     */
    public function run(Page $page): Page;

    #endregion
}
