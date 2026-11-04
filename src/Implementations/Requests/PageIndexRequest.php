<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Requests;

#region USE

use Illuminate\Support\Facades\Gate;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Base\Implementations\FormRequest;
use Narsil\Cms\Contracts\Requests\PageIndexRequest as Contract;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

class PageIndexRequest extends FormRequest implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function authorize(): bool
    {
        return Gate::allows(AbilityEnum::VIEW_ANY, SitePage::class);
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
