<?php

declare(strict_types=1);

namespace Narsil\Cms\Livewire;

#region USE

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Uri;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Narsil\Base\Contracts\Menus\AuthMenu;
use Narsil\Base\Contracts\Menus\GuestMenu;
use Narsil\Base\Contracts\Menus\Home;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Base\Enums\RequestMethodEnum;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Cms\Contracts\Actions\LiveEditor\CreatePageBlockNode;
use Narsil\Cms\Contracts\Actions\LiveEditor\DeletePageNode;
use Narsil\Cms\Contracts\Actions\LiveEditor\ReorderPageNodes;
use Narsil\Cms\Contracts\Actions\LiveEditor\UpdatePageNode;
use Narsil\Cms\Contracts\Forms\LiveEditor\PageNodeInspectorForm;
use Narsil\Cms\Http\Data\Forms\FieldsetData;
use Narsil\Cms\Http\Resources\LiveEditor\PageNodeTreeResource;
use Narsil\Cms\Http\Resources\SitePages\SitePageFormResource;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Hosts\HostLocale;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Pages\PageNode;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\BreadcrumbService;
use Narsil\Cms\Services\LiveEditor\LiveEditorSessionService;
use Narsil\Cms\Services\LiveEditor\PageNodeInspectorService;
use Narsil\Cms\Services\Pages\PageService;
use Narsil\Cms\Services\Sites\PageContentRules;
use Narsil\Cms\Services\Sites\SitePageFormRules;

#endregion

final class LiveEditor extends Component
{
    /**
     * @var array<string,mixed>
     */
    public array $blockData = [];

    /**
     * @var array<int,array<string,mixed>>
     */
    #[Locked]
    public array $breadcrumb = [];

    /**
     * @var array<string,mixed>
     */
    public array $pageData = [];

    /**
     * The current URL of the page being edited.
     *
     * @var string
     */
    #[Locked]
    public string $currentUrl = '';

    /**
     * The country currently shown in the preview.
     *
     * @var string
     */
    #[Locked]
    public string $previewCountry = 'default';

    /**
     * The language currently shown in the preview.
     *
     * @var string
     */
    #[Locked]
    public string $previewLanguage = '';

    /**
     * @var integer
     */
    public int $previewVersion = 0;

    /**
     * The selected block node UUID.
     *
     * @var string|null
     */
    #[Locked]
    public ?string $selectedNodeId = null;

    /**
     * The site page being edited.
     *
     * @var integer
     */
    #[Locked]
    public int $sitePageId;

    /**
     * @param string $parentUuid
     * @param integer $blockId
     *
     * @return void
     */
    public function addNode(string $parentUuid, int $blockId): void
    {
        DB::transaction(function () use ($parentUuid, $blockId)
        {
            $sitePage = $this->getSitePage();
            $revision = $this->getRevision($sitePage);
            $parent = $this->getNode($revision, $parentUuid);
            $parentTree = $this->findTreeNode($this->getTree($revision), $parentUuid);

            abort_unless(
                $parentTree && $parentTree['type'] === 'builder',
                422,
                'Blocks can only be added to a builder.',
            );

            $allowedBlockIds = Arr::map(
                $parentTree['allowedBlocks'],
                function (array $block): int
                {
                    return (int) $block['block_id'];
                },
            );

            abort_unless(in_array($blockId, $allowedBlockIds, true), 422);

            $node = app(CreatePageBlockNode::class)->run($parent, $blockId);

            $this->selectNode($node->{PageNode::UUID});
            $this->previewVersion++;
        });
    }

    /**
     * @param string $country
     *
     * @return void
     */
    public function changeCountry(string $country): void
    {
        $bootstrap = app(LiveEditorSessionService::class)->bootstrap($this->getSitePage(), $this->previewCountry);
        $countries = Arr::map(
            $bootstrap[LiveEditorSessionService::COUNTRIES],
            function (mixed $option): string
            {
                return (string) Arr::get($option, OptionData::VALUE, $option->{OptionData::VALUE} ?? '');
            },
        );

        abort_unless(in_array($country, $countries, true), 422);

        $this->redirect(route('live-editor.show', [
            'sitePage' => $this->sitePageId,
            SitePage::COUNTRY => $country,
        ]));
    }

    /**
     * @param string $language
     *
     * @return void
     */
    public function changeLanguage(string $language): void
    {
        $bootstrap = app(LiveEditorSessionService::class)->bootstrap($this->getSitePage(), $this->previewCountry);
        $languages = Arr::map(
            Arr::get($bootstrap[LiveEditorSessionService::PAGE_FORM], HostLocale::RELATION_LANGUAGES, []),
            function (mixed $option): string
            {
                return (string) Arr::get($option, OptionData::VALUE, $option->{OptionData::VALUE} ?? '');
            },
        );

        abort_unless(in_array($language, $languages, true), 422);

        $this->previewLanguage = $language;
    }

    /**
     * @param string $nodeUuid
     *
     * @return void
     */
    public function deleteNode(string $nodeUuid): void
    {
        DB::transaction(function () use ($nodeUuid)
        {
            $sitePage = $this->getSitePage();
            $revision = $this->getRevision($sitePage);
            $node = $this->getNode($revision, $nodeUuid);

            abort_unless($node->{PageNode::BLOCK_ID}, 422);

            app(DeletePageNode::class)
                ->run($node);

            if ($this->selectedNodeId === $nodeUuid)
            {
                $this->selectedNodeId = null;
                $this->blockData = [];
            }

            $this->previewVersion++;
        });
    }

    /**
     * @param SitePage $sitePage
     *
     * @return void
     */
    public function mount(SitePage $sitePage): void
    {
        $this->authorize(AbilityEnum::UPDATE, $sitePage);

        app(PageService::class)->draft($sitePage);
        $this->sitePageId = (int) $sitePage->getKey();
        $this->breadcrumb = BreadcrumbService::getBreadcrumbs(request());
        $this->currentUrl = url()->current();

        $bootstrap = app(LiveEditorSessionService::class)->bootstrap($sitePage);

        $this->pageData = $bootstrap[LiveEditorSessionService::PAGE_DATA];
        $this->previewCountry = (string) $bootstrap[SitePage::COUNTRY];
        $this->previewLanguage = (string) $bootstrap[LiveEditorSessionService::LOCALE];
    }

    /**
     * @return View
     */
    public function render(): View
    {
        $sitePage = $this->getSitePage();
        $bootstrap = app(LiveEditorSessionService::class)->bootstrap($sitePage, $this->previewCountry);
        $bootstrap[Site::RELATION_PAGES] = $this->getPageTree($bootstrap[Site::RELATION_PAGES]);
        $bootstrap[LiveEditorSessionService::TREE] = $this->getTree($sitePage->revision());
        $bootstrap[LiveEditorSessionService::PREVIEW_URL] = $this->getPreviewUrl($bootstrap[LiveEditorSessionService::PREVIEW_URL]);
        $inspector = $this->getInspector($sitePage);
        $menu = GuestMenu::class;

        if (Auth::check())
        {
            $menu = AuthMenu::class;
        }

        return view('narsil-cms::components.blocks.live-editor.live-editor-root', [
            'auth' => Auth::user(),
            'bootstrap' => $bootstrap,
            'breadcrumb' => $this->breadcrumb,
            'currentUrl' => $this->currentUrl,
            'home' => app(Home::class)->jsonSerialize(),
            'inspector' => $inspector,
            'menu' => app($menu)->jsonSerialize(),
        ]);
    }

    /**
     * @param array<int,string> $orderedUuids
     * @param string $parentUuid
     *
     * @return void
     */
    public function reorderNodes(string $parentUuid, array $orderedUuids): void
    {
        DB::transaction(function () use ($parentUuid, $orderedUuids)
        {
            $sitePage = $this->getSitePage();
            $revision = $this->getRevision($sitePage);
            $parent = $this->getNode($revision, $parentUuid);
            $parentTree = $this->findTreeNode($this->getTree($revision), $parentUuid);

            abort_unless(
                $parentTree && $parentTree['type'] === 'builder',
                422,
                'Only builder nodes can be reordered.',
            );

            $currentUuids = Arr::map(
                $parentTree['children'],
                function (array $node): string
                {
                    return (string) $node['id'];
                },
            );
            $submittedUuids = $orderedUuids;
            $expectedUuids = $currentUuids;

            sort($expectedUuids);
            sort($submittedUuids);

            abort_unless($expectedUuids === $submittedUuids, 422);

            app(ReorderPageNodes::class)->run($parent, $orderedUuids);

            $this->previewVersion++;
        });
    }

    /**
     * @return void
     */
    public function saveNode(): void
    {
        DB::transaction(function ()
        {
            $sitePage = $this->getSitePage();
            $revision = $this->getRevision($sitePage);

            abort_unless($this->selectedNodeId, 404);

            $node = $this->getNode($revision, $this->selectedNodeId);

            abort_unless($node->{PageNode::BLOCK_ID}, 422);

            $rules = new PageContentRules($revision->{Page::RELATION_TEMPLATE})->rulesForElements(
                $node->{PageNode::RELATION_BLOCK}->{Block::RELATION_ELEMENTS},
                $this->blockData,
            );
            $attributes = Validator::make($this->blockData, $rules)->validate();

            unset($attributes[PageNode::ACTIVE]);

            app(UpdatePageNode::class)->run($node, $attributes);

            $this->blockData = app(PageNodeInspectorService::class)->build($revision, $node->refresh())['data'];
            $this->previewVersion++;
        });
    }

    /**
     * @return void
     */
    public function savePage(): void
    {
        $sitePage = $this->getSitePage();
        $this->authorize(AbilityEnum::UPDATE, $sitePage);

        $content = new SitePageFormResource($sitePage)->toArray(request())[Page::CONTENT];
        $rules = app(SitePageFormRules::class)->forPage(content: $content, sitePage: $sitePage);
        $pageRules = [];

        foreach ($rules as $key => $rule)
        {
            $pageRules[LiveEditorSessionService::PAGE_DATA . '.' . $key] = $rule;
        }

        $this->pageData[Page::CONTENT] = $content;
        $validated = Validator::make([
            LiveEditorSessionService::PAGE_DATA => $this->pageData,
        ], $pageRules)->validate();
        $attributes = Arr::get($validated, LiveEditorSessionService::PAGE_DATA, []);
        $attributes[SitePage::SITE_ID] = $sitePage->{SitePage::SITE_ID};
        unset($attributes[Page::CONTENT]);

        app(PageService::class)->save($sitePage, $attributes);
        app(PageService::class)->draft($sitePage);
        $bootstrap = app(LiveEditorSessionService::class)->bootstrap($sitePage, $this->previewCountry);

        $this->selectedNodeId = null;
        $this->blockData = [];
        $this->pageData = $bootstrap[LiveEditorSessionService::PAGE_DATA];
        $this->previewVersion++;
    }

    /**
     * @return void
     */
    public function publishPage(): void
    {
        $this->savePage();
        app(PageService::class)->publish($this->getSitePage());
        $this->previewVersion++;
    }

    /**
     * @param string $nodeUuid
     *
     * @return void
     */
    public function selectNode(string $nodeUuid): void
    {
        $revision = $this->getRevision($this->getSitePage());
        $node = $this->getNode($revision, $nodeUuid);

        abort_unless($node->{PageNode::BLOCK_ID}, 422);

        $inspector = app(PageNodeInspectorService::class)->build($revision, $node);

        $this->selectedNodeId = $nodeUuid;
        $this->blockData = $inspector['data'];
        $this->dispatch('narsil-live-editor-node-selected', nodeId: $nodeUuid);
    }

    /**
     * @param array<int,array<string,mixed>> $tree
     * @param string $nodeUuid
     *
     * @return array<string,mixed>|null
     */
    private function findTreeNode(array $tree, string $nodeUuid): ?array
    {
        $found = null;

        foreach ($tree as $node)
        {
            if (($node['id'] ?? null) === $nodeUuid)
            {
                $found = $node;
            }
            else
            {
                $found = $this->findTreeNode($node['children'] ?? [], $nodeUuid);
            }

            if ($found)
            {
                break;
            }
        }

        return $found;
    }

    /**
     * @param SitePage $sitePage
     *
     * @return Page
     */
    private function getRevision(SitePage $sitePage): Page
    {
        $revision = app(PageService::class)->draft($sitePage);

        $revision->{Page::RELATION_NODES}->loadMissing([
            PageNode::RELATION_BLOCK,
            PageNode::RELATION_ELEMENT,
            PageNode::RELATION_RELATIONS,
        ]);

        return $revision;
    }

    /**
     * @param SitePage $sitePage
     *
     * @return array<string,mixed>|null
     */
    private function getInspector(SitePage $sitePage): ?array
    {
        if (!$this->selectedNodeId)
        {
            return null;
        }

        $revision = $sitePage->revision();

        if (!$revision)
        {
            $this->selectedNodeId = null;

            return null;
        }

        $node = $revision->{Page::RELATION_NODES}->firstWhere(PageNode::UUID, $this->selectedNodeId);

        if (!$node || !$node->{PageNode::BLOCK_ID})
        {
            $this->selectedNodeId = null;
            $this->blockData = [];

            return null;
        }

        $inspector = app(PageNodeInspectorService::class)->build($revision, $node);
        $form = app()->make(PageNodeInspectorForm::class, [
            FieldsetData::ELEMENTS => $inspector[FieldsetData::ELEMENTS],
        ])
            ->action('#')
            ->autoSave(false)
            ->id($inspector[PageNodeInspectorService::NODE_UUID])
            ->defaultLanguage(HostLocaleLanguage::getDefaultLanguage())
            ->languages(HostLocaleLanguage::getUniqueLanguages())
            ->method(RequestMethodEnum::PATCH->value)
            ->options($inspector[PageNodeInspectorService::OPTIONS])
            ->submitLabel(trans('narsil::ui.save'));

        return [
            'form' => $form,
            OptionData::LABEL => $inspector[OptionData::LABEL],
            PageNodeInspectorService::NODE_UUID => $inspector[PageNodeInspectorService::NODE_UUID],
            PageNodeInspectorService::OPTIONS => $inspector[PageNodeInspectorService::OPTIONS],
        ];
    }

    /**
     * @param Page $revision
     * @param string $nodeUuid
     *
     * @return PageNode
     */
    private function getNode(Page $revision, string $nodeUuid): PageNode
    {
        $node = $revision->{Page::RELATION_NODES}->firstWhere(PageNode::UUID, $nodeUuid);

        abort_unless($node, 404);

        return $node;
    }

    /**
     * @param array<int,array<string,mixed>> $pages
     *
     * @return array<int,array<string,mixed>>
     */
    private function getPageTree(array $pages): array
    {
        foreach ($pages as $index => $page)
        {
            if (isset($page['label']) && is_array($page['label']))
            {
                $labels = $page['label'];
                $pages[$index]['label'] = $labels[app()->getLocale()] ?? (Arr::first($labels) ?? '');
            }

            if (isset($page['live_editor_url']))
            {
                $pages[$index]['live_editor_url'] = $this->getPageUrl($page['live_editor_url']);
            }

            if (isset($page['children']) && is_array($page['children']))
            {
                $pages[$index]['children'] = $this->getPageTree($page['children']);
            }
        }

        return $pages;
    }

    /**
     * @param string $url
     *
     * @return string
     */
    private function getPageUrl(string $url): string
    {
        return (string) Uri::of($url)->withQuery([
            SitePage::COUNTRY => $this->previewCountry,
        ]);
    }

    /**
     * @param string|null $previewUrl
     *
     * @return string|null
     */
    private function getPreviewUrl(?string $previewUrl): ?string
    {
        $url = null;

        if ($previewUrl)
        {
            $url = (string) Uri::of($previewUrl)->withQuery([
                SitePage::QUERY_COUNTRY => $this->previewCountry,
                SitePage::QUERY_LANGUAGE => $this->previewLanguage,
            ]);
        }

        return $url;
    }

    /**
     * @return SitePage
     */
    private function getSitePage(): SitePage
    {
        $sitePage = SitePage::query()
            ->findOrFail($this->sitePageId);

        $this->authorize(AbilityEnum::UPDATE, $sitePage);
        $sitePage->previewRevision = true;

        return $sitePage;
    }

    /**
     * @param Page|null $revision
     *
     * @return array<int,array<string,mixed>>
     */
    private function getTree(?Page $revision): array
    {
        $tree = [];

        if ($revision)
        {
            $tree = new PageNodeTreeResource($revision)->resolve();
        }

        return $tree;
    }
}
