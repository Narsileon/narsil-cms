<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\Pages;

#region USE

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Narsil\Base\Implementations\Action;
use Narsil\Cms\Contracts\Actions\Pages\ReplicatePage as Contract;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Models\Pages\PageNodeRelation;

#endregion

class ReplicatePage extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(Page $page): Page
    {
        return DB::transaction(function () use ($page): Page
        {
            $replicated = $page->replicate([
                Page::PUBLISHED_FROM,
                Page::PUBLISHED_TO,
            ]);

            $replicated->{Page::REVISION} = -1;
            $replicated->save();

            $this->replicateNodes($page, $replicated);

            return $replicated;
        });
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @param Page $page
     * @param Page $replicated
     *
     * @return void
     */
    private function replicateNodes(Page $page, Page $replicated): void
    {
        $nodes = $page->nodes()
            ->with(PageNode::RELATION_RELATIONS)
            ->get();

        $nodeUuids = [];

        foreach ($nodes as $node)
        {
            $nodeUuids[$node->getKey()] = (string) Str::uuid7();
        }

        foreach ($nodes as $node)
        {
            $copy = $node->replicate();
            $copy->{PageNode::UUID} = $nodeUuids[$node->getKey()];
            $copy->{PageNode::OWNER_UUID} = $replicated->getKey();
            $copy->{PageNode::PARENT_UUID} = null;
            $copy->saveQuietly();
        }

        foreach ($nodes as $node)
        {
            PageNode::query()
                ->whereKey($nodeUuids[$node->getKey()])
                ->update([
                    PageNode::PARENT_UUID => $nodeUuids[$node->{PageNode::PARENT_UUID}] ?? null,
                ]);

            $this->replicateRelations($node, $replicated, $nodeUuids);
        }
    }

    /**
     * @param PageNode $node
     * @param Page $replicated
     * @param array<string,string> $nodeUuids
     *
     * @return void
     */
    private function replicateRelations(PageNode $node, Page $replicated, array $nodeUuids): void
    {
        foreach ($node->{PageNode::RELATION_RELATIONS} as $relation)
        {
            $copy = $relation->replicate();
            $copy->{PageNodeRelation::OWNER_UUID} = $replicated->getKey();
            $copy->{PageNodeRelation::OWNER_NODE_UUID} = $nodeUuids[$node->getKey()];
            $copy->save();
        }
    }

    #endregion
}
