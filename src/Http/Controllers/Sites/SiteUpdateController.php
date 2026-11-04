<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites;

#region USE

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Narsil\Base\Enums\ModelEventEnum;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Base\Services\ModelService;
use Narsil\Cms\Contracts\Requests\SiteFormRequest;
use Narsil\Cms\Jobs\SitemapJob;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Sites\PageUrlService;

#endregion

class SiteUpdateController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SiteFormRequest $request
     * @param Site $site
     *
     * @return RedirectResponse
     */
    public function __invoke(SiteFormRequest $request, Site $site): RedirectResponse
    {
        $attributes = $request->validated();

        DB::transaction(function () use ($site, $attributes)
        {
            Site::query()
                ->lockForUpdate()
                ->findOrFail($site->getKey());
            $country = Session::get(SitePage::COUNTRY, 'default');
            $tree = Arr::get($attributes, Site::RELATION_PAGES, []);
            $query = SitePage::query()
                ->where(SitePage::SITE_ID, $site->getKey())
                ->whereIn(SitePage::COUNTRY, [$country, 'default']);
            $expected = $query
                ->pluck(SitePage::ID)
                ->sort()
                ->values()
                ->all();
            $submitted = $this->treeIds($tree);
            sort($submitted);

            if ($expected !== $submitted || count($tree) > 1)
            {
                throw ValidationException::withMessages([Site::RELATION_PAGES => 'The tree must contain each page from this site and country exactly once, with one root.']);
            }

            $site->update(Arr::except($attributes, [Site::RELATION_PAGES]));
            $query->rebuildTree($tree);
            app(PageUrlService::class)->rebuild($site->getKey());
            DB::afterCommit(function () use ($site)
            {
                SitemapJob::dispatch($site);
            });
        });

        return back()
            ->with('success', ModelService::getSuccessMessage(Site::TABLE, ModelEventEnum::UPDATED));
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param array $tree
     *
     * @return array
     */
    private function treeIds(array $tree): array
    {
        $ids = [];

        foreach ($tree as $node)
        {
            $ids[] = (int) ($node[SitePage::ID] ?? 0);
            $ids = [...$ids, ...$this->treeIds($node[SitePage::RELATION_CHILDREN] ?? [])];
        }

        return $ids;
    }

    #endregion
}
