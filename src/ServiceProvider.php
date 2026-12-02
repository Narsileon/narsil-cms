<?php

declare(strict_types=1);

namespace Narsil\Cms;

#region USE

use Narsil\Base\Contracts\Menus\Home;
use Narsil\Base\Narsil;
use Narsil\Cms\Contracts\Actions\Blocks\ReplicateBlock;
use Narsil\Cms\Contracts\Actions\Blocks\SyncBlockElements;
use Narsil\Cms\Contracts\Actions\Elements\SyncElementConditions;
use Narsil\Cms\Contracts\Actions\Fields\ReplicateField;
use Narsil\Cms\Contracts\Actions\Fields\SyncFieldBlocks;
use Narsil\Cms\Contracts\Actions\Fields\SyncFieldOptions;
use Narsil\Cms\Contracts\Actions\Fields\SyncFieldValidationRules;
use Narsil\Cms\Contracts\Actions\Footers\ReplicateFooter;
use Narsil\Cms\Contracts\Actions\Footers\SyncFooterLinks;
use Narsil\Cms\Contracts\Actions\Footers\SyncFooterSocialMedia;
use Narsil\Cms\Contracts\Actions\Headers\ReplicateHeader;
use Narsil\Cms\Contracts\Actions\Hosts\ReplicateHost;
use Narsil\Cms\Contracts\Actions\Hosts\SyncHostLocaleLanguages;
use Narsil\Cms\Contracts\Actions\Hosts\SyncHostLocales;
use Narsil\Cms\Contracts\Actions\LiveEditor\CreatePageBlockNode;
use Narsil\Cms\Contracts\Actions\LiveEditor\DeletePageNode;
use Narsil\Cms\Contracts\Actions\LiveEditor\ReorderPageNodes;
use Narsil\Cms\Contracts\Actions\LiveEditor\UpdatePageNode;
use Narsil\Cms\Contracts\Actions\Mcp\GeneratePageMetadata;
use Narsil\Cms\Contracts\Actions\Pages\CreatePage;
use Narsil\Cms\Contracts\Actions\Pages\ReplicatePage;
use Narsil\Cms\Contracts\Actions\Pages\SyncPageNodes;
use Narsil\Cms\Contracts\Actions\Sites\CreateSitePage;
use Narsil\Cms\Contracts\Actions\Sites\ReplicateSitePage;
use Narsil\Cms\Contracts\Actions\Templates\ReplicateTemplate;
use Narsil\Cms\Contracts\Actions\Templates\SyncTemplateTabElements;
use Narsil\Cms\Contracts\Actions\Templates\SyncTemplateTabs;
use Narsil\Cms\Contracts\Forms\BlockElementForm;
use Narsil\Cms\Contracts\Forms\BlockForm;
use Narsil\Cms\Contracts\Forms\ConditionForm;
use Narsil\Cms\Contracts\Forms\FieldForm;
use Narsil\Cms\Contracts\Forms\FooterForm;
use Narsil\Cms\Contracts\Forms\HeaderForm;
use Narsil\Cms\Contracts\Forms\HostForm;
use Narsil\Cms\Contracts\Forms\LiveEditor\PageNodeInspectorForm;
use Narsil\Cms\Contracts\Forms\RedirectForm;
use Narsil\Cms\Contracts\Forms\SiteForm;
use Narsil\Cms\Contracts\Forms\SitePageForm;
use Narsil\Cms\Contracts\Forms\TemplateForm;
use Narsil\Cms\Contracts\Forms\TemplateTabElementForm;
use Narsil\Cms\Contracts\Forms\TemplateTabForm;
use Narsil\Cms\Contracts\Menus\CmsSidebar;
use Narsil\Cms\Contracts\Requests\BlockFormRequest;
use Narsil\Cms\Contracts\Requests\BuilderTemplateRequest;
use Narsil\Cms\Contracts\Requests\DashboardRequest;
use Narsil\Cms\Contracts\Requests\FieldFormRequest;
use Narsil\Cms\Contracts\Requests\FooterFormRequest;
use Narsil\Cms\Contracts\Requests\HeaderFormRequest;
use Narsil\Cms\Contracts\Requests\HostFormRequest;
use Narsil\Cms\Contracts\Requests\LiveEditorShowRequest;
use Narsil\Cms\Contracts\Requests\PageEditRequest;
use Narsil\Cms\Contracts\Requests\PageIndexRequest;
use Narsil\Cms\Contracts\Requests\RedirectFormRequest;
use Narsil\Cms\Contracts\Requests\SiteEditRequest;
use Narsil\Cms\Contracts\Requests\SiteFormRequest;
use Narsil\Cms\Contracts\Requests\SitemapIndexRequest;
use Narsil\Cms\Contracts\Requests\SitemapRequest;
use Narsil\Cms\Contracts\Requests\SitePageCreateRequest;
use Narsil\Cms\Contracts\Requests\SitePageDestroyRequest;
use Narsil\Cms\Contracts\Requests\SitePageEditRequest;
use Narsil\Cms\Contracts\Requests\SitePageFormRequest;
use Narsil\Cms\Contracts\Requests\SitePagePublishRequest;
use Narsil\Cms\Contracts\Requests\SitePageReplicateRequest;
use Narsil\Cms\Contracts\Requests\SitePageRestoreRequest;
use Narsil\Cms\Contracts\Requests\SitePageUnpublishRequest;
use Narsil\Cms\Contracts\Requests\SiteShowRequest;
use Narsil\Cms\Contracts\Requests\SiteSummaryRequest;
use Narsil\Cms\Contracts\Requests\TemplateDestroyManyRequest;
use Narsil\Cms\Contracts\Requests\TemplateDestroyRequest;
use Narsil\Cms\Contracts\Requests\TemplateFormRequest;
use Narsil\Cms\Contracts\Resources\PageContentResource;
use Narsil\Cms\Definitions\BlockDefinition;
use Narsil\Cms\Definitions\FieldDefinition;
use Narsil\Cms\Definitions\FooterDefinition;
use Narsil\Cms\Definitions\HeaderDefinition;
use Narsil\Cms\Definitions\HostDefinition;
use Narsil\Cms\Definitions\RedirectDefinition;
use Narsil\Cms\Definitions\TemplateDefinition;
use Narsil\Cms\Http\Data\Forms\Inputs\BuilderInputData;
use Narsil\Cms\Http\Data\Forms\Inputs\LinkInputData;
use Narsil\Cms\Http\Data\Forms\Inputs\PageInputData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\BlockElement;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Collections\TemplateTab;
use Narsil\Cms\Models\Collections\TemplateTabElement;
use Narsil\Cms\Models\Globals\Footer;
use Narsil\Cms\Models\Globals\Header;
use Narsil\Cms\Models\Hosts\Host;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Redirect;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Providers\CmsServiceProvider;
use Narsil\Cms\Providers\MigrationServiceProvider;
use Narsil\Cms\Providers\RouteServiceProvider;
use Narsil\Cms\Providers\TranslationServiceProvider;
use Narsil\Cms\Providers\ViewServiceProvider;
use Narsil\Cms\Services\Sites\PageTypeService;

#endregion

class ServiceProvider extends CmsServiceProvider
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function register(): void
    {
        $this->app->scoped(PageTypeService::class);

        $this->registerDefaults();

        $this->app->register(MigrationServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
        $this->app->register(TranslationServiceProvider::class);
        $this->app->register(ViewServiceProvider::class);
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @return void
     */
    protected function registerDefaults(): void
    {
        $narsil = $this->app->make(Narsil::class);

        $narsil
            ->action(CreatePage::class, Implementations\Actions\Pages\CreatePage::class)
            ->action(CreatePageBlockNode::class, Implementations\Actions\LiveEditor\CreatePageBlockNode::class)
            ->action(CreateSitePage::class, Implementations\Actions\Sites\CreateSitePage::class)
            ->action(DeletePageNode::class, Implementations\Actions\LiveEditor\DeletePageNode::class)
            ->action(GeneratePageMetadata::class, Implementations\Actions\Mcp\GeneratePageMetadata::class)
            ->action(ReorderPageNodes::class, Implementations\Actions\LiveEditor\ReorderPageNodes::class)
            ->action(ReplicateBlock::class, Implementations\Actions\Blocks\ReplicateBlock::class)
            ->action(ReplicateField::class, Implementations\Actions\Fields\ReplicateField::class)
            ->action(ReplicateFooter::class, Implementations\Actions\Footers\ReplicateFooter::class)
            ->action(ReplicateHeader::class, Implementations\Actions\Headers\ReplicateHeader::class)
            ->action(ReplicateHost::class, Implementations\Actions\Hosts\ReplicateHost::class)
            ->action(ReplicatePage::class, Implementations\Actions\Pages\ReplicatePage::class)
            ->action(ReplicateSitePage::class, Implementations\Actions\Sites\ReplicateSitePage::class)
            ->action(ReplicateTemplate::class, Implementations\Actions\Templates\ReplicateTemplate::class)
            ->action(SyncBlockElements::class, Implementations\Actions\Blocks\SyncBlockElements::class)
            ->action(SyncElementConditions::class, Implementations\Actions\Elements\SyncElementConditions::class)
            ->action(SyncFieldBlocks::class, Implementations\Actions\Fields\SyncFieldBlocks::class)
            ->action(SyncFieldOptions::class, Implementations\Actions\Fields\SyncFieldOptions::class)
            ->action(SyncFieldValidationRules::class, Implementations\Actions\Fields\SyncFieldValidationRules::class)
            ->action(SyncFooterLinks::class, Implementations\Actions\Footers\SyncFooterLinks::class)
            ->action(SyncFooterSocialMedia::class, Implementations\Actions\Footers\SyncFooterSocialMedia::class)
            ->action(SyncHostLocaleLanguages::class, Implementations\Actions\Hosts\SyncHostLocaleLanguages::class)
            ->action(SyncHostLocales::class, Implementations\Actions\Hosts\SyncHostLocales::class)
            ->action(SyncPageNodes::class, Implementations\Actions\Pages\SyncPageNodes::class)
            ->action(SyncTemplateTabElements::class, Implementations\Actions\Templates\SyncTemplateTabElements::class)
            ->action(SyncTemplateTabs::class, Implementations\Actions\Templates\SyncTemplateTabs::class)
            ->action(UpdatePageNode::class, Implementations\Actions\LiveEditor\UpdatePageNode::class)
            ->field(BuilderInputData::TYPE, BuilderInputData::class, icon: 'fa-solid-cubes-stacked', contexts: ['cms'])
            ->fieldComponent(BuilderInputData::TYPE, 'narsil-cms::blocks.input.input-builder')
            ->field(LinkInputData::TYPE, LinkInputData::class, icon: 'fa-solid-link')
            ->field(PageInputData::TYPE, PageInputData::class, icon: 'fa-solid-sitemap')
            ->fieldComponent(PageInputData::TYPE, 'narsil-cms::blocks.input.input-page')
            ->form(BlockElementForm::class, Implementations\Forms\BlockElementForm::class)
            ->form(BlockForm::class, Implementations\Forms\BlockForm::class)
            ->form(ConditionForm::class, Implementations\Forms\ConditionForm::class)
            ->form(FieldForm::class, Implementations\Forms\FieldForm::class)
            ->form(FooterForm::class, Implementations\Forms\FooterForm::class)
            ->form(HeaderForm::class, Implementations\Forms\HeaderForm::class)
            ->form(HostForm::class, Implementations\Forms\HostForm::class)
            ->form(PageNodeInspectorForm::class, Implementations\Forms\LiveEditor\PageNodeInspectorForm::class)
            ->form(RedirectForm::class, Implementations\Forms\RedirectForm::class)
            ->form(SiteForm::class, Implementations\Forms\SiteForm::class)
            ->form(SitePageForm::class, Implementations\Forms\SitePageForm::class)
            ->form(TemplateForm::class, Implementations\Forms\TemplateForm::class)
            ->form(TemplateTabElementForm::class, Implementations\Forms\TemplateTabElementForm::class)
            ->form(TemplateTabForm::class, Implementations\Forms\TemplateTabForm::class)
            ->menu(CmsSidebar::class, Implementations\Menus\CmsSidebar::class)
            ->menu(Home::class, Implementations\Menus\Home::class)
            ->modelDefinition(Block::class, BlockDefinition::class)
            ->modelDefinition(Field::class, FieldDefinition::class)
            ->modelDefinition(Footer::class, FooterDefinition::class)
            ->modelDefinition(Header::class, HeaderDefinition::class)
            ->modelDefinition(Host::class, HostDefinition::class)
            ->modelDefinition(Redirect::class, RedirectDefinition::class)
            ->modelDefinition(Template::class, TemplateDefinition::class)
            ->morph(BlockElement::class, BlockElement::TABLE)
            ->morph(HostLocale::class, HostLocale::TABLE)
            ->morph(HostLocaleLanguage::class, HostLocaleLanguage::TABLE)
            ->morph(Page::class, Page::TABLE)
            ->morph(SitePage::class, SitePage::TABLE)
            ->morph(TemplateTab::class, TemplateTab::TABLE)
            ->morph(TemplateTabElement::class, TemplateTabElement::TABLE)
            ->relation(LinkInputData::TYPE)
            ->relation(PageInputData::TYPE)
            ->request(BlockFormRequest::class, Implementations\Requests\BlockFormRequest::class)
            ->request(BuilderTemplateRequest::class, Implementations\Requests\BuilderTemplateRequest::class)
            ->request(DashboardRequest::class, Implementations\Requests\DashboardRequest::class)
            ->request(FieldFormRequest::class, Implementations\Requests\FieldFormRequest::class)
            ->request(FooterFormRequest::class, Implementations\Requests\FooterFormRequest::class)
            ->request(HeaderFormRequest::class, Implementations\Requests\HeaderFormRequest::class)
            ->request(HostFormRequest::class, Implementations\Requests\HostFormRequest::class)
            ->request(LiveEditorShowRequest::class, Implementations\Requests\LiveEditorShowRequest::class)
            ->request(PageEditRequest::class, Implementations\Requests\PageEditRequest::class)
            ->request(PageIndexRequest::class, Implementations\Requests\PageIndexRequest::class)
            ->request(RedirectFormRequest::class, Implementations\Requests\RedirectFormRequest::class)
            ->request(SiteEditRequest::class, Implementations\Requests\SiteEditRequest::class)
            ->request(SiteFormRequest::class, Implementations\Requests\SiteFormRequest::class)
            ->request(SitemapIndexRequest::class, Implementations\Requests\SitemapIndexRequest::class)
            ->request(SitemapRequest::class, Implementations\Requests\SitemapRequest::class)
            ->request(SitePageCreateRequest::class, Implementations\Requests\SitePageCreateRequest::class)
            ->request(SitePageDestroyRequest::class, Implementations\Requests\SitePageDestroyRequest::class)
            ->request(SitePageEditRequest::class, Implementations\Requests\SitePageEditRequest::class)
            ->request(SitePageFormRequest::class, Implementations\Requests\SitePageFormRequest::class)
            ->request(SitePagePublishRequest::class, Implementations\Requests\SitePagePublishRequest::class)
            ->request(SitePageReplicateRequest::class, Implementations\Requests\SitePageReplicateRequest::class)
            ->request(SitePageRestoreRequest::class, Implementations\Requests\SitePageRestoreRequest::class)
            ->request(SitePageUnpublishRequest::class, Implementations\Requests\SitePageUnpublishRequest::class)
            ->request(SiteShowRequest::class, Implementations\Requests\SiteShowRequest::class)
            ->request(SiteSummaryRequest::class, Implementations\Requests\SiteSummaryRequest::class)
            ->request(TemplateDestroyManyRequest::class, Implementations\Requests\TemplateDestroyManyRequest::class)
            ->request(TemplateDestroyRequest::class, Implementations\Requests\TemplateDestroyRequest::class)
            ->request(TemplateFormRequest::class, Implementations\Requests\TemplateFormRequest::class)
            ->resource(PageContentResource::class, Implementations\Resources\PageContentResource::class);
    }

    #endregion
}
