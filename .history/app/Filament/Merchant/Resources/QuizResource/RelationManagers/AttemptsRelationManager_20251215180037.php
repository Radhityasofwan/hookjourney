<?php

namespace App\Filament\Merchant\Resources\QuizResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AttemptsRelationManager extends RelationManager
{
    protected static string $relationship = 'attempts';
    protected static ?string $title = 'Riwayat Pengerjaan';
    protected static ?string $icon = 'heroicon-o-users';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('score')
                    ->label('Nilai')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state >= 70 ? 'success' : 'danger'),

                Tables\Columns\IconColumn::make('is_passed')
                    ->label('Status Lulus')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu Mengerjakan')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                // Hanya boleh delete history, tidak boleh edit skor manual (curang)
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}