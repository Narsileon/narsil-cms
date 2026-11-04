<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Controllers\LiveEditor;

#region USE

use Illuminate\View\View;
use Narsil\Base\Http\Controllers\RenderController;
use Narsil\Cms\Contracts\Requests\LiveEditorShowRequest;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

class LiveEditorShowController extends RenderController
{
    #region PUBLIC METHODS

    /**
     * @param LiveEditorShowRequest $request
     * @param SitePage $sitePage
     *
     * @return View
     */
    public function __invoke(LiveEditorShowRequest $request, SitePage $sitePage): View
    {
        return $this->renderBlade('narsil-cms::live-editor.index', [
            'sitePage' => $sitePage,
        ]);
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * {@inheritDoc}
     */
    protected function getDescription(): string
    {
        return trans('narsil-cms::live-editor.description');
    }

    /**
     * {@inheritDoc}
     */
    protected function getTitle(): string
    {
        return trans('narsil-cms::live-editor.title');
    }

    #endregion

}
