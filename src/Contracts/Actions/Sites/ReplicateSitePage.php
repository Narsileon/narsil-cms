<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\Sites;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

interface ReplicateSitePage extends Action
{
    #region PUBLIC METHODS

    /**
     * @param SitePage $page
     *
     * @return SitePage
     */
    public function run(SitePage $page): SitePage;

    #endregion
}
