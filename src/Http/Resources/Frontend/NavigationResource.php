<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Resources\Frontend;

#region USE

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Models\Sites\SiteUrl;

#endregion

class NavigationResource extends JsonResource
{
    #region PUBLIC METHODS

    /**
     * @param Request $request
     *
     * @return array<string,mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            SitePage::ID => $this->resource->{SitePage::ID},
            SitePage::TITLE => $this->resource->revision($this->resource->previewRevision)?->{Page::TITLE},
            SiteUrl::URL => $this->getUrl($request),

            SitePage::RELATION_CHILDREN => $this->getChildren($request),
        ];
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param Request $request
     *
     * @return array
     */
    private function getChildren(Request $request): array
    {
        return Collection::make($this->resource->{SitePage::RELATION_CHILDREN})->map(function (SitePage $child) use ($request): array
        {
            return new static($child)
                ->toArray($request);
        })->all();
    }

    /**
     * @param Request $request
     *
     * @return string|null
     */
    private function getUrl(Request $request): ?string
    {
        $url = $this->resource->{SitePage::RELATION_URLS}->first()?->{SiteUrl::URL};

        if (App::environment('local') && $request->boolean(SitePage::QUERY_EDITOR) && $this->resource->previewRevision)
        {
            $path = parse_url($request->url(), PHP_URL_PATH);

            if (!is_string($path) || $path === '/')
            {
                $path = '/' . App::getLocale();
            }

            $query = http_build_query([
                SitePage::QUERY_COUNTRY => Session::get(HostLocale::COUNTRY, $this->resource->{SitePage::COUNTRY}),
                SitePage::QUERY_EDITOR => 1,
                SitePage::QUERY_PAGE => $this->resource->getKey(),
                SitePage::QUERY_LANGUAGE => App::getLocale(),
            ]);
            $url = $request->getSchemeAndHttpHost() . $path . '?' . $query;
        }

        return $url;
    }

    #endregion
}
