<?php

namespace App\Filament\Merchant\Resources\MembershipResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class FeatureEntitlementsRelationManager extends RelationManager
{
    protected static string $relationship = 'featureEntitlements';
    protected static ?string $title = 'Member Feature Entitlements';

    public function form(Form $form): Form
    {
        $keys = array_keys(config('features.keys', []));

        return $form->schema([
            Forms\Components\Select::make('feature_key')
                ->label('Feature Key')
                ->options(array_combine($keys, $keys))
                ->searchable()
                ->required()
                ->disabledOn('edit'),

            Forms\Components\Select::make('status')
                ->label('Status')
                ->options([
                    'active' => 'active',
                    'inactive' => 'inactive',
                ])
                ->required()
                ->default('active'),

            Forms\Components\DateTimePicker::make('starts_at')
                ->seconds(false)
                ->native(false),

            Forms\Components\DateTimePicker::make('expires_at')
                ->seconds(false)
                ->native(false),

            Forms\Components\Textarea::make('meta')
                ->helperText('Optional JSON/meta')
                ->rows(3),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('feature_key')->searchable()->badge(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('starts_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('expires_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('updated_at')->since()->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ]);
    }
}
