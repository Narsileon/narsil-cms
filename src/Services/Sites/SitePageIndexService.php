<?php

declare(strict_types=1);

namespace Narsil\Cms\Services\Sites;

#region USE

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Narsil\Base\Contracts\Forms\TanStackTableForm;
use Narsil\Base\Http\Data\TanStackTables\DataTableData;
use Narsil\Base\Http\Data\TanStackTables\DataTablePreset;
use Narsil\Base\Models\Users\TanStackTable;
use Narsil\Cms\Implementations\Tables\SitePageTable;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

final class SitePageIndexService
{
    #region PUBLIC METHODS

    /**
     * @param Request $request
     * @param Template $template
     *
     * @return array
     */
    public function data(Request $request, Template $template): array
    {
        $table = new SitePageTable($template);
        $presets = $table->presets();
        $columns = $this->getColumns($table);
        $state = $this->getState($request, $presets, $columns);

        $query = $this->query($template);

        if ($search = $state->global_filter)
        {
            $query->where(function (Builder $query) use ($search): void
            {
                foreach ([SitePage::TITLE, SitePage::SLUG, 'site', SitePage::COUNTRY, 'status'] as $column)
                {
                    $query->orWhereLike($column, '%' . $search . '%');
                }
            });
        }

        $state->applyColumnFilters($query);
        $paginator = $query
            ->orderBy(SitePage::ID)
            ->paginate(perPage: $state->page_size)
            ->withQueryString();
        $payload = $paginator->toArray();
        $payload['data'] = $paginator
            ->getCollection()
            ->map(function (SitePage $page): array
            {
                return $page->getAttributes();
            })->all();
        $payload['meta'] = [
            ...Arr::except($payload, ['data']),
            'columns' => $columns,
            'presets' => [
                'data' => $presets->map(function (TanStackTable $preset): DataTablePreset
                {
                    return DataTablePreset::fromModel($preset);
                }),
                'form' => TanStackTableForm::class,
            ],
            'routes' => $table->routes(),
            'selectable' => false,
            'state' => $state,
        ];
        $payload['links'] = ['prev' => $paginator->previousPageUrl(), 'next' => $paginator->nextPageUrl()];

        return $payload;
    }

    /**
     * @param Template $template
     *
     * @return Builder
     */
    public function query(Template $template): Builder
    {
        $locale = App::getLocale();
        $fallback = config('app.fallback_locale');
        $pages = SitePage::query()
            ->withoutEagerLoads()
            ->whereHas(SitePage::RELATION_REVISIONS, function ($query) use ($template)
            {
                $query->where(Page::TEMPLATE_ID, $template->getKey());
            })
            ->join(Site::TABLE, Site::TABLE . '.' . Site::ID, '=', SitePage::TABLE . '.' . SitePage::SITE_ID)
            ->select([
                SitePage::TABLE . '.' . SitePage::ID,
                SitePage::TABLE . '.' . SitePage::COUNTRY,
                Site::TABLE . '.' . Site::HOSTNAME . ' as ' . SitePage::RELATION_SITE,
            ])
            ->selectRaw(
                'CASE WHEN ' . SitePage::PUBLISHED_PAGE_UUID . ' IS NULL THEN ? ELSE ? END AS status',
                [trans('narsil::ui.unpublished'), trans('narsil::ui.published')],
            );

        foreach ([Page::TITLE, Page::SLUG, Page::UPDATED_AT] as $column)
        {
            $revision = Page::query()
                ->withoutEagerLoads()
                ->whereColumn(Page::SITE_PAGE_ID, SitePage::TABLE . '.' . SitePage::ID)
                ->orderByRaw('CASE WHEN ' . Page::REVISION . ' = -1 THEN 0 ELSE 1 END')
                ->orderByDesc(Page::REVISION)
                ->limit(1);

            if ($column === Page::UPDATED_AT)
            {
                $revision->select($column);
            }
            else
            {
                $revision->selectRaw('COALESCE(' . $column . ' ->> ?, ' . $column . ' ->> ?)', [$locale, $fallback]);
            }

            $pages->selectSub($revision, $column);
        }

        return SitePage::query()
            ->withoutEagerLoads()
            ->fromSub($pages, 'page_index');
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param SitePageTable $table
     *
     * @return array
     */
    private function getColumns(SitePageTable $table): array
    {
        return collect($table->columns())->map(function ($column): array
        {
            return [...$column->toArray(), 'enableSorting' => false];
        })->all();
    }

    /**
     * @param Request $request
     * @param Collection $presets
     * @param array $columns
     *
     * @return DataTableData
     */
    private function getState(Request $request, Collection $presets, array $columns): DataTableData
    {
        $master = $presets->first(function (TanStackTable $preset): bool
        {
            return $preset->getRawOriginal(TanStackTable::NAME) === null;
        });

        if ($selected = $presets->firstWhere(TanStackTable::UUID, $request->input('preset')))
        {
            $master->update([TanStackTable::PRESET_UUID => $selected->getKey()]);
        }

        $state = DataTableData::fromModel($master->{TanStackTable::RELATION_PRESET} ?? $master);

        foreach ([TanStackTable::COLUMN_FILTERS, TanStackTable::COLUMN_ORDER, TanStackTable::COLUMN_VISIBILITY, TanStackTable::GLOBAL_FILTER, TanStackTable::PAGE_SIZE] as $key)
        {
            if ($request->has($key))
            {
                $value = $request->input($key);

                if (is_string($value) && in_array($key, [TanStackTable::COLUMN_FILTERS, TanStackTable::COLUMN_ORDER, TanStackTable::COLUMN_VISIBILITY], true))
                {
                    $value = json_decode($value, true) ?? [];
                }

                $state->set($key, $value);
            }
        }

        $state->set(TanStackTable::SORTING, []);
        $state->set(TanStackTable::ROW_SELECTION, []);
        $state->set(TanStackTable::PAGE_SIZE, max(1, min(100, (int) $state->page_size)));
        $columnIds = collect($columns)
            ->pluck('id')
            ->all();
        $state->set(TanStackTable::COLUMN_FILTERS, collect($state->column_filters)->filter(function ($filter) use ($columnIds): bool
        {
            return in_array(Arr::get($filter, 'id'), $columnIds, true);
        })->values()->all());

        return $state;
    }

    #endregion
}
