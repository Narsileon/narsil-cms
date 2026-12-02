<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Resources\Frontend;

#region USE

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Narsil\Base\Contracts\RelationInput;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Base\Http\Data\Forms\FieldData;
use Narsil\Base\Http\Data\Forms\InputData;
use Narsil\Base\Http\Data\Forms\Inputs\SelectInputData;
use Narsil\Base\Http\Data\Forms\Inputs\TableInputData;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Base\Models\Storages\Asset;
use Narsil\Base\Narsil;
use Narsil\Base\Services\Assets\AssetImageService;
use Narsil\Cms\Form\Http\Resources\Frontend\FormResource;
use Narsil\Cms\Form\Models\Form;
use Narsil\Cms\Http\Data\Forms\Inputs\BuilderInputData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Models\Pages\PageNodeRelation;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Models\Sites\SiteUrl;

#endregion

class SitePageResource extends JsonResource
{
    #region PROPERTIES

    /**
     * @var Collection<string,PageNode>
     */
    protected Collection $nodes;

    #endregion

    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function toArray(Request $request): array
    {
        $robots = $this->resource->revision($this->resource->previewRevision)?->{Page::ROBOTS};
        $urls = $this->getUrls($request);
        $indexable = !$this->resource->previewRevision && !Str::contains($robots, 'noindex');

        return [
            'alternate_urls' => $indexable ? $this->getAlternateUrls($urls) : [],
            'canonical_url' => $indexable ? $this->getCanonicalUrl($urls) : null,
            'change_freq' => $this->resource->revision($this->resource->previewRevision)?->{Page::CHANGE_FREQ},
            'data' => $this->resolveData($request),
            'id' => $this->resource->{SitePage::ID},
            'meta_description' => $this->resource->revision($this->resource->previewRevision)?->{Page::META_DESCRIPTION},
            'open_graph_description' => $this->resource->revision($this->resource->previewRevision)?->{Page::OPEN_GRAPH_DESCRIPTION},
            'open_graph_image' => $this->resource->revision($this->resource->previewRevision)?->{Page::OPEN_GRAPH_IMAGE},
            'open_graph_title' => $this->resource->revision($this->resource->previewRevision)?->{Page::OPEN_GRAPH_TITLE},
            'open_graph_type' => $this->resource->revision($this->resource->previewRevision)?->{Page::OPEN_GRAPH_TYPE},
            'priority' => $this->resource->revision($this->resource->previewRevision)?->{Page::PRIORITY},
            'robots' => $robots,
            'slug' => $this->resource->revision($this->resource->previewRevision)?->{Page::SLUG},
            'title' => $this->resource->revision($this->resource->previewRevision)?->{Page::TITLE},
            'type' => $this->resource->revision($this->resource->previewRevision)?->{Page::RELATION_TEMPLATE}->{Template::HANDLE},
            'urls' => $urls,
        ];
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param array $data
     * @param string|null $parentUuid
     * @param string|null $path
     * @param Request $request
     *
     * @return array
     */
    protected function processNodes(array $data, ?string $parentUuid, ?string $path, Request $request): array
    {
        foreach ($this->nodes->get($parentUuid, []) as $node)
        {
            $element = $node->{PageNode::RELATION_ELEMENT};
            $handle = $element->{AbstractFormElement::HANDLE};

            if ($element->{AbstractFormElement::BASE_TYPE} === Field::TABLE)
            {
                $field = $element->{AbstractFormElement::RELATION_BASE};
                $key = $handle;

                if ($path)
                {
                    $key = "$path.$handle";
                }

                if ($field->{Field::TYPE} === BuilderInputData::TYPE)
                {
                    $blockNodes = $this->nodes->get($node->{PageNode::UUID}, []);
                    $realIndex = 0;

                    foreach ($blockNodes as $blockNode)
                    {
                        if ($blockNode->getTranslationWithFallback(PageNode::ACTIVE, App::getLocale()) === false)
                        {
                            continue;
                        }

                        Arr::set($data, "$key.$realIndex", [
                            Block::HANDLE => $blockNode->{PageNode::RELATION_BLOCK}->{Block::HANDLE},
                            PageNode::BLOCK_ID => $blockNode->{PageNode::BLOCK_ID},
                            PageNode::UUID => $blockNode->{PageNode::UUID},
                        ]);
                        $nextPath = "$key.$realIndex." . PageNode::RELATION_CHILDREN;
                        $data = $this->processNodes($data, $blockNode->{PageNode::UUID}, $nextPath, $request);
                        $realIndex++;
                    }
                }
                elseif ($field->{Field::TYPE} === TableInputData::TYPE)
                {
                    Arr::set($data, $key, $this->getTableValue($node, $field, $request));
                }
                elseif ($node->{PageNode::RELATION_RELATIONS}->count() > 0)
                {
                    $relations = $node->{PageNode::RELATION_RELATIONS}->where(PageNodeRelation::LANGUAGE, App::getLocale());

                    if ($relations->isEmpty())
                    {
                        $relations = $node->{PageNode::RELATION_RELATIONS}->where(PageNodeRelation::LANGUAGE, Config::get('app.fallback_locale'));
                    }

                    if ($relations->isEmpty() && $firstRelation = $node->{PageNode::RELATION_RELATIONS}->first())
                    {
                        $relations = $node->{PageNode::RELATION_RELATIONS}
                            ->where(PageNodeRelation::LANGUAGE, $firstRelation->{PageNodeRelation::LANGUAGE});
                    }

                    $identifiers = Arr::wrap($node->{PageNode::VALUE});
                    $relations = $relations->sortBy(function (PageNodeRelation $relation) use ($identifiers): int
                    {
                        $position = array_search(
                            $relation->{PageNodeRelation::TARGET_TYPE} . '-' . $relation->{PageNodeRelation::TARGET_ID},
                            $identifiers,
                            true,
                        );

                        if ($position === false)
                        {
                            $position = count($identifiers);
                        }

                        return $position;
                    });
                    $value = null;

                    if (Arr::get((array) $field->{Field::SETTINGS}, SelectInputData::MULTIPLE, false))
                    {
                        $value = $relations->map(function (PageNodeRelation $relation) use ($node, $request)
                        {
                            return $this->getRelationValue($relation, $request, $node);
                        })->all();
                    }
                    elseif ($relation = $relations->first())
                    {
                        $value = $this->getRelationValue($relation, $request, $node);
                    }

                    Arr::set($data, $key, $value);
                }
                else
                {
                    Arr::set($data, $key, $node->{PageNode::VALUE});
                }
            }
            else
            {
                $block = $element->{AbstractFormElement::RELATION_BASE};
                $nextPath = $path;

                if (!$block->{Block::VIRTUAL})
                {
                    $nextPath = $handle;

                    if ($path)
                    {
                        $nextPath = "$path.$handle";
                    }
                }
                $data = $this->processNodes($data, $node->{PageNode::UUID}, $nextPath, $request);
            }
        }

        return $data;
    }

    /**
     * @param Request $request
     *
     * @return array
     */
    protected function resolveData(Request $request): array
    {
        $revision = $this->resource->revision($this->resource->previewRevision);

        if (!$revision)
        {
            return [];
        }

        $nodes = $revision->{Page::RELATION_NODES};

        $nodes->loadMissing([
            PageNode::RELATION_BLOCK,
            PageNode::RELATION_ELEMENT,
            PageNode::RELATION_RELATIONS . '.' . PageNodeRelation::RELATION_TARGET,
        ]);

        $this->nodes = $nodes->groupBy(PageNode::PARENT_UUID);

        return $this->processNodes([], null, null, $request);
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param array<int,array<string,mixed>> $urls
     *
     * @return array<int,array{language:string,url:string}>
     */
    private function getAlternateUrls(array $urls): array
    {
        return collect($urls)
            ->filter(function (array $url): bool
            {
                return is_string($url[HostLocaleLanguage::LANGUAGE] ?? null) && is_string($url[SiteUrl::URL] ?? null);
            })
            ->map(function (array $url): array
            {
                return [
                    HostLocaleLanguage::LANGUAGE => $url[HostLocaleLanguage::LANGUAGE],
                    SiteUrl::URL => $url[SiteUrl::URL],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param array<int,array<string,mixed>> $urls
     *
     * @return string|null
     */
    private function getCanonicalUrl(array $urls): ?string
    {
        $url = collect($urls)->firstWhere(HostLocaleLanguage::LANGUAGE, App::getLocale())
            ?? collect($urls)->first();

        return $url[SiteUrl::URL] ?? null;
    }

    /**
     * @param SitePage $page
     * @param Request $request
     *
     * @return array<string,mixed>
     */
    private function getPageReferenceValue(SitePage $page, Request $request): array
    {
        $editorPreview = App::environment('local')
            && $request->boolean(SitePage::QUERY_EDITOR)
            && Gate::allows(AbilityEnum::UPDATE, $page);

        $page->previewRevision = $editorPreview;
        $url = null;

        if ($editorPreview)
        {
            $path = parse_url($request->url(), PHP_URL_PATH);

            if (!is_string($path) || $path === '/')
            {
                $path = '/' . App::getLocale();
            }

            $url = $request->getSchemeAndHttpHost() . $path . '?' . http_build_query([
                SitePage::QUERY_COUNTRY => Session::get(HostLocale::COUNTRY, $page->{SitePage::COUNTRY}),
                SitePage::QUERY_EDITOR => 1,
                SitePage::QUERY_PAGE => $page->getKey(),
                SitePage::QUERY_LANGUAGE => App::getLocale(),
            ]);
        }
        else
        {
            $page->loadMissing(SitePage::RELATION_URLS . '.' . SiteUrl::RELATION_HOST_LOCALE_LANGUAGE);
            $siteUrl = $page->{SitePage::RELATION_URLS}
                ->firstWhere(SiteUrl::RELATION_HOST_LOCALE_LANGUAGE . '.' . HostLocaleLanguage::LANGUAGE, App::getLocale())
                ?? $page->{SitePage::RELATION_URLS}->first();
            $url = $siteUrl?->{SiteUrl::URL};
        }

        return [
            SitePage::ID => $page->getKey(),
            SitePage::TITLE => $page->revision($page->previewRevision)?->{Page::TITLE},
            SiteUrl::URL => $url,
        ];
    }

    /**
     * @param PageNodeRelation $relation
     * @param Request $request
     * @param PageNode $node
     *
     * @return mixed
     */
    private function getRelationValue(PageNodeRelation $relation, Request $request, PageNode $node): mixed
    {
        $field = $node->{PageNode::RELATION_ELEMENT}?->{AbstractFormElement::RELATION_BASE};
        $input = app(Narsil::class)->fields()[$field?->{Field::TYPE}] ?? null;

        if ($input && is_subclass_of($input, RelationInput::class))
        {
            $target = $input::resolveReference($relation->{PageNodeRelation::TARGET_TYPE} . '-' . $relation->{PageNodeRelation::TARGET_ID});
        }
        else
        {
            $target = $relation->{PageNodeRelation::RELATION_TARGET};

            if ($target && class_exists(Form::class) && $relation->{PageNodeRelation::TARGET_TYPE} === Form::TABLE)
            {
                $target = new FormResource($target)
                    ->toArray($request);
            }
            elseif ($target && $relation->{PageNodeRelation::TARGET_TYPE} === SitePage::TABLE)
            {
                $target = $this->getPageReferenceValue($target, $request);
            }
            elseif ($target instanceof Asset)
            {
                $asset = $target->toArray();
                $value = $node->getTranslations(PageNode::VALUE)[$relation->{PageNodeRelation::LANGUAGE}] ?? null;
                $responsive = null;

                if (is_array($value) && isset($value['crop']) && AssetImageService::supports($target->{Asset::PATH}))
                {
                    $sources = app(AssetImageService::class)->cached($target->{Asset::PATH}, $value['crop']);
                    $responsive = app(AssetImageService::class)->responsive($sources);
                }

                if ($responsive !== null)
                {
                    $asset[Asset::ATTRIBUTE_RESPONSIVE] = $responsive;
                }

                $target = $asset;
            }
            elseif ($target)
            {
                $target = $target->toArray();
            }
        }

        return $target;
    }

    /**
     * @param PageNode $node
     * @param Field $field
     * @param Request $request
     *
     * @return array
     */
    private function getTableValue(PageNode $node, Field $field, Request $request): array
    {
        $rows = $node->{PageNode::VALUE} ?? [];
        $relations = $node->{PageNode::RELATION_RELATIONS}->keyBy(function (PageNodeRelation $relation): string
        {
            return $relation->{PageNodeRelation::TARGET_TYPE} . '-' . $relation->{PageNodeRelation::TARGET_ID};
        });

        foreach ($rows as &$row)
        {
            foreach (Arr::get((array) $field->{Field::SETTINGS}, TableInputData::COLUMNS, []) as $column)
            {
                $key = Arr::get($column, FieldData::ID);
                $identifier = Arr::get($row, $key);

                if (in_array(Arr::get($column, FieldData::INPUT . '.' . InputData::TYPE), app(Narsil::class)->relations(), true) && is_string($identifier) && $relation = $relations->get($identifier))
                {
                    Arr::set($row, $key, $this->getRelationValue($relation, $request, $node));
                }
            }
        }

        return $rows;
    }

    /**
     * @param Request $request
     *
     * @return array
     */
    private function getUrls(Request $request): array
    {
        return $this->resource->{SitePage::RELATION_URLS}->map(function (SiteUrl $url) use ($request): array
        {
            return new SiteUrlResource($url)
                ->toArray($request);
        })->all();
    }

    #endregion
}
