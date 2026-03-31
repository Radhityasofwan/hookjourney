<?php

namespace App\Filament\Resources\MerchantResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MerchantFeatureEntitlementsRelationManager extends RelationManager
{
    protected static string $relationship = 'featureEntitlements';
    protected static ?string $title = 'Hard Cap Entitlements';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('feature_key')
                    ->label('Feature Key')
                    ->options(function () {
                        // Ambil daftar fitur dari config
                        return collect(config('features.keys', []))
                            ->mapWithKeys(fn ($item, $key) => [$key => $item['label'] . ' (' . $key . ')']);
                    })
                    ->searchable()
                    ->required()
                    ->unique(modifyRuleUsing: function ($rule) {
                        return $rule->where('merchant_id', $this->getOwnerRecord()->id);
                    }, ignoreRecord: true),

                Forms\Components\Select::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ])
                    ->default('active')
                    ->required(),

                Forms\Components\DateTimePicker::make('expires_at')
                    ->label('Expires At (Optional)'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('feature_key')
            ->columns([
                Tables\Columns\TextColumn::make('feature_key')
                    ->label('Feature')
                    ->formatStateUsing(fn (string $state) => config("features.keys.{$state}.label", $state))
                    ->description(fn (string $state) => $state),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'gray',
                    }),
                Tables\Columns\TextColumn::make('expires_at')->dateTime(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Add Hard Cap'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}