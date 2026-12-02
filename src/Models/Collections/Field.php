<?php

declare(strict_types=1);

namespace Narsil\Cms\Models\Collections;

#region USE

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Narsil\Base\Models\Forms\AbstractInput;
use Narsil\Base\Models\ValidationRule;
use Narsil\Base\Services\InputService;
use Narsil\Base\Traits\HasValidationRules;
use Narsil\Cms\Database\Factories\FieldFactory;
use Narsil\Cms\Policies\FieldPolicy;

#endregion

#[UseFactory(FieldFactory::class)]
#[UsePolicy(FieldPolicy::class)]
class Field extends AbstractInput
{
    use HasFactory;
    use HasValidationRules;

    #region CONSTRUCTOR

    /**
     * {@inheritDoc}
     */
    public function __construct(array $attributes = [])
    {
        $this->table = self::TABLE;

        $this->with = [
            self::RELATION_BLOCKS,
            self::RELATION_OPTIONS,
            self::RELATION_VALIDATION_RULES,
        ];

        parent::__construct($attributes);
    }

    #endregion

    #region CONSTANTS

    /**
     * The table associated with the model.
     *
     * @var string
     */
    final public const TABLE = 'cms.fields';

    #region • COUNTS

    /**
     * The name of the "blocks" count.
     *
     * @var string
     */
    final public const COUNT_BLOCKS = 'blocks_count';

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
     * @return BelongsToMany
     */
    final public function blocks(): BelongsToMany
    {
        return $this
            ->belongsToMany(
                Block::class,
                FieldBlock::class,
                FieldBlock::FIELD_ID,
                FieldBlock::BLOCK_ID,
            )
            ->using(FieldBlock::class);
    }

    /**
     * @return HasMany
     */
    final public function options(): HasMany
    {
        return $this
            ->hasMany(
                FieldOption::class,
                FieldOption::FIELD_ID,
                self::ID,
            )
            ->orderby(FieldOption::POSITION);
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

    /**
     * @return BelongsToMany
     */
    final public function validation_rules(): BelongsToMany
    {
        return $this
            ->belongsToMany(
                ValidationRule::class,
                FieldValidationRule::class,
                FieldValidationRule::FIELD_ID,
                FieldValidationRule::VALIDATION_RULE_ID,
            )
            ->using(FieldValidationRule::class);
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
                if ($type = $this->{self::TYPE})
                {
                    return InputService::getIcon($type);
                }

                return null;
            },
        );
    }

    #endregion

    #endregion
}
