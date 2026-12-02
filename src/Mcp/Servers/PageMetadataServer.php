<?php

declare(strict_types=1);

namespace Narsil\Cms\Mcp\Servers;

#region USE

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Narsil\Cms\Mcp\Tools\GeneratePageMetadata;

#endregion

#[Name('Narsil Page Metadata')]
#[Instructions('Generate metadata suggestions for editors to review.')]
final class PageMetadataServer extends Server
{
    #region PROPERTIES

    /**
     * @var class-string[]
     */
    protected array $tools = [
        GeneratePageMetadata::class,
    ];

    #endregion
}
