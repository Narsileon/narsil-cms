<?php

declare(strict_types=1);

namespace Narsil\Cms\Implementations\Actions\Pages;

#region USE

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Narsil\Base\Implementations\Action;
use Narsil\Base\Validation\FormRule;
use Narsil\Cms\Contracts\Actions\Pages\CreatePage as Contract;
use Narsil\Cms\Models\Collections\Template;
use Narsil\Cms\Models\Pages\Page;
use Narsil\Cms\Models\Sites\SitePage;
use Narsil\Cms\Services\Pages\PageService;

#endregion

class CreatePage extends Action implements Contract
{
    #region PUBLIC METHODS

    /**
     * {@inheritDoc}
     */
    public function run(SitePage $sitePage, Template $template, array $attributes): Page
    {
        return DB::transaction(function () use ($sitePage, $template, $attributes): Page
        {
            $locked = SitePage::query()
                ->lockForUpdate()
                ->findOrFail($sitePage->getKey());

            if ($locked->revisions()->exists())
            {
                throw ValidationException::withMessages([Page::SITE_PAGE_ID => 'This site page already has content.']);
            }

            Validator::make($attributes, [
                Page::SLUG => [FormRule::REQUIRED],
                Page::TITLE => [FormRule::REQUIRED],
                Page::CONTENT => [FormRule::SOMETIMES, FormRule::LIST],
            ])->validate();

            $draft = $locked
                ->revisions()
                ->create([
                    Page::REVISION => -1,
                    Page::SLUG => $attributes[Page::SLUG],
                    Page::TEMPLATE_ID => $template->getKey(),
                    Page::TITLE => $attributes[Page::TITLE],
                ]);
            $locked->update([SitePage::DRAFT_PAGE_UUID => $draft->getKey()]);
            $page = app(PageService::class)->save($locked, [...$attributes, Page::CONTENT => $attributes[Page::CONTENT] ?? []]);
            $sitePage->refresh();

            return $page;
        });
    }

    #endregion
}
