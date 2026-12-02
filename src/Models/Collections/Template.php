<?php

declare(strict_types=1);

namespace Narsil\Cms\Models\Collections;

#region USE

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Base\Models\Forms\AbstractForm;
use Narsil\Base\Observers\ModelObserver;
use Narsil\Cms\Database\Factories\TemplateFactory;
use Narsil\Cms\Policies\TemplatePolicy;

#endregion

#[ObservedBy(ModelObserver::class)]
#[UseFactory(TemplateFactory::class)]
#[UsePolicy(TemplatePolicy::class)]
class Template extends AbstractForm
{
    use HasFactory;

    #region CONSTRUCTOR

    /**
     * {@inheritDoc}
     */
    public function __construct(array $attributes = [])
    {
        $this->table = self::TABLE;

        $this->translatable = [
            self::SINGULAR,
            self::PLURAL,
        ];

        $this->with = [
            self::RELATION_TABS,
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
    final public const TABLE = 'cms.templates';

    #region • COLUMNS

    /**
     * The name of the "handle" column.
     *
     * @var string
     */
    final public const HANDLE = 'handle';

    /**
     * The name of the "icon" column.
     *
     * @var string
     */
    final public const ICON = 'icon';

    /**
     * The name of the "plural" column.
     *
     * @var string
     */
    final public const PLURAL = 'plural';

    /**
     * The name of the "singular" column.
     *
     * @var string
     */
    final public const SINGULAR = 'singular';

    #endregion

    #region • COUNTS

    /**
     * The name of the "tabs" count.
     *
     * @var string
     */
    final public const COUNT_TABS = 'tabs_count';

    #endregion

    #region • RELATIONS

    /**
     * The name of the "tabs" relation.
     *
     * @var string
     */
    final public const RELATION_TABS = 'tabs';

    #endregion

    #endregion

    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function toOption(): OptionData
    {
        return new OptionData(
            label: $this->{self::PLURAL},
            value: $this->{self::ID},
        );
    }

    #region • RELATIONSHIPS

    /**
     * @return HasMany
     */
    final public function tabs(): HasMany
    {
        return $this
            ->hasMany(
                TemplateTab::class,
                TemplateTab::TEMPLATE_ID,
                self::ID,
            )
            ->orderBy(TemplateTab::POSITION);
    }

    #endregion

    #endregion
}
