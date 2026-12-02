<?php

declare(strict_types=1);

namespace Narsil\Cms\Providers;

final class RouteServiceProvider extends CmsServiceProvider
{
    #region PUBLIC METHODS

    /**
     * @return void
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../../routes/mcp.php');

        $this->bootApiRoutes(__DIR__ . '/../../routes/api.php');
        $this->bootCmsRoutes(__DIR__ . '/../../routes/cms.php');
        $this->bootWebRoutes(__DIR__ . '/../../routes/web.php');
    }

    #endregion
}
