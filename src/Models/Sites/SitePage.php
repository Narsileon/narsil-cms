<?php

declare(strict_types=1);

namespace Narsil\Cms\Models\Sites;

#region USE

use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Base\Interfaces\Searchable;
use Narsil\Base\Traits\HasIdentifier;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\TreeModel;
use Narsil\Cms\Policies\SitePagePolicy;

#endregion

#[UsePolicy(SitePagePolicy::class)]
final class SitePage extends TreeModel implements Searchable
{
    use HasIdentifier;

    #region CONSTRUCTOR

    /**
     * {@inheritDoc}
     */
    public function __construct(array $attributes = [])
    {
        $this->table = self::TABLE;

        $this->with = [
            self::RELATION_DRAFT,
            self::RELATION_PUBLISHED_REVISION,
            self::RELATION_OVERRIDE,
            self::RELATION_URL,
        ];

        $this->mergeGuarded([
            self::ID,
        ]);

        parent::__construct($attributes);
    }

    #endregion

    #region CONSTANTS

    /**
     * The table associated with the model.
     *
     * @var string
     */
    final public const TABLE = 'cms.site_pages';

    #region • COLUMNS

    /**
     * The name of the "change freq" column.
     *
     * @var string
     */
    final public const CHANGE_FREQ = 'change_freq';

    /**
     * The name of the "country" column.
     *
     * @var string
     */
    final public const COUNTRY = 'country';

    /**
     * The name of the "draft page uuid" column.
     *
     * @var string
     */
    final public const DRAFT_PAGE_UUID = 'draft_page_uuid';

    /**
     * The name of the "meta description" column.
     *
     * @var string
     */
    final public const META_DESCRIPTION = 'meta_description';

    /**
     * The name of the "open graph description" column.
     *
     * @var string
     */
    final public const OPEN_GRAPH_DESCRIPTION = 'open_graph_description';

    /**
     * The name of the "open graph image" column.
     *
     * @var string
     */
    final public const OPEN_GRAPH_IMAGE = 'open_graph_image';

    /**
     * The name of the "open graph title" column.
     *
     * @var string
     */
    final public const OPEN_GRAPH_TITLE = 'open_graph_title';

    /**
     * The name of the "open graph type" column.
     *
     * @var string
     */
    final public const OPEN_GRAPH_TYPE = 'open_graph_type';

    /**
     * The name of the "published page uuid" column.
     *
     * @var string
     */
    final public const PUBLISHED_PAGE_UUID = 'published_page_uuid';

    /**
     * The name of the "priority" column.
     *
     * @var string
     */
    final public const PRIORITY = 'priority';

    /**
     * The name of the "robots" column.
     *
     * @var string
     */
    final public const ROBOTS = 'robots';

    /**
     * The name of the "show in menu" column.
     *
     * @var string
     */
    final public const SHOW_IN_MENU = 'show_in_menu';

    /**
     * The name of the "site id" column.
     *
     * @var string
     */
    final public const SITE_ID = 'site_id';

    /**
     * The name of the "slug" column.
     *
     * @var string
     */
    final public const SLUG = 'slug';

    /**
     * The name of the "title" column.
     *
     * @var string
     */
    final public const TITLE = 'title';

    #endregion

    #region • QUERY PARAMETERS

    /**
     * The name of the preview country query parameter.
     *
     * @var string
     */
    final public const QUERY_COUNTRY = '_country';

    /**
     * The name of the preview editor query parameter.
     *
     * @var string
     */
    final public const QUERY_EDITOR = '_editor';

    /**
     * The name of the preview language query parameter.
     *
     * @var string
     */
    final public const QUERY_LANGUAGE = '_preview_language';

    /**
     * The name of the preview page query parameter.
     *
     * @var string
     */
    final public const QUERY_PAGE = '_page';

    #endregion

    #region • RELATIONS

    /**
     * The name of the "draft" relation.
     *
     * @var string
     */
    final public const RELATION_DRAFT = 'draft';

    /**
     * The name of the "override" relation.
     *
     * @var string
     */
    final public const RELATION_OVERRIDE = 'override';

    /**
     * The name of the "overrides" relation.
     *
     * @var string
     */
    final public const RELATION_OVERRIDES = 'overrides';

    /**
     * The name of the "published revision" relation.
     *
     * @var string
     */
    final public const RELATION_PUBLISHED_REVISION = 'published_revision';

    /**
     * The name of the "revisions" relation.
     *
     * @var string
     */
    final public const RELATION_REVISIONS = 'revisions';

    /**
     * The name of the "site" relation.
     *
     * @var string
     */
    final public const RELATION_SITE = 'site';

    /**
     * The name of the "url" relation.
     *
     * @var string
     */
    final public const RELATION_URL = 'url';

    /**
     * The name of the "urls" relation.
     *
     * @var string
     */
    final public const RELATION_URLS = 'urls';

    #endregion

    #endregion

    #region PROPERTIES

    /**
     * @var bool
     */
    public bool $previewRevision = false;

    /**
     * @var array
     */
    public array $urlPaths = [];

    #endregion

    #region PUBLIC METHODS

    /**
     * @param SitePage $sitePage
     * @param array $attributes
     *
     * @return void
     */
    public static function syncOverride(SitePage $sitePage, array $attributes): void
    {
        $sitePage->fill($attributes);

        $override = $sitePage->{SitePage::RELATION_OVERRIDE};

        $overrides = Arr::only($sitePage->getDirty(), [
            SitePage::LEFT_ID,
            SitePage::PARENT_ID,
            SitePage::RIGHT_ID,
        ]);

        if (!empty($overrides))
        {
            if ($override)
            {
                $override->update($overrides);
            }
            else
            {
                SitePageOverride::updateOrCreate([
                    SitePageOverride::COUNTRY => Session::get(self::COUNTRY),
                    SitePageOverride::SITE_PAGE_ID => $sitePage->{SitePage::ID},
                ], $overrides);
            }
        }
        elseif ($override)
        {
            $override->delete();
        }
    }

    /**
     * @param bool $preview
     *
     * @return Page|null
     */
    public function revision(bool $preview = true): ?Page
    {
        $revision = $this->{self::RELATION_PUBLISHED_REVISION};

        if ($preview)
        {
            $revision = $this->{self::RELATION_DRAFT};

            if (!$revision)
            {
                if ($this->relationLoaded(self::RELATION_REVISIONS))
                {
                    $revision = $this->{self::RELATION_REVISIONS}->firstWhere(Page::REVISION, '>', 0);
                }
                else
                {
                    $revision = $this
                        ->revisions()
                        ->where(Page::REVISION, '>', 0)
                        ->first();
                }
            }
        }

        return $revision;
    }

    /**
     * {@inheritDoc}
     */
    public function toOption(): OptionData
    {
        return new OptionData(
            label: $this->revision($this->previewRevision)?->{Page::SLUG},
            value: $this->{self::ID},
        )
            ->identifier($this->{self::ATTRIBUTE_IDENTIFIER});
    }

    #region • RELATIONSHIPS

    /**
     * @return BelongsTo
     */
    public function draft(): BelongsTo
    {
        return $this->belongsTo(Page::class, self::DRAFT_PAGE_UUID, Page::UUID);
    }

    /**
     * @return HasOne
     */
    public function override(): HasOne
    {
        return $this
            ->hasOne(
                SitePageOverride::class,
                SitePageOverride::SITE_PAGE_ID,
                self::ID
            )
            ->where(self::COUNTRY, Session::get(self::COUNTRY));
    }

    /**
     * @return HasMany
     */
    public function overrides(): HasMany
    {
        return $this
            ->hasMany(
                SitePageOverride::class,
                SitePageOverride::SITE_PAGE_ID,
                self::ID
            );
    }

    /**
     * @return BelongsTo
     */
    public function published_revision(): BelongsTo
    {
        return $this->belongsTo(Page::class, self::PUBLISHED_PAGE_UUID, Page::UUID);
    }

    /**
     * @return HasMany
     */
    public function revisions(): HasMany
    {
        return $this
            ->hasMany(Page::class, Page::SITE_PAGE_ID, self::ID)
            ->orderByDesc(Page::REVISION);
    }

    /**
     * @return BelongsTo
     */
    public function site(): BelongsTo
    {
        return $this
            ->belongsTo(
                Site::class,
                self::SITE_ID,
                Site::ID
            );
    }

    /**
     * @return HasOne
     */
    public function url(): HasOne
    {
        $locale = App::getLocale();

        return $this
            ->hasOne(
                SiteUrl::class,
                SiteUrl::PAGE_ID,
                self::ID,
            )
            ->whereHas(SiteUrl::RELATION_HOST_LOCALE_LANGUAGE, function ($query) use ($locale)
            {
                $query->where(HostLocaleLanguage::LANGUAGE, $locale);
            });
    }

    /**
     * @return HasMany
     */
    public function urls(): HasMany
    {
        return $this
            ->hasMany(
                SiteUrl::class,
                SiteUrl::PAGE_ID,
                self::ID,
            );
    }

    #endregion

    #endregion

    #region PROTECTED METHODS

    /**
     * {@inheritDoc}
     */
    protected static function rebuildTreeRecursively(Collection $collection, array $data, ?TreeModel $parent = null): void
    {
        $country = Session::get(SitePage::COUNTRY);

        $ids = collect($data)->pluck(self::ID);

        $nodes = $ids->map(function ($id) use ($collection)
        {
            return $collection->get($id);
        })->filter();

        $dataCollection = collect($data)->keyBy(self::ID);

        $nodes->each(function ($node, $index) use ($collection, $country, $dataCollection, $nodes, $parent)
        {
            $leftAttributes = [];
            $nodeAttributes = [];

            $nodeAttributes[self::PARENT_ID] = $parent?->{self::ID};

            $isLastNode = ($index === $nodes->count() - 1);

            $left = $nodes->get($index - 1);

            if ($left)
            {
                $leftAttributes[self::RIGHT_ID] = $node->{self::ID};
                $nodeAttributes[self::LEFT_ID] = $left->{self::ID};
            }
            else
            {
                $nodeAttributes[self::LEFT_ID] = null;
            }

            if ($isLastNode)
            {
                $nodeAttributes[self::RIGHT_ID] = null;
            }

            if ($left)
            {
                if ($country !== 'default' && $left->{self::COUNTRY} === 'default')
                {
                    static::syncOverride($left, $leftAttributes);
                }
                else
                {
                    $left->update($leftAttributes);
                }
            }

            if ($country !== 'default' && $node->{self::COUNTRY} === 'default')
            {
                static::syncOverride($node, $nodeAttributes);
            }
            else
            {
                $node->update($nodeAttributes);
            }

            if ($children = $dataCollection->get($node->{self::ID})[self::RELATION_CHILDREN] ?? null)
            {
                static::rebuildTreeRecursively($collection, $children, $node);
            }
        });
    }

    #region • ACCESSORS

    /**
     * @return Attribute
     */
    protected function leftId(): Attribute
    {
        return Attribute::make(
            get: function ($value)
            {
                return $this->{self::RELATION_OVERRIDE}?->{SitePageOverride::LEFT_ID} ?? $value;
            }
        );
    }

    /**
     * @return Attribute
     */
    protected function parentId(): Attribute
    {
        return Attribute::make(
            get: function ($value)
            {
                return $this->{self::RELATION_OVERRIDE}?->{SitePageOverride::PARENT_ID} ?? $value;
            }
        );
    }

    /**
     * @return Attribute
     */
    protected function rightId(): Attribute
    {
        return Attribute::make(
            get: function ($value)
            {
                return $this->{self::RELATION_OVERRIDE}?->{SitePageOverride::RIGHT_ID} ?? $value;
            }
        );
    }

    #endregion

    #endregion
}
