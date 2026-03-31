<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\LandingPageResource\Pages;
use App\Models\LandingPage;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class LandingPageResource extends Resource
{
    protected static ?string $model = LandingPage::class;

    protected static ?string $navigationGroup = 'Marketing';
    protected static ?string $navigationLabel = 'Landing Pages';
    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) MerchantContext::id();
    }

    public static function getNavigationIcon(): string
    {
        $m = Merchant::find(MerchantContext::id());
        return ($m && !$m->featureEnabled('landing_builder')) ? 'heroicon-o-lock-closed' : 'heroicon-o-globe-alt';
    }

    public static function getNavigationLabel(): string
    {
        $m = Merchant::find(MerchantContext::id());
        return ($m && !$m->featureEnabled('landing_builder')) ? 'Landing Pages (Locked)' : 'Landing Pages';
    }

    public static function form(Form $form): Form
    {
        $merchantId = MerchantContext::id() ?: 0;

        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        // --- SECTION 1: MAIN INFO ---
                        Forms\Components\Section::make('Page Info')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($op, $state, $set) => $op === 'create' ? $set('slug', Str::slug($state)) : null),

                                Forms\Components\TextInput::make('slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->where('merchant_id', $merchantId))
                                    ->helperText('Gunakan slug "/" atau "home" untuk halaman utama toko.'),

                                Forms\Components\Select::make('status')
                                    ->options(['published' => 'Published', 'draft' => 'Draft'])
                                    ->required()
                                    ->default('draft')
                                    ->native(false),
                            ]),

                        // --- SECTION 2: PAGE BUILDER ---
                        Forms\Components\Section::make('Content Builder')
                            ->schema([
                                Forms\Components\Repeater::make('blocks')
                                    ->relationship('blocks')
                                    ->orderColumn('sort_order')
                                    ->label('Page Blocks')
                                    ->itemLabel(fn (array $state) => strtoupper($state['block_type'] ?? 'Block'))
                                    ->collapsed()
                                    ->collapsible()
                                    ->cloneable()
                                    ->schema([
                                        Forms\Components\Select::make('block_type')
                                            ->label('Type')
                                            ->options([
                                                'hero' => 'Hero Banner',
                                                'features' => 'Features Grid',
                                                'pricing' => 'Pricing Table',
                                                'reviews' => 'Reviews / Testimonials', // [NEW]
                                                'faq' => 'FAQ Accordion',
                                                'cta' => 'Call to Action',
                                                'rich' => 'Custom HTML/Code',
                                            ])
                                            ->required()
                                            ->live(),

                                        Forms\Components\Toggle::make('is_active')
                                            ->label('Active')
                                            ->default(true),

                                        // --- COMMON FIELDS ---
                                        Forms\Components\TextInput::make('heading')
                                            ->maxLength(200)
                                            ->visible(fn (Get $get) => $get('block_type') !== 'rich'),
                                        
                                        Forms\Components\Textarea::make('body')
                                            ->rows(2)
                                            ->maxLength(500)
                                            ->visible(fn (Get $get) => $get('block_type') !== 'rich'),

                                        Forms\Components\FileUpload::make('image_path')
                                            ->label('Image')
                                            ->disk('public')
                                            ->directory("merchants/{$merchantId}/landing")
                                            ->image()
                                            ->visible(fn (Get $get) => in_array($get('block_type'), ['hero', 'cta'])),

                                        Forms\Components\Grid::make(2)
                                            ->schema([
                                                Forms\Components\TextInput::make('cta_label')->label('Button Text'),
                                                Forms\Components\TextInput::make('cta_url')->label('Button URL'),
                                            ])
                                            ->visible(fn (Get $get) => in_array($get('block_type'), ['hero', 'cta'])),

                                        // --- REVIEW SETTINGS ---
                                        Forms\Components\TextInput::make('data.limit')
                                            ->label('Jumlah Ulasan')
                                            ->numeric()
                                            ->default(6)
                                            ->visible(fn (Get $get) => $get('block_type') === 'reviews')
                                            ->helperText('Menampilkan ulasan terbaru secara otomatis.'),

                                        // --- RICH HTML ---
                                        Forms\Components\Textarea::make('content_html')
                                            ->label('Raw Code (HTML / CSS / JS)')
                                            ->visible(fn (Get $get) => $get('block_type') === 'rich')
                                            ->rows(10)
                                            ->columnSpanFull(),

                                        // --- SUB REPEATERS ---
                                        Forms\Components\Repeater::make('data.items')
                                            ->label('Items')
                                            ->visible(fn (Get $get) => in_array($get('block_type'), ['features', 'faq']))
                                            ->schema([
                                                Forms\Components\TextInput::make('title')->label(fn (Get $get) => $get('../../block_type') === 'faq' ? 'Pertanyaan' : 'Judul')->required(),
                                                Forms\Components\Textarea::make('desc')->label(fn (Get $get) => $get('../../block_type') === 'faq' ? 'Jawaban' : 'Deskripsi')->rows(2),
                                            ]),

                                        Forms\Components\Repeater::make('data.plans')
                                            ->label('Pricing Plans')
                                            ->visible(fn (Get $get) => $get('block_type') === 'pricing')
                                            ->columns(2)
                                            ->schema([
                                                Forms\Components\TextInput::make('name')->required(),
                                                Forms\Components\TextInput::make('price')->required(),
                                                Forms\Components\TextInput::make('note')->placeholder('/bulan'),
                                                Forms\Components\Toggle::make('highlight')->label('Highlight?'),
                                                Forms\Components\Repeater::make('benefits')
                                                    ->simple(Forms\Components\TextInput::make('text')->required())
                                                    ->columnSpanFull(),
                                                Forms\Components\TextInput::make('cta_label')->label('Button Label'),
                                                Forms\Components\TextInput::make('cta_url')->label('Button URL'),
                                            ]),
                                    ]),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Payment & CTA')
                            ->schema([
                                Forms\Components\TextInput::make('settings.payment_default_url')->label('Default Payment URL'),
                                Forms\Components\TextInput::make('settings.payment_contact_label')->label('Button Label'),
                                Forms\Components\Textarea::make('settings.payment_note')->label('Payment Note')->rows(2),
                            ]),

                        Forms\Components\Section::make('SEO Settings')
                            ->schema([
                                Forms\Components\TextInput::make('settings.seo_title')->label('SEO Title'),
                                Forms\Components\Textarea::make('settings.seo_description')->label('Meta Description')->rows(3),
                                Forms\Components\TextInput::make('settings.og_image_url')->label('OG Image URL'),
                            ])->collapsible(),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('slug')->icon('heroicon-m-link')->color('gray')->copyable(),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'published' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('blocks_count')->counts('blocks')->label('Blocks'),
                Tables\Columns\TextColumn::make('updated_at')->date()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('view')
                    ->label('Preview')
                    ->url(fn (LandingPage $record) => url($record->merchant->slug . '/' . ($record->slug === 'home' || $record->slug === '/' ? '' : $record->slug)))
                    ->openUrlInNewTab()
                    ->icon('heroicon-o-eye'),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getRelations(): array { return []; }
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLandingPages::route('/'),
            'create' => Pages\CreateLandingPage::route('/create'),
            'edit' => Pages\EditLandingPage::route('/{record}/edit'),
        ];
    }
}