<?php

declare(strict_types=1);

namespace Narsil\Cms\Models\Collections;

#region USE

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Narsil\Base\Models\Forms\AbstractInputGroup;
use Narsil\Cms\Database\Factories\BlockFactory;
use Narsil\Cms\Policies\BlockPolicy;

#endregion

#[UseFactory(BlockFactory::class)]
#[UsePolicy(BlockPolicy::class)]
class Block extends AbstractInputGroup
{
    use HasFactory;

    #region CONSTRUCTOR

    /**
     * {@inheritDoc}
     */
    public function __construct(array $attributes = [])
    {
        $this->table = self::TABLE;

        parent::__construct($attributes);
    }

    #endregion

    #region CONSTANTS

    /**
     * The table associated with the model.
     *
     * @var string
     */
    final public const TABLE = 'cms.blocks';

    #region • COLUMNS

    /**
     * The name of the "collapsible" column.
     *
     * @var string
     */
    final public const COLLAPSIBLE = 'collapsible';

    /**
     * The name of the "virtual" column.
     *
     * @var string
     */
    final public const VIRTUAL = 'virtual';

    #endregion

    #region • COUNTS

    /**
     * The name of the "blocks" count.
     *
     * @var string
     */
    final public const COUNT_BLOCKS = 'blocks_count';

    /**
     * The name of the "fields" count.
     *
     * @var string
     */
    final public const COUNT_FIELDS = 'fields_count';

    #endregion

    #region • RELATIONS

    /**
     * The name of the "block elements" relation.
     *
     * @var string
     */
    final public const RELATION_BLOCK_ELEMENTS = 'block_elements';

    /**
     * The name of the "blocks" relation.
     *
     * @var string
     */
    final public const RELATION_BLOCKS = 'blocks';

    /**
     * The name of the "fields" relation.
     *
     * @var string
     */
    final public const RELATION_FIELDS = 'fields';

    /**
     * The name of the "template tab elements" relation.
     *
     * @var string
     */
    final public const RELATION_TEMPLATE_TAB_ELEMENTS = 'template_tab_elements';

    #endregion

    #endregion

    #region PUBLIC METHODS

    #region • RELATIONSHIPS

    /**
     * @return MorphMany
     */
    final public function block_elements(): MorphMany
    {
        return $this->morphMany(
            BlockElement::class,
            BlockElement::RELATION_BASE,
            BlockElement::BASE_TYPE,
            BlockElement::BASE_ID,
            self::ID
        );
    }

    /**
     * @return MorphToMany
     */
    final public function blocks(): MorphToMany
    {
        return $this
            ->morphedByMany(
                Block::class,
                BlockElement::RELATION_BASE,
                BlockElement::TABLE,
                BlockElement::OWNER_ID,
                BlockElement::BASE_ID,
            )
            ->using(BlockElement::class);
    }

    /**
     * @return HasMany
     */
    final public function elements(): HasMany
    {
        return $this
            ->hasMany(
                BlockElement::class,
                BlockElement::OWNER_ID,
                self::ID,
            )
            ->orderBy(BlockElement::POSITION);
    }

    /**
     * @return MorphToMany
     */
    final public function fields(): MorphToMany
    {
        return $this
            ->morphedByMany(
                Field::class,
                BlockElement::RELATION_BASE,
                BlockElement::TABLE,
                BlockElement::OWNER_ID,
                BlockElement::BASE_ID,
            )
            ->using(BlockElement::class);
    }

    /**
     * @return MorphMany
     */
    final public function template_tab_elements(): MorphMany
    {
        return $this->morphMany(
            TemplateTabElement::class,
            TemplateTabElement::RELATION_BASE,
            TemplateTabElement::BASE_TYPE,
            TemplateTabElement::BASE_ID,
            self::ID
        );
    }

    #endregion

    #endregion

    #region PROTECTED METHODS

    #region • ACCESSORS

    /**
     * @return string
     */
    protected function icon(): Attribute
    {
        return Attribute::make(
            get: function ()
            {
                return 'fa-solid-cubes-stacked';
            },
        );
    }

    #endregion

    #endregion
}
