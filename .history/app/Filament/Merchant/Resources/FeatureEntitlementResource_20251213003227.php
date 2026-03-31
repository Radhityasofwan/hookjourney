<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\FeatureEntitlementResource\Pages;
use App\Models\FeatureEntitlement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FeatureEntitlementResource extends Resource
{
    protected static ?string $model = FeatureEntitlement::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';
    protected static ?string $navigationLabel = 'Features';
    protected static ?string $navigationGroup = 'Settings';

    public static function form(Form $form): Form
    {
        $featureOptions = collect(config('features.keys', []))
            ->mapWithKeys(fn ($v, $k) => [$k => $v['label'] ?? $k])
            ->toArray();

        return $form->schema([
            Forms\Components\Section::make('Feature')
                ->schema([
                    Forms\Components\Select::make('feature_key')
                        ->label('Feature')
                        ->options($featureOptions)
                        ->required(),

                    Forms\Components\Select::make('status')
                        ->options(['active' => 'Active', 'inactive' => 'Inactive'])
                        ->required(),

                    Forms\Components\DateTimePicker::make('starts_at')
                        ->seconds(false)
                        ->helperText('Kosongkan jika langsung aktif.'),

                    Forms\Components\DateTimePicker::make('expires_at')
                        ->seconds(false)
                        ->helperText('Kosongkan jika tidak ada batas waktu.'),

                    Forms\Components\KeyValue::make('meta')
                        ->helperText('Opsional: limit/opsi lain (mis: {"daily_limit":10})')
                        ->keyLabel('Key')
                        ->valueLabel('Value'),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        $labels = config('features.keys', []);

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('feature_key')
                    ->label('Feature')
                    ->formatStateUsing(fn ($state) => $labels[$state]['label'] ?? $state)
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')->badge(),

                Tables\Columns\TextColumn::make('starts_at')->dateTime('d M Y H:i')->placeholder('-'),
                Tables\Columns\TextColumn::make('expires_at')->dateTime('d M Y H:i')->placeholder('∞'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('enable')
                    ->label('Enable')
                    ->color('success')
                    ->visible(fn (FeatureEntitlement $record) => $record->status !== 'active')
                    ->action(fn (FeatureEntitlement $record) => $record->update(['status' => 'active'])),

                Tables\Actions\Action::make('disable')
                    ->label('Disable')
                    ->color('danger')
                    ->visible(fn (FeatureEntitlement $record) => $record->status === 'active')
                    ->action(fn (FeatureEntitlement $record) => $record->update(['status' => 'inactive'])),

                Tables\Actions\Action::make('setExpiry')
                    ->label('Set Expiry')
                    ->color('primary')
                    ->form([
                        Forms\Components\DateTimePicker::make('expires_at')->seconds(false)->required(),
                    ])
                    ->action(function (FeatureEntitlement $record, array $data) {
                        $record->expires_at = $data['expires_at'];
                        $record->status = 'active';
                        $record->save();
                    }),

                Tables\Actions\Action::make('unsetExpiry')
                    ->label('Unset Expiry')
                    ->color('gray')
                    ->visible(fn (FeatureEntitlement $record) => (bool) $record->expires_at)
                    ->action(function (FeatureEntitlement $record) {
                        $record->expires_at = null;
                        $record->status = 'active';
                        $record->save();
                    }),
            ])
            ->defaultSort('feature_key');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFeatureEntitlements::route('/'),
            'create' => Pages\CreateFeatureEntitlement::route('/create'),
            'edit' => Pages\EditFeatureEntitlement::route('/{record}/edit'),
        ];
    }
}
