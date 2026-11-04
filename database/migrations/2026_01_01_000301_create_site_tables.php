<?php

declare(strict_types=1);

#region USE

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Models\Sites\SitePageOverride;
use Narsil\Cms\Models\Sites\SiteUrl;

#endregion

return new class() extends Migration
{
    #region PUBLIC METHODS

    /**
     * @return void
     */
    public function up(): void
    {
        if (!Schema::hasTable(SitePage::TABLE))
        {
            $this->createSitePagesTable();
        }
        if (!Schema::hasTable(SitePageOverride::TABLE))
        {
            $this->createSitePageOverridesTable();
        }
        if (!Schema::hasTable(SiteUrl::TABLE))
        {
            $this->createSiteUrlsTable();
        }
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(SiteUrl::TABLE);
        Schema::dropIfExists(SitePageOverride::TABLE);
        Schema::dropIfExists(SitePage::TABLE);
    }

    #endregion

    #region PRIVATE METHODS

    /**
     * @return void
     */
    private function createSitePageOverridesTable(): void
    {
        Schema::create(SitePageOverride::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->uuid(SitePageOverride::UUID)
                ->primary();
            $blueprint
                ->foreignId(SitePageOverride::SITE_PAGE_ID)
                ->constrained(SitePage::TABLE, SitePage::ID)
                ->cascadeOnDelete();
            $blueprint
                ->string(SitePageOverride::COUNTRY)
                ->default('default');
            $blueprint
                ->foreignId(SitePageOverride::PARENT_ID)
                ->nullable()
                ->constrained(SitePage::TABLE, SitePage::ID)
                ->nullOnDelete();
            $blueprint
                ->foreignId(SitePageOverride::LEFT_ID)
                ->nullable()
                ->constrained(SitePage::TABLE, SitePage::ID)
                ->nullOnDelete();
            $blueprint
                ->foreignId(SitePageOverride::RIGHT_ID)
                ->nullable()
                ->constrained(SitePage::TABLE, SitePage::ID)
                ->nullOnDelete();
            $blueprint
                ->timestamps();
        });
    }

    /**
     * @return void
     */
    private function createSitePagesTable(): void
    {
        Schema::create(SitePage::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->id(SitePage::ID);
            $blueprint
                ->foreignId(SitePage::SITE_ID)
                ->constrained(Site::TABLE, Site::ID)
                ->cascadeOnDelete();
            $blueprint
                ->string(SitePage::COUNTRY)
                ->default('default');
            $blueprint
                ->bigInteger(SitePage::PARENT_ID)
                ->nullable();
            $blueprint
                ->bigInteger(SitePage::LEFT_ID)
                ->nullable();
            $blueprint
                ->bigInteger(SitePage::RIGHT_ID)
                ->nullable();
            $blueprint
                ->uuid(SitePage::DRAFT_PAGE_UUID)
                ->nullable();
            $blueprint
                ->uuid(SitePage::PUBLISHED_PAGE_UUID)
                ->nullable();
            $blueprint
                ->timestamps();
        });

        Schema::table(SitePage::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->foreign(SitePage::PARENT_ID)
                ->references(SitePage::ID)
                ->on(SitePage::TABLE)
                ->nullOnDelete();
            $blueprint
                ->foreign(SitePage::LEFT_ID)
                ->references(SitePage::ID)
                ->on(SitePage::TABLE)
                ->nullOnDelete();
            $blueprint
                ->foreign(SitePage::RIGHT_ID)
                ->references(SitePage::ID)
                ->on(SitePage::TABLE)
                ->nullOnDelete();
        });
    }

    /**
     * @return void
     */
    private function createSiteUrlsTable(): void
    {
        Schema::create(SiteUrl::TABLE, function (Blueprint $blueprint)
        {
            $blueprint
                ->uuid(SiteUrl::UUID)
                ->primary();
            $blueprint
                ->foreignUuid(SiteUrl::HOST_LOCALE_LANGUAGE_UUID)
                ->constrained(HostLocaleLanguage::TABLE, HostLocaleLanguage::UUID)
                ->cascadeOnDelete();
            $blueprint
                ->foreignId(SiteUrl::PAGE_ID)
                ->constrained(SitePage::TABLE, SitePage::ID)
                ->cascadeOnDelete();
            $blueprint
                ->string(SiteUrl::URL)
                ->unique();
            $blueprint
                ->timestamps();
        });
    }

    #endregion
};
