<?php

declare(strict_types=1);

namespace Narsil\Cms\Enums\ContentElements;

enum MediaPosition: string
{
    #region CASES

    /**
     * @var string
     */
    case ABOVE_CENTER = 'above_center';
    /**
     * @var string
     */
    case ABOVE_LEFT = 'above_left';
    /**
     * @var string
     */
    case ABOVE_RIGHT = 'above_right';
    /**
     * @var string
     */
    case BESIDE_TEXT_LEFT = 'beside_text_left';
    /**
     * @var string
     */
    case BESIDE_TEXT_RIGHT = 'beside_text_right';
    /**
     * @var string
     */
    case BELOW_CENTER = 'below_center';
    /**
     * @var string
     */
    case BELOW_LEFT = 'below_left';
    /**
     * @var string
     */
    case BELOW_RIGHT = 'below_right';
    /**
     * @var string
     */
    case IN_TEXT_LEFT = 'in_text_left';
    /**
     * @var string
     */
    case IN_TEXT_RIGHT = 'in_text_right';

    #endregion
}
