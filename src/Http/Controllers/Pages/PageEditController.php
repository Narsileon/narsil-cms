<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Pages;

#region USE

use Illuminate\View\View;
use Narsil\Cms\Contracts\Requests\SitePageEditRequest;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageEditController;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

final class PageEditController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageEditRequest $request
     * @param Template $template
     * @param SitePage $sitePage
     *
     * @return View
     */
    public function __invoke(SitePageEditRequest $request, Template $template, SitePage $sitePage): View
    {
        abort_unless((int) $sitePage->revision()?->{Page::TEMPLATE_ID} === (int) $template->getKey(), 404);

        return app(SitePageEditController::class)($request, $sitePage->site()->firstOrFail(), $sitePage);
    }

    #endregion
}
