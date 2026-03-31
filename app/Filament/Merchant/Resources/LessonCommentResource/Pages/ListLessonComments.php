<?php

namespace App\Filament\Merchant\Resources\LessonCommentResource\Pages;

use App\Filament\Merchant\Resources\LessonCommentResource;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListLessonComments extends ListRecords
{
    protected static string $resource = LessonCommentResource::class;

    public function mount(): void
    {
        $m = Merchant::find(MerchantContext::id());

        // [GATING CHECK] Redirect & Notif jika fitur mati
        if (! $m || ! $m->featureEnabled('lesson_comments')) {
            Notification::make()
                ->title('Fitur Terkunci')
                ->body('Upgrade paket Anda untuk membuka fitur Diskusi & Q&A.')
                ->warning()
                ->duration(5000)
                ->send();

            // Redirect ke Dashboard
            $this->redirect(route('filament.merchant.pages.dashboard'));
            return;
        }

        parent::mount();
    }
}