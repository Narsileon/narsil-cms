<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\Pages;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Pages\Page;

#endregion

interface SyncPageNodes extends Action
{
    #region PUBLIC METHODS

    /**
     * @param Page $hostLocale
     * @param array $attributes
     *
     * @return Page
     */
    public function run(Page $hostLocale, array $attributes): Page;

    #endregion
}
