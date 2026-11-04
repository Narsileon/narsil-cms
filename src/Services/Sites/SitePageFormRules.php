<?php

declare(strict_types=1);

namespace Narsil\Cms\Services\Sites;

#region USE

use Illuminate\Validation\Rule;
use Narsil\Base\Validation\FormRule;
use Narsil\Cms\Enums\SEO\ChangeFreqEnum;
use Narsil\Cms\Enums\SEO\OpenGraphTypeEnum;
use Narsil\Cms\Enums\SEO\RobotsEnum;
use Narsil\Cms\Http\Resources\SitePages\SitePageFormResource;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Hosts\HostLocaleLanguage;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\Site;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

final class SitePageFormRules
{
    #region PUBLIC METHODS

    /**
     * @param ?SitePage $sitePage
     * @param ?Template $template
     * @param ?array $content
     *
     * @return array
     */
    public function forPage(?SitePage $sitePage = null, ?Template $template = null, ?array $content = null): array
    {
        $template ??= $sitePage?->revision()?->{Page::RELATION_TEMPLATE};
        $rules = [
            'image_crops' => [FormRule::SOMETIMES, FormRule::LIST],
            Page::TEMPLATE_ID => [FormRule::REQUIRED, FormRule::INTEGER, Rule::exists(Template::class, Template::ID)],
            Page::CONTENT => [FormRule::SOMETIMES, FormRule::LIST],
            Page::PUBLISHED_FROM => [FormRule::NULLABLE, FormRule::DATE],
            Page::PUBLISHED_TO => [FormRule::NULLABLE, FormRule::DATE],
            SitePage::CHANGE_FREQ => [
                FormRule::enum(ChangeFreqEnum::class),
            ],
            SitePage::META_DESCRIPTION => [
                FormRule::NULLABLE,
                FormRule::LIST,
            ],
            SitePage::PARENT_ID => [
                Rule::exists(SitePage::class, SitePage::ID),
                FormRule::INTEGER,
                FormRule::NULLABLE,
            ],
            SitePage::PRIORITY => [
                FormRule::NUMERIC,
            ],
            SitePage::OPEN_GRAPH_DESCRIPTION => [
                FormRule::NULLABLE,
                FormRule::LIST,
            ],
            SitePage::OPEN_GRAPH_TITLE => [
                FormRule::NULLABLE,
                FormRule::LIST,
            ],
            SitePage::OPEN_GRAPH_IMAGE => [FormRule::SOMETIMES, FormRule::NULLABLE, FormRule::STRING],
            SitePage::OPEN_GRAPH_TYPE => [
                FormRule::enum(OpenGraphTypeEnum::class),
            ],
            SitePage::ROBOTS => [
                FormRule::enum(RobotsEnum::class),
            ],
            SitePage::SHOW_IN_MENU => [
                FormRule::BOOLEAN,
                FormRule::REQUIRED,
            ],
            SitePage::SITE_ID => [
                FormRule::INTEGER,
                FormRule::REQUIRED,
                Rule::exists(Site::class, Site::ID),
            ],
            SitePage::SLUG => [
                FormRule::LIST,
                FormRule::REQUIRED,
            ],
            SitePage::SLUG . '.*' => [
                FormRule::NULLABLE,
                FormRule::ALPHA_DASH,
                FormRule::LOWERCASE,
                FormRule::doesntStartWith('-'),
                FormRule::doesntEndWith('-'),
            ],
            SitePage::TITLE => [
                FormRule::LIST,
                FormRule::REQUIRED,
            ],
        ];

        $language = HostLocaleLanguage::getDefaultLanguage();
        $rules[SitePage::TITLE . '.' . $language] = [FormRule::REQUIRED, FormRule::STRING];
        $rules[SitePage::SLUG . '.' . $language] = [FormRule::REQUIRED, FormRule::STRING, ...$rules[SitePage::SLUG . '.*']];

        if (request()->hasFile(SitePage::OPEN_GRAPH_IMAGE))
        {
            $rules[SitePage::OPEN_GRAPH_IMAGE] = [FormRule::NULLABLE, FormRule::IMAGE, 'max:5120'];
        }

        if ($sitePage)
        {
            unset($rules[SitePage::PARENT_ID]);
            $rules[Page::TEMPLATE_ID][] = Rule::in([$sitePage->revision()?->{Page::TEMPLATE_ID}]);
        }

        if ($template)
        {
            if ($content === null && $sitePage)
            {
                $content = new SitePageFormResource($sitePage)->toArray(request())[Page::CONTENT];
            }

            $contentRules = new PageContentRules($template)->rules($content ?? []);

            foreach ($contentRules as $key => $value)
            {
                $rules[Page::CONTENT . '.' . $key] = $value;
            }
        }

        return $rules;
    }

    #endregion
}
