<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Requests;

#region USE

use Illuminate\Support\Facades\Gate;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Base\Implementations\FormRequest;
use Narsil\Cms\Contracts\Requests\SitePageReplicateRequest as Contract;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

class SitePageReplicateRequest extends FormRequest implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function authorize(): bool
    {
        return Gate::allows(AbilityEnum::UPDATE, $this->sitePage)
            && Gate::allows(AbilityEnum::CREATE, SitePage::class);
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
