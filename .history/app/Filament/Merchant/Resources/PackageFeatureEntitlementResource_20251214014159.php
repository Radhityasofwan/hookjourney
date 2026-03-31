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

class PackageFeatureEntitlementResource extends Resource
{
    protected static ?string $model = PackageFeatureEntitlement::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';
    protected static ?string $navigationLabel = 'Paket → Feature';
    protected static ?string $navigationGroup = 'Monetization';
    protected static ?int $navigationSort = 30;

    public static function shouldRegisterNavigation(): bool
    {
        // Merchant panel only; require merchant context (defensive)
        return (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Package Feature Entitlement')
                ->schema([
                    Forms\Components\Select::make('package_id')
                        ->label('Paket')
                        ->required()
                        ->searchable()
                        ->preload()
                        ->options(fn () => Package::query()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()
                        ),

                    Forms\Components\Select::make('feature_key')
                        ->label('Feature Key')
                        ->required()
                        ->options(fn () => collect(config('features.keys', []))
                            ->keys()
                            ->mapWithKeys(fn ($k) => [$k => $k])
                            ->all()
                        )
                        ->searchable(),

                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->required()
                        ->options([
                            'active' => 'active',
                            'inactive' => 'inactive',
                        ])
                        ->default('active'),

                    Forms\Components\DateTimePicker::make('starts_at')
                        ->label('Mulai (opsional)')
                        ->seconds(false),

                    Forms\Components\DateTimePicker::make('expires_at')
                        ->label('Kadaluarsa (opsional)')
                        ->seconds(false),

                    Forms\Components\KeyValue::make('meta')
                        ->label('Meta (opsional)')
                        ->keyLabel('Key')
                        ->valueLabel('Value')
                        ->addActionLabel('Tambah meta')
                        ->reorderable(),
                ])
                ->columns(2),

            Forms\Components\Section::make('Catatan')
                ->schema([
                    Forms\Components\Placeholder::make('hint')
                        ->content('Baris ini menjadi “template fitur” untuk member yang memakai paket ini. Saat member di-approve/activated, entitlements akan disalin ke membership_feature_entitlements.')
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('package_id', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Paket')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('feature_key')
                    ->label('Feature')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'active',
                        'gray' => 'inactive',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('starts_at')
                    ->label('Mulai')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Kadaluarsa')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('package_id')
                    ->label('Paket')
                    ->options(fn () => Package::query()->orderBy('name')->pluck('name', 'id')->all()),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(['active' => 'active', 'inactive' => 'inactive']),
                Tables\Filters\SelectFilter::make('feature_key')
                    ->label('Feature')
                    ->options(fn () => collect(config('features.keys', []))->keys()->mapWithKeys(fn ($k) => [$k => $k])->all()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * IMPORTANT:
     * Karena merchant punya 1 kelas / 1 tenant, paket sebaiknya tenant-scoped.
     * Kalau tabel packages punya merchant_id, filter di sini.
     * Kalau packages bersifat global (super-admin), kamu bisa hapus scoping ini.
     */
    public static function getEloquentQuery(): Builder
    {
        $q = parent::getEloquentQuery();

        // Jika packages punya merchant_id, aktifkan join+filter agar merchant tidak lihat paket merchant lain.
        // Jika tidak ada merchant_id di packages, query tetap aman (no-op) karena try/catch.
        try {
            $merchantId = (int) (MerchantContext::id() ?? 0);
            if ($merchantId > 0) {
                $q->whereHas('package', function (Builder $p) use ($merchantId) {
                    // only if column exists
                    if (\Illuminate\Support\Facades\Schema::hasColumn('packages', 'merchant_id')) {
                        $p->where('merchant_id', $merchantId);
                    }
                });
            }
        } catch (\Throwable $e) {
            // ignore scoping if schema doesn't support it
        }

        return $q;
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
