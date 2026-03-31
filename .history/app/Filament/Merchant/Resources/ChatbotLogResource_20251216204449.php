<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\ChatbotLogResource\Pages;
use App\Models\ChatbotLog;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ChatbotLogResource extends Resource
{
    protected static ?string $model = ChatbotLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = 'AI Assistant';
    protected static ?string $navigationLabel = 'Chat Logs';

    /**
     * LOGIC GATING (Hard Cap)
     * Menu ini hanya muncul jika Merchant punya fitur 'chatbot'.
     */
    public static function shouldRegisterNavigation(): bool
    {
        $merchantId = MerchantContext::id();
        if (!$merchantId) return false;

        return Merchant::find($merchantId)?->featureEnabled('chatbot') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Log Details')
                    ->schema([
                        Forms\Components\Placeholder::make('user_info')
                            ->label('Siswa')
                            // [FIX] Tambahkan pengecekan $record sebelum mengakses relasi
                            ->content(fn (?ChatbotLog $record) => $record?->user->name . ' (' . $record?->user->email . ')'),
                            
                        Forms\Components\Textarea::make('question')
                            ->disabled()
                            ->rows(3),
                        Forms\Components\Textarea::make('answer')
                            ->disabled()
                            ->rows(5),
                        Forms\Components\Placeholder::make('is_grounded')
                            ->label('Google Grounding Used')
                            // [FIX] Tambahkan pengecekan $record
                            ->content(fn (?ChatbotLog $record) => $record?->is_grounded ? 'Yes' : 'No'),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('question')
                    ->limit(50)
                    ->searchable()
                    ->tooltip(fn (ChatbotLog $record) => $record->question),
                
                Tables\Columns\IconColumn::make('is_grounded')
                    ->label('Web')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChatbotLogs::route('/'),
        ];
    }
}