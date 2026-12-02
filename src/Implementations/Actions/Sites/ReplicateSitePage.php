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
            $revision = $page->revision($page->previewRevision);
            $titles = $revision?->getTranslations(Page::TITLE) ?? [];

            $data[SitePage::TITLE] = Arr::map($titles, function (string $title): string
            {
                return $title . ' (copy)';
            });
            $slugs = $revision?->getTranslations(Page::SLUG) ?? [];

            $data[SitePage::SLUG] = Arr::map($slugs, function (string $slug): string
            {
                return $slug . '-copy-' . Str::lower(Str::random(6));
            });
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
