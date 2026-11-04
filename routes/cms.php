<?php

declare(strict_types=1);

#region USE

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Narsil\Base\Services\DatabaseService;
use Narsil\Base\Services\ModelRouteRegistrar;
use Narsil\Cms\Http\Controllers\Builder\BuilderTemplateController;
use Narsil\Cms\Http\Controllers\DashboardController;
use Narsil\Cms\Http\Controllers\LiveEditor\LiveEditorShowController;
use Narsil\Cms\Http\Controllers\Pages\PageEditController;
use Narsil\Cms\Http\Controllers\Pages\PageIndexController;
use Narsil\Cms\Http\Controllers\Pages\PageUpdateController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageCreateController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageDestroyController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageEditController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePagePublishController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageReplicateController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageRestoreController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageSearchController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageStoreController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageUnpublishController;
use Narsil\Cms\Http\Controllers\Sites\Pages\SitePageUpdateController;
use Narsil\Cms\Http\Controllers\Sites\SiteEditController;
use Narsil\Cms\Http\Controllers\Sites\SiteShowController;
use Narsil\Cms\Http\Controllers\Sites\SiteSummaryController;
use Narsil\Cms\Http\Controllers\Sites\SiteUpdateController;
use Narsil\Cms\Http\Controllers\Templates\TemplateDestroyController;
use Narsil\Cms\Http\Controllers\Templates\TemplateDestroyManyController;
use Narsil\Cms\Http\Middleware\CountryMiddleware;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

Route::middleware([
    'auth',
    'verified',
])->group(
    function ()
    {
        $sitePageTable = Str::slug(DatabaseService::getUnqualifiedTableName(SitePage::TABLE));

        Route::get('/', DashboardController::class)
            ->name('dashboard');

        Route::get('/builder/{block}/template', BuilderTemplateController::class)
            ->middleware('signed')
            ->name('builder.template');

        Route::get('/pages', PageIndexController::class)
            ->name('pages.summary');
        Route::get('/pages/{template:handle}', PageIndexController::class)
            ->name('pages.index');
        Route::get('/pages/{template:handle}/{sitePage}/edit', PageEditController::class)
            ->name('pages.edit');
        Route::patch('/pages/{template:handle}/{sitePage}', PageUpdateController::class)
            ->name('pages.update');

        #region RESOURCES

        app(ModelRouteRegistrar::class)->register('Narsil\\Cms\\');

        Route::delete('/templates/{template}', TemplateDestroyController::class)
            ->defaults('model', Template::class)
            ->name('templates.destroy');
        Route::delete('/templates', TemplateDestroyManyController::class)
            ->defaults('model', Template::class)
            ->name('templates.destroy-many');

        Route::get('/sites', SiteSummaryController::class)
            ->name('sites.summary');
        Route::get('/sites/{site}', SiteShowController::class)
            ->name('sites.show');
        Route::get('/sites/{site}/edit', SiteEditController::class)
            ->middleware(CountryMiddleware::class)
            ->name('sites.edit');
        Route::patch('/sites/{site}', SiteUpdateController::class)
            ->name('sites.update');

        Route::get('/sites/{site}/pages/create', SitePageCreateController::class)
            ->name('site-pages.create');
        Route::post('/sites/{site}/pages', SitePageStoreController::class)
            ->name('site-pages.store');
        Route::get('/sites/{site}/pages/{sitePage}/edit', SitePageEditController::class)
            ->scopeBindings()
            ->name('site-pages.edit');
        Route::patch('/sites/{site}/pages/{sitePage}', SitePageUpdateController::class)
            ->scopeBindings()
            ->name('site-pages.update');
        Route::post('/sites/{site}/pages/{sitePage}/publish', SitePagePublishController::class)
            ->scopeBindings()
            ->name('site-pages.publish');
        Route::post('/sites/{site}/pages/{sitePage}/unpublish', SitePageUnpublishController::class)
            ->scopeBindings()
            ->name('site-pages.unpublish');
        Route::delete('/sites/{site}/pages/{sitePage}', SitePageDestroyController::class)
            ->scopeBindings()
            ->name('site-pages.destroy');
        Route::post('/sites/{site}/pages/{sitePage}/replicate', SitePageReplicateController::class)
            ->scopeBindings()
            ->name('site-pages.replicate');
        Route::post('/sites/{site}/pages/{sitePage}/restore', SitePageRestoreController::class)
            ->scopeBindings()
            ->name('site-pages.restore');

        Route::prefix($sitePageTable)->name($sitePageTable . '.')->group(function ()
        {
            Route::get('/search', SitePageSearchController::class)
                ->name('search');
        });

        Route::prefix('live-editor')->name('live-editor.')->group(function ()
        {
            Route::get('/{sitePage}', LiveEditorShowController::class)
                ->middleware(CountryMiddleware::class)
                ->name('show');
        });

        #endregion
    }
);
