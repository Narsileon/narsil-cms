<?php

declare(strict_types=1);

namespace Narsil\Cms\View\Components\Blocks\Status;

#region USE

use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\View\Component;

#endregion

final class StatusCell extends Component
{
    #region CONSTRUCTOR

    /**
     * @param mixed $value
     *
     * @return void
     */
    public function __construct(mixed $value = [])
    {
        $this->draft = (bool) Arr::get($value, 'draft', $value->draft ?? null);
        $this->published = (bool) Arr::get($value, 'published', $value->published ?? null);
        $this->saved = (bool) Arr::get($value, 'saved', $value->saved ?? null);
    }

    #endregion

    #region PROPERTIES

    /**
     * @var boolean
     */
    public readonly bool $draft;

    /**
     * @var boolean
     */
    public readonly bool $published;

    /**
     * @var boolean
     */
    public readonly bool $saved;

    #endregion

    #region PUBLIC METHODS

    /**
     * @return View
     */
    public function render(): View
    {
        return view('narsil-cms::components.blocks.status.status-cell');
    }

    #endregion
}
