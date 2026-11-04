<?php

declare(strict_types=1);

namespace Narsil\Cms\Models\Pages;

#region USE

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Narsil\Base\Traits\HasUuidPrimaryKey;

#endregion

final class PageNodeRelation extends Pivot
{
    use HasUuidPrimaryKey;

    #region CONSTRUCTOR

    /**
     * {@inheritDoc}
     */
    public function __construct(array $attributes = [])
    {
        $this->table = self::TABLE;

        $this->timestamps = false;

        $this->guarded = [];

        parent::__construct($attributes);
    }

    #endregion

    #region CONSTANTS

    /**
     * The table associated with the model.
     *
     * @var string
     */
    public const TABLE = 'cms.page_node_relation';

    #region • COLUMNS

    /**
     * The name of the "language" column.
     *
     * @var string
     */
    final public const LANGUAGE = 'language';

    /**
     * The name of the "owner uuid" column.
     *
     * @var string
     */
    final public const OWNER_UUID = 'owner_uuid';

    /**
     * The name of the "owner node uuid" column.
     *
     * @var string
     */
    final public const OWNER_NODE_UUID = 'owner_node_uuid';

    /**
     * The name of the "target id" column.
     *
     * @var string
     */
    final public const TARGET_ID = 'target_id';

    /**
     * The name of the "target type" column.
     *
     * @var string
     */
    final public const TARGET_TYPE = 'target_type';

    #endregion

    #region • RELATIONS

    /**
     * The name of the "owner" relation.
     *
     * @var string
     */
    final public const RELATION_OWNER = 'owner';

    /**
     * The name of the "owner node" relation.
     *
     * @var string
     */
    final public const RELATION_OWNER_NODE = 'owner_node';

    /**
     * The name of the "target" relation.
     *
     * @var string
     */
    final public const RELATION_TARGET = 'target';

    #endregion

    #endregion

    #region PUBLIC METHODS

    #region • RELATIONSHIPS

    /**
     * @return BelongsTo
     */
    final public function owner(): BelongsTo
    {
        return $this
            ->belongsTo(
                Page::class,
                self::OWNER_UUID,
                Page::UUID,
            );
    }

    /**
     * @return BelongsTo
     */
    final public function owner_node(): BelongsTo
    {
        return $this
            ->belongsTo(
                PageNode::class,
                self::OWNER_NODE_UUID,
                PageNode::UUID,
            );
    }

    /**
     * @return MorphTo
     */
    final public function target(): MorphTo
    {
        return $this
            ->morphTo(
                self::RELATION_TARGET,
                self::TARGET_TYPE,
                self::TARGET_ID,
            );
    }

    #endregion

    #endregion

}
