<?php

declare(strict_types=1);

namespace Narsil\Cms\View\Components\Blocks\LiveEditor;

#region USE

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

#endregion

final class PageCreateMenu extends Component
{
    #region CONSTRUCTOR

    /**
     * @param array $choices
     *
     * @return void
     */
    public function __construct(array $choices)
    {
        $this->choices = $choices;
    }

    #endregion

    #region PROPERTIES

    /**
     * @var array
     */
    public readonly array $choices;

    #endregion

    #region PUBLIC METHODS

    /**
     * @return View
     */
    public function render(): View
    {
        return view('narsil-cms::components.blocks.live-editor.page-create-menu');
    }

    #endregion
}
