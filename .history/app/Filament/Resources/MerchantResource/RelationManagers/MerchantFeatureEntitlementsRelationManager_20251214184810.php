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
    protected static ?string $title = 'Hard Cap Entitlements (Platform Permissions)';
    protected static ?string $icon = 'heroicon-o-lock-closed';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('feature_key')
                    ->label('Feature Key')
                    ->options(function () {
                        // Mengambil daftar fitur global dari config/features.php
                        return collect(config('features.keys', []))
                            ->mapWithKeys(fn ($item, $key) => [$key => ($item['label'] ?? $key) . " ({$key})"]);
                    })
                    ->searchable()
                    ->required()
                    // Validasi: 1 Merchant hanya boleh punya 1 rule per fitur
                    ->unique(modifyRuleUsing: function ($rule) {
                        return $rule->where('merchant_id', $this->getOwnerRecord()->id);
                    }, ignoreRecord: true),

                Forms\Components\Select::make('status')
                    ->options([
                        'active' => 'Active (Allowed)',
                        'inactive' => 'Inactive (Blocked)',
                    ])
                    ->default('active')
                    ->required()
                    ->helperText('Jika Inactive, Merchant tidak bisa menjual fitur ini ke student manapun.'),

                Forms\Components\DateTimePicker::make('expires_at')
                    ->label('Expires At')
                    ->helperText('Opsional. Jika lewat tanggal ini, fitur otomatis mati untuk merchant ini.'),

                Forms\Components\Textarea::make('meta')
                    ->label('Platform Limits (JSON)')
                    ->rows(3)
                    ->placeholder('{"max_students": 100}')
                    ->helperText('Batasan teknis dari sisi platform (opsional).'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('feature_key')
            ->columns([
                Tables\Columns\TextColumn::make('feature_key')
                    ->label('Feature')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => config("features.keys.{$state}.label", $state)),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                    }),

                Tables\Columns\TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Lifetime'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Grant Feature'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}