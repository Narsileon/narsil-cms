<?php

declare(strict_types=1);

namespace Narsil\Cms\Providers;

#region USE

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

#endregion

final class MigrationServiceProvider extends ServiceProvider
{
    #region PUBLIC METHODS

    /**
     * @return void
     */
    public function boot(): void
    {
        $this->bootEvent();
        $this->bootMigrations();
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @return void
     */
    protected function bootEvent(): void
    {
        if (app()->runningInConsole() && (request()->server('argv')[1] ?? null) === 'migrate:fresh')
        {
            DB::statement('DROP SCHEMA IF EXISTS cms CASCADE');
        }

    }

    /**
     * @return void
     */
    protected function bootMigrations(): void
    {
        $this->loadMigrationsFrom([
            __DIR__ . '/../../database/migrations',
        ]);
    }

    #endregion
}
