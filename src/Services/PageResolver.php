<?php

declare(strict_types=1);

namespace Narsil\Cms\Services;

#region USE

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Cms\Models\Globals\Footer;
use Narsil\Cms\Models\Globals\FooterLink;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Models\Sites\SiteUrl;

#endregion

abstract class PageResolver
{
    #region PUBLIC METHODS

    /**
     * @param Request $request
     *
     * @return SitePage
     */
    public static function resolvePage(Request $request): SitePage
    {
        if ($request->boolean(SitePage::QUERY_EDITOR) && $request->filled(SitePage::QUERY_PAGE))
        {
            $page = self::resolvePreviewPage($request);
        }
        else
        {
            $page = self::resolvePublishedPage($request);
        }

        return $page;
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param SitePage $page
     * @param HostLocaleLanguage $language
     *
     * @return SitePage
     */
    private static function preparePage(SitePage $page, HostLocaleLanguage $language): SitePage
    {
        $language->loadMissing(HostLocaleLanguage::RELATION_LOCALE);
        $country = $language->{HostLocaleLanguage::RELATION_LOCALE}->{HostLocale::COUNTRY};

        App::setLocale($language->{HostLocaleLanguage::LANGUAGE});
        Session::put(HostLocale::COUNTRY, $country);

        $page->load(SitePage::RELATION_OVERRIDE);
        $page->loadMissing([
            SitePage::RELATION_SITE . '.' . Site::RELATION_FOOTER . '.' . Footer::RELATION_LINKS . '.' . FooterLink::RELATION_SITE_PAGE . '.' . SitePage::RELATION_URLS . '.' . SiteUrl::RELATION_HOST_LOCALE_LANGUAGE,
            SitePage::RELATION_SITE . '.' . Site::RELATION_HEADER,
            SitePage::RELATION_SITE . '.' . Site::RELATION_SITE_PAGES . '.' . SitePage::RELATION_OVERRIDE,
            SitePage::RELATION_SITE . '.' . Site::RELATION_SITE_PAGES . '.' . SitePage::RELATION_URLS . '.' . SiteUrl::RELATION_HOST_LOCALE_LANGUAGE,
            SitePage::RELATION_URLS . '.' . SiteUrl::RELATION_HOST_LOCALE_LANGUAGE,
        ]);

        $site = $page->{SitePage::RELATION_SITE};
        $pages = $site->{Site::RELATION_SITE_PAGES}
            ->filter(function (SitePage $sitePage) use ($country, $language): bool
            {
                self::scopeUrls($sitePage, $language);

                return in_array($sitePage->{SitePage::COUNTRY}, [$country, HostLocale::COUNTRY_DEFAULT], true);
            });

        $site->setRelation(Site::RELATION_SITE_PAGES, $pages);

        foreach ($site->{Site::RELATION_FOOTER}?->{Footer::RELATION_LINKS} ?? [] as $link)
        {
            $target = $link->{FooterLink::RELATION_SITE_PAGE};

            if ($target)
            {
                self::scopeUrls($target, $language);
            }
        }

        return $page;
    }

    /**
     * @param Request $request
     *
     * @return SitePage
     */
    private static function resolvePreviewPage(Request $request): SitePage
    {
        $page = SitePage::query()
            ->findOrFail($request->query(SitePage::QUERY_PAGE));

        Gate::authorize(AbilityEnum::UPDATE, $page);

        $site = $page->{SitePage::RELATION_SITE};
        $country = $request->query(SitePage::QUERY_COUNTRY, $page->{SitePage::COUNTRY});
        $locale = $site->{Site::RELATION_LOCALES}->firstWhere(HostLocale::COUNTRY, $country);

        abort_unless($locale && in_array($page->{SitePage::COUNTRY}, [$country, HostLocale::COUNTRY_DEFAULT], true), 404);

        $languages = $locale->{HostLocale::RELATION_LANGUAGES};
        $language = $languages->firstWhere(
            HostLocaleLanguage::LANGUAGE,
            $request->query(SitePage::QUERY_LANGUAGE, $languages->first()?->{HostLocaleLanguage::LANGUAGE}),
        );

        abort_unless($language, 404);

        $hostUrl = Str::replace(
            ['{host}', '{country}', '{language}'],
            [$site->{Site::HOSTNAME}, $country, $language->{HostLocaleLanguage::LANGUAGE}],
            $locale->{HostLocale::PATTERN},
        );

        abort_unless(parse_url($hostUrl, PHP_URL_HOST) === $request->getHost(), 404);

        $page->previewRevision = true;

        return self::preparePage($page, $language);
    }

    /**
     * @param Request $request
     *
     * @return SitePage
     */
    private static function resolvePublishedPage(Request $request): SitePage
    {
        $siteUrl = SiteUrl::query()
            ->with(SiteUrl::RELATION_HOST_LOCALE_LANGUAGE)
            ->firstWhere(SiteUrl::URL, Str::lower($request->url()));

        abort_unless($siteUrl, 404);

        $page = $siteUrl->{SiteUrl::RELATION_PAGE};
        $revision = $page->revision(false);

        abort_unless($revision && (!$revision->{Page::PUBLISHED_TO} || $revision->{Page::PUBLISHED_TO}->isFuture()), 404);

        if ($request->boolean(SitePage::QUERY_EDITOR))
        {
            Gate::authorize(AbilityEnum::UPDATE, $page);

            $page->previewRevision = true;
        }

        return self::preparePage($page, $siteUrl->{SiteUrl::RELATION_HOST_LOCALE_LANGUAGE});
    }

    /**
     * @param SitePage $page
     * @param HostLocaleLanguage $language
     *
     * @return void
     */
    private static function scopeUrls(SitePage $page, HostLocaleLanguage $language): void
    {
        $urls = $page->{SitePage::RELATION_URLS}
            ->where(SiteUrl::HOST_LOCALE_LANGUAGE_UUID, $language->getKey())
            ->values();

        $page->setRelation(SitePage::RELATION_URLS, $urls);
    }

    #endregion
}
