<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Pages;

#region USE

use Illuminate\View\View;
use Narsil\Base\Http\Controllers\RenderController;
use Narsil\Cms\Contracts\Requests\PageIndexRequest;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Services\Sites\SitePageIndexService;

#endregion

final class PageIndexController extends RenderController
{
    #region PUBLIC METHODS

    /**
     * @param PageIndexRequest $request
     * @param Template|null $template
     *
     * @return View
     */
    public function __invoke(PageIndexRequest $request, ?Template $template = null): View
    {
        abort_unless($template, 404);

        return $this->renderBlade('narsil::pages.resources.index', [
            'collection' => app(SitePageIndexService::class)->data($request, $template),
        ]);
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * {@inheritDoc}
     */
    protected function getDescription(): string
    {
        return $this->getTitle();
    }

    /**
     * {@inheritDoc}
     */
    protected function getTitle(): string
    {
        return request()->route('template')->{Template::SINGULAR};
    }

    #endregion
}
