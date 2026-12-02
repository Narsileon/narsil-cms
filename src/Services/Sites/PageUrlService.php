<?php

declare(strict_types=1);

namespace Narsil\Cms\Services\Sites;

#region USE

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Models\Sites\SitePageOverride;
use Narsil\Cms\Models\Sites\SiteUrl;

#endregion

final class PageUrlService
{
    #region PUBLIC METHODS

    /**
     * @param int $siteId
     *
     * @return void
     */
    public function rebuild(int $siteId): void
    {
        DB::transaction(function () use ($siteId)
        {
            $site = Site::query()
                ->lockForUpdate()
                ->findOrFail($siteId);
            $pages = $site
                ->sitePages()
                ->with(SitePage::RELATION_OVERRIDES)
                ->get();
            $rows = [];
            $seen = [];

            foreach ($site->{Site::RELATION_LOCALES} as $locale)
            {
                $country = $locale->{HostLocale::COUNTRY};
                $tree = $pages->filter(function (SitePage $page) use ($country): bool
                {
                    return in_array($page->{SitePage::COUNTRY}, [$country, HostLocale::COUNTRY_DEFAULT], true);
                })->groupBy(function (SitePage $page) use ($country)
                {
                    $override = $page->{SitePage::RELATION_OVERRIDES}->firstWhere(SitePageOverride::COUNTRY, $country);
                    $parent = $page->getRawOriginal(SitePage::PARENT_ID);

                    if ($override)
                    {
                        $parent = $override->{SitePageOverride::PARENT_ID};
                    }

                    return $parent ?? '';
                });

                foreach ($locale->{HostLocale::RELATION_LANGUAGES} as $language)
                {
                    $base = Str::lower(Str::replace(
                        ['{host}', '{country}', '{language}'],
                        [$site->{Site::HOSTNAME}, $country, $language->{HostLocaleLanguage::LANGUAGE}],
                        $locale->{HostLocale::PATTERN},
                    ));
                    $this->buildUrls(
                        ancestors: [],
                        base: $base,
                        language: $language,
                        parentId: null,
                        path: '',
                        rows: $rows,
                        seen: $seen,
                        tree: $tree,
                    );
                }
            }

            $languageIds = $site->{Site::RELATION_LOCALES}->flatMap(function (HostLocale $locale)
            {
                return $locale->{HostLocale::RELATION_LANGUAGES}->modelKeys();
            });
            $candidateUrls = collect($seen)
                ->keys()
                ->all();

            $conflict = SiteUrl::query()
                ->whereNotIn(SiteUrl::HOST_LOCALE_LANGUAGE_UUID, $languageIds)
                ->whereIn(SiteUrl::URL, $candidateUrls)
                ->exists();

            if ($conflict)
            {
                throw ValidationException::withMessages([SitePage::SLUG => 'A published URL already belongs to another site.']);
            }

            SiteUrl::query()
                ->whereIn(SiteUrl::HOST_LOCALE_LANGUAGE_UUID, $languageIds)
                ->delete();

            if ($rows)
            {
                SiteUrl::insert($rows);
            }
        });
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param Collection $tree
     * @param int|null $parentId
     * @param string $path
     * @param string $base
     * @param HostLocaleLanguage $language
     * @param array $rows
     * @param array $seen
     * @param array $ancestors
     *
     * @return void
     */
    private function buildUrls(Collection $tree, ?int $parentId, string $path, string $base, HostLocaleLanguage $language, array &$rows, array &$seen, array $ancestors): void
    {
        foreach ($tree->get($parentId ?? '', []) as $page)
        {
            $revision = $page->revision(false);

            if ($revision && (!$revision->{Page::PUBLISHED_TO} || $revision->{Page::PUBLISHED_TO}->isFuture()))
            {
                if (in_array($page->getKey(), $ancestors, true))
                {
                    throw ValidationException::withMessages([SitePage::PARENT_ID => 'The page tree contains a cycle.']);
                }

                $nextPath = '';

                if ($parentId !== null)
                {
                    $slug = $revision->getTranslationWithFallback(Page::SLUG, $language->{HostLocaleLanguage::LANGUAGE});
                    $nextPath = Str::trim($path . '/' . rawurlencode((string) $slug), '/');
                }

                $url = Str::rtrim($base, '/');

                if ($nextPath !== '')
                {
                    $url .= '/' . $nextPath;
                }

                $url = Str::lower($url);

                if (isset($seen[$url]))
                {
                    throw ValidationException::withMessages([SitePage::SLUG => 'Two published pages resolve to the same URL: ' . $url]);
                }

                $seen[$url] = true;
                $rows[] = [
                    SiteUrl::CREATED_AT => now(),
                    SiteUrl::HOST_LOCALE_LANGUAGE_UUID => $language->getKey(),
                    SiteUrl::PAGE_ID => $page->getKey(),
                    SiteUrl::UPDATED_AT => now(),
                    SiteUrl::URL => $url,
                    SiteUrl::UUID => (string) Str::uuid7(),
                ];
                $this->buildUrls(
                    ancestors: [...$ancestors, $page->getKey()],
                    base: $base,
                    language: $language,
                    parentId: $page->getKey(),
                    path: $nextPath,
                    rows: $rows,
                    seen: $seen,
                    tree: $tree,
                );
            }
        }
    }

    #endregion
}
