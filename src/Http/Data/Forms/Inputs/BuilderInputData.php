<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Data\Forms\Inputs;

#region USE

use Narsil\Base\Http\Data\Forms\FieldData;
use Narsil\Base\Http\Data\Forms\InputData;
use Narsil\Base\Http\Data\Forms\Inputs\RelationsInputData;
use Narsil\Base\Http\Data\OptionData;
use Narsil\Base\Services\ModelService;
use Narsil\Base\Services\RouteService;
use Narsil\Cms\Http\Data\Forms\FieldsetData;
use Narsil\Cms\Models\Collections\Block;
use Narsil\Cms\Models\Collections\Field;

#endregion

/**
 * @property array $defaultValue The value of the "default value" attribute.
 * @property FieldsetData[] $elements The value of the "elements" attribute.
 */
class BuilderInputData extends InputData
{
    #region CONSTRUCTOR

    /**
     * @param array $defaultValue
     * @param array $elements
     *
     * @return void
     */
    public function __construct(array $defaultValue = [], array $elements = [])
    {
        $this->set(self::DEFAULT_VALUE, $defaultValue);
        $this->set(self::ELEMENTS, $elements);
        $this->set(self::TEMPLATE_ROUTE, static::DEFAULT_TEMPLATE_ROUTE);
        $this->set(self::TEMPLATE_PARAMETER, static::DEFAULT_TEMPLATE_PARAMETER);

        parent::__construct(self::TYPE);
    }

    #endregion

    #region CONSTANTS

    /**
     * @var string
     */
    public const BLOCK_ID = 'block_id';

    /**
     * @var string
     */
    protected const DEFAULT_TEMPLATE_PARAMETER = 'block';

    /**
     * @var string
     */
    protected const DEFAULT_TEMPLATE_ROUTE = 'builder.template';

    /**
     * @var string
     */
    public const ELEMENTS = 'elements';

    /**
     * @var string
     */
    public const TEMPLATE_PARAMETER = 'templateParameter';

    /**
     * @var string
     */
    public const TEMPLATE_ROUTE = 'templateRoute';

    /**
     * @var string
     */
    public const TYPE = 'builder';

    #endregion

    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public static function getInputForm(?string $prefix = null): array
    {
        $blockOptions = static::getBlockOptions();

        return [
            new FieldData(
                id: Field::RELATION_BLOCKS,
                label: ModelService::getTableLabel(Block::TABLE),
                prefix: $prefix,
                input: new RelationsInputData()
                    ->addOption(
                        identifier: Block::TABLE,
                        label: ModelService::getModelLabel(Block::TABLE),
                        optionLabel: Block::LABEL,
                        optionValue: Block::HANDLE,
                        options: $blockOptions,
                        routes: RouteService::getNames(Block::TABLE),
                    ),
            ),
        ];
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * @return OptionData[]
     */
    protected static function getBlockOptions(): array
    {
        return Block::query()
            ->orderBy(Block::LABEL)
            ->get()
            ->map(function (Block $block)
            {
                $option = new OptionData(
                    label: $block->getTranslations(Block::LABEL),
                    value: $block->{Block::HANDLE},
                )
                    ->icon($block->{Block::ATTRIBUTE_ICON})
                    ->id($block->{Block::ID})
                    ->identifier($block->{Block::ATTRIBUTE_IDENTIFIER});

                return $option;
            })
            ->toArray();
    }

    #endregion
}
