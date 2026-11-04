<?php

declare(strict_types=1);

namespace Narsil\Cms\Contracts\Actions\Elements;

#region USE

use Narsil\Base\Contracts\Action;
use Narsil\Base\Models\Forms\AbstractFormElement;

#endregion

interface SyncElementConditions extends Action
{
    #region PUBLIC METHODS

    /**
     * @param AbstractFormElement $element
     * @param array $conditions
     *
     * @return AbstractFormElement
     */
    public function run(AbstractFormElement $element, array $conditions): AbstractFormElement;

    #endregion
}
