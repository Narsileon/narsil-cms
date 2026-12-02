<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Tables;

#region USE

use Narsil\Base\Http\Data\TanStackTables\Columns\DateTimeColumn;
use Narsil\Base\Http\Data\TanStackTables\Columns\NumberColumn;
use Narsil\Base\Http\Data\TanStackTables\Columns\TextColumn;
use Narsil\Base\Implementations\Table;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Sites\SitePage;

#endregion

final class SitePageTable extends Table
{
    #region CONSTRUCTOR

    /**
     * @param Template $template
     *
     * @return void
     */
    public function __construct(Template $template)
    {
        $this->template = $template;

        parent::__construct(SitePage::TABLE . '.type.' . $template->getKey());
    }

    #endregion

    #region PROPERTIES

    /**
     * @var Template
     */
    protected Template $template;

    #endregion

    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function columns(): array
    {
        return [
            NumberColumn::make(
                id: SitePage::ID,
                visibility: true
            ),
            TextColumn::make(
                id: SitePage::TITLE,
                visibility: true
            ),
            TextColumn::make(
                id: SitePage::SLUG,
                visibility: true
            ),
            TextColumn::make(
                id: 'site',
                visibility: true
            ),
            TextColumn::make(
                id: SitePage::COUNTRY,
                visibility: true
            ),
            TextColumn::make(
                id: 'status',
                header: trans('narsil::ui.status'),
                visibility: true
            ),
            DateTimeColumn::make(
                id: SitePage::UPDATED_AT,
                visibility: true
            ),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function routes(): array
    {
        return [
            'edit' => 'pages.edit',
            'parameter' => 'sitePage',
            'parameters' => [
                'template' => $this->template->{Template::HANDLE},
            ],
        ];
    }

    #endregion
}
