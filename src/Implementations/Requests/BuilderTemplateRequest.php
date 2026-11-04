<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Requests;

#region USE

use Narsil\Base\Http\Data\OptionData;
use Narsil\Base\Implementations\FormRequest;
use Narsil\Base\Validation\FormRule;
use Narsil\Cms\Contracts\Requests\BuilderTemplateRequest as Contract;
use Narsil\Cms\Models\Hosts\HostLocale;

#endregion

class BuilderTemplateRequest extends FormRequest implements Contract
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
        return [
            HostLocale::RELATION_LANGUAGES => [
                FormRule::REQUIRED,
                FormRule::LIST,
            ],
            HostLocale::RELATION_LANGUAGES . '.*.' . OptionData::LABEL => [
                FormRule::REQUIRED,
                FormRule::STRING,
            ],
            HostLocale::RELATION_LANGUAGES . '.*.' . OptionData::VALUE => [
                FormRule::REQUIRED,
                FormRule::STRING,
            ],
        ];
    }

    #endregion
}
