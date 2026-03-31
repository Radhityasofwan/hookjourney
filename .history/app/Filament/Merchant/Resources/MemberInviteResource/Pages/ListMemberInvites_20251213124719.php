<?php

namespace App\Filament\Merchant\Resources\MemberInviteResource\Pages;

use App\Filament\Merchant\Resources\MemberInviteResource;
use App\Support\MerchantContext;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListMemberInvites extends ListRecords
{
    protected static string $resource = MemberInviteResource::class;

    protected function getHeaderActions(): array
    {
        $hasMerchant = (bool) MerchantContext::id();

        return [
            // Tombol utama: Create (hanya kalau merchant context sudah ada)
            Actions\CreateAction::make()
                ->label('New member invite')
                ->visible($hasMerchant),

            // Fallback: kalau context belum ada, tampilkan tombol helper (biar tidak error)
            Actions\Action::make('setMerchantFirst')
                ->label('Set merchant dulu')
                ->color('warning')
                ->icon('heroicon-o-exclamation-triangle')
                ->visible(! $hasMerchant)
                ->action(function () {
                    Notification::make()
                        ->title('Merchant context not found')
                        ->body('Silakan pilih / set merchant terlebih dahulu sebelum membuat invite.')
                        ->warning()
                        ->send();
                }),
        ];
    }
}
