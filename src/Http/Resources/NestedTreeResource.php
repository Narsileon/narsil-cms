<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Resources;

#region USE

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Narsil\Cms\Models\TreeModel;

#endregion

class NestedTreeResource extends JsonResource
{
    #region CONSTANTS

    /**
     * The name of the "badge" property.
     *
     * @var string
     */
    final public const BADGE = 'badge';

    /**
     * The name of the "create url" property.
     *
     * @var string
     */
    final public const CREATE_URL = 'create_url';

    /**
     * The name of the "destroy url" property.
     *
     * @var string
     */
    final public const DESTROY_URL = 'destroy_url';

    /**
     * The name of the "edit url" property.
     *
     * @var string
     */
    final public const EDIT_URL = 'edit_url';

    /**
     * The name of the "label" property.
     *
     * @var string
     */
    final public const ID = 'id';

    /**
     * The name of the "label" property.
     *
     * @var string
     */
    final public const LABEL = 'label';

    /**
     * The name of the live editor URL property.
     *
     * @var string
     */
    final public const LIVE_EDITOR_URL = 'live_editor_url';

    /**
     * The name of the "menu" property.
     *
     * @var string
     */
    final public const MENU = 'menu';

    #endregion

    #region PROPERTIES

    /**
     * {@inheritDoc}
     */
    public static $wrap = null;

    #endregion

    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function toArray(Request $request): array
    {
        return [
            TreeModel::ID => $this->{TreeModel::ID},
            TreeModel::LEFT_ID => $this->{TreeModel::LEFT_ID},
            TreeModel::PARENT_ID => $this->{TreeModel::PARENT_ID},
            TreeModel::RIGHT_ID => $this->{TreeModel::RIGHT_ID},

            TreeModel::RELATION_CHILDREN => $this->getChildren($request, $this->{TreeModel::RELATION_CHILDREN}),
        ];
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param Request $request
     * @param Collection<TreeModel> $children
     *
     * @return void
     */
    protected function getChildren(Request $request, Collection $children)
    {
        return $children->map(function ($child) use ($request)
        {
            $resource = new static($child);

            return $resource->toArray($request);
        })->toArray();
    }

    #endregion
}
