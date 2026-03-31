<?php

namespace App\Filament\Merchant\Resources\MembershipResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

class MembershipFeatureEntitlementsRelationManager extends RelationManager
{
    protected static string $relationship = 'featureEntitlements';
    protected static ?string $title = 'Member Feature Entitlements';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('feature_key')
                ->label('Feature Key')
                ->options(function () {
                    $keys = array_keys((array) config('features.keys', []));

                    // saat CREATE, sembunyikan key yang sudah dipakai membership ini
                    $owner = $this->getOwnerRecord();
                    $used = $owner?->featureEntitlements()?->pluck('feature_key')?->all() ?? [];

                    $available = array_values(array_diff($keys, $used));
                    return array_combine($available, $available);
                })
                ->searchable()
                ->required()
                ->disabledOn('edit')
                ->rules([
                    // unique per membership_id (sesuai unique index)
                    Rule::unique('membership_feature_entitlements', 'feature_key')
                        ->where(fn ($q) => $q->where('membership_id', $this->getOwnerRecord()->getKey()))
                        ->ignore($this->getRecord()?->getKey()),
                ]),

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

            // meta di DB: JSON; di UI: textarea JSON (sinkron dengan casts meta=array di model)
            Forms\Components\Textarea::make('meta')
                ->label('Meta (JSON)')
                ->rows(6)
                ->placeholder("{\n  \"limit\": 10,\n  \"notes\": \"optional\"\n}")
                ->helperText('Opsional. Isi JSON valid. Akan disimpan sebagai array.')
                ->rules(['nullable', 'json'])
                ->formatStateUsing(function ($state) {
                    if (is_array($state)) {
                        return json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                    }
                    return $state ?? '';
                })
                ->dehydrateStateUsing(function ($state) {
                    $state = is_string($state) ? trim($state) : $state;

                    if ($state === '' || $state === null) {
                        return null;
                    }

                    if (is_array($state)) {
                        return $state;
                    }

                    $decoded = json_decode($state, true);
                    return is_array($decoded) ? $decoded : null;
                })
                ->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('feature_key')
                    ->searchable()
                    ->badge(),

                Tables\Columns\TextColumn::make('status')
                    ->badge(),

                Tables\Columns\TextColumn::make('starts_at')
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->since()
                    ->sortable(),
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
