<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\PackageResource\Pages;
use App\Models\Package;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PackageResource extends Resource
{
    protected static ?string $model = Package::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Monetization';
    protected static ?string $navigationLabel = 'Packages';
    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->check() && (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function canCreate(): bool
    {
        return auth()->check() && (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function getEloquentQuery(): Builder
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        return parent::getEloquentQuery()
            ->when(
                $merchantId > 0 && Schema::hasColumn('packages', 'merchant_id'),
                fn (Builder $q) => $q->where('merchant_id', $merchantId)
            );
    }

    public static function form(Form $form): Form
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        return $form->schema([
            Forms\Components\Section::make('Package')
                ->schema([
                    // kalau tabel packages punya merchant_id, paksa isi sesuai context
                    Forms\Components\Hidden::make('merchant_id')
                        ->default($merchantId)
                        ->dehydrated(fn () => Schema::hasColumn('packages', 'merchant_id'))
                        ->required(fn () => Schema::hasColumn('packages', 'merchant_id')),

                    Forms\Components\TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(120)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, Forms\Set $set) {
                            if (! $state) return;
                            $set('slug', Str::slug((string) $state));
                        }),

                    Forms\Components\TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(120)
                        ->helperText('Digunakan untuk identitas paket.')
                        ->rule('alpha_dash'),

                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->options([
                            'active' => 'active',
                            'inactive' => 'inactive',
                        ])
                        ->default('active')
                        ->required(),

                    Forms\Components\TextInput::make('price')
                        ->label('Price')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->helperText('Angka saja. (Kamu bisa interpret sebagai rupiah di UI/checkout).'),

                    Forms\Components\Textarea::make('description')
                        ->label('Description')
                        ->rows(3)
                        ->maxLength(500),

                    Forms\Components\Textarea::make('meta')
                        ->label('Meta (JSON, optional)')
                        ->rows(4)
                        ->helperText('Isi JSON jika perlu (mis: kuota, limit, dsb).'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('price')
                    ->label('Price')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
