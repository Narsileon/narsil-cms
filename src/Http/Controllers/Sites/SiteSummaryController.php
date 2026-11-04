<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites;

#region USE

use Illuminate\Support\Facades\App;
use Illuminate\View\View;
use Narsil\Base\Http\Controllers\RenderController;
use Narsil\Cms\Contracts\Requests\SiteSummaryRequest;
use Narsil\Cms\Http\Data\SummaryData;
use Narsil\Cms\Models\Sites\Site;

#endregion

class SiteSummaryController extends RenderController
{
    #region PUBLIC METHODS

    /**
     * @param SiteSummaryRequest $request
     *
     * @return View
     */
    public function __invoke(SiteSummaryRequest $request): View
    {
        $locale = App::getLocale();

        $sites = Site::query()
            ->orderBy(Site::LABEL . "->$locale", 'asc')
            ->get();

        $items = $sites->map(function (Site $site)
        {
            return new SummaryData(
                href: route('sites.edit', $site->getKey()),
                name: $site->{Site::LABEL},
            );
        });

        return $this->renderBlade('narsil-cms::pages.summary.index', [
            'items' => $items,
        ]);
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * {@inheritDoc}
     */
    protected function getDescription(): string
    {
        return trans('narsil-cms::ui.sites');
    }

    /**
     * {@inheritDoc}
     */
    protected function getTitle(): string
    {
        return trans('narsil-cms::ui.sites');
    }

    #endregion
}
