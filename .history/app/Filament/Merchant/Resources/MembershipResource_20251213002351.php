<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\MembershipResource\Pages;
use App\Models\Membership;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MembershipResource extends Resource
{
    protected static ?string $model = Membership::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'Members';
    protected static ?string $navigationGroup = 'Members';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Membership')
                ->schema([
                    Forms\Components\Select::make('user_id')
                        ->label('Member (email)')
                        ->relationship('user', 'email')
                        ->searchable()
                        ->preload()
                        ->required(),

                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->options([
                            'active' => 'Active',
                            'suspended' => 'Suspended',
                            'expired' => 'Expired',
                        ])
                        ->default('active')
                        ->required(),

                    Forms\Components\DateTimePicker::make('started_at')
                        ->label('Started At')
                        ->seconds(false)
                        ->default(now())
                        ->required(),

                    Forms\Components\DateTimePicker::make('expires_at')
                        ->label('Expires At')
                        ->seconds(false)
                        ->helperText('Kosongkan jika lifetime.'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('started_at')
                    ->label('Started')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Expires')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->placeholder('∞'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'suspended' => 'Suspended',
                        'expired' => 'Expired',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Edit'),

                Tables\Actions\Action::make('activate')
                    ->label('Activate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Membership $record) => $record->status !== 'active')
                    ->action(fn (Membership $record) => $record->update(['status' => 'active'])),

                Tables\Actions\Action::make('suspend')
                    ->label('Suspend')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (Membership $record) => $record->status === 'active')
                    ->action(fn (Membership $record) => $record->update(['status' => 'suspended'])),

                Tables\Actions\Action::make('extend30')
                    ->label('+30 days')
                    ->icon('heroicon-o-calendar-days')
                    ->color('gray')
                    ->action(function (Membership $record) {
                        $now = now();
                        $base = $record->expires_at && $record->expires_at->greaterThan($now)
                            ? $record->expires_at
                            : $now;

                        $record->expires_at = $base->copy()->addDays(30);
                        $record->status = 'active';
                        $record->save();
                    }),

                Tables\Actions\Action::make('setExpiry')
                    ->label('Set Expiry')
                    ->icon('heroicon-o-clock')
                    ->color('primary')
                    ->form([
                        Forms\Components\DateTimePicker::make('expires_at')
                            ->label('Expires At')
                            ->seconds(false)
                            ->required(),
                    ])
                    ->action(function (Membership $record, array $data) {
                        $record->expires_at = $data['expires_at'];
                        $record->status = 'active';
                        $record->save();
                    }),

                Tables\Actions\Action::make('unsetExpiry')
                    ->label('Unset Expiry')
                    ->icon('heroicon-o-x-circle')
                    ->color('gray')
                    ->visible(fn (Membership $record) => (bool) $record->expires_at)
                    ->action(function (Membership $record) {
                        $record->expires_at = null;
                        $record->status = 'active';
                        $record->save();
                    }),
            ])
            ->defaultSort('started_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        // BelongsToMerchant global scope sudah handle merchant_id scoping.
        return parent::getEloquentQuery();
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
