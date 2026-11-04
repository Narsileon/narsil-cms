<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\Sites;

#region USE

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Narsil\Base\Implementations\Action;
use Narsil\Cms\Contracts\Actions\Sites\CreateSitePage as Contract;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Models\Sites\SitePageOverride;

#endregion

class CreateSitePage extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(Site $site, array $attributes = []): SitePage
    {
        return DB::transaction(function () use ($site, $attributes): SitePage
        {
            $locked = Site::query()
                ->lockForUpdate()
                ->findOrFail($site->getKey());
            $country = $attributes[SitePage::COUNTRY] ?? 'default';

            if (!in_array($country, [...$locked->{Site::RELATION_LOCALES}->pluck(HostLocale::COUNTRY)->all(), 'default'], true))
            {
                throw ValidationException::withMessages([SitePage::COUNTRY => 'This country does not belong to the site.']);
            }

            $pages = SitePage::query()
                ->withoutEagerLoads()
                ->where(SitePage::SITE_ID, $locked->getKey())
                ->whereIn(SitePage::COUNTRY, [$country, 'default'])
                ->with([SitePage::RELATION_OVERRIDES => function ($query) use ($country)
                {
                    $query->where(SitePageOverride::COUNTRY, $country);
                }])->lockForUpdate()->get();
            $parentId = $attributes[SitePage::PARENT_ID] ?? null;

            if (!$parentId)
            {
                $parentId = $pages->first(function (SitePage $page): bool
                {
                    return $page->getRawOriginal(SitePage::PARENT_ID) === null;
                })?->getKey();
            }

            if ($parentId && !$pages->contains(SitePage::ID, $parentId))
            {
                throw ValidationException::withMessages([SitePage::PARENT_ID => 'The parent does not belong to this site and country.']);
            }

            $lastChild = $pages->filter(function (SitePage $page) use ($parentId): bool
            {
                $override = $page->{SitePage::RELATION_OVERRIDES}->first();
                $parent = $page->getRawOriginal(SitePage::PARENT_ID);
                $right = $page->getRawOriginal(SitePage::RIGHT_ID);

                if ($override)
                {
                    $parent = $override->{SitePageOverride::PARENT_ID};
                    $right = $override->{SitePageOverride::RIGHT_ID};
                }

                return (string) $parent === (string) $parentId && $right === null;
            })->sortByDesc(function (SitePage $page) use ($country): bool
            {
                return $page->{SitePage::COUNTRY} === $country;
            })->first();

            $sitePage = SitePage::create([
                SitePage::COUNTRY => $country,
                SitePage::LEFT_ID => $lastChild?->getKey(),
                SitePage::PARENT_ID => $parentId,
                SitePage::SITE_ID => $locked->getKey(),
            ]);

            if ($lastChild)
            {
                if ($country !== 'default' && $lastChild->{SitePage::COUNTRY} === 'default')
                {
                    $override = $lastChild->{SitePage::RELATION_OVERRIDES}->first();
                    $lastChild
                        ->overrides()
                        ->updateOrCreate([SitePageOverride::COUNTRY => $country], [
                            SitePageOverride::LEFT_ID => $override?->{SitePageOverride::LEFT_ID} ?? $lastChild->getRawOriginal(SitePage::LEFT_ID),
                            SitePageOverride::PARENT_ID => $parentId,
                            SitePageOverride::RIGHT_ID => $sitePage->getKey(),
                        ]);
                }
                else
                {
                    $lastChild->update([SitePage::RIGHT_ID => $sitePage->getKey()]);
                }
            }

            return $sitePage;
        });
    }

    #endregion
}
