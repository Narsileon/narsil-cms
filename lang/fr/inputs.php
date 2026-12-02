<?php

declare(strict_types=1);

#region USE

use Narsil\Cms\Http\Data\Forms\Inputs\BuilderInputData;
use Narsil\Cms\Http\Data\Forms\Inputs\LinkInputData;
use Narsil\Cms\Http\Data\Forms\Inputs\PageInputData;

#endregion

return [
    BuilderInputData::TYPE => 'Constructeur',
    LinkInputData::TYPE => 'Lien',
    PageInputData::TYPE => 'Entité',
];
