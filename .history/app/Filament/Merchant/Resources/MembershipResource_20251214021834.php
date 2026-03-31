<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\MembershipResource\Pages;
use App\Filament\Merchant\Resources\MembershipResource\RelationManagers\MembershipFeatureEntitlementsRelationManager;
use App\Models\Membership;
use App\Models\Package;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MembershipResource extends Resource
{
    protected static ?string $model = Membership::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Members';
    protected static ?string $navigationLabel = 'Members';
    protected static ?string $modelLabel = 'Member';
    protected static ?string $pluralModelLabel = 'Members';

    public static function getEloquentQuery(): Builder
    {
        $merchantId = (int) (MerchantContext::id() ?: 0);

        return parent::getEloquentQuery()
            ->with(['user', 'package'])
            ->when($merchantId > 0, fn ($q) => $q->where('merchant_id', $merchantId));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Member')
                ->schema([
                    Forms\Components\Placeholder::make('user_email')
                        ->label('Email')
                        ->content(fn (Membership $record) => $record->user?->email ?? '-'),

                    Forms\Components\Placeholder::make('user_name')
                        ->label('Nama')
                        ->content(fn (Membership $record) => $record->user?->name ?? '-'),
                ])->columns(2),

            Forms\Components\Section::make('Membership')
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options([
                            'active' => 'Active',
                            'inactive' => 'Inactive',
                        ])
                        ->required(),

                    Forms\Components\DateTimePicker::make('started_at')->seconds(false),
                    Forms\Components\DateTimePicker::make('expires_at')->seconds(false),

                    Forms\Components\Select::make('package_id')
                        ->label('Package')
                        ->options(fn () => Package::query()->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->helperText('Pilih paket untuk auto-assign fitur. Klik "Apply Package" untuk sync.'),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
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
                    ->toggleable(),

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
                        } else {
                            Notification::make()
                                ->title('No package selected')
                                ->body('Pilih package dulu di Edit.')
                                ->warning()
                                ->send();
                        }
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
            'index' => Pages\ListMemberships::route('/'),
            'edit'  => Pages\EditMembership::route('/{record}/edit'),
        ];
    }
}
