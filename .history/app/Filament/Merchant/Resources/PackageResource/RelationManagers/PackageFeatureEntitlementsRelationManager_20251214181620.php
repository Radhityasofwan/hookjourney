<?php

namespace App\Filament\Merchant\Resources\PackageResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

class PackageFeatureEntitlementsRelationManager extends RelationManager
{
    protected static string $relationship = 'featureEntitlements';
    protected static ?string $title = 'Package Features';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('feature_key')
                    ->label('Feature')
                    ->options(function () {
                        // Ambil daftar fitur dari config
                        return collect(config('features.keys', []))
                            ->mapWithKeys(fn ($item, $key) => [$key => $item['label'] . ' (' . $key . ')']);
                    })
                    ->searchable()
                    ->required()
                    // Pastikan satu paket tidak punya fitur duplikat
                    ->unique(modifyRuleUsing: function ($rule) {
                        return $rule->where('package_id', $this->getOwnerRecord()->id);
                    }, ignoreRecord: true),

                Forms\Components\Select::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ])
                    ->default('active')
                    ->required(),

                Forms\Components\Textarea::make('meta')
                    ->label('Limits / Configuration (JSON)')
                    ->rows(3)
                    ->placeholder('{"limit": 5}')
                    ->helperText('Isi format JSON jika ada batasan kuota (opsional).')
                    ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('meta'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Add Feature'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}