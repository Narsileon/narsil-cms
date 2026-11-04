<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Requests;

#region USE

use Narsil\Base\Implementations\FormRequest;
use Narsil\Cms\Contracts\Requests\DashboardRequest as Contract;

#endregion

class DashboardRequest extends FormRequest implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [];
    }

    #endregion
}
