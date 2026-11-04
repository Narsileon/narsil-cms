<?php

declare(strict_types=1);

namespace Narsil\Cms\Http\Data\Forms\Inputs;

#region USE

use Narsil\Base\Http\Data\Forms\InputData;

#endregion

/**
 * @property array $defaultValue The value of the "default value" attribute.
 * @property array $menu The tree menu items.
 * @property string|null $menuLabel The tree menu label.
 * @property bool $rootExclusive Whether the tree has one exclusive root item.
 */
class TreeInputData extends InputData
{
    #region CONSTRUCTOR

    /**
     * @param array $defaultValue The value of the "default value" attribute.
     * @param array $menu
     * @param string|null $menuLabel
     * @param bool $rootExclusive Whether the tree has one exclusive root item.
     *
     * @return void
     */
    public function __construct(
        array $defaultValue = [],
        array $menu = [],
        ?string $menuLabel = null,
        bool $rootExclusive = false,
    ) {
        $this->set(self::DEFAULT_VALUE, $defaultValue);
        $this->set(self::MENU, $menu);
        $this->set(self::MENU_LABEL, $menuLabel);
        $this->set(self::ROOT_EXCLUSIVE, $rootExclusive);

        parent::__construct(static::TYPE);
    }

    #endregion

    #region CONSTANTS

    /**
     * The name of the "menu" attribute.
     *
     * @var string
     */
    final public const MENU = 'menu';

    /**
     * The name of the "menu label" attribute.
     *
     * @var string
     */
    final public const MENU_LABEL = 'menuLabel';

    /**
     * The name of the "root exclusive" attribute.
     *
     * @var string
     */
    final public const ROOT_EXCLUSIVE = 'rootExclusive';

    /**
     * The name of the "type" attribute.
     *
     * @var string
     */
    final public const TYPE = 'tree';

    #endregion
}
