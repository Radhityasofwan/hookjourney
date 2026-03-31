<?php

namespace App\Filament\Merchant\Resources\MembershipResource\Pages;

use App\Filament\Merchant\Resources\MembershipResource;
use App\Support\MerchantContext;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ListMemberships extends ListRecords
{
    protected static string $resource = MembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),

            Action::make('syncMemberFeaturesFromPackage')
                ->label('Sync Feature dari Paket')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Sync feature per member dari paket')
                ->modalDescription('Akan menyalin entitlement dari package (package_feature_entitlements) ke member (membership_feature_entitlements).')
                ->form([
                    \Filament\Forms\Components\Toggle::make('only_active')
                        ->label('Hanya membership aktif')
                        ->default(true),

                    \Filament\Forms\Components\Toggle::make('only_missing')
                        ->label('Hanya yang belum ada (tidak menimpa setting manual)')
                        ->default(true),

                    \Filament\Forms\Components\Toggle::make('dry_run')
                        ->label('Dry run (hitung saja, tidak menulis)')
                        ->default(false),
                ])
                ->action(function (array $data): void {
                    $merchantId = (int) (MerchantContext::id() ?: 0);

                    if ($merchantId <= 0) {
                        Notification::make()
                            ->title('Merchant context belum terset')
                            ->danger()
                            ->send();
                        return;
                    }

                    // Guard biar stabil walau table belum dibuat/namanya beda
                    if (!Schema::hasTable('memberships')
                        || !Schema::hasTable('package_feature_entitlements')
                        || !Schema::hasTable('membership_feature_entitlements')
                    ) {
                        Notification::make()
                            ->title('Tabel belum lengkap')
                            ->body('Pastikan tabel memberships, package_feature_entitlements, dan membership_feature_entitlements sudah ada.')
                            ->danger()
                            ->send();
                        return;
                    }

                    $onlyActive  = (bool) ($data['only_active'] ?? true);
                    $onlyMissing = (bool) ($data['only_missing'] ?? true);
                    $dryRun      = (bool) ($data['dry_run'] ?? false);

                    $membershipsQuery = DB::table('memberships')
                        ->where('merchant_id', $merchantId)
                        ->select(['id', 'package_id', 'status']);

                    if ($onlyActive) {
                        $membershipsQuery->where('status', 'active');
                    }

                    $memberships = $membershipsQuery->get();

                    if ($memberships->isEmpty()) {
                        Notification::make()
                            ->title('Tidak ada membership untuk disync')
                            ->warning()
                            ->send();
                        return;
                    }

                    $packageIds = $memberships
                        ->pluck('package_id')
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    if (empty($packageIds)) {
                        Notification::make()
                            ->title('Membership belum punya paket')
                            ->body('Isi package_id di membership dulu, atau set paket via invite.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $pkgEnts = DB::table('package_feature_entitlements')
                        ->whereIn('package_id', $packageIds)
                        ->select([
                            'package_id',
                            'feature_key',
                            'status',
                            'starts_at',
                            'expires_at',
                            'meta',
                        ])
                        ->get()
                        ->groupBy('package_id');

                    $applied = 0;
                    $skipped = 0;

                    DB::beginTransaction();
                    try {
                        foreach ($memberships as $ms) {
                            $ents = $pkgEnts->get($ms->package_id) ?? collect();
                            if ($ents->isEmpty()) {
                                continue;
                            }

                            foreach ($ents as $ent) {
                                $key = (string) $ent->feature_key;

                                $where = [
                                    'merchant_id'  => $merchantId,
                                    'membership_id'=> (int) $ms->id,
                                    'feature_key'  => $key,
                                ];

                                if ($onlyMissing) {
                                    $exists = DB::table('membership_feature_entitlements')->where($where)->exists();
                                    if ($exists) {
                                        $skipped++;
                                        continue;
                                    }
                                }

                                if ($dryRun) {
                                    $applied++;
                                    continue;
                                }

                                DB::table('membership_feature_entitlements')->updateOrInsert(
                                    $where,
                                    [
                                        'status'     => $ent->status ?? 'inactive',
                                        'starts_at'  => $ent->starts_at,
                                        'expires_at' => $ent->expires_at,
                                        'meta'       => $ent->meta,
                                        'updated_at' => now(),
                                        'created_at' => now(),
                                    ]
                                );

                                $applied++;
                            }
                        }

                        if ($dryRun) {
                            DB::rollBack();
                        } else {
                            DB::commit();
                        }
                    } catch (\Throwable $e) {
                        DB::rollBack();

                        Notification::make()
                            ->title('Sync gagal')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();

                        return;
                    }

                    $mode = $dryRun ? 'DRY RUN' : 'OK';
                    Notification::make()
                        ->title("Sync selesai ({$mode})")
                        ->body("Applied: {$applied}, Skipped: {$skipped}")
                        ->success()
                        ->send();
                }),
        ];
    }
}
