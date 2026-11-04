<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Narsil\Base\Enums\RequestMethodEnum;
use Narsil\Base\Http\Controllers\RenderController;
use Narsil\Base\Models\User;
use Narsil\Base\Services\ModelService;
use Narsil\Cms\Contracts\Forms\SitePageForm;
use Narsil\Cms\Contracts\Requests\SitePageEditRequest;
use Narsil\Cms\Http\Resources\SitePages\SitePageFormResource;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\LiveEditor\LiveEditorSessionService;

#endregion

class SitePageEditController extends RenderController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageEditRequest $request
     * @param Site $site
     * @param SitePage $sitePage
     *
     * @return View
     */
    public function __invoke(SitePageEditRequest $request, Site $site, SitePage $sitePage): View
    {
        $sitePage->loadMissing([
            SitePage::RELATION_REVISIONS => function (HasMany $query): void
            {
                $query
                    ->where(Page::REVISION, '>', 0)
                    ->with(Page::RELATION_CREATOR);
            },
        ]);

        $form = $this->getForm($sitePage);

        $data = $this->getData($sitePage);

        return $this->renderBlade('narsil-cms::pages.page-form', [
            'data' => $data,
            'form' => $form,
            'liveEditorUrl' => route('live-editor.show', [
                'sitePage' => $sitePage->getKey(),
                SitePage::COUNTRY => $request->query(SitePage::COUNTRY, 'default'),
            ]),
            'previewUrl' => app(LiveEditorSessionService::class)->previewUrl($sitePage),
            'revisionColumns' => [
                'number' => Str::ucfirst(trans('narsil-cms::validation.attributes.revision')),
                'createdAt' => Str::ucfirst(trans('narsil::validation.attributes.created_at')),
                'creator' => Str::ucfirst(trans('narsil::validation.attributes.created_by')),
            ],
            'restoreUrl' => route('site-pages.restore', [
                'site' => $sitePage->{SitePage::SITE_ID},
                'sitePage' => $sitePage->getKey(),
                SitePage::COUNTRY => $request->query(SitePage::COUNTRY, 'default'),
            ]),
            'revisions' => $this->getRevisions($sitePage),
        ]);
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param SitePage $sitePage
     *
     * @return array<string,mixed>
     */
    protected function getData(SitePage $sitePage): array
    {
        $data = new SitePageFormResource($sitePage)->toArray(request());

        return $data;
    }

    /**
     * {@inheritDoc}
     */
    protected function getDescription(): string
    {
        return ModelService::getModelLabel(SitePage::TABLE);
    }

    /**
     * @param SitePage $sitePage
     *
     * @return SitePageForm
     */
    protected function getForm(SitePage $sitePage): SitePageForm
    {
        $site = $sitePage
            ->site()
            ->firstOrFail();
        $template = $sitePage->revision()?->{Page::RELATION_TEMPLATE};
        $editRoute = 'site-pages.edit';
        $updateRoute = 'site-pages.update';
        $routeParameters = [
            'site' => $site->getKey(),
            'sitePage' => $sitePage->getKey(),
        ];
        $parameters = [
            'site' => $site->getKey(),
            SitePage::SITE_ID => $site->getKey(),
            SitePage::COUNTRY => request()->query(SitePage::COUNTRY, 'default'),
        ];

        if (request()->routeIs('pages.edit'))
        {
            $editRoute = 'pages.edit';
            $updateRoute = 'pages.update';
            $routeParameters = [
                'sitePage' => $sitePage->getKey(),
                'template' => $template->{Template::HANDLE},
            ];
            $parameters['template'] = $template->{Template::HANDLE};
        }

        $form = app(SitePageForm::class, ['template' => $template, 'model' => $sitePage])
            ->action(route($updateRoute, $routeParameters))
            ->id($sitePage->{SitePage::ID})
            ->enctype('multipart/form-data')
            ->method(RequestMethodEnum::PATCH->value)
            ->routes([
                'create' => 'site-pages.create',
                'destroy' => 'site-pages.destroy',
                'edit' => $editRoute,
                'index' => 'sites.edit',
                'parameter' => 'sitePage',
                'parameters' => $parameters,
                'replicate' => 'site-pages.replicate',
                'unpublish' => 'site-pages.unpublish',
                'update' => $updateRoute,
            ])
            ->submitLabel(trans('narsil::ui.update'));

        return $form;
    }

    /**
     * @param SitePage $sitePage
     *
     * @return array<string,mixed>[]
     */
    protected function getRevisions(SitePage $sitePage): array
    {
        return $sitePage->{SitePage::RELATION_REVISIONS}
            ->map(function (Page $revision) use ($sitePage): array
            {
                return [
                    'createdAt' => $revision->{Page::CREATED_AT}?->format('d/m/Y H:i'),
                    'creator' => $revision->{Page::RELATION_CREATOR}?->{User::ATTRIBUTE_FULL_NAME},
                    'formId' => 'page-restore-' . $revision->getKey(),
                    'label' => trans('narsil::ui.restore', ['revision' => $revision->{Page::REVISION}]),
                    'number' => $revision->{Page::REVISION},
                    'published' => $revision->getKey() === $sitePage->{SitePage::PUBLISHED_PAGE_UUID},
                    'uuid' => $revision->getKey(),
                ];
            })
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    protected function getTitle(): string
    {
        return ModelService::getModelLabel(SitePage::TABLE);
    }

    #endregion
}
