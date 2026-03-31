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
        $featureOptions = collect((array) config('features.keys', []))
            ->keys()
            ->mapWithKeys(fn ($k) => [$k => $k])
            ->all();

        return $form->schema([
            Forms\Components\Select::make('feature_key')
                ->label('Feature Key')
                ->options($featureOptions)
                ->searchable()
                ->required()
                ->disabled(fn ($record) => !empty($record?->id)),

            Forms\Components\Select::make('status')
                ->options([
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ])
                ->required(),

            Forms\Components\DateTimePicker::make('starts_at')->seconds(false),
            Forms\Components\DateTimePicker::make('expires_at')->seconds(false),

            Forms\Components\KeyValue::make('meta')
                ->label('Meta (optional)')
                ->keyLabel('Key')
                ->valueLabel('Value')
                ->addActionLabel('Add meta'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('feature_key')
                    ->label('Feature')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('starts_at')->dateTime('Y-m-d H:i')->toggleable(),
                Tables\Columns\TextColumn::make('expires_at')->dateTime('Y-m-d H:i')->toggleable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
