<?php

declare(strict_types=1);

namespace Narsil\Cms\Models\Pages;

#region USE

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Narsil\Base\Models\Revisions\AbstractRevision;
use Narsil\Base\Traits\HasTranslations;
use Narsil\Cms\Contracts\Actions\Pages\ReplicatePage;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Observers\PageObserver;

#endregion

#[ObservedBy(PageObserver::class)]
final class Page extends AbstractRevision
{
    use HasTranslations;

    #region CONSTRUCTOR

    /**
     * {@inheritDoc}
     */
    public function __construct(array $attributes = [])
    {
        $this->table = self::TABLE;

        $this->guarded = [];

        $this->translatable = [
            self::TITLE,
            self::SLUG,
            self::META_DESCRIPTION,
            self::OPEN_GRAPH_TITLE,
            self::OPEN_GRAPH_DESCRIPTION,
        ];

        $this->with = [
            self::RELATION_TEMPLATE,
        ];

        $this->mergeCasts([
            self::SHOW_IN_MENU => 'boolean',
            self::PRIORITY => 'float',
            self::PUBLISHED_FROM => 'datetime',
            self::PUBLISHED_TO => 'datetime',
        ]);

        parent::__construct($attributes);
    }

    #endregion

    #region CONSTANTS

    /**
     * @var string[]
     */
    public const SETTINGS = [
        self::TITLE,
        self::SLUG,
        self::META_DESCRIPTION,
        self::OPEN_GRAPH_DESCRIPTION,
        self::OPEN_GRAPH_IMAGE,
        self::OPEN_GRAPH_TITLE,
        self::OPEN_GRAPH_TYPE,
        self::PRIORITY,
        self::ROBOTS,
        self::SHOW_IN_MENU,
        self::CHANGE_FREQ,
    ];

    /**
     * @var string
     */
    public const TABLE = 'cms.pages';

    #region • COLUMNS

    /**
     * @var string
     */
    public const CHANGE_FREQ = 'change_freq';

    /**
     * @var string
     */
    public const META_DESCRIPTION = 'meta_description';

    /**
     * @var string
     */
    public const OPEN_GRAPH_DESCRIPTION = 'open_graph_description';

    /**
     * @var string
     */
    public const OPEN_GRAPH_IMAGE = 'open_graph_image';

    /**
     * @var string
     */
    public const OPEN_GRAPH_TITLE = 'open_graph_title';

    /**
     * @var string
     */
    public const OPEN_GRAPH_TYPE = 'open_graph_type';

    /**
     * @var string
     */
    public const PRIORITY = 'priority';

    /**
     * @var string
     */
    public const PUBLISHED_FROM = 'published_from';

    /**
     * @var string
     */
    public const PUBLISHED_TO = 'published_to';

    /**
     * @var string
     */
    public const ROBOTS = 'robots';

    /**
     * @var string
     */
    public const SHOW_IN_MENU = 'show_in_menu';

    /**
     * @var string
     */
    public const SITE_PAGE_ID = 'site_page_id';

    /**
     * @var string
     */
    public const SLUG = 'slug';

    /**
     * @var string
     */
    public const TEMPLATE_ID = 'template_id';

    /**
     * @var string
     */
    public const TITLE = 'title';

    #endregion

    #region • ATTRIBUTES

    /**
     * @var string
     */
    public const CONTENT = 'content';

    #endregion

    #region • RELATIONS

    /**
     * @var string
     */
    public const RELATION_NODES = 'nodes';

    /**
     * @var string
     */
    public const RELATION_SITE_PAGE = 'site_page';

    /**
     * @var string
     */
    public const RELATION_TEMPLATE = 'template';

    #endregion

    #endregion

    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function snapshot(): static
    {
        return app(ReplicatePage::class)->run($this);
    }

    #region • RELATIONSHIPS

    /**
     * @return HasMany
     */
    public function nodes(): HasMany
    {
        return $this->hasMany(PageNode::class, PageNode::OWNER_UUID, self::UUID)->orderBy(PageNode::POSITION);
    }

    /**
     * @return BelongsTo
     */
    public function site_page(): BelongsTo
    {
        return $this->belongsTo(SitePage::class, self::SITE_PAGE_ID, SitePage::ID);
    }

    /**
     * @return BelongsTo
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class, self::TEMPLATE_ID, Template::ID);
    }

    #endregion

    #endregion
}
