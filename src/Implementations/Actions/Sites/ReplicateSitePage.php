<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\Sites;

#region USE

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Narsil\Base\Implementations\Action;
use Narsil\Cms\Contracts\Actions\Pages\CreatePage;
use Narsil\Cms\Contracts\Actions\Sites\CreateSitePage;
use Narsil\Cms\Contracts\Actions\Sites\ReplicateSitePage as Contract;
use Narsil\Cms\Http\Resources\SitePages\SitePageFormResource;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

class ReplicateSitePage extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(SitePage $page): SitePage
    {
        return DB::transaction(function () use ($page)
        {
            $data = new SitePageFormResource($page)->toArray(request());
            $data[SitePage::TITLE] = array_map(function (string $title): string
            {
                return $title . ' (copy)';
            }, $page->revision($page->previewRevision)?->getTranslations(Page::TITLE) ?? []);
            $data[SitePage::SLUG] = array_map(function (string $slug): string
            {
                return $slug . '-copy-' . Str::lower(Str::random(6));
            }, $page->revision($page->previewRevision)?->getTranslations(Page::SLUG) ?? []);
            $copy = app(CreateSitePage::class)->run(
                $page
                    ->site()
                    ->firstOrFail(),
                Arr::only($data, [SitePage::COUNTRY, SitePage::PARENT_ID]),
            );
            app(CreatePage::class)->run(
                $copy,
                $page->revision()->{Page::RELATION_TEMPLATE},
                Arr::only($data, [...Page::SETTINGS, Page::PUBLISHED_FROM, Page::PUBLISHED_TO, Page::CONTENT]),
            );

            return $copy;
        });
    }

    #endregion
}
