<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\ChatbotKbItemResource\Pages;
use App\Models\ChatbotKbItem;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ChatbotKbItemResource extends Resource
{
    protected static ?string $model = ChatbotKbItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    protected static ?string $navigationGroup = 'AI Assistant';
    protected static ?string $navigationLabel = 'Knowledge Base';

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
                    ->description('Data ini digunakan Chatbot untuk menjawab pertanyaan siswa secara otomatis. Semakin banyak data yang Anda masukkan, semakin pintar Chatbot Anda.')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->label('Pertanyaan Kunci/Topik')
                            // [FIX] Pre-fill title dari parameter URL (dikirim dari ChatbotLogResource)
                            ->default(fn () => request()->query('title')) 
                            ->helperText('Contoh: "Jam Operasional" atau "Syarat Refund"'),
                        
                        Forms\Components\Textarea::make('content')
                            ->required()
                            ->rows(5)
                            ->label('Isi Konten/Jawaban Detail')
                            ->helperText('Berikan jawaban yang lengkap dan jelas. Gunakan bahasa yang ramah.'),
                        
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

                Tables\Columns\TextColumn::make('content')
                    ->label('Isi')
                    ->limit(80),
                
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