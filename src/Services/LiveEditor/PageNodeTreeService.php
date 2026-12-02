<?php

declare(strict_types=1);

namespace Narsil\Cms\Services\LiveEditor;

#region USE

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Models\TreeModel;

#endregion

class PageNodeTreeService
{
    #region CONSTANTS

    /**
     * The name of the "allowed blocks" attribute.
     *
     * @var string
     */
    final public const ALLOWED_BLOCKS = 'allowedBlocks';

    /**
     * The name of the "can add child" metadata attribute.
     *
     * @var string
     */
    final public const CAN_ADD_CHILD = 'canAddChild';

    /**
     * The name of the "can delete" metadata attribute.
     *
     * @var string
     */
    final public const CAN_DELETE = 'canDelete';

    /**
     * The name of the "can drag" metadata attribute.
     *
     * @var string
     */
    final public const CAN_DRAG = 'canDrag';

    /**
     * The name of the "meta" attribute.
     *
     * @var string
     */
    final public const META = 'meta';

    /**
     * The name of the "selectable" metadata attribute.
     *
     * @var string
     */
    final public const SELECTABLE = 'selectable';

    /**
     * @var string
     */
    final public const TYPE_BLOCK = 'block';

    /**
     * @var string
     */
    final public const TYPE_BUILDER = 'builder';

    #endregion

    #region PROPERTIES

    /**
     * @var Collection<string,Collection<integer,PageNode>>
     */
    private Collection $nodes;

    #endregion

    #region PUBLIC METHODS

    /**
     * @param Page $revision
     *
     * @return array
     */
    public function build(Page $revision): array
    {
        $nodes = $revision->{Page::RELATION_NODES};

        $nodes->loadMissing([
            PageNode::RELATION_BLOCK,
            PageNode::RELATION_ELEMENT,
        ]);

        $this->nodes = $nodes->groupBy(PageNode::PARENT_UUID);

        return $this->processNodes();
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param PageNode $node
     *
     * @return array
     */
    private function blockNode(PageNode $node): array
    {
        $block = $node->{PageNode::RELATION_BLOCK};

        return [
            PageNode::ACTIVE => $node->getTranslationWithFallback(PageNode::ACTIVE, App::getLocale()) !== false,
            PageNode::RELATION_CHILDREN => $this->processNodes($node->{PageNode::UUID}),
            Block::HANDLE => $block?->{Block::HANDLE},
            TreeModel::ID => $node->{PageNode::UUID},
            OptionData::LABEL => $block?->{Block::LABEL},
            self::META => [
                self::CAN_ADD_CHILD => false,
                self::CAN_DELETE => true,
                self::CAN_DRAG => true,
                self::SELECTABLE => true,
            ],
            TreeModel::PARENT_ID => $node->{PageNode::PARENT_UUID},
            PageNode::POSITION => $node->{PageNode::POSITION},
            Field::TYPE => self::TYPE_BLOCK,
        ];
    }

    /**
     * @param PageNode $node
     * @param AbstractFormElement $element
     * @param Field $field
     *
     * @return array
     */
    private function builderNode(PageNode $node, AbstractFormElement $element, Field $field): array
    {
        return [
            self::ALLOWED_BLOCKS => $field->{Field::RELATION_BLOCKS}
                ->map(function (Block $block)
                {
                    return [
                        PageNode::BLOCK_ID => $block->{Block::ID},
                        Block::HANDLE => $block->{Block::HANDLE},
                        Block::ATTRIBUTE_ICON => $block->{Block::ATTRIBUTE_ICON},
                        OptionData::LABEL => $block->{Block::LABEL},
                    ];
                })
                ->values()
                ->all(),
            PageNode::RELATION_CHILDREN => $this->processNodes($node->{PageNode::UUID}),
            TreeModel::ID => $node->{PageNode::UUID},
            OptionData::LABEL => $element->{AbstractFormElement::LABEL} ?? $field->{Field::LABEL},
            self::META => [
                self::CAN_ADD_CHILD => true,
                self::CAN_DELETE => false,
                self::CAN_DRAG => false,
                self::SELECTABLE => false,
            ],
            TreeModel::PARENT_ID => $node->{PageNode::PARENT_UUID},
            PageNode::POSITION => $node->{PageNode::POSITION},
            Field::TYPE => self::TYPE_BUILDER,
        ];
    }

    /**
     * @param string|null $parentUuid
     *
     * @return array
     */
    private function processNodes(?string $parentUuid = null): array
    {
        $nodes = $this->nodes
            ->get($parentUuid, collect())
            ->sortBy(PageNode::POSITION);

        $tree = [];

        foreach ($nodes as $node)
        {
            if ($node->{PageNode::BLOCK_ID})
            {
                $tree[] = $this->blockNode($node);

                continue;
            }

            $element = $node->{PageNode::RELATION_ELEMENT};

            if (!$element)
            {
                continue;
            }

            if ($element->{AbstractFormElement::BASE_TYPE} !== Field::TABLE)
            {
                $children = $this->processNodes($node->{PageNode::UUID});

                $tree = collect($tree)
                    ->merge($children)
                    ->all();

                continue;
            }

            $field = $element->{AbstractFormElement::RELATION_BASE};

            if ($field->{Field::TYPE} === self::TYPE_BUILDER)
            {
                $tree[] = $this->builderNode($node, $element, $field);
            }
        }

        return $tree;
    }

    #endregion
}
