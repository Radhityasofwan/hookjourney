<?php

namespace App\Filament\Merchant\Resources\PackageResource\RelationManagers;

use App\Models\MerchantFeatureEntitlement;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

class PackageFeatureEntitlementsRelationManager extends RelationManager
{
    protected static string $relationship = 'featureEntitlements';
    protected static ?string $title = 'Package Features (Student Rights)';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('feature_key')
                    ->label('Feature')
                    ->options(function () {
                        // 1. Ambil Dictionary Lengkap
                        $allFeatures = collect(config('features.keys', []));
                        
                        // 2. Ambil Merchant ID saat ini
                        $merchantId = MerchantContext::id();

                        // 3. Ambil Entitlement yang dimiliki Merchant ini (Hard Cap)
                        $ownedByMerchant = MerchantFeatureEntitlement::where('merchant_id', $merchantId)
                            ->where('status', 'active')
                            ->where(function($q) {
                                $q->whereNull('expires_at')
                                  ->orWhere('expires_at', '>', now());
                            })
                            ->pluck('feature_key')
                            ->toArray();

                        // 4. FILTER GANDA:
                        // Syarat A: Target fitur harus 'student' (Jangan tampilkan fitur admin/merchant)
                        // Syarat B: Merchant harus memiliki izin fitur tersebut dari Super Admin
                        return $allFeatures
                            ->filter(fn ($item) => ($item['target'] ?? 'student') === 'student') // Filter A
                            ->only($ownedByMerchant) // Filter B
                            ->mapWithKeys(fn ($item, $key) => [$key => $item['label'] . ' (' . $key . ')']);
                    })
                    ->searchable()
                    ->required()
                    ->helperText('Hanya fitur "Student" yang Anda miliki yang muncul di sini.')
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
                        default => 'gray',
                    }),
                
                Tables\Columns\TextColumn::make('meta')
                    ->limit(50),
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