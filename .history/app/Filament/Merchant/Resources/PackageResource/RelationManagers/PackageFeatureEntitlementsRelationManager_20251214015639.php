<?php

namespace App\Filament\Merchant\Resources\PackageResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PackageFeatureEntitlementsRelationManager extends RelationManager
{
    protected static string $relationship = 'featureEntitlements';
    protected static ?string $title = 'Feature Entitlements';
    protected static ?string $recordTitleAttribute = 'feature_key';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('feature_key')
                ->label('Feature Key')
                ->required()
                ->maxLength(64)
                ->helperText('Harus sesuai config(features.keys). contoh: chatbot, quiz, pwa_branding, dst.'),

            Forms\Components\Select::make('status')
                ->options([
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ])
                ->default('inactive')
                ->required(),

            Forms\Components\DateTimePicker::make('starts_at')
                ->seconds(false)
                ->native(false)
                ->nullable(),

            Forms\Components\DateTimePicker::make('expires_at')
                ->seconds(false)
                ->native(false)
                ->nullable(),

            Forms\Components\KeyValue::make('meta')
                ->nullable()
                ->helperText('Opsional. Simpan konfigurasi tambahan per feature.'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('feature_key')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('starts_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('expires_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('feature_key', 'asc')
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ]);
    }
}
