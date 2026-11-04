<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\LiveEditor;

#region USE

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Narsil\Base\Implementations\Action;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Cms\Contracts\Actions\LiveEditor\CreatePageBlockNode as Contract;
use Narsil\Cms\Contracts\Actions\LiveEditor\ReorderPageNodes;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

class CreatePageBlockNode extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(PageNode $parent, int $blockId, ?int $position = null): PageNode
    {
        $block = Block::query()
            ->findOrFail($blockId);

        $siblings = $parent->children()->with(PageNode::RELATION_ELEMENT)->get();

        $position = max(0, min($position ?? $siblings->count(), $siblings->count()));

        $node = static::createNode($parent, [
            PageNode::ACTIVE => [
                Config::get('app.locale') => true,
            ],
            PageNode::BLOCK_ID => $blockId,
            PageNode::POSITION => $position,
        ]);

        static::createElements($node, $block->{Block::RELATION_ELEMENTS});

        $uuids = $siblings
            ->pluck(PageNode::UUID)
            ->all();

        array_splice($uuids, $position, 0, [$node->getKey()]);

        app(ReorderPageNodes::class)->run($parent, $uuids);

        return $node->refresh();
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param PageNode $parent
     * @param Collection $elements
     *
     * @return void
     */
    protected static function createElements(PageNode $parent, Collection $elements): void
    {
        foreach ($elements as $position => $element)
        {
            $node = static::createNode($parent, [
                PageNode::ELEMENT_ID => $element->getKey(),
                PageNode::ELEMENT_TYPE => $element->getTable(),
                PageNode::POSITION => $position,
            ]);

            if ($element->{AbstractFormElement::BASE_TYPE} === Field::TABLE)
            {
                continue;
            }

            static::createElements($node, $element->{AbstractFormElement::RELATION_BASE}->{Block::RELATION_ELEMENTS});
        }
    }

    /**
     * @param PageNode $parent
     * @param array $attributes
     *
     * @return PageNode
     */
    protected static function createNode(PageNode $parent, array $attributes): PageNode
    {
        return PageNode::create([
            ...$attributes,
            PageNode::OWNER_UUID => $parent->{PageNode::OWNER_UUID},
            PageNode::PARENT_UUID => $parent->getKey(),
        ]);
    }

    #endregion
}
