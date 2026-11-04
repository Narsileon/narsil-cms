<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Data\Forms\Inputs;

#region USE

use Narsil\Base\Http\Data\Forms\FieldData;
use Narsil\Base\Http\Data\Forms\InputData;
use Narsil\Base\Http\Data\Forms\Inputs\SelectInputData;
use Narsil\Base\Http\Data\Forms\Inputs\SwitchInputData;
use Narsil\Base\Services\FormService;
use Narsil\Cms\Models\Collections\Template;

#endregion

/**
 * @property string $defaultValue The value of the "default value" attribute.
 * @property array $types The value of the "types" attribute.
 * @property boolean $multiple The value of the "multiple" attribute.
 */
class PageInputData extends InputData
{
    #region CONSTRUCTOR

    /**
     * @param string $defaultValue The value of the "default value" attribute.
     * @param array $types The value of the "types" attribute.
     * @param boolean $multiple The value of the "multiple" attribute.
     *
     * @return void
     */
    public function __construct(
        string $defaultValue = '',
        array $types = [],
        bool $multiple = false,
    ) {
        $this->set(self::TYPES, $types);
        $this->set(self::DEFAULT_VALUE, $defaultValue);
        $this->set(self::MULTIPLE, $multiple);

        parent::__construct(static::TYPE);
    }

    #endregion

    #region CONSTANTS

    /**
     * The name of the "types" attribute.
     *
     * @var string
     */
    final public const TYPES = 'types';

    /**
     * The name of the "multiple" attribute.
     *
     * @var string
     */
    final public const MULTIPLE = 'multiple';

    /**
     * The name of the "type" attribute.
     *
     * @var string
     */
    final public const TYPE = 'page';

    #endregion

    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public static function getInputForm(?string $prefix = null): array
    {
        $templateOptions = FormService::getOptions(Template::class);

        return [
            new FieldData(
                id: self::TYPES,
                prefix: $prefix,
                input: new SelectInputData(
                    multiple: true,
                    options: $templateOptions->toArray(),
                ),
            ),
            new FieldData(
                id: self::MULTIPLE,
                prefix: $prefix,
                input: new SwitchInputData(),
            ),
        ];
    }

    #endregion
}
