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

    /**
     * Logic Sidebar:
     * Tetap tampilkan menu (return true) meskipun fitur mati,
     * agar user melihat ada fitur ini (Marketing Strategy).
     */
    public static function shouldRegisterNavigation(): bool
    {
        return (bool) MerchantContext::id();
    }

    /**
     * Ubah Ikon jadi GEMBOK jika fitur mati.
     */
    public static function getNavigationIcon(): string
    {
        $m = Merchant::find(MerchantContext::id());
        
        if ($m && ! $m->featureEnabled('landing_builder')) {
            return 'heroicon-o-lock-closed'; // Icon Gembok
        }

        return 'heroicon-o-globe-alt'; // Icon Normal
    }

    /**
     * Ubah Label jadi "(Locked)" jika fitur mati.
     */
    public static function getNavigationLabel(): string
    {
        $m = Merchant::find(MerchantContext::id());
        $label = 'Landing Pages';

        if ($m && ! $m->featureEnabled('landing_builder')) {
            return $label . ' (Locked)';
        }

        return $label;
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
                                    ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                                        if ($operation === 'create') {
                                            $set('slug', Str::slug($state));
                                        }
                                    }),

                                Forms\Components\TextInput::make('slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true, modifyRuleUsing: function (Unique $rule) use ($merchantId) {
                                        return $rule->where('merchant_id', $merchantId);
                                    })
                                    ->helperText('Gunakan slug "/" atau "home" untuk halaman utama toko.'),

                                Forms\Components\Select::make('status')
                                    ->options([
                                        'published' => 'Published',
                                        'draft' => 'Draft',
                                    ])
                                    ->required()
                                    ->default('draft')
                                    ->native(false),
                            ]),

                        // --- SECTION 2: PAGE BUILDER (BLOCKS) ---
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

                                        // --- RAW CODE EDITOR ---
                                        Forms\Components\Textarea::make('content_html')
                                            ->label('Raw Code (HTML / CSS / JS)')
                                            ->helperText('Tulis HTML, CSS (<style>), atau JS (<script>) di sini. Mendukung Tailwind classes.')
                                            ->rows(15)
                                            ->extraInputAttributes(['style' => 'font-family: monospace; font-size: 13px; line-height: 1.5; white-space: pre; background-color: #1e293b; color: #f8fafc; padding: 1rem; border-radius: 0.5rem;'])
                                            ->visible(fn (Get $get) => $get('block_type') === 'rich')
                                            ->columnSpanFull(),

                                        Forms\Components\Repeater::make('data.items')
                                            ->label('Features List')
                                            ->visible(fn (Get $get) => $get('block_type') === 'features')
                                            ->schema([
                                                Forms\Components\TextInput::make('title')->required(),
                                                Forms\Components\Textarea::make('desc')->rows(2),
                                            ]),

                                        Forms\Components\Repeater::make('data.items')
                                            ->label('Questions & Answers')
                                            ->visible(fn (Get $get) => $get('block_type') === 'faq')
                                            ->schema([
                                                Forms\Components\TextInput::make('q')->label('Question')->required(),
                                                Forms\Components\Textarea::make('a')->label('Answer')->required(),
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
                                                    ->simple(
                                                        Forms\Components\TextInput::make('text')->required()
                                                    )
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
                            ->description('Tombol pembayaran default.')
                            ->schema([
                                Forms\Components\TextInput::make('settings.payment_default_url')
                                    ->label('Default Payment URL')
                                    ->placeholder('https://wa.me/...')
                                    ->helperText('Fallback link bayar jika tidak diatur per paket.'),
                                
                                Forms\Components\TextInput::make('settings.payment_contact_label')
                                    ->label('Button Label')
                                    ->placeholder('Hubungi Admin'),

                                Forms\Components\Textarea::make('settings.payment_note')
                                    ->label('Payment Note')
                                    ->rows(2),
                            ]),

                        Forms\Components\Section::make('SEO Settings')
                            ->schema([
                                Forms\Components\TextInput::make('settings.seo_title')
                                    ->label('SEO Title'),
                                Forms\Components\Textarea::make('settings.seo_description')
                                    ->label('Meta Description')
                                    ->rows(3),
                                Forms\Components\TextInput::make('settings.og_image_url')
                                    ->label('OG Image URL'),
                            ])
                            ->collapsible(),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('slug')
                    ->icon('heroicon-m-link')
                    ->color('gray')
                    ->copyable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'draft' => 'gray',
                        default => 'warning',
                    }),

                Tables\Columns\TextColumn::make('blocks_count')
                    ->counts('blocks')
                    ->label('Blocks'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                
                Tables\Actions\Action::make('view')
                    ->label('Preview')
                    ->url(function (LandingPage $record) {
                        $slug = $record->slug;
                        if (in_array($slug, ['/', 'home', $record->merchant->slug])) {
                            return url($record->merchant->slug);
                        }
                        return url($record->merchant->slug . '/' . $slug);
                    })
                    ->openUrlInNewTab()
                    ->icon('heroicon-o-eye'),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLandingPages::route('/'),
            'create' => Pages\CreateLandingPage::route('/create'),
            'edit' => Pages\EditLandingPage::route('/{record}/edit'),
        ];
    }
=