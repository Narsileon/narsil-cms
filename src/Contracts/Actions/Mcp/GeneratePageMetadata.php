<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\Mcp;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

interface GeneratePageMetadata extends Action
{
    #region CONSTANTS

    /**
     * @var array<string,int>
     */
    public const FIELDS = [
        Page::META_DESCRIPTION => 160,
        Page::OPEN_GRAPH_DESCRIPTION => 200,
        Page::OPEN_GRAPH_TITLE => 70,
    ];

    #endregion

    #region PUBLIC METHODS

    /**
     * @param SitePage $sitePage
     * @param string $language
     *
     * @return array<string,string>
     */
    public function run(SitePage $sitePage, string $language): array;

    #endregion
}
