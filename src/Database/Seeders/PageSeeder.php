<?php

declare(strict_types=1);

namespace Narsil\Cms\Database\Seeders;

#region USE

use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Narsil\Cms\Contracts\Actions\Pages\CreatePage;
use Narsil\Cms\Contracts\Actions\Sites\CreateSitePage;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Pages\PageService;

#endregion

abstract class PageSeeder extends Seeder
{
    #region PUBLIC METHODS

    /**
     * @param Site $site
     * @param Template $template
     * @param bool $publish
     * @param bool $dispatchSitemap
     * @param SitePage|null $sitePage
     *
     * @return Page
     */
    public function run(Site $site, Template $template, bool $publish = true, bool $dispatchSitemap = false, ?SitePage $sitePage = null): Page
    {
        return DB::transaction(function () use ($site, $template, $publish, $dispatchSitemap, $sitePage): Page
        {
            $attributes = $this->attributes();
            $sitePage ??= $this->findOrCreatePage($site, $attributes);
            $attributes[Page::CONTENT] = $this->data($sitePage, $template);
            $service = app(PageService::class);

            if ($sitePage->revisions()->exists())
            {
                $page = $service->save($sitePage, [...$attributes, Page::TEMPLATE_ID => $template->getKey()]);
            }
            else
            {
                $page = app(CreatePage::class)->run($sitePage, $template, $attributes);
            }

            if ($publish)
            {
                $service->publish($sitePage, $page->getKey(), dispatchSitemap: $dispatchSitemap);
            }
            else
            {
                $service->unpublish($sitePage, dispatchSitemap: $dispatchSitemap);
            }

            return $page;
        });
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @return array
     */
    abstract protected function attributes(): array;

    /**
     * @param SitePage $sitePage
     * @param Template $template
     *
     * @return array
     */
    abstract protected function data(SitePage $sitePage, Template $template): array;

    /**
     * @param Site $site
     *
     * @return array
     */
    protected function placement(Site $site): array
    {
        return [];
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param Site $site
     * @param array $attributes
     *
     * @return SitePage
     */
    private function findOrCreatePage(Site $site, array $attributes): SitePage
    {
        $placement = $this->placement($site);
        $slug = $attributes[Page::SLUG];

        if (is_array($slug))
        {
            $slug = Arr::get($slug, App::getLocale(), Arr::first($slug));
        }

        $sitePage = $site->sitePages()
            ->where(SitePage::COUNTRY, $placement[SitePage::COUNTRY] ?? 'default')
            ->whereHas(SitePage::RELATION_REVISIONS, function ($query) use ($slug)
            {
                $query->where(Page::SLUG . '->' . App::getLocale(), $slug);
            })->first();

        if (!$sitePage)
        {
            $sitePage = app(CreateSitePage::class)->run($site, $placement);
        }

        return $sitePage;
    }

    #endregion
}
