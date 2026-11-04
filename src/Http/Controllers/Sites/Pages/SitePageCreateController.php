<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\Sites\Pages;

#region USE

use Illuminate\View\View;
use Narsil\Base\Enums\RequestMethodEnum;
use Narsil\Base\Http\Controllers\RenderController;
use Narsil\Base\Services\ModelService;
use Narsil\Cms\Contracts\Forms\SitePageForm;
use Narsil\Cms\Contracts\Requests\SitePageCreateRequest;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

class SitePageCreateController extends RenderController
{
    #region PUBLIC METHODS

    /**
     * @param SitePageCreateRequest $request
     * @param Site $site
     *
     * @return View
     */
    public function __invoke(SitePageCreateRequest $request, Site $site): View
    {
        $template = Template::query()
            ->findOrFail($request->integer(Page::TEMPLATE_ID));

        $data = [...$request->query(), SitePage::SITE_ID => $site->getKey()];
        $form = $this->getForm($site, $template);

        return $this->renderBlade('narsil-cms::pages.page-form', [
            'data' => $data,
            'form' => $form,
            'revisions' => [],
        ]);
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * {@inheritDoc}
     */
    protected function getDescription(): string
    {
        return ModelService::getModelLabel(SitePage::TABLE);
    }

    /**
     * @param Site $site
     * @param Template $template
     *
     * @return SitePageForm
     */
    protected function getForm(Site $site, Template $template): SitePageForm
    {
        $form = app(SitePageForm::class, ['template' => $template])
            ->action(route('site-pages.store', [
                'site' => $site->getKey(),
                ...request()->query(),
                Page::TEMPLATE_ID => $template->getKey(),
            ]))
            ->enctype('multipart/form-data')
            ->method(RequestMethodEnum::POST->value)
            ->submitLabel(trans('narsil::ui.save'));

        return $form;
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
