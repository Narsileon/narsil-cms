<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\LiveEditor;

#region USE

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Narsil\Base\Implementations\Action;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Cms\Contracts\Actions\LiveEditor\UpdatePageNode as Contract;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Services\LiveEditor\PageNodeTreeService;

#endregion

class UpdatePageNode extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(PageNode $node, array $attributes): PageNode
    {
        $block = $node
            ->block()
            ->first();

        if (!$block)
        {
            return $node;
        }

        if (array_key_exists(PageNode::ACTIVE, $attributes))
        {
            $node->{PageNode::ACTIVE} = $attributes[PageNode::ACTIVE];
            $node->save();
        }

        static::updateElements($node, $block->{Block::RELATION_ELEMENTS}, $attributes);

        return $node;
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param PageNode $parent
     * @param Collection $elements
     * @param array $attributes
     * @param string|null $path
     *
     * @return void
     */
    protected static function updateElements(PageNode $parent, Collection $elements, array $attributes, ?string $path = null): void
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

            $key = $handle;

            if ($path)
            {
                $key = "$path.$handle";
            }

            $node = $children->get($handle);

            if (!$node)
            {
                continue;
            }

            if ($element->{AbstractFormElement::BASE_TYPE} !== Field::TABLE)
            {
                static::updateElements(
                    $node,
                    $element->{AbstractFormElement::RELATION_BASE}->{Block::RELATION_ELEMENTS},
                    $attributes,
                    $key,
                );

                continue;
            }

            if ($element->{AbstractFormElement::RELATION_BASE}->{Field::TYPE} === PageNodeTreeService::TYPE_BUILDER)
            {
                continue;
            }

            if (!Arr::has($attributes, $key))
            {
                continue;
            }

            $node->{PageNode::VALUE} = Arr::get($attributes, $key);
            $node->save();
        }
    }

    #endregion
}
