<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\LiveEditor;

#region USE

use Narsil\Base\Implementations\Action;
use Narsil\Cms\Contracts\Actions\LiveEditor\DeletePageNode as Contract;
use Narsil\Cms\Contracts\Actions\LiveEditor\ReorderPageNodes;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

class DeletePageNode extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(PageNode $node): void
    {
        $parent = PageNode::query()
            ->firstWhere(PageNode::UUID, $node->{PageNode::PARENT_UUID});

        static::deleteSubtree($node);

        if ($parent)
        {
            $uuids = $parent->children()->with(PageNode::RELATION_ELEMENT)->get()
                ->pluck(PageNode::UUID)
                ->all();

            app(ReorderPageNodes::class)->run($parent, $uuids);
        }
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param PageNode $node
     *
     * @return void
     */
    protected static function deleteSubtree(PageNode $node): void
    {
        foreach ($node->children()->with(PageNode::RELATION_ELEMENT)->get() as $child)
        {
            static::deleteSubtree($child);
        }

        $node
            ->relations()
            ->delete();

        $node->delete();
    }

    #endregion
}
