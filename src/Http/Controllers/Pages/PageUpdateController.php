<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Pages;

#region USE

use Illuminate\Http\RedirectResponse;
use Narsil\Cms\Contracts\Requests\SitePageFormRequest;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageUpdateController;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

final class PageUpdateController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageFormRequest $request
     * @param Template $template
     * @param SitePage $sitePage
     *
     * @return RedirectResponse
     */
    public function __invoke(SitePageFormRequest $request, Template $template, SitePage $sitePage): RedirectResponse
    {
        abort_unless((int) $sitePage->revision()?->{Page::TEMPLATE_ID} === (int) $template->getKey(), 404);

        return app(SitePageUpdateController::class)($request, $sitePage->site()->firstOrFail(), $sitePage);
    }

    #endregion
}
