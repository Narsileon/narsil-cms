<?php

declare(strict_types=1);

namespace Narsil\Cms\Providers;

#region USE

use Illuminate\Support\ServiceProvider;

#endregion

final class TranslationServiceProvider extends ServiceProvider
{
    #region PUBLIC METHODS

    /**
     * @return void
     */
    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../../lang', 'narsil-cms');

        $this->publishes([
            __DIR__ . '/../../lang' => lang_path('vendor/narsil-cms'),
        ], 'narsil-cms-lang');
    }

    #endregion
}
