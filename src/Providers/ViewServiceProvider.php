<?php

declare(strict_types=1);

namespace Narsil\Cms\Providers;

#region USE

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Narsil\Cms\Contracts\Menus\CmsSidebar;
use Narsil\Cms\Livewire\LiveEditor;
use Narsil\Cms\Services\BreadcrumbService;
use Narsil\Cms\View\Composers\AssetInputComposer;

#endregion

final class ViewServiceProvider extends ServiceProvider
{
    #region PUBLIC METHODS

    /**
     * @return void
     */
    public function boot(): void
    {
        Livewire::component('narsil-cms-live-editor', LiveEditor::class);

        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'narsil-cms');

        Blade::componentNamespace('Narsil\\Cms\\View\\Components', 'narsil-cms');

        View::composer('narsil::components.blocks.input.input-asset', AssetInputComposer::class);

        View::composer('narsil::layouts.auth', function ($view): void
        {
            $data = $view->getData();
            $navigation = $data['navigation'];
            $navigation['breadcrumb'] = BreadcrumbService::getBreadcrumbs(request());
            $navigation['sidebars']['cms'] = app(CmsSidebar::class)->jsonSerialize();
            $sidebarName = $data['sidebarName'];

            if (Str::startsWith(request()->path(), 'narsil/cms'))
            {
                $sidebarName = 'cms';
            }

            $view->with([
                'navigation' => $navigation,
                'sidebar' => $navigation['sidebars'][$sidebarName],
                'sidebarName' => $sidebarName,
            ]);
        });
    }

    #endregion
}
