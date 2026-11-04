<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;
use Narsil\Base\Http\Controllers\RedirectController;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Base\Http\Requests\SearchRequest;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

class SitePageSearchController extends RedirectController
{
    #region PUBLIC METHODS

    /**
     * @param SearchRequest $request
     *
     * @return JsonResponse
     */
    public function __invoke(SearchRequest $request): JsonResponse
    {
        $locale = App::getLocale();

        $search = $request->validated(SearchRequest::SEARCH);

        $selectOptions = SitePage::query()
            ->when($search, function ($query) use ($locale, $search)
            {
                return $query
                    ->whereHas(SitePage::RELATION_REVISIONS, function ($query) use ($locale, $search)
                    {
                        $query->where(Page::SLUG . '->' . $locale, 'like', "%$search%");
                    });
            })
            ->when($request->input('types'), function ($query) use ($request)
            {
                $query->whereHas(SitePage::RELATION_REVISIONS, function ($query) use ($request)
                {
                    $query->whereIn(Page::TEMPLATE_ID, $request->input('types'));
                });
            })
            ->get()
            ->map(function (SitePage $sitePage)
            {
                $sitePage->previewRevision = true;

                return new OptionData(
                    label: $sitePage->revision($sitePage->previewRevision)?->{Page::SLUG},
                    value: $sitePage->{SitePage::ID},
                )->identifier($sitePage->{SitePage::ATTRIBUTE_IDENTIFIER});
            })
            ->all();

        return response()
            ->json($selectOptions);
    }

    #endregion
}
