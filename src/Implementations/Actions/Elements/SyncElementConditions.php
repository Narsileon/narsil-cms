<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\Elements;

#region USE

use Narsil\Base\Implementations\Action;
use Narsil\Base\Models\Forms\AbstractFormCondition;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Cms\Contracts\Actions\Elements\SyncElementConditions as Contract;

#endregion

class SyncElementConditions extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(AbstractFormElement $element, array $conditions): AbstractFormElement
    {
        $element->conditions()->delete();

        $conditions = collect($conditions)
            ->map(function ($condition, $index)
            {
                $condition[AbstractFormCondition::POSITION] = $index;

                return $condition;
            })
            ->toArray();

        $element->conditions()->createMany($conditions);

        return $element;
    }

    #endregion
}
