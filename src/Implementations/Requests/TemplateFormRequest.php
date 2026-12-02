<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Requests;

#region USE

use Illuminate\Support\Facades\Gate;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Base\Implementations\FormRequest;
use Narsil\Base\Validation\FormRule;
use Narsil\Cms\Contracts\Requests\TemplateFormRequest as Contract;
use Narsil\Cms\Models\Collections\Template;

#endregion

class TemplateFormRequest extends FormRequest implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function authorize(): bool
    {
        if ($this->template)
        {
            return Gate::allows(AbilityEnum::UPDATE, $this->template);
        }

        return Gate::allows(AbilityEnum::CREATE, Template::class);
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            Template::HANDLE => [
                FormRule::ALPHA_DASH,
                FormRule::LOWERCASE,
                FormRule::doesntStartWith('-'),
                FormRule::doesntEndWith('-'),
                FormRule::REQUIRED,
                FormRule::unique(
                    Template::class,
                    Template::HANDLE,
                )->ignore($this->template?->{Template::ID}),
            ],
            Template::ICON => [
                FormRule::NULLABLE,
                FormRule::STRING,
                FormRule::max(255),
            ],
            Template::PLURAL => [
                FormRule::LIST,
                FormRule::REQUIRED,
            ],
            Template::SINGULAR => [
                FormRule::LIST,
                FormRule::REQUIRED,
            ],

            Template::RELATION_TABS => [
                FormRule::LIST,
                FormRule::SOMETIMES,
                FormRule::NULLABLE,
            ],
        ];
    }

    #endregion
}
