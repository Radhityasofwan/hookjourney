<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\MembershipResource\Pages;
use App\Filament\Merchant\Resources\MembershipResource\RelationManagers;
use App\Models\Membership;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MembershipResource extends Resource
{
    protected static ?string $model = Membership::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Student Management';
    protected static ?int $navigationSort = 1;

    // Pastikan query difilter per merchant (redundant dengan trait, tapi good practice di Filament)
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Membership Details')
                    ->schema([
                        // USER SELECTION:
                        // Saat Create: Wajib pilih user.
                        // Saat Edit: Readonly/Disabled biar gak ganti user seenaknya.
                        Forms\Components\Select::make('user_id')
                            ->label('Student')
                            ->relationship('user', 'email') // Asumsi User punya email
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabledOn('edit') // Tidak bisa ganti user saat edit
                            ->hiddenOn('edit') // Atau sembunyikan saat edit jika ingin pakai placeholder
                            ->columnSpanFull(),

                        // Tampilkan Info User saat Edit saja
                        Forms\Components\Placeholder::make('user_info')
                            ->label('Student')
                            ->content(fn (?Membership $record) => $record?->user?->email . ' (' . $record?->user?->name . ')')
                            ->visibleOn('edit'),

                        // PACKAGE SELECTION
                        Forms\Components\Select::make('package_id')
                            ->label('Assigned Package')
                            ->relationship('package', 'name', function (Builder $query) {
                                // Filter paket aktif milik merchant ini
                                return $query->where('status', 'active');
                            })
                            ->required()
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                                'expired' => 'Expired',
                            ])
                            ->required()
                            ->default('active'),

                        Forms\Components\DateTimePicker::make('started_at')
                            ->default(now()),

                        Forms\Components\DateTimePicker::make('expires_at')
                            ->label('Expires At (Optional)')
                            ->helperText('Kosongkan untuk akses selamanya'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Student Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'gray',
                        'expired' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('expires_at')
                    ->date()
                    ->sortable()
                    ->placeholder('Lifetime'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('package')
                    ->relationship('package', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'expired' => 'Expired',
                    ]),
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

    public static function getRelations(): array
    {
        return [
            // Relation Manager untuk "Override" features
            // RelationManagers\MembershipFeatureEntitlementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMemberships::route('/'),
            'create' => Pages\CreateMembership::route('/create'),
            'edit' => Pages\EditMembership::route('/{record}/edit'),
        ];
    }
}