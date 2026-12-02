<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Pages;

#region USE

use Illuminate\View\View;
use Narsil\Base\Http\Controllers\RenderController;
use Narsil\Base\Services\ModelService;
use Narsil\Cms\Contracts\Requests\PageIndexRequest;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Sites\SitePage;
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
        if ($template)
        {
            $view = $this->renderBlade('narsil::pages.resources.index', [
                'collection' => app(SitePageIndexService::class)->data($request, $template),
            ]);
        }
        else
        {
            $items = Template::query()->withoutEagerLoads()->orderBy(Template::ID)->get()->map(function (Template $template): array
            {
                return [
                    'href' => route('pages.index', ['template' => $template->{Template::HANDLE}]),
                    'icon' => $template->{Template::ICON} ?? 'fa-solid-file',
                    'name' => $template->{Template::SINGULAR},
                ];
            });
            $view = $this->renderBlade('narsil::pages.summary.index', [
                'items' => $items,
            ]);
        }

        return $view;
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
        return request()->route('template')?->{Template::SINGULAR} ?? ModelService::getTableLabel(SitePage::TABLE);
    }

    #endregion
}
