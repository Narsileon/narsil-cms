<?php

declare(strict_types=1);

namespace Narsil\Cms\Observers;

#region USE

use Illuminate\Validation\ValidationException;
use Narsil\Cms\Models\Pages\Page;

#endregion

final class PageObserver
{
    #region PUBLIC METHODS

    /**
     * @param Page $model
     *
     * @return void
     */
    public function updating(Page $model): void
    {
        if ($model->getOriginal(Page::REVISION) > 0 && $model->isDirty([...Page::SETTINGS, Page::REVISION, Page::SITE_PAGE_ID]))
        {
            throw ValidationException::withMessages(['content' => 'Saved page snapshots cannot be edited.']);
        }
    }

    #endregion
}
