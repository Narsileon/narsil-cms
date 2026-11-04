<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\Pages;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

interface CreatePage extends Action
{
    #region PUBLIC METHODS

    /**
     * @param SitePage $sitePage
     * @param Template $template
     * @param array $attributes
     *
     * @return Page
     */
    public function run(SitePage $sitePage, Template $template, array $attributes): Page;

    #endregion
}
