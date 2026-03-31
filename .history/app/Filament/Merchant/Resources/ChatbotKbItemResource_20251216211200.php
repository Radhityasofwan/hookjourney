<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\ChatbotKbItemResource\Pages;
use App\Models\ChatbotKbItem;
use App\Models\Merchant; // Wajib diimport
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\Action;

class ChatbotKbItemResource extends Resource
{
    protected static ?string $model = ChatbotKbItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    protected static ?string $navigationGroup = 'AI Assistant';
    protected static ?string $navigationLabel = 'Knowledge Base';

    /**
     * [FIX] LOGIC GATING: Menu ini hanya muncul jika Merchant punya fitur 'chatbot'.
     */
    public static function shouldRegisterNavigation(): bool
    {
        $merchantId = MerchantContext::id();
        if (!$merchantId) return false;

        return Merchant::find($merchantId)?->featureEnabled('chatbot') ?? false;
    }

    // Filter hanya item milik merchant
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('merchant_id', MerchantContext::id());
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Knowledge Base')
                    ->description('Data ini digunakan Chatbot untuk menjawab pertanyaan siswa secara otomatis. Semakin banyak variasi jawaban yang Anda berikan, semakin fleksibel Chatbot Anda.')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->label('Pertanyaan Kunci/Topik')
                            ->default(fn () => request()->query('title')) 
                            ->helperText('Contoh: "Jam Operasional" atau "Syarat Refund"'),
                        
                        // Menggunakan repeater untuk variasi jawaban
                        Forms\Components\Repeater::make('answer_variations')
                            ->label('Variasi Jawaban (Model Pelatihan)')
                            ->helperText('Masukkan minimal 1-3 versi jawaban yang setara dengan gaya bahasa berbeda. Bot akan memilih acak salah satunya saat menjawab.')
                            ->required()
                            ->schema([
                                Forms\Components\Textarea::make('answer')
                                    ->label('Versi Jawaban')
                                    ->required()
                                    ->rows(3),
                            ])
                            ->defaultItems(1)
                            ->columnSpanFull(),
                        
                        Forms\Components\Hidden::make('merchant_id')
                            ->default(MerchantContext::id()),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->limit(40),

                Tables\Columns\TextColumn::make('answer_variations')
                    ->label('Jml Variasi')
                    ->getStateUsing(fn ($record) => is_array($record->answer_variations) ? count($record->answer_variations) : 0)
                    ->badge()
                    ->alignCenter(),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->since(),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChatbotKbItems::route('/'),
            'create' => Pages\CreateChatbotKbItem::route('/create'),
            'edit' => Pages\EditChatbotKbItem::route('/{record}/edit'),
        ];
    }
}