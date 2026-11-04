<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Data\Forms;

#region USE

use Narsil\Base\Http\Data\Forms\ConditionData;
use Narsil\Base\Http\Data\Forms\FieldsetData as BaseFieldsetData;
use Narsil\Base\Models\Forms\AbstractFormCondition;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\BlockElement;
use Narsil\Cms\Models\Collections\Field;

#endregion

/**
 * @property boolean $collapsible
 * @property boolean $virtual
 */
class FieldsetData extends BaseFieldsetData
{
    #region PUBLIC METHODS

    /**
     * @param Block $block
     *
     * @return FieldsetData
     */
    public static function fromBlock(Block $block): FieldsetData
    {
        return new FieldsetData(
            description: $block->{Block::DESCRIPTION},
            id: $block->{Block::HANDLE},
            label: $block->{Block::LABEL},
            elements: $block->{Block::RELATION_ELEMENTS}->map(function ($element)
            {
                if ($element->{BlockElement::BASE_TYPE} === Field::TABLE)
                {
                    return FieldData::fromElement($element);
                }
                else
                {
                    return FieldsetData::fromElement($element);
                }
            })->all(),
        )->block_id($block->{Block::ID});
    }

    /**
     * @param AbstractFormElement $element
     *
     * @return FieldsetData
     */
    public static function fromElement(AbstractFormElement $element): FieldsetData
    {
        $base = $element->{AbstractFormElement::RELATION_BASE};

        return new FieldsetData(
            description: $element->{AbstractFormElement::DESCRIPTION} ?? $base->{Block::DESCRIPTION},
            id: $element->{AbstractFormElement::HANDLE} ?? $base->{Block::HANDLE},
            label: $element->{AbstractFormElement::LABEL} ?? $base->{Block::LABEL},
            conditions: $element->{AbstractFormElement::RELATION_CONDITIONS}->map(function ($condition)
            {
                return new ConditionData(
                    handle: $condition->{AbstractFormCondition::HANDLE},
                    operator: $condition->{AbstractFormCondition::OPERATOR},
                    value: $condition->{AbstractFormCondition::VALUE},
                );
            })->toArray(),
            elements: $base->{Block::RELATION_ELEMENTS}->map(function ($element)
            {
                if ($element->{BlockElement::BASE_TYPE} === Field::TABLE)
                {
                    return FieldData::fromElement($element);
                }
                else
                {
                    return FieldsetData::fromElement($element);
                }
            })->all(),
        );
    }

    #endregion
}
