<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Data\Forms;

#region USE

use Narsil\Base\Http\Data\Forms\ConditionData;
use Narsil\Base\Http\Data\Forms\FieldData as BaseFieldData;
use Narsil\Base\Http\Data\Forms\Inputs\TextInputData;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Base\Models\Forms\AbstractFormCondition;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Base\Narsil;
use Narsil\Cms\Http\Data\Forms\Inputs\BuilderInputData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Collections\FieldOption;

#endregion

class FieldData extends BaseFieldData
{
    #region PUBLIC METHODS

    /**
     * @param AbstractFormElement $element
     *
     * @return FieldData
     */
    public static function fromElement(AbstractFormElement $element): FieldData
    {
        $base = $element->{AbstractFormElement::RELATION_BASE};

        $input = app(Narsil::class)->fields()[$base->{Field::TYPE}] ?? TextInputData::class;

        if ($base->{Field::TYPE} === BuilderInputData::TYPE)
        {
            $input = BuilderInputData::class;
        }

        $inputData = new $input();

        foreach ((array) $base->{Field::SETTINGS} as $key => $value)
        {
            $inputData->set($key, $value);
        }

        $options = $base->{Field::RELATION_OPTIONS}->map(function (FieldOption $option)
        {
            return new OptionData(
                label: $option->getTranslations(FieldOption::LABEL),
                value: $option->{FieldOption::VALUE},
            );
        })->all();

        return new FieldData(
            id: $element->{AbstractFormElement::HANDLE} ?? $base->{Field::HANDLE},
            label: $element->{AbstractFormElement::LABEL} ?? $base->{Field::LABEL},
            description: $element->{AbstractFormElement::DESCRIPTION} ?? $base->{Field::DESCRIPTION},
            required: $element->{AbstractFormElement::REQUIRED},
            translatable: $element->{AbstractFormElement::TRANSLATABLE},
            width: $element->{AbstractFormElement::WIDTH},
            conditions: $element->{AbstractFormElement::RELATION_CONDITIONS}->map(function ($condition)
            {
                return new ConditionData(
                    handle: $condition->{AbstractFormCondition::HANDLE},
                    operator: $condition->{AbstractFormCondition::OPERATOR},
                    value: $condition->{AbstractFormCondition::VALUE},
                );
            })->toArray(),
            input: $inputData
                ->elements($base->{Field::RELATION_BLOCKS}->map(function (Block $block)
                {
                    return FieldsetData::fromBlock($block);
                })->all())
                ->options($options),
        );
    }

    #endregion
}
