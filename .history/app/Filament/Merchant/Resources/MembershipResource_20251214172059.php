<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\MembershipResource\Pages;
use App\Filament\Merchant\Resources\MembershipResource\RelationManagers\MembershipFeatureEntitlementsRelationManager;
use App\Models\Membership;
use App\Models\Package;
use App\Models\User;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class MembershipResource extends Resource
{
    protected static ?string $model = Membership::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Members';
    protected static ?string $navigationLabel = 'Members';
    protected static ?string $modelLabel = 'Member';
    protected static ?string $pluralModelLabel = 'Members';

    public static function canViewAny(): bool
    {
        return auth()->check() && (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function canCreate(): bool
    {
        return auth()->check() && (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->check()
            && (int) ($record->merchant_id ?? 0) === (int) (MerchantContext::id() ?? 0);
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->check()
            && (int) ($record->merchant_id ?? 0) === (int) (MerchantContext::id() ?? 0);
    }

    public static function getEloquentQuery(): Builder
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        return parent::getEloquentQuery()
            ->with(['user', 'package', 'merchant'])
            ->when($merchantId > 0, fn ($q) => $q->where('merchant_id', $merchantId));
    }

    public static function form(Form $form): Form
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        return $form->schema([
            Schema::hasColumn('memberships', 'merchant_id')
                ? Forms\Components\Hidden::make('merchant_id')
                    ->default($merchantId)
                    ->dehydrated(true)
                    ->required()
                : Forms\Components\Hidden::make('_noop_merchant_id')->dehydrated(false),

            Forms\Components\Section::make('Member')
                ->schema([
                    Schema::hasColumn('memberships', 'user_id')
                        ? Forms\Components\Select::make('user_id')
                            ->label('User')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->helperText('Pilih user student. (Jika user belum ada, buat via menu Invites).')
                            ->getSearchResultsUsing(function (string $search): array {
                                return User::query()
                                    ->where(function ($q) use ($search) {
                                        $q->where('email', 'like', "%{$search}%")
                                            ->orWhere('name', 'like', "%{$search}%");
                                    })
                                    ->orderBy('email')
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(fn (User $u) => [$u->id => "{$u->email} — {$u->name}"])
                                    ->all();
                            })
                            ->getOptionLabelUsing(function ($value): ?string {
                                if (! $value) return null;
                                $u = User::query()->find($value);
                                return $u ? "{$u->email} — {$u->name}" : null;
                            })
                            ->disabledOn('edit')
                            ->dehydrated(fn (string $operation) => $operation === 'create')
                        : Forms\Components\Hidden::make('_noop_user_id')->dehydrated(false),

                    Forms\Components\Placeholder::make('user_email')
                        ->label('Email')
                        ->content(function (?Membership $record, callable $get): string {
                            if ($record?->user) {
                                return (string) ($record->user->email ?? '-');
                            }
                            $uid = $get('user_id');
                            if (! $uid) return '-';
                            return (string) (User::query()->whereKey($uid)->value('email') ?? '-');
                        }),

                    Forms\Components\Placeholder::make('user_name')
                        ->label('Nama')
                        ->content(function (?Membership $record, callable $get): string {
                            if ($record?->user) {
                                return (string) ($record->user->name ?? '-');
                            }
                            $uid = $get('user_id');
                            if (! $uid) return '-';
                            return (string) (User::query()->whereKey($uid)->value('name') ?? '-');
                        }),
                ])
                ->columns(2),

            Forms\Components\Section::make('Membership')
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options([
                            'active' => 'Active',
                            'inactive' => 'Inactive',
                        ])
                        ->default('active')
                        ->required(),

                    Forms\Components\DateTimePicker::make('started_at')
                        ->seconds(false)
                        ->native(false)
                        ->default(now()),

                    Forms\Components\DateTimePicker::make('expires_at')
                        ->seconds(false)
                        ->native(false)
                        ->nullable(),

                    Forms\Components\Select::make('package_id')
                        ->label('Package')
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->options(function () use ($merchantId) {
                            $q = Package::query()->orderBy('name');

                            if ($merchantId > 0 && Schema::hasColumn('packages', 'merchant_id')) {
                                $q->where('merchant_id', $merchantId);
                            }

                            if (Schema::hasColumn('packages', 'status')) {
                                $q->where('status', 'active');
                            }

                            return $q->pluck('name', 'id')->all();
                        })
                        ->helperText('Paket menentukan feature entitlement student. Sinkronkan via tombol "Apply Package".'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->toggleable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('started_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('expires_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('applyPackage')
                    ->label('Apply Package')
                    ->icon('heroicon-o-bolt')
                    ->requiresConfirmation()
                    ->action(function (Membership $record) {
                        $record->loadMissing(['package', 'merchant']);

                        if ($record->package) {
                            $record->seedFeatureEntitlementsFromPackage($record->package, true);

                            Notification::make()
                                ->title('Features synced from package')
                                ->success()
                                ->send();
                            return;
                        }

                        Notification::make()
                            ->title('No package selected')
                            ->body('Pilih package dulu di Edit.')
                            ->warning()
                            ->send();
                    }),

                Tables\Actions\Action::make('seedMerchantBaseline')
                    ->label('Seed Merchant Baseline')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->action(function (Membership $record) {
                        $record->loadMissing('merchant');
                        $record->seedFeatureEntitlementsFromMerchant(true);

                        Notification::make()
                            ->title('Member features seeded from merchant baseline')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulkApplyPackage')
                    ->label('Apply Package (Bulk)')
                    ->icon('heroicon-o-bolt')
                    ->requiresConfirmation()
                    ->action(function ($records) {
                        foreach ($records as $record) {
                            $record->loadMissing(['package', 'merchant']);
                            if ($record->package) {
                                $record->seedFeatureEntitlementsFromPackage($record->package, true);
                            }
                        }

                        Notification::make()
                            ->title('Bulk sync done')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MembershipFeatureEntitlementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListMemberships::route('/'),
            'create' => Pages\CreateMembership::route('/create'),
            'edit'   => Pages\EditMembership::route('/{record}/edit'),
        ];
    }
}
