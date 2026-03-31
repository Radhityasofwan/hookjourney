<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\PackageFeatureEntitlementResource\Pages;
use App\Models\Package;
use App\Models\PackageFeatureEntitlement;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class PackageFeatureEntitlementResource extends Resource
{
    protected static ?string $model = PackageFeatureEntitlement::class;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $navigationGroup = 'Members';
    protected static ?string $navigationLabel = 'Package Features';
    protected static ?int $navigationSort = 30;

    public static function canViewAny(): bool
    {
        return auth()->check() && (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function getEloquentQuery(): Builder
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        $q = parent::getEloquentQuery()->with(['package']);

        // 1) Kalau tabel package_feature_entitlements punya merchant_id (paling ideal)
        if (Schema::hasColumn('package_feature_entitlements', 'merchant_id')) {
            return $q->where('merchant_id', $merchantId);
        }

        // 2) Kalau tidak ada merchant_id, scope via relasi package (jika packages punya merchant_id)
        if (Schema::hasColumn('packages', 'merchant_id')) {
            return $q->whereHas('package', fn (Builder $p) => $p->where('merchant_id', $merchantId));
        }

        // 3) Fallback: tidak bisa scope otomatis (tetap jalan, tapi pastikan schema kamu aman)
        return $q;
    }

    public static function form(Form $form): Form
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        $featureOptions = collect(array_keys(config('features.keys', [])))
            ->mapWithKeys(fn ($k) => [$k => $k])
            ->all();

        return $form->schema([
            // Kalau schema punya merchant_id, simpan otomatis
            Forms\Components\Hidden::make('merchant_id')
                ->visible(fn () => Schema::hasColumn('package_feature_entitlements', 'merchant_id'))
                ->default($merchantId)
                ->dehydrated(fn () => Schema::hasColumn('package_feature_entitlements', 'merchant_id')),

            Forms\Components\Section::make('Target Package')
                ->schema([
                    Forms\Components\Select::make('package_id')
                        ->label('Package')
                        ->required()
                        ->searchable()
                        ->preload()
                        ->options(function () use ($merchantId) {
                            $q = Package::query()->orderBy('name');

                            if (Schema::hasColumn('packages', 'merchant_id')) {
                                $q->where('merchant_id', $merchantId);
                            }

                            return $q->pluck('name', 'id')->all();
                        }),
                ]),

            Forms\Components\Section::make('Feature Entitlement')
                ->schema([
                    Forms\Components\Select::make('feature_key')
                        ->label('Feature Key')
                        ->required()
                        ->searchable()
                        ->options($featureOptions)
                        ->helperText('Mengacu ke config(features.keys).'),

                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->required()
                        ->options([
                            'active' => 'active',
                            'inactive' => 'inactive',
                        ])
                        ->default('active'),

                    Forms\Components\DateTimePicker::make('starts_at')
                        ->label('Starts At (optional)')
                        ->seconds(false)
                        ->native(false),

                    Forms\Components\DateTimePicker::make('expires_at')
                        ->label('Expires At (optional)')
                        ->seconds(false)
                        ->native(false),

                    Forms\Components\Textarea::make('meta')
                        ->label('Meta (JSON optional)')
                        ->rows(5)
                        ->helperText('Kosongkan jika tidak perlu. Jika diisi, gunakan JSON valid.')
                        ->dehydrateStateUsing(function ($state) {
                            // biar aman: kalau array -> json, kalau string -> simpan apa adanya
                            if (is_array($state)) return json_encode($state);
                            return $state;
                        }),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('feature_key')
                    ->label('Feature')
                    ->badge()
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => $state === 'active' ? 'success' : 'gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('starts_at')
                    ->label('Starts')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Expires')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->requiresConfirmation(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPackageFeatureEntitlements::route('/'),
            'create' => Pages\CreatePackageFeatureEntitlement::route('/create'),
            'edit' => Pages\EditPackageFeatureEntitlement::route('/{record}/edit'),
        ];
    }
}
