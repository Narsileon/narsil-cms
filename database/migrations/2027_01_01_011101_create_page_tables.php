<?php

declare(strict_types=1);

#region USE

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Narsil\Base\Models\User;
use Narsil\Cms\Enums\SEO\ChangeFreqEnum;
use Narsil\Cms\Enums\SEO\OpenGraphTypeEnum;
use Narsil\Cms\Enums\SEO\RobotsEnum;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\BlockElement;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Collections\TemplateTabElement;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Models\Pages\PageNodeRelation;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

return new class() extends Migration
{
    #region PUBLIC METHODS

    /**
     * @return void
     */
    public function up(): void
    {
        if (!Schema::hasTable(Page::TABLE))
        {
            $this->createPagesTable();
        }
        if (!Schema::hasTable(PageNode::TABLE))
        {
            $this->createPageNodesTable();
        }
        if (!Schema::hasTable(PageNodeRelation::TABLE))
        {
            $this->createPageNodeRelationTable();
        }
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table(SitePage::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->dropForeign([SitePage::DRAFT_PAGE_UUID]);
            $blueprint
                ->dropForeign([SitePage::PUBLISHED_PAGE_UUID]);
        });

        Schema::dropIfExists(PageNodeRelation::TABLE);
        Schema::dropIfExists(PageNode::TABLE);
        Schema::dropIfExists(Page::TABLE);
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @return void
     */
    private function createPagesTable(): void
    {
        Schema::create(Page::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->uuid(Page::UUID)
                ->primary();
            $blueprint
                ->foreignId(Page::SITE_PAGE_ID)
                ->constrained(SitePage::TABLE, SitePage::ID)
                ->cascadeOnDelete();
            $blueprint
                ->foreignId(Page::TEMPLATE_ID)
                ->constrained(Template::TABLE, Template::ID)
                ->restrictOnDelete();
            $blueprint
                ->integer(Page::REVISION);
            $blueprint
                ->jsonb(Page::TITLE);
            $blueprint
                ->jsonb(Page::SLUG);
            $blueprint
                ->jsonb(Page::META_DESCRIPTION)
                ->nullable();
            $blueprint
                ->jsonb(Page::OPEN_GRAPH_TITLE)
                ->nullable();
            $blueprint
                ->jsonb(Page::OPEN_GRAPH_DESCRIPTION)
                ->nullable();
            $blueprint
                ->string(Page::OPEN_GRAPH_IMAGE)
                ->nullable();
            $blueprint
                ->string(Page::OPEN_GRAPH_TYPE)
                ->default(OpenGraphTypeEnum::WEBSITE->value);
            $blueprint
                ->string(Page::ROBOTS)
                ->default(RobotsEnum::ALL->value);
            $blueprint
                ->string(Page::CHANGE_FREQ)
                ->default(ChangeFreqEnum::NEVER->value);
            $blueprint
                ->decimal(Page::PRIORITY, 3, 2)
                ->default(1);
            $blueprint
                ->boolean(Page::SHOW_IN_MENU)
                ->default(true);
            $blueprint
                ->dateTime(Page::PUBLISHED_FROM)
                ->nullable()
                ->index();
            $blueprint
                ->dateTime(Page::PUBLISHED_TO)
                ->nullable();
            $blueprint
                ->timestamps();
            $blueprint
                ->foreignId(Page::CREATED_BY)
                ->nullable()
                ->constrained(User::TABLE, User::ID)
                ->nullOnDelete();
            $blueprint
                ->foreignId(Page::UPDATED_BY)
                ->nullable()
                ->constrained(User::TABLE, User::ID)
                ->nullOnDelete();
        });

        Schema::table(Page::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->unique([
                    Page::SITE_PAGE_ID,
                    Page::REVISION,
                ]);
        });

        Schema::table(SitePage::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->foreign(SitePage::DRAFT_PAGE_UUID)
                ->references(Page::UUID)
                ->on(Page::TABLE)
                ->nullOnDelete();
            $blueprint
                ->foreign(SitePage::PUBLISHED_PAGE_UUID)
                ->references(Page::UUID)
                ->on(Page::TABLE)
                ->nullOnDelete();
        });
    }

    /**
     * @return void
     */
    private function createPageNodeRelationTable(): void
    {
        Schema::create(PageNodeRelation::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->uuid(PageNodeRelation::UUID)
                ->primary();
            $blueprint
                ->foreignUuid(PageNodeRelation::OWNER_UUID)
                ->constrained(Page::TABLE, Page::UUID)
                ->cascadeOnDelete();
            $blueprint
                ->foreignUuid(PageNodeRelation::OWNER_NODE_UUID);
            $blueprint
                ->string(PageNodeRelation::LANGUAGE);
            $blueprint
                ->string(PageNodeRelation::TARGET_ID);
            $blueprint
                ->string(PageNodeRelation::TARGET_TYPE);
            $blueprint
                ->index([
                    PageNodeRelation::TARGET_TYPE,
                    PageNodeRelation::TARGET_ID,
                ]);
        });

        Schema::table(PageNodeRelation::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->foreign([
                    PageNodeRelation::OWNER_NODE_UUID,
                    PageNodeRelation::OWNER_UUID,
                ])
                ->references([
                    PageNode::UUID,
                    PageNode::OWNER_UUID,
                ])
                ->on(PageNode::TABLE)
                ->cascadeOnDelete();
        });
    }

    /**
     * @return void
     */
    private function createPageNodesTable(): void
    {
        Schema::create(PageNode::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->uuid(PageNode::UUID)
                ->primary();
            $blueprint
                ->foreignUuid(PageNode::OWNER_UUID)
                ->constrained(Page::TABLE, Page::UUID)
                ->cascadeOnDelete();
            $blueprint
                ->uuid(PageNode::PARENT_UUID)
                ->nullable();
            $blueprint
                ->nullableUuidMorphs(PageNode::RELATION_ELEMENT);
            $blueprint
                ->foreignUuid(PageNode::BLOCK_ELEMENT_UUID)
                ->nullable()
                ->constrained(BlockElement::TABLE, BlockElement::UUID)
                ->restrictOnDelete();
            $blueprint
                ->foreignUuid(PageNode::TEMPLATE_TAB_ELEMENT_UUID)
                ->nullable()
                ->constrained(TemplateTabElement::TABLE, TemplateTabElement::UUID)
                ->restrictOnDelete();
            $blueprint
                ->foreignId(PageNode::BLOCK_ID)
                ->nullable()
                ->constrained(Block::TABLE, Block::ID)
                ->restrictOnDelete();
            $blueprint
                ->integer(PageNode::POSITION)
                ->default(0)
                ->index();
            $blueprint
                ->jsonb(PageNode::ACTIVE)
                ->nullable();
            $blueprint
                ->string(PageNode::PATH)
                ->nullable();
            $blueprint
                ->jsonb(PageNode::VALUE)
                ->nullable();
        });

        Schema::table(PageNode::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->unique([
                    PageNode::UUID,
                    PageNode::OWNER_UUID,
                ]);
            $blueprint
                ->foreign([
                    PageNode::PARENT_UUID,
                    PageNode::OWNER_UUID,
                ])
                ->references([
                    PageNode::UUID,
                    PageNode::OWNER_UUID,
                ])
                ->on(PageNode::TABLE)
                ->cascadeOnDelete();
        });
    }

    #endregion
};
