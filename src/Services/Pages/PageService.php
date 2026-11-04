<?php

declare(strict_types=1);

namespace Narsil\Cms\Services\Pages;

#region USE

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Narsil\Base\Models\Storages\Asset;
use Narsil\Base\Services\Assets\AssetImageService;
use Narsil\Base\Services\RevisionService;
use Narsil\Base\Validation\FormRule;
use Narsil\Cms\Contracts\Actions\Pages\SyncPageNodes;
use Narsil\Cms\Jobs\SitemapJob;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Models\Pages\PageNodeRelation;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Sites\PageUrlService;

#endregion

final class PageService
{
    #region PUBLIC METHODS

    /**
     * @param SitePage $page
     *
     * @return Page
     */
    public function draft(SitePage $page): Page
    {
        return DB::transaction(function () use ($page)
        {
            $locked = SitePage::query()
                ->lockForUpdate()
                ->findOrFail($page->getKey());
            $draft = $locked->{SitePage::RELATION_DRAFT};

            if (!$draft)
            {
                $source = $locked->revision();
                abort_unless($source, 404);
                $draft = $source->snapshot();
                $locked->update([SitePage::DRAFT_PAGE_UUID => $draft->getKey()]);
            }

            $page->refresh();
            $page->setRelation(SitePage::RELATION_DRAFT, $draft);

            return $draft;
        });
    }

    /**
     * @param SitePage $page
     * @param string|null $revisionUuid
     * @param bool $dispatchSitemap
     *
     * @return SitePage
     */
    public function publish(SitePage $page, ?string $revisionUuid = null, bool $dispatchSitemap = true): SitePage
    {
        return DB::transaction(function () use ($page, $revisionUuid, $dispatchSitemap)
        {
            Site::query()
                ->lockForUpdate()
                ->findOrFail($page->{SitePage::SITE_ID});
            $locked = SitePage::query()
                ->lockForUpdate()
                ->findOrFail($page->getKey());
            $revisions = $locked
                ->revisions()
                ->where(Page::REVISION, '>', 0);
            if ($revisionUuid)
            {
                $revisions->whereKey($revisionUuid);
            }

            $revision = $revisions->firstOrFail();

            Validator::make($revision->only(Page::PUBLISHED_TO), [
                Page::PUBLISHED_TO => [FormRule::NULLABLE, FormRule::after('now')],
            ])->validate();

            $locked->update([SitePage::PUBLISHED_PAGE_UUID => $revision->getKey()]);
            $revision->update([Page::PUBLISHED_FROM => null]);
            app(PageUrlService::class)->rebuild($locked->{SitePage::SITE_ID});

            if ($dispatchSitemap)
            {
                $this->dispatchSitemap($locked);
            }

            return $page->refresh();
        });
    }

    /**
     * @param SitePage $page
     * @param string $revisionUuid
     *
     * @return Page
     */
    public function restore(SitePage $page, string $revisionUuid): Page
    {
        return DB::transaction(function () use ($page, $revisionUuid)
        {
            $locked = SitePage::query()
                ->lockForUpdate()
                ->findOrFail($page->getKey());
            $source = $locked
                ->revisions()
                ->where(Page::REVISION, '>', 0)
                ->findOrFail($revisionUuid);
            $locked
                ->revisions()
                ->where(Page::REVISION, -1)
                ->delete();
            $draft = $source->snapshot();
            $locked->update([SitePage::DRAFT_PAGE_UUID => $draft->getKey()]);

            return $draft;
        });
    }

    /**
     * @param SitePage $page
     * @param array $attributes
     *
     * @return Page
     */
    public function save(SitePage $page, array $attributes = []): Page
    {
        return DB::transaction(function () use ($page, $attributes)
        {
            $locked = SitePage::query()
                ->lockForUpdate()
                ->findOrFail($page->getKey());
            $draft = $this->draft($locked);

            $draft->fill($this->getSettings($attributes));

            if (Arr::has($attributes, Page::CONTENT))
            {
                $draft
                    ->nodes()
                    ->delete();
                app(SyncPageNodes::class)->run($draft, $attributes[Page::CONTENT]);
                $this->saveImageCrops($draft, $attributes['image_crops'] ?? []);
            }

            if ($draft->{Page::PUBLISHED_FROM} && $draft->{Page::PUBLISHED_TO})
            {
                Validator::make($draft->only([Page::PUBLISHED_FROM, Page::PUBLISHED_TO]), [
                    Page::PUBLISHED_TO => [FormRule::after(Page::PUBLISHED_FROM)],
                ])->validate();
            }

            app(RevisionService::class)->save($locked->revisions(), $draft);
            $locked->update([SitePage::DRAFT_PAGE_UUID => null]);
            $this->prune($locked);

            return $draft->refresh();
        });
    }

    /**
     * @return void
     */
    public function scheduled(): void
    {
        $this->publishScheduledPages();
        $this->unpublishExpiredPages();
    }

    /**
     * @param SitePage $page
     * @param bool $dispatchSitemap
     *
     * @return SitePage
     */
    public function unpublish(SitePage $page, bool $dispatchSitemap = true): SitePage
    {
        return DB::transaction(function () use ($page, $dispatchSitemap)
        {
            Site::query()
                ->lockForUpdate()
                ->findOrFail($page->{SitePage::SITE_ID});
            $page->update([SitePage::PUBLISHED_PAGE_UUID => null]);
            app(PageUrlService::class)->rebuild($page->{SitePage::SITE_ID});

            if ($dispatchSitemap)
            {
                $this->dispatchSitemap($page);
            }

            return $page->refresh();
        });
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param SitePage $page
     *
     * @return void
     */
    private function dispatchSitemap(SitePage $page): void
    {
        DB::afterCommit(function () use ($page)
        {
            SitemapJob::dispatch($page->site()->first());
        });
    }

    /**
     * @param array $attributes
     *
     * @return array
     */
    private function getSettings(array $attributes): array
    {
        $settings = Arr::only($attributes, [...Page::SETTINGS, Page::PUBLISHED_FROM, Page::PUBLISHED_TO]);
        $image = $settings[Page::OPEN_GRAPH_IMAGE] ?? null;

        if ($image instanceof UploadedFile)
        {
            $path = $image->storePublicly('page-images', 'public');
            $settings[Page::OPEN_GRAPH_IMAGE] = Storage::disk('public')->url($path);
        }

        return $settings;
    }

    /**
     * @param SitePage $page
     *
     * @return void
     */
    private function prune(SitePage $page): void
    {
        $protectedIds = $page
            ->revisions()
            ->whereNotNull(Page::PUBLISHED_FROM)
            ->pluck(Page::UUID)
            ->all();
        $protectedIds[] = $page->{SitePage::PUBLISHED_PAGE_UUID};

        app(RevisionService::class)->prune($page->revisions(), $protectedIds);
    }

    /**
     * @return void
     */
    private function publishScheduledPages(): void
    {
        $pageIds = Page::query()
            ->where(Page::REVISION, '>', 0)
            ->whereNotNull(Page::PUBLISHED_FROM)
            ->where(Page::PUBLISHED_FROM, '<=', now())
            ->distinct()
            ->pluck(Page::SITE_PAGE_ID);

        foreach ($pageIds as $pageId)
        {
            $page = SitePage::query()
                ->findOrFail($pageId);
            $due = $page
                ->revisions()
                ->where(Page::REVISION, '>', 0)
                ->whereNotNull(Page::PUBLISHED_FROM)
                ->where(Page::PUBLISHED_FROM, '<=', now())
                ->get();
            $eligible = $due->first(function (Page $revision): bool
            {
                return !$revision->{Page::PUBLISHED_TO} || $revision->{Page::PUBLISHED_TO}->isFuture();
            });

            if ($eligible)
            {
                $this->publish($page, $eligible->getKey());
            }

            Page::query()
                ->whereIn(Page::UUID, $due->modelKeys())
                ->update([Page::PUBLISHED_FROM => null]);
        }
    }

    /**
     * @param Page $page
     * @param array $crops
     *
     * @return void
     */
    private function saveImageCrops(Page $page, array $crops): void
    {
        foreach ($page->nodes()->with(PageNode::RELATION_RELATIONS)->get() as $node)
        {
            $encoded = Arr::get($crops, $node->{PageNode::PATH});

            if (!is_string($encoded) || $encoded === '')
            {
                continue;
            }

            $values = json_decode($encoded, true);

            if (!is_array($values))
            {
                throw ValidationException::withMessages(['image_crops' => 'Invalid image crop.']);
            }

            foreach ($node->{PageNode::RELATION_RELATIONS} as $relation)
            {
                $entry = $values[$relation->{PageNodeRelation::LANGUAGE}] ?? null;

                if ($relation->{PageNodeRelation::TARGET_TYPE} !== Asset::TABLE || !is_array($entry) || ($entry['asset'] ?? null) !== Asset::TABLE . '-' . $relation->{PageNodeRelation::TARGET_ID})
                {
                    continue;
                }

                $validated = Validator::make($entry, [
                    'crop' => [FormRule::REQUIRED, FormRule::array(['x', 'y', 'width', 'height'])],
                    'crop.x' => [FormRule::REQUIRED, FormRule::NUMERIC, FormRule::between(0, 1)],
                    'crop.y' => [FormRule::REQUIRED, FormRule::NUMERIC, FormRule::between(0, 1)],
                    'crop.width' => [FormRule::REQUIRED, FormRule::NUMERIC, FormRule::greaterThan(0), FormRule::max(1)],
                    'crop.height' => [FormRule::REQUIRED, FormRule::NUMERIC, FormRule::greaterThan(0), FormRule::max(1)],
                ])->validate();
                $crop = $validated['crop'];

                if ($crop['x'] + $crop['width'] > 1 || $crop['y'] + $crop['height'] > 1)
                {
                    throw ValidationException::withMessages(['image_crops' => 'The crop must fit within the image.']);
                }

                $asset = Asset::query()->findOrFail($relation->{PageNodeRelation::TARGET_ID});

                if (!AssetImageService::supports($asset->{Asset::PATH}))
                {
                    throw ValidationException::withMessages(['image_crops' => 'This image format cannot be cropped.']);
                }

                $node->setTranslation(PageNode::VALUE, $relation->{PageNodeRelation::LANGUAGE}, [
                    'asset' => $entry['asset'],
                    'crop' => $crop,
                ]);
                $node->save();
            }
        }
    }

    /**
     * @return void
     */
    private function unpublishExpiredPages(): void
    {
        $pages = SitePage::query()
            ->whereHas(SitePage::RELATION_PUBLISHED_REVISION, function (Builder $query): void
            {
                $query
                    ->whereNotNull(Page::PUBLISHED_TO)
                    ->where(Page::PUBLISHED_TO, '<=', now());
            })->get();

        foreach ($pages as $page)
        {
            $this->unpublish($page);
        }
    }

    #endregion
}
