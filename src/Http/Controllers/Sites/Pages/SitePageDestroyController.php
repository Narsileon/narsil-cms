<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Narsil\Base\Enums\ModelEventEnum;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Base\Services\ModelService;
use Narsil\Cms\Contracts\Requests\SitePageDestroyRequest;
use Narsil\Cms\Jobs\SitemapJob;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Sites\PageUrlService;

#endregion

class SitePageDestroyController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageDestroyRequest $request
     * @param Site $site
     * @param SitePage $sitePage
     *
     * @return RedirectResponse
     */
    public function __invoke(SitePageDestroyRequest $request, Site $site, SitePage $sitePage): RedirectResponse
    {
        DB::transaction(function () use ($site, $sitePage)
        {
            Site::query()
                ->lockForUpdate()
                ->findOrFail($sitePage->{SitePage::SITE_ID});

            $this->updateNeighbors($sitePage);
            $this->deleteRecursively($sitePage);

            app(PageUrlService::class)->rebuild($sitePage->{SitePage::SITE_ID});

            DB::afterCommit(function () use ($site)
            {
                SitemapJob::dispatch($site);
            });
        });

        return redirect(route('sites.edit', $site->getKey()))
            ->with('success', ModelService::getSuccessMessage(SitePage::TABLE, ModelEventEnum::DELETED));
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param SitePage $sitePage
     *
     * @return void
     */
    final protected function deleteRecursively(SitePage $sitePage): void
    {
        $sitePage->loadMissing([
            SitePage::RELATION_CHILDREN,
        ]);

        foreach ($sitePage->{SitePage::RELATION_CHILDREN} as $child)
        {
            $this->deleteRecursively($child);
        }

        $sitePage->delete();
    }

    /**
     * @param SitePage $sitePage
     *
     * @return void
     */
    final protected function updateNeighbors(SitePage $sitePage): void
    {
        $sitePage->loadMissing([
            SitePage::RELATION_LEFT,
            SitePage::RELATION_RIGHT,
        ]);

        SitePage::query()
            ->where([
                SitePage::SITE_ID => $sitePage->{SitePage::SITE_ID},
                SitePage::LEFT_ID => $sitePage->{SitePage::ID},
            ])
            ->update([
                SitePage::LEFT_ID => $sitePage->{SitePage::RELATION_LEFT}?->{SitePage::ID},
            ]);

        SitePage::query()
            ->where([
                SitePage::SITE_ID => $sitePage->{SitePage::SITE_ID},
                SitePage::RIGHT_ID => $sitePage->{SitePage::ID},
            ])
            ->update([
                SitePage::RIGHT_ID => $sitePage->{SitePage::RELATION_RIGHT}?->{SitePage::ID},
            ]);
    }

    #endregion
}
