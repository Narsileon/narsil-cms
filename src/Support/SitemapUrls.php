<?php

declare(strict_types=1);

namespace Narsil\Cms\Support;

#region USE

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Narsil\Cms\Models\Hosts\Host;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Models\Sites\SiteUrl;
use Narsil\Cms\Services\Sites\PageUrlService;

#endregion

class SitemapUrls
{
    #region CONSTRUCTOR

    /**
     * @param Host $host
     * @param HostLocale $hostLocale
     * @param array $baseUrls
     *
     * @return void
     */
    public function __construct(Host $host, HostLocale $hostLocale, array $baseUrls)
    {
        $this->host = $host;
        $this->hostLocale = $hostLocale;

        $this->baseUrls = $baseUrls;
    }

    #endregion

    #region PROPERTIES

    /**
     * The associated host.
     *
     * @var Host
     */
    protected readonly Host $host;

    /**
     * The associated host locale.
     *
     * @var HostLocale
     */
    protected readonly HostLocale $hostLocale;

    /**
     * The associated base urls.
     *
     * @var array
     */
    protected array $baseUrls = [];

    #endregion

    #region PUBLIC METHODS

    /**
     * @return Collection<SitePage>
     */
    public function generate(): Collection
    {
        app(PageUrlService::class)
            ->rebuild($this->host->getKey());

        $urls = SiteUrl::query()
            ->with(SiteUrl::RELATION_HOST_LOCALE_LANGUAGE)
            ->whereIn(SiteUrl::HOST_LOCALE_LANGUAGE_UUID, $this->hostLocale->{HostLocale::RELATION_LANGUAGES}->modelKeys())
            ->get();

        $pages = SitePage::query()
            ->whereIn(SitePage::ID, $urls->pluck(SiteUrl::PAGE_ID))
            ->get();

        foreach ($pages as $page)
        {
            foreach ($urls->where(SiteUrl::PAGE_ID, $page->getKey()) as $url)
            {
                $language = $url->{SiteUrl::RELATION_HOST_LOCALE_LANGUAGE}->{HostLocaleLanguage::LANGUAGE};

                $page->urlPaths[$language] = Str::ltrim(Str::replace($this->baseUrls[$language], '', $url->{SiteUrl::URL}), '/');
            }
        }

        return $pages;
    }

    #endregion
}
