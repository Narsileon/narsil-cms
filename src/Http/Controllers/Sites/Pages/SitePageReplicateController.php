<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\Http\RedirectResponse;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Cms\Contracts\Actions\Sites\ReplicateSitePage;
use Narsil\Cms\Contracts\Requests\SitePageReplicateRequest;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

final class SitePageReplicateController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageReplicateRequest $request
     * @param Site $site
     * @param SitePage $sitePage
     *
     * @return RedirectResponse
     */
    public function __invoke(SitePageReplicateRequest $request, Site $site, SitePage $sitePage): RedirectResponse
    {
        $sitePage = app(ReplicateSitePage::class)
            ->run($sitePage);

        return redirect()->route('site-pages.edit', [
            'site' => $sitePage->{SitePage::SITE_ID},
            'sitePage' => $sitePage->getKey(),
            SitePage::COUNTRY => $request->query(SitePage::COUNTRY, 'default'),
        ]);
    }

    #endregion
}
