<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\ChatbotLogResource\Pages;
use App\Models\ChatbotLog;
use App\Models\Merchant;
use App\Models\ChatbotKbItem;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class ChatbotLogResource extends Resource
{
    protected static ?string $model = ChatbotLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = 'AI Assistant';
    protected static ?string $navigationLabel = 'Chat Logs';

    public static function isFeatureEnabled(): bool
    {
        $merchantId = MerchantContext::id();
        if (!$merchantId) return false;

        return Merchant::find($merchantId)?->featureEnabled('ai_assistant_admin') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) MerchantContext::id();
    }

    public static function getNavigationLabel(): string
    {
        return static::isFeatureEnabled()
            ? 'Chat Logs'
            : 'Chat Logs 🔒';
    }

    public static function getNavigationBadge(): ?string
    {
        return static::isFeatureEnabled() ? null : 'Upgrade';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::isFeatureEnabled() ? null : 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Log Details')
                ->schema([
                    Forms\Components\Placeholder::make('user_info')
                        ->content(fn (?ChatbotLog $record) => $record?->user?->name . ' (' . $record?->user?->email . ')'),

                    Forms\Components\Textarea::make('question')->disabled()->rows(3),
                    Forms\Components\Textarea::make('answer')->disabled()->rows(5),

                    Forms\Components\Placeholder::make('is_grounded')
                        ->label('Jawab Otomatis?')
                        ->content(fn (?ChatbotLog $record) => $record?->is_grounded ? 'Ya (Dari KB/Materi)' : 'Tidak (Fallback)'),
                ]),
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
                    ->label('KB Match')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-exclamation-circle')
                    ->colors([
                        'success' => true,
                        'danger' => false,
                    ]),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\Action::make('convertToKb')
                    ->label('Tambahkan ke KB')
                    ->icon('heroicon-o-book-open')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (ChatbotLog $record) {
                        if (! static::isFeatureEnabled()) {
                            Notification::make()
                                ->title('Fitur terkunci')
                                ->body('Upgrade paket anda untuk menggunakan fitur AI Assistant Admin.')
                                ->warning()
                                ->send();
                            return;
                        }

                        $record->load('merchant');

                        $existingKb = ChatbotKbItem::where('merchant_id', $record->merchant_id)
                            ->where('title', $record->question)
                            ->exists();

                        if ($existingKb) {
                            Notification::make()->title('Gagal')->body('Pertanyaan ini sudah ada di Knowledge Base.')->warning()->send();
                            return;
                        }

                        $redirectUrl = route('filament.merchant.resources.chatbot-kb-items.create', [
                            'tenant' => $record->merchant->slug,
                            'title' => Str::limit($record->question, 200, ''),
                        ]);

                        Notification::make()->title('Arahkan ke KB Builder...')->success()->send();
                        return redirect($redirectUrl);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChatbotLogs::route('/'),
        ];
    }
}
