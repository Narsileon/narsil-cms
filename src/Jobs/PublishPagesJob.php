<?php

declare(strict_types=1);

namespace Narsil\Cms\Jobs;

#region USE

use Narsil\Base\Jobs\Job;
use Narsil\Cms\Services\Pages\PageService;

#endregion

final class PublishPagesJob extends Job
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function handle(): void
    {
        app(PageService::class)->scheduled();
    }

    #endregion
}
