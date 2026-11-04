<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Requests;

#region USE

use Illuminate\Support\Facades\Gate;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Base\Implementations\Requests\ModelDestroyManyRequest;
use Narsil\Cms\Contracts\Requests\TemplateDestroyManyRequest as Contract;
use Narsil\Cms\Models\Collections\Template;

#endregion

class TemplateDestroyManyRequest extends ModelDestroyManyRequest implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function authorize(): bool
    {
        return Gate::allows(AbilityEnum::DELETE_ANY, Template::class);
    }

    #endregion
}
