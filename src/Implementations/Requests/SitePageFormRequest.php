<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Requests;

#region USE

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Narsil\Base\Enums\AbilityEnum;
use Narsil\Base\Implementations\FormRequest;
use Narsil\Cms\Contracts\Requests\SitePageFormRequest as Contract;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Sites\SitePageFormRules;

#endregion

class SitePageFormRequest extends FormRequest implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function authorize(): bool
    {
        if ($this->sitePage)
        {
            return Gate::allows(AbilityEnum::UPDATE, $this->sitePage);
        }

        return Gate::allows(AbilityEnum::CREATE, SitePage::class);
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        $template = null;

        if (!$this->sitePage)
        {
            $template = Template::query()
                ->find($this->input(Page::TEMPLATE_ID));
        }

        return app(SitePageFormRules::class)->forPage(
            content: (array) $this->input(Page::CONTENT, []),
            sitePage: $this->sitePage,
            template: $template,
        );
    }

    #endregion

    #region PROTECTED METHODS

    /**
     * {@inheritDoc}
     */
    protected function prepareForValidation(): void
    {
        $attributes = [
            SitePage::SITE_ID => $this->sitePage?->{SitePage::SITE_ID}
                ?? $this->site?->getKey()
                ?? $this->input(SitePage::SITE_ID),
        ];

        foreach ([SitePage::SLUG, SitePage::TITLE] as $key)
        {
            $translations = $this->input($key);

            if (is_array($translations))
            {
                $attributes[$key] = Arr::where($translations, function (mixed $value): bool
                {
                    return is_string($value) && Str::trim($value) !== '';
                });
            }
        }

        $this->merge($attributes);
    }

    #endregion
}
