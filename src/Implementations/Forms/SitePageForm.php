<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Forms;

#region USE

use Illuminate\Database\Eloquent\Model;
use Narsil\Base\Helpers\Translator;
use Narsil\Base\Http\Data\Forms\FieldData;
use Narsil\Base\Http\Data\Forms\FieldsetData;
use Narsil\Base\Http\Data\Forms\FormStepData;
use Narsil\Base\Http\Data\Forms\Inputs\DatetimeInputData;
use Narsil\Base\Http\Data\Forms\Inputs\FileInputData;
use Narsil\Base\Http\Data\Forms\Inputs\RangeInputData;
use Narsil\Base\Http\Data\Forms\Inputs\SelectInputData;
use Narsil\Base\Http\Data\Forms\Inputs\SwitchInputData;
use Narsil\Base\Http\Data\Forms\Inputs\TextareaInputData;
use Narsil\Base\Http\Data\Forms\Inputs\TextInputData;
use Narsil\Base\Implementations\Form;
use Narsil\Cms\Contracts\Forms\SitePageForm as Contract;
use Narsil\Cms\Enums\SEO\ChangeFreqEnum;
use Narsil\Cms\Enums\SEO\OpenGraphTypeEnum;
use Narsil\Cms\Enums\SEO\RobotsEnum;
use Narsil\Cms\Http\Data\Forms\FormStepData as TemplateStep;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

class SitePageForm extends Form implements Contract
{
    #region CONSTRUCTOR

    /**
     * {@inheritDoc}
     */
    public function __construct(Template $template, ?Model $model = null)
    {
        $this->template = $template;
        parent::__construct($model);

        $this->routes([]);
    }

    #endregion

    #region PROPERTIES

    /**
     * @var Template
     */
    protected Template $template;

    #endregion

    #region PROTECTED METHODS

    /**
     * {@inheritDoc}
     */
    protected function getSteps(): array
    {
        $steps = [
            new FormStepData(
                id: 'definition',
                label: trans('narsil::ui.definition'),
                elements: [
                    new FieldData(
                        id: Page::TEMPLATE_ID,
                        label: Translator::trans('validation.attributes.type'),
                        readOnly: $this->model instanceof SitePage,
                        required: true,
                        input: new SelectInputData(
                            defaultValue: (string) $this->template->getKey(),
                            options: [
                                [
                                    'label' => $this->template->{Template::SINGULAR},
                                    'value' => $this->template->getKey(),
                                ],
                            ],
                        ),
                    ),
                    new FieldData(
                        id: SitePage::TITLE,
                        required: true,
                        translatable: true,
                        input: new TextInputData(),
                    ),
                    new FieldData(
                        id: SitePage::SLUG,
                        required: true,
                        translatable: true,
                        input: new TextInputData()
                            ->generate(SitePage::TITLE),
                    ),
                    new FieldData(
                        id: SitePage::SHOW_IN_MENU,
                        input: new SwitchInputData(
                            defaultValue: true,
                        ),
                    ),
                ],
            ),
        ];

        foreach ($this->template->{Template::RELATION_TABS} as $tab)
        {
            $step = TemplateStep::fromElement($tab);
            $step->id = 'content-' . $step->id;

            foreach ($step->elements as $element)
            {
                $element->id = Page::CONTENT . '.' . $element->id;

                foreach ($element->conditions ?? [] as $condition)
                {
                    $condition->handle = Page::CONTENT . '.' . $condition->handle;
                }
            }

            $steps[] = $step;
        }

        $steps[] = new FormStepData(
            id: 'seo',
            label: 'SEO',
            elements: [
                new FieldsetData(
                    label: 'Meta',
                    elements: [
                        new FieldData(
                            id: SitePage::META_DESCRIPTION,
                            label: trans('narsil::validation.attributes.description'),
                            translatable: true,
                            input: new TextInputData(),
                        ),
                        new FieldData(
                            id: SitePage::ROBOTS,
                            required: true,
                            input: new SelectInputData(
                                defaultValue: RobotsEnum::ALL->value,
                                options: RobotsEnum::options(),
                            ),
                        ),
                    ],
                )->virtual(true),
                new FieldsetData(
                    label: 'Open Graph',
                    elements: [
                        new FieldData(
                            id: SitePage::OPEN_GRAPH_TYPE,
                            label: Translator::trans('validation.attributes.type'),
                            required: true,
                            input: new SelectInputData(
                                defaultValue: OpenGraphTypeEnum::WEBSITE->value,
                                options: OpenGraphTypeEnum::options(),
                            ),
                        ),
                        new FieldData(
                            id: SitePage::OPEN_GRAPH_TITLE,
                            label: Translator::trans('validation.attributes.title'),
                            translatable: true,
                            input: new TextInputData(),
                        ),
                        new FieldData(
                            id: SitePage::OPEN_GRAPH_DESCRIPTION,
                            label: Translator::trans('validation.attributes.description'),
                            translatable: true,
                            input: new TextareaInputData(),
                        ),
                        new FieldData(
                            id: SitePage::OPEN_GRAPH_IMAGE,
                            icon: 'fa-regular-image',
                            label: Translator::trans('validation.attributes.image'),
                            input: new FileInputData(
                                accept: 'image/*',
                            ),
                        ),
                    ],
                )->virtual(true),
            ],
        );

        $steps[] = new FormStepData(
            id: 'sitemap',
            label: 'Sitemap',
            elements: [
                new FieldData(
                    id: SitePage::CHANGE_FREQ,
                    required: true,
                    input: new SelectInputData(
                        defaultValue: ChangeFreqEnum::NEVER->value,
                        options: ChangeFreqEnum::options(),
                    ),
                ),
                new FieldData(
                    id: SitePage::PRIORITY,
                    required: true,
                    input: new RangeInputData(
                        defaultValue: 1.0,
                        max: 1,
                        min: 0,
                        step: 0.05
                    ),
                ),
            ],
        );

        $steps[] = new FormStepData(
            id: 'sidebar',
            label: trans('narsil::ui.sidebar'),
            elements: [
                new FieldData(
                    id: Page::PUBLISHED_FROM,
                    input: new DatetimeInputData(),
                ),
                new FieldData(
                    id: Page::PUBLISHED_TO,
                    input: new DatetimeInputData(),
                ),
            ],
        );

        return $steps;
    }

    #endregion
}
