<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\Http\RedirectResponse;
use Narsil\Base\Enums\ModelEventEnum;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Base\Services\ModelService;
use Narsil\Cms\Contracts\Requests\SitePageFormRequest;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Pages\PageService;

#endregion

class SitePageUpdateController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageFormRequest $request
     * @param Site $site
     * @param SitePage $sitePage
     *
     * @return RedirectResponse
     */
    public function __invoke(SitePageFormRequest $request, Site $site, SitePage $sitePage): RedirectResponse
    {
        $attributes = $request->validated();
        $template = $sitePage->revision()?->{Page::RELATION_TEMPLATE};

        $service = app(PageService::class);

        $revision = $service->save($sitePage, $attributes);

        if ($request->boolean('published'))
        {
            $service->publish($sitePage, $revision->getKey());
        }

        $route = 'site-pages.edit';

        $parameters = [
            'site' => $sitePage->{SitePage::SITE_ID},
            'sitePage' => $sitePage->getKey(),
            SitePage::COUNTRY => $request->query(SitePage::COUNTRY, 'default'),
        ];

        if ($request->routeIs('pages.update'))
        {
            $route = 'pages.edit';
            $parameters['template'] = $template->{Template::HANDLE};
        }

        return redirect(route($route, $parameters))
            ->with('success', ModelService::getSuccessMessage(SitePage::TABLE, ModelEventEnum::UPDATED));
    }

    #endregion
}
