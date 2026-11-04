<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Requests;

#region USE

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Base\Implementations\FormRequest;
use Narsil\Base\Validation\FormRule;
use Narsil\Cms\Contracts\Requests\SitePagePublishRequest as Contract;
use Narsil\Cms\Models\Pages\Page;

#endregion

class SitePagePublishRequest extends FormRequest implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function authorize(): bool
    {
        return Gate::allows(AbilityEnum::UPDATE, $this->sitePage);
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            Page::REVISION => [
                FormRule::SOMETIMES,
                FormRule::NULLABLE,
                FormRule::UUID,
                Rule::exists(Page::class, Page::UUID)
                    ->where(Page::SITE_PAGE_ID, $this->sitePage->getKey())
                    ->where(function (Builder $query): void
                    {
                        $query->where(Page::REVISION, '>', 0);
                    }),
            ],
        ];
    }

    #endregion
}
