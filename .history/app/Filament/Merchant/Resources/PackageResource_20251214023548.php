<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\PackageResource\Pages;
use App\Filament\Merchant\Resources\PackageResource\RelationManagers;
use App\Models\Package;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PackageResource extends Resource
{
    protected static ?string $model = Package::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Monetization';
    protected static ?string $navigationLabel = 'Packages';
    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        // Konsisten dengan resource lain: hanya kalau merchant context ada
        return auth()->check() && (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function canCreate(): bool
    {
        return auth()->check() && (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function canEdit(Model $record): bool
    {
        if (! auth()->check()) return false;

        $merchantId = (int) (MerchantContext::id() ?? 0);
        if ($merchantId <= 0) return false;

        // Kalau packages punya merchant_id, enforce ownership
        if (Schema::hasColumn('packages', 'merchant_id')) {
            return (int) ($record->merchant_id ?? 0) === $merchantId;
        }

        return true;
    }

    public static function canDelete(Model $record): bool
    {
        if (! auth()->check()) return false;

        $merchantId = (int) (MerchantContext::id() ?? 0);
        if ($merchantId <= 0) return false;

        if (Schema::hasColumn('packages', 'merchant_id')) {
            return (int) ($record->merchant_id ?? 0) === $merchantId;
        }

        return true;
    }

    public static function getEloquentQuery(): Builder
    {
        $q = parent::getEloquentQuery();
        $merchantId = (int) (MerchantContext::id() ?? 0);

        // Auto-scope ke merchant kalau kolomnya ada
        if ($merchantId > 0 && Schema::hasColumn('packages', 'merchant_id')) {
            $q->where('merchant_id', $merchantId);
        }

        return $q;
    }

    public static function form(Form $form): Form
    {
        $schema = [];

        $merchantId = (int) (MerchantContext::id() ?? 0);

        // ====== PACKAGE IDENTITY ======
        $schema[] = Forms\Components\Section::make('Package')
            ->schema(array_values(array_filter([
                Schema::hasColumn('packages', 'merchant_id')
                    ? Forms\Components\Hidden::make('merchant_id')
                        ->default(fn () => $merchantId)
                        ->dehydrated(true)
                        ->required()
                    : null,

                Schema::hasColumn('packages', 'name')
                    ? Forms\Components\TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(120)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, Forms\Set $set) {
                            if (! Schema::hasColumn('packages', 'slug')) return;
                            if (! $state) return;
                            $set('slug', Str::slug((string) $state));
                        })
                    : null,

                Schema::hasColumn('packages', 'title')
                    ? Forms\Components\TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(120)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, Forms\Set $set) {
                            if (! Schema::hasColumn('packages', 'slug')) return;
                            if (! $state) return;
                            $set('slug', Str::slug((string) $state));
                        })
                    : null,

                Schema::hasColumn('packages', 'code')
                    ? Forms\Components\TextInput::make('code')
                        ->label('Code')
                        ->helperText('Identifier package (opsional).')
                        ->maxLength(64)
                    : null,

                Schema::hasColumn('packages', 'slug')
                    ? Forms\Components\TextInput::make('slug')
                        ->label('Slug')
                        ->maxLength(80)
                        ->helperText('Opsional. Jika kamu pakai slug untuk package.')
                    : null,

                Schema::hasColumn('packages', 'description')
                    ? Forms\Components\Textarea::make('description')
                        ->label('Description')
                        ->rows(3)
                        ->maxLength(500)
                    : null,

                Schema::hasColumn('packages', 'note')
                    ? Forms\Components\Textarea::make('note')
                        ->label('Note')
                        ->rows(3)
                        ->maxLength(500)
                    : null,
            ])))
            ->columns(2);

        // ====== PRICING & DURATION ======
        $schema[] = Forms\Components\Section::make('Pricing & Duration')
            ->schema(array_values(array_filter([
                Schema::hasColumn('packages', 'price')
                    ? Forms\Components\TextInput::make('price')
                        ->label('Price')
                        ->numeric()
                        ->minValue(0)
                        ->helperText('Angka bebas sesuai sistem monetisasi merchant.')
                    : null,

                Schema::hasColumn('packages', 'price_cents')
                    ? Forms\Components\TextInput::make('price_cents')
                        ->label('Price (cents)')
                        ->numeric()
                        ->minValue(0)
                    : null,

                Schema::hasColumn('packages', 'currency')
                    ? Forms\Components\TextInput::make('currency')
                        ->label('Currency')
                        ->default('IDR')
                        ->maxLength(8)
                    : null,

                Schema::hasColumn('packages', 'duration_days')
                    ? Forms\Components\TextInput::make('duration_days')
                        ->label('Duration (days)')
                        ->numeric()
                        ->minValue(1)
                        ->helperText('Masa aktif membership dari package.')
                    : null,

                Schema::hasColumn('packages', 'starts_at')
                    ? Forms\Components\DateTimePicker::make('starts_at')
                        ->label('Starts At')
                        ->seconds(false)
                        ->native(false)
                    : null,

                Schema::hasColumn('packages', 'expires_at')
                    ? Forms\Components\DateTimePicker::make('expires_at')
                        ->label('Expires At')
                        ->seconds(false)
                        ->native(false)
                    : null,
            ])))
            ->columns(2)
            ->collapsed(fn () => !(
                Schema::hasColumn('packages', 'price') ||
                Schema::hasColumn('packages', 'price_cents') ||
                Schema::hasColumn('packages', 'duration_days') ||
                Schema::hasColumn('packages', 'currency') ||
                Schema::hasColumn('packages', 'starts_at') ||
                Schema::hasColumn('packages', 'expires_at')
            ));

        // ====== STATUS / SORT ======
        $schema[] = Forms\Components\Section::make('Settings')
            ->schema(array_values(array_filter([
                Schema::hasColumn('packages', 'status')
                    ? Forms\Components\Select::make('status')
                        ->label('Status')
                        ->options([
                            'active' => 'Active',
                            'inactive' => 'Inactive',
                        ])
                        ->default('active')
                        ->required()
                    : null,

                Schema::hasColumn('packages', 'is_default')
                    ? Forms\Components\Toggle::make('is_default')
                        ->label('Default package?')
                        ->helperText('Jika true, bisa jadi default saat invite (opsional).')
                    : null,

                Schema::hasColumn('packages', 'sort_order')
                    ? Forms\Components\TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->default(1)
                    : null,
            ])))
            ->columns(2);

        return $form->schema($schema);
    }

    public static function table(Table $table): Table
    {
        $cols = [];

        if (Schema::hasColumn('packages', 'name')) {
            $cols[] = Tables\Columns\TextColumn::make('name')->searchable()->sortable();
        }

        if (Schema::hasColumn('packages', 'title')) {
            $cols[] = Tables\Columns\TextColumn::make('title')->searchable()->sortable();
        }

        if (Schema::hasColumn('packages', 'code')) {
            $cols[] = Tables\Columns\TextColumn::make('code')->toggleable(isToggledHiddenByDefault: true)->searchable();
        }

        if (Schema::hasColumn('packages', 'status')) {
            $cols[] = Tables\Columns\TextColumn::make('status')->badge()->sortable();
        }

        if (Schema::hasColumn('packages', 'duration_days')) {
            $cols[] = Tables\Columns\TextColumn::make('duration_days')->label('Days')->sortable();
        }

        if (Schema::hasColumn('packages', 'price')) {
            $cols[] = Tables\Columns\TextColumn::make('price')->sortable();
        }

        if (Schema::hasColumn('packages', 'price_cents')) {
            $cols[] = Tables\Columns\TextColumn::make('price_cents')->label('Cents')->sortable();
        }

        // fallback kalau masih minim kolom
        if (empty($cols)) {
            $cols[] = Tables\Columns\TextColumn::make('id')->sortable();
        }

        $cols[] = Tables\Columns\TextColumn::make('updated_at')
            ->dateTime()
            ->sortable()
            ->toggleable(isToggledHiddenByDefault: true);

        return $table
            ->columns($cols)
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            // Pastikan class ini unik namanya & file-nya benar
            RelationManagers\PackageFeatureEntitlementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPackages::route('/'),
            'create' => Pages\CreatePackage::route('/create'),
            'edit' => Pages\EditPackage::route('/{record}/edit'),
        ];
    }
}
