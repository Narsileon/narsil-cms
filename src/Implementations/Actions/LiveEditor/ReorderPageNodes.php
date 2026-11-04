<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\LiveEditor;

#region USE

use Illuminate\Support\Collection;
use Narsil\Base\Implementations\Action;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Cms\Contracts\Actions\LiveEditor\ReorderPageNodes as Contract;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Services\LiveEditor\PageNodeTreeService;

#endregion

class ReorderPageNodes extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(PageNode $parent, array $orderedUuids): void
    {
        $children = $parent->children()->with(PageNode::RELATION_ELEMENT)->get()->keyBy(PageNode::UUID);

        $parentPath = $parent->{PageNode::PATH};

        $position = 0;

        foreach ($orderedUuids as $uuid)
        {
            $node = $children->get($uuid);

            if (!$node)
            {
                continue;
            }

            static::moveBlockNode($node, $parentPath, $position);

            $position++;
        }
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param PageNode $node
     * @param string|null $parentPath
     * @param integer $position
     *
     * @return void
     */
    protected static function moveBlockNode(PageNode $node, ?string $parentPath, int $position): void
    {
        $node->{PageNode::POSITION} = $position;
        $path = (string) $position;

        if ($parentPath)
        {
            $path = "$parentPath.$position";
        }

        $node->{PageNode::PATH} = $path;

        $node->save();

        $block = $node
            ->block()
            ->first();

        if (!$block)
        {
            return;
        }

        static::syncElementPaths(
            $node,
            $block->{Block::RELATION_ELEMENTS},
            $node->{PageNode::PATH} . '.' . PageNode::RELATION_CHILDREN,
        );
    }

    /**
     * @param PageNode $parent
     * @param Collection $elements
     * @param string|null $path
     *
     * @return void
     */
    protected static function syncElementPaths(PageNode $parent, Collection $elements, ?string $path): void
    {
        $children = $parent->children()->with(PageNode::RELATION_ELEMENT)->get()
            ->filter(function (PageNode $node)
            {
                return $node->{PageNode::RELATION_ELEMENT} !== null;
            })
            ->keyBy(function (PageNode $node)
            {
                return $node->{PageNode::RELATION_ELEMENT}->{AbstractFormElement::HANDLE};
            });

        foreach ($elements as $element)
        {
            $handle = $element->{AbstractFormElement::HANDLE};

            $node = $children->get($handle);

            if (!$node)
            {
                continue;
            }

            if ($element->{AbstractFormElement::BASE_TYPE} === Field::TABLE)
            {
                $key = $handle;

                if ($path)
                {
                    $key = "$path.$handle";
                }

                $node->{PageNode::PATH} = $key;
                $node->save();

                if ($element->{AbstractFormElement::RELATION_BASE}->{Field::TYPE} === PageNodeTreeService::TYPE_BUILDER)
                {
                    $position = 0;

                    foreach ($node->children()->with(PageNode::RELATION_ELEMENT)->get() as $blockNode)
                    {
                        static::moveBlockNode($blockNode, $key, $position);

                        $position++;
                    }
                }

                continue;
            }

            $base = $element->{AbstractFormElement::RELATION_BASE};

            $nextPath = $path;

            if (!$base->{Block::VIRTUAL})
            {
                $nextPath = $handle;

                if ($path)
                {
                    $nextPath = "$path.$handle";
                }
            }

            $node->{PageNode::PATH} = $nextPath;
            $node->save();

            static::syncElementPaths($node, $base->{Block::RELATION_ELEMENTS}, $nextPath);
        }
    }

    #endregion
}
