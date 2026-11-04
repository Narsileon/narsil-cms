<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\Http\RedirectResponse;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Cms\Contracts\Requests\SitePagePublishRequest;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Pages\PageService;

#endregion

final class SitePagePublishController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SitePagePublishRequest $request
     * @param Site $site
     * @param SitePage $sitePage
     *
     * @return RedirectResponse
     */
    public function __invoke(SitePagePublishRequest $request, Site $site, SitePage $sitePage): RedirectResponse
    {
        $revision = $request->validated()[Page::REVISION] ?? null;

        app(PageService::class)
            ->publish($sitePage, $revision);

        return back();
    }

    #endregion
}
