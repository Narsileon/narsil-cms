<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\Http\RedirectResponse;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Cms\Contracts\Requests\SitePageUnpublishRequest;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Pages\PageService;

#endregion

final class SitePageUnpublishController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageUnpublishRequest $request
     * @param Site $site
     * @param SitePage $sitePage
     *
     * @return RedirectResponse
     */
    public function __invoke(SitePageUnpublishRequest $request, Site $site, SitePage $sitePage): RedirectResponse
    {
        app(PageService::class)
            ->unpublish($sitePage);

        return back();
    }

    #endregion
}
