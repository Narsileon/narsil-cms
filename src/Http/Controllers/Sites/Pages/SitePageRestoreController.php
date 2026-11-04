<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\Http\RedirectResponse;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Cms\Contracts\Requests\SitePageRestoreRequest;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Pages\PageService;

#endregion

final class SitePageRestoreController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageRestoreRequest $request
     * @param Site $site
     * @param SitePage $sitePage
     *
     * @return RedirectResponse
     */
    public function __invoke(SitePageRestoreRequest $request, Site $site, SitePage $sitePage): RedirectResponse
    {
        $data = $request->validated();

        app(PageService::class)
            ->restore($sitePage, $data['revision']);

        return back();
    }

    #endregion
}
