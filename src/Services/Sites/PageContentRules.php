<?php

declare(strict_types=1);

namespace Narsil\Cms\Services\Sites;

#region USE

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Narsil\Base\Enums\OperatorEnum;
use Narsil\Base\Http\Data\Forms\FieldData;
use Narsil\Base\Http\Data\Forms\InputData;
use Narsil\Base\Http\Data\Forms\Inputs\TableInputData;
use Narsil\Base\Models\Forms\AbstractFormCondition;
use Narsil\Base\Models\Forms\AbstractFormElement;
use Narsil\Base\Models\ValidationRule;
use Narsil\Base\Narsil;
use Narsil\Base\Validation\FormRule;
use Narsil\Cms\Http\Data\Forms\Inputs\BuilderInputData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Collections\TemplateTab;
use Narsil\Cms\Models\Pages\PageNode;

#endregion

final class PageContentRules
{
    #region CONSTRUCTOR

    /**
     * @param Template $template
     *
     * @return void
     */
    public function __construct(Template $template)
    {
        $this->template = $template;
    }

    #endregion

    #region PROPERTIES

    /**
     * @var Template
     */
    protected readonly Template $template;

    #endregion

    #region PUBLIC METHODS

    /**
     * @return array
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach ($this->template->{Template::RELATION_TABS} as $templateTab)
        {
            $this->populateAttributes($attributes, $templateTab->{TemplateTab::RELATION_ELEMENTS});
        }

        return $attributes;
    }

    /**
     * @param array $values
     *
     * @return array
     */
    public function rules(array $values = []): array
    {
        $rules = [];

        foreach ($this->template->{Template::RELATION_TABS} as $templateTab)
        {
            $this->populateRules($rules, $templateTab->{TemplateTab::RELATION_ELEMENTS}, null, $values);
        }

        return $rules;
    }

    /**
     * @param Collection $elements
     * @param array $values
     *
     * @return array
     */
    public function rulesForElements(Collection $elements, array $values = []): array
    {
        $rules = [];
        $this->populateRules($rules, $elements, null, $values);

        return $rules;
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @param mixed $actual
     * @param string $operator
     * @param string $expected
     *
     * @return bool
     */
    protected function conditionMatches(mixed $actual, string $operator, string $expected): bool
    {
        $scalar = '';

        if (is_scalar($actual))
        {
            $scalar = (string) $actual;
        }

        $contains = Str::contains($scalar, $expected);

        if (is_array($actual))
        {
            $contains = in_array($expected, $actual);
        }

        $actualTime = strtotime($scalar);
        $expectedTime = strtotime($expected);

        return match ($operator)
        {
            OperatorEnum::AFTER->value => $actualTime !== false && $expectedTime !== false && $actualTime > $expectedTime,
            OperatorEnum::AFTER_OR_EQUAL->value => $actualTime !== false && $expectedTime !== false && $actualTime >= $expectedTime,
            OperatorEnum::BEFORE->value => $actualTime !== false && $expectedTime !== false && $actualTime < $expectedTime,
            OperatorEnum::BEFORE_OR_EQUAL->value => $actualTime !== false && $expectedTime !== false && $actualTime <= $expectedTime,
            OperatorEnum::CONTAINS->value => $contains,
            OperatorEnum::DOESNT_END_WITH->value => !Str::endsWith($scalar, $expected),
            OperatorEnum::DOESNT_START_WITH->value => !Str::startsWith($scalar, $expected),
            OperatorEnum::ENDS_WITH->value => Str::endsWith($scalar, $expected),
            OperatorEnum::EQUALS->value => $scalar === $expected,
            OperatorEnum::GREATER_THAN->value => is_numeric($scalar) && is_numeric($expected) && (float) $scalar > (float) $expected,
            OperatorEnum::GREATER_THAN_OR_EQUAL->value => is_numeric($scalar) && is_numeric($expected) && (float) $scalar >= (float) $expected,
            OperatorEnum::LESS_THAN->value => is_numeric($scalar) && is_numeric($expected) && (float) $scalar < (float) $expected,
            OperatorEnum::LESS_THAN_OR_EQUAL->value => is_numeric($scalar) && is_numeric($expected) && (float) $scalar <= (float) $expected,
            OperatorEnum::NOT_CONTAINS->value => !$contains,
            OperatorEnum::NOT_EQUALS->value => $scalar !== $expected,
            OperatorEnum::STARTS_WITH->value => Str::startsWith($scalar, $expected),
            default => false,
        };
    }

    /**
     * @param AbstractFormElement $element
     * @param ?string $path
     * @param array $values
     *
     * @return bool
     */
    protected function conditionsMatch(AbstractFormElement $element, ?string $path, array $values): bool
    {
        return $element->{AbstractFormElement::RELATION_CONDITIONS}->every(function ($condition) use ($path, $values): bool
        {
            $handle = $condition->{AbstractFormCondition::HANDLE};
            $key = $handle;

            if ($path)
            {
                $key = $path . '.' . $handle;
            }

            return $this->conditionMatches(
                Arr::get($values, $key),
                $condition->{AbstractFormCondition::OPERATOR},
                $condition->{AbstractFormCondition::VALUE},
            );
        });
    }

    /**
     * @param array $attributes
     * @param Collection $elements
     * @param ?string $path
     *
     * @return void
     */
    protected function populateAttributes(array &$attributes, Collection $elements, ?string $path = null): void
    {
        foreach ($elements as $element)
        {
            $handle = $element->{AbstractFormElement::HANDLE};

            $key = $handle;

            if ($path)
            {
                $key = "$path.$handle";
            }

            if ($element->{AbstractFormElement::BASE_TYPE} === Field::TABLE)
            {
                $field = $element->{AbstractFormElement::RELATION_BASE};

                if ($element->{AbstractFormElement::TRANSLATABLE})
                {
                    $attributes[$key] = $handle;
                }
                elseif ($field->{Field::TYPE} === BuilderInputData::TYPE)
                {
                    $attributes["$key.*"] = $handle;

                    foreach ($field->{Field::RELATION_BLOCKS} ?? [] as $block)
                    {
                        $this->populateAttributes($attributes, $block->{Block::RELATION_ELEMENTS}, "$key.*.children");
                    }
                }
                else
                {
                    $attributes[$key] = $handle;
                }
            }
            else
            {
                $block = $element->{AbstractFormElement::RELATION_BASE};

                $nextPath = $key;

                if ($block->{Block::VIRTUAL})
                {
                    $nextPath = $path;
                }

                $this->populateAttributes($attributes, $block->{Block::RELATION_ELEMENTS}, $nextPath);
            }
        }
    }

    /**
     * @param array $rules
     * @param Collection $elements
     * @param ?string $path
     * @param array $values
     *
     * @return void
     */
    protected function populateRules(array &$rules, Collection $elements, ?string $path = null, array $values = []): void
    {
        foreach ($elements as $element)
        {
            $handle = $element->{AbstractFormElement::HANDLE};

            $key = $handle;

            if ($path)
            {
                $key = "$path.$handle";
            }

            if ($element->{AbstractFormElement::BASE_TYPE} === Field::TABLE)
            {
                $field = $element->{AbstractFormElement::RELATION_BASE};

                $fieldValidationRules = $field->{Field::RELATION_VALIDATION_RULES}
                    ->pluck(ValidationRule::HANDLE)
                    ->toArray();

                $inputClass = app(Narsil::class)->fields()[$field->{Field::TYPE}] ?? null;

                if ($inputClass)
                {
                    $settings = (array) $field->{Field::SETTINGS};
                    $inputRules = $inputClass::validationRules($settings);

                    $fieldValidationRules = collect($fieldValidationRules)
                        ->merge($inputRules)
                        ->all();
                }

                $fieldRules = [];

                if ($element->{AbstractFormElement::REQUIRED} && $this->conditionsMatch($element, $path, $values))
                {

                    $fieldRules[] = FormRule::REQUIRED;

                    if (Str::contains($path, 'children'))
                    {
                        $fieldRules[] = FormRule::SOMETIMES;
                    }
                }
                else
                {
                    $fieldRules[] = FormRule::SOMETIMES;
                    $fieldRules[] = FormRule::NULLABLE;
                }

                if ($element->{AbstractFormElement::TRANSLATABLE})
                {
                    $rules[$key] = collect([FormRule::LIST])
                        ->merge($fieldRules)
                        ->all();

                    $rules["$key.*"] = $fieldValidationRules;
                }
                elseif ($field->{Field::TYPE} === TableInputData::TYPE)
                {
                    $rules[$key] = collect([FormRule::LIST])
                        ->merge($fieldRules)
                        ->all();

                    foreach (Arr::get((array) $field->{Field::SETTINGS}, TableInputData::COLUMNS, []) as $column)
                    {
                        $columnRules = [FormRule::NULLABLE];

                        if (Arr::get($column, FieldData::REQUIRED, false))
                        {
                            $columnRules = [FormRule::REQUIRED];
                        }

                        $columnInput = Arr::get($column, FieldData::INPUT, []);
                        $columnType = Arr::get($columnInput, InputData::TYPE);
                        $columnClass = app(Narsil::class)->fields()[$columnType] ?? null;

                        if ($columnClass)
                        {
                            $inputRules = $columnClass::validationRules((array) $columnInput);

                            $columnRules = collect($columnRules)
                                ->merge($inputRules)
                                ->all();
                        }

                        $columnKey = Arr::get($column, FieldData::ID);
                        $rules["$key.*.$columnKey"] = $columnRules;
                    }
                }
                elseif ($field->{Field::TYPE} === BuilderInputData::TYPE)
                {
                    $validateBuilder = function (string $attribute, mixed $value, mixed $fail) use ($field): void
                    {
                        if (is_array($value))
                        {
                            $blocks = $field->{Field::RELATION_BLOCKS}->keyBy(Block::ID);

                            foreach ($value as $entry)
                            {
                                $block = null;

                                if (is_array($entry))
                                {
                                    $blockId = $entry[PageNode::BLOCK_ID] ?? null;

                                    if (is_int($blockId) || is_string($blockId))
                                    {
                                        $block = $blocks->get($blockId);
                                    }
                                }

                                if (!$block)
                                {
                                    $fail('The builder contains a block that is not allowed.');
                                }
                                elseif (!is_array($entry[PageNode::RELATION_CHILDREN] ?? []))
                                {
                                    $fail('Block field values must be an object.');
                                }
                                else
                                {
                                    $children = $entry[PageNode::RELATION_CHILDREN] ?? [];
                                    $validator = Validator::make($children, $this->rulesForElements($block->{Block::RELATION_ELEMENTS}, $children));

                                    if ($validator->fails())
                                    {
                                        $fail($validator->errors()->first());
                                    }
                                }
                            }
                        }
                    };

                    $rules[$key] = collect([FormRule::LIST])
                        ->merge($fieldRules)
                        ->merge([$validateBuilder])
                        ->all();
                }
                else
                {
                    $rules[$key] = collect($fieldRules)
                        ->merge($fieldValidationRules)
                        ->all();
                }
            }
            else
            {
                $block = $element->{AbstractFormElement::RELATION_BASE};

                $nextPath = $key;

                if ($block->{Block::VIRTUAL})
                {
                    $nextPath = $path;
                }

                $this->populateRules($rules, $block->{Block::RELATION_ELEMENTS}, $nextPath, $values);
            }
        }
    }

    #endregion
}
