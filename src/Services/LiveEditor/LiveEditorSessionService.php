<?php

declare(strict_types=1);

namespace Narsil\Cms\Services\LiveEditor;

#region USE

use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Narsil\Base\Enums\RequestMethodEnum;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Base\Services\LocaleService;
use Narsil\Cms\Contracts\Forms\SitePageForm;
use Narsil\Cms\Http\Resources\LiveEditor\PageNodeTreeResource;
use Narsil\Cms\Http\Resources\SitePages\SitePageFormResource;
use Narsil\Cms\Http\Resources\Sites\SiteResource;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Sites\PageTypeService;

#endregion

class LiveEditorSessionService
{
    #region CONSTANTS

    /**
     * The name of the "create types" attribute.
     *
     * @var string
     */
    final public const CREATE_TYPES = 'createTypes';

    /**
     * The name of the "countries" attribute.
     *
     * @var string
     */
    final public const COUNTRIES = 'countries';

    /**
     * The name of the "edit url" attribute.
     *
     * @var string
     */
    final public const EDIT_URL = 'editUrl';

    /**
     * The name of the "locale" attribute.
     *
     * @var string
     */
    final public const LOCALE = 'locale';

    /**
     * The name of the "page data" attribute.
     *
     * @var string
     */
    final public const PAGE_DATA = 'pageData';

    /**
     * The name of the "page form" attribute.
     *
     * @var string
     */
    final public const PAGE_FORM = 'pageForm';

    /**
     * The name of the "preview url" attribute.
     *
     * @var string
     */
    final public const PREVIEW_URL = 'previewUrl';

    /**
     * The name of the "revision uuid" attribute.
     *
     * @var string
     */
    final public const REVISION_UUID = 'revisionUuid';

    /**
     * The name of the "site hostname" attribute.
     *
     * @var string
     */
    final public const SITE_HOSTNAME = 'siteHostname';

    /**
     * The name of the "site label" attribute.
     *
     * @var string
     */
    final public const SITE_LABEL = 'siteLabel';

    /**
     * The name of the "site page id" attribute.
     *
     * @var string
     */
    final public const SITE_PAGE_ID = 'sitePageId';

    /**
     * The name of the "site page title" attribute.
     *
     * @var string
     */
    final public const SITE_PAGE_TITLE = 'sitePageTitle';

    /**
     * The name of the "tree" attribute.
     *
     * @var string
     */
    final public const TREE = 'tree';

    #endregion

    #region PUBLIC METHODS

    /**
     * @param SitePage $sitePage
     * @param string|null $country
     *
     * @return array
     */
    public function bootstrap(SitePage $sitePage, ?string $country = null): array
    {
        $sitePage->previewRevision = true;
        $revision = $sitePage->revision();
        abort_unless($revision, 404);

        $revision->loadMissing(Page::RELATION_TEMPLATE);

        $sitePage->loadMissing([
            SitePage::RELATION_SITE,
            SitePage::RELATION_URL,
        ]);

        $site = $sitePage->{SitePage::RELATION_SITE};
        $country = $country ?? request()->query(SitePage::COUNTRY, $sitePage->{SitePage::COUNTRY});

        $site->load([
            Site::RELATION_SITE_PAGES => function ($query) use ($country)
            {
                $query->whereIn(SitePage::COUNTRY, [
                    $country,
                    HostLocale::COUNTRY_DEFAULT,
                ]);
            },
            Site::RELATION_OTHER_LOCALES,
        ]);

        $siteData = new SiteResource($site)->resolve();
        $createUrl = route('site-pages.create', [
            'site' => $site->getKey(),
            SitePage::COUNTRY => $country,
            SitePage::PARENT_ID => $site->{Site::RELATION_SITE_PAGES}
                ->firstWhere(SitePage::PARENT_ID, null)
                ?->getKey(),
        ]);

        return [
            self::CREATE_TYPES => app(PageTypeService::class)->choices($createUrl),
            SitePage::COUNTRY => $country,
            self::COUNTRIES => $this->countryOptions($site),
            self::REVISION_UUID => $revision->getKey(),
            self::EDIT_URL => route('site-pages.edit', [
                'site' => $site->getKey(),
                'sitePage' => $sitePage->getKey(),
                SitePage::COUNTRY => $country,
            ]),
            self::LOCALE => App::getLocale(),
            Site::RELATION_PAGES => $siteData[Site::RELATION_PAGES] ?? [],
            self::PAGE_DATA => $this->pageData($sitePage),
            self::PAGE_FORM => $this->pageForm($sitePage),
            self::PREVIEW_URL => $this->previewUrl($sitePage),
            self::SITE_LABEL => $site->{Site::LABEL},
            self::SITE_HOSTNAME => $site->{Site::HOSTNAME},
            self::SITE_PAGE_ID => $sitePage->{SitePage::ID},
            self::SITE_PAGE_TITLE => $sitePage->revision($sitePage->previewRevision)?->{Page::TITLE},
            self::TREE => new PageNodeTreeResource($revision),
        ];
    }

    /**
     * @param SitePage $sitePage
     *
     * @return string|null
     */
    public function previewUrl(SitePage $sitePage): ?string
    {
        $site = $sitePage
            ->site()
            ->with(Site::RELATION_LOCALES . '.' . HostLocale::RELATION_LANGUAGES)
            ->first();
        $locale = $site->{Site::RELATION_LOCALES}
            ->firstWhere(HostLocale::COUNTRY, $sitePage->{SitePage::COUNTRY}) ?? $site->{Site::RELATION_LOCALES}
            ->first();
        $language = $locale->{HostLocale::RELATION_LANGUAGES}->first()->{HostLocaleLanguage::LANGUAGE};
        $url = Str::replace(
            ['{host}', '{country}', '{language}'],
            [$site->{Site::HOSTNAME}, $locale->{HostLocale::COUNTRY}, $language],
            $locale->{HostLocale::PATTERN},
        );

        return $url . '?' . http_build_query([
            SitePage::QUERY_EDITOR => 1,
            SitePage::QUERY_PAGE => $sitePage->getKey(),
            SitePage::QUERY_COUNTRY => $sitePage->{SitePage::COUNTRY},
        ]);
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param Site|null $site
     *
     * @return array<OptionData>
     */
    private function countryOptions(?Site $site): array
    {
        $countries = [
            new OptionData(
                label: trans('narsil::ui.default'),
                value: HostLocale::COUNTRY_DEFAULT
            ),
        ];

        if ($site)
        {
            $otherCountries = $site->{Site::RELATION_OTHER_LOCALES}
                ->pluck(HostLocale::COUNTRY)
                ->all();

            if (count($otherCountries) > 0)
            {
                $countries = [
                    ...$countries,
                    ...LocaleService::countryOptions($otherCountries),
                ];
            }
        }

        return $countries;
    }

    /**
     * @param SitePage $sitePage
     *
     * @return array
     */
    private function pageData(SitePage $sitePage): array
    {
        return new SitePageFormResource($sitePage)->toArray(request());
    }

    /**
     * @param SitePage $sitePage
     *
     * @return SitePageForm
     */
    private function pageForm(SitePage $sitePage): SitePageForm
    {
        $template = $sitePage->revision()?->{Page::RELATION_TEMPLATE};

        return app(SitePageForm::class, ['template' => $template, 'model' => $sitePage])
            ->action(route('site-pages.update', [
                'site' => $sitePage->{SitePage::SITE_ID},
                'sitePage' => $sitePage->{SitePage::ID},
            ]))
            ->id($sitePage->{SitePage::ID})
            ->method(RequestMethodEnum::PATCH->value)
            ->submitLabel(trans('narsil::ui.update'));
    }

    #endregion
}
