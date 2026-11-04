<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Narsil\Base\Enums\ModelEventEnum;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Base\Services\ModelService;
use Narsil\Cms\Contracts\Actions\Pages\CreatePage;
use Narsil\Cms\Contracts\Actions\Sites\CreateSitePage;
use Narsil\Cms\Contracts\Requests\SitePageFormRequest;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

class SitePageStoreController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageFormRequest $request
     * @param Site $site
     *
     * @return RedirectResponse
     */
    public function __invoke(SitePageFormRequest $request, Site $site): RedirectResponse
    {
        $attributes = $request->validated();
        $template = Template::query()
            ->findOrFail($attributes[Page::TEMPLATE_ID]);
        $country = $request->query(SitePage::COUNTRY, 'default');
        $sitePage = DB::transaction(function () use ($site, $attributes, $country, $template): SitePage
        {
            $sitePage = app(CreateSitePage::class)->run($site, [
                SitePage::COUNTRY => $country,
                SitePage::PARENT_ID => $attributes[SitePage::PARENT_ID] ?? null,
            ]);
            app(CreatePage::class)->run(
                $sitePage,
                $template,
                Arr::only($attributes, [...Page::SETTINGS, Page::PUBLISHED_FROM, Page::PUBLISHED_TO, Page::CONTENT, 'image_crops']),
            );

            return $sitePage;
        });

        return redirect(route('site-pages.edit', [
            'site' => $site->getKey(),
            'sitePage' => $sitePage->getKey(),
            SitePage::COUNTRY => $country,
        ]))->with('success', ModelService::getSuccessMessage(SitePage::TABLE, ModelEventEnum::CREATED));
    }

    #endregion
}
