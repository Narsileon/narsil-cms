<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\Sites;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

interface CreateSitePage extends Action
{
    #region PUBLIC METHODS

    /**
     * @param Site $site
     * @param array $attributes
     *
     * @return SitePage
     */
    public function run(Site $site, array $attributes = []): SitePage;

    #endregion
}
