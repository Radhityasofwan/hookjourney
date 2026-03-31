<?php

namespace App\Filament\Merchant\Pages;

use App\Models\LandingBlock;
use App\Models\LandingPage;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class LandingPageBuilder extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationLabel = 'Landing Page';
    protected static ?string $navigationGroup = 'Settings';
    protected static string $view = 'filament.pages.landing-page-builder';

    public ?array $data = [];
    public ?Merchant $merchant = null;
    public ?LandingPage $pageModel = null;

    public static function shouldRegisterNavigation(): bool
    {
        $merchantId = MerchantContext::id();
        if (! $merchantId) return false;

        $m = Merchant::find($merchantId);
        return $m ? $m->featureEnabled('landing_builder') : false;
    }

    public function mount(): void
    {
        $merchantId = MerchantContext::id();
        abort_unless($merchantId, 403);

        $this->merchant = Merchant::findOrFail($merchantId);
        abort_unless($this->merchant->featureEnabled('landing_builder'), 403, 'Fitur Landing Builder nonaktif.');

        $this->pageModel = LandingPage::firstOrCreate(
            ['merchant_id' => $this->merchant->id],
            ['title' => $this->merchant->name, 'status' => 'published', 'settings' => []]
        );

        $settings = $this->pageModel->settings ?? [];

        // 5E-UI: ambil setting payment (kompatibel dengan keyvalue existing)
        $paymentDefaultUrl = $settings['payment_default_url'] ?? null;
        $paymentCtaLabel   = $settings['payment_contact_label'] ?? null;
        $paymentNote       = $settings['payment_note'] ?? null;

        $blocks = $this->pageModel->blocks()
            ->where('merchant_id', $this->merchant->id)
            ->orderBy('sort_order')
            ->get()
            ->map(function (LandingBlock $b) {
                $type = $b->block_type;
                $data = $b->data ?? [];

                $featuresItems = [];
                if ($type === 'features') {
                    $featuresItems = collect($data['items'] ?? [])
                        ->map(fn ($it) => [
                            'title' => $it['title'] ?? '',
                            'desc'  => $it['desc'] ?? '',
                        ])->values()->all();
                }

                $faqItems = [];
                if ($type === 'faq') {
                    $faqItems = collect($data['items'] ?? [])
                        ->map(fn ($it) => [
                            'q' => $it['q'] ?? '',
                            'a' => $it['a'] ?? '',
                        ])->values()->all();
                }

                $pricingPlans = [];
                if ($type === 'pricing') {
                    $pricingPlans = collect($data['plans'] ?? [])
                        ->map(function ($p) {
                            $benefits = collect($p['benefits'] ?? [])
                                ->map(fn ($t) => ['text' => $t])
                                ->values()->all();

                            return [
                                'name' => $p['name'] ?? '',
                                'price' => $p['price'] ?? '',
                                'note' => $p['note'] ?? '',
                                'highlight' => (bool)($p['highlight'] ?? false),
                                'benefits' => $benefits,
                                'cta_label' => $p['cta_label'] ?? '',
                                'cta_url' => $p['cta_url'] ?? '',
                                'payment_url' => $p['payment_url'] ?? '', // 5E
                            ];
                        })->values()->all();
                }

                return [
                    'block_type' => $type,
                    'is_active' => (bool) $b->is_active,
                    'sort_order' => (int) $b->sort_order,

                    'heading' => $b->heading,
                    'body' => $b->body,
                    'content_html' => $b->content_html,
                    'image_path' => $b->image_path,
                    'cta_label' => $b->cta_label,
                    'cta_url' => $b->cta_url,

                    'features_items' => $featuresItems,
                    'pricing_plans' => $pricingPlans,
                    'faq_items' => $faqItems,
                ];
            })
            ->toArray();

        $this->form->fill([
            'title' => $this->pageModel->title,
            'status' => $this->pageModel->status,

            // SEO/meta tetap ada (opsional)
            'settings' => $settings,

            // 5E-UI: field payment yang rapi
            'payment_default_url' => $paymentDefaultUrl,
            'payment_contact_label' => $paymentCtaLabel,
            'payment_note' => $paymentNote,

            'blocks' => $blocks,
        ]);
    }

    public function form(Form $form): Form
    {
        $merchantId = MerchantContext::id() ?: 0;

        return $form
            ->schema([
                Forms\Components\Section::make('Landing Settings')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(120),

                        Forms\Components\Select::make('status')
                            ->options(['draft' => 'Draft', 'published' => 'Published'])
                            ->required(),

                        Forms\Components\KeyValue::make('settings')
                            ->label('SEO/Meta (opsional)')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->helperText('Contoh: seo_title, seo_description, og_image_url'),
                    ])->columns(2),

                // ===== NEW 5E-UI =====
                Forms\Components\Section::make('Payment Settings')
                    ->description('Opsional. Dipakai sebagai fallback tombol bayar kalau plan tidak punya payment_url.')
                    ->schema([
                        Forms\Components\TextInput::make('payment_default_url')
                            ->label('Default Payment URL')
                            ->maxLength(255)
                            ->placeholder('https://wa.me/... atau link checkout Midtrans/Xendit/dll')
                            ->helperText('Jika diisi, tombol paket bisa diarahkan ke link ini (kecuali plan punya payment_url sendiri).'),

                        Forms\Components\TextInput::make('payment_contact_label')
                            ->label('Default Button Label')
                            ->maxLength(60)
                            ->placeholder('Contoh: Hubungi Admin / Bayar Sekarang'),

                        Forms\Components\Textarea::make('payment_note')
                            ->label('Payment Note')
                            ->rows(2)
                            ->maxLength(200)
                            ->placeholder('Contoh: Setelah transfer, kirim bukti pembayaran ke admin.'),
                    ])->columns(2),

                Forms\Components\Section::make('Blocks')
                    ->description('Susun: Hero, Features, Pricing, FAQ, CTA, Rich HTML.')
                    ->schema([
                        Forms\Components\Repeater::make('blocks')
                            ->reorderable()
                            ->defaultItems(0)
                            ->columns(2)
                            ->itemLabel(fn (array $state) => strtoupper($state['block_type'] ?? 'BLOCK'))
                            ->schema([
                                Forms\Components\Select::make('block_type')
                                    ->label('Block Type')
                                    ->options([
                                        'hero' => 'Hero',
                                        'features' => 'Features',
                                        'pricing' => 'Pricing',
                                        'faq' => 'FAQ',
                                        'cta' => 'CTA',
                                        'rich' => 'Rich HTML',
                                    ])
                                    ->required()
                                    ->reactive(),

                                Forms\Components\Toggle::make('is_active')->default(true),

                                Forms\Components\TextInput::make('sort_order')
                                    ->numeric()
                                    ->default(1)
                                    ->required(),

                                Forms\Components\TextInput::make('heading')
                                    ->maxLength(140)
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('body')
                                    ->rows(3)
                                    ->columnSpanFull(),

                                Forms\Components\FileUpload::make('image_path')
                                    ->label('Image (optional)')
                                    ->disk('public')
                                    ->directory("merchants/{$merchantId}/landing")
                                    ->image()
                                    ->imagePreviewHeight('120')
                                    ->maxSize(4096)
                                    ->visible(fn (Get $get) => in_array($get('block_type'), ['hero', 'cta'], true))
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('cta_label')
                                    ->maxLength(60)
                                    ->visible(fn (Get $get) => in_array($get('block_type'), ['hero','cta'], true)),

                                Forms\Components\TextInput::make('cta_url')
                                    ->maxLength(255)
                                    ->visible(fn (Get $get) => in_array($get('block_type'), ['hero','cta'], true)),

                                Forms\Components\RichEditor::make('content_html')
                                    ->label('Rich Content')
                                    ->toolbarButtons(['bold','italic','link','bulletList','orderedList','blockquote'])
                                    ->visible(fn (Get $get) => $get('block_type') === 'rich')
                                    ->columnSpanFull(),

                                Forms\Components\Repeater::make('features_items')
                                    ->label('Features Items')
                                    ->visible(fn (Get $get) => $get('block_type') === 'features')
                                    ->defaultItems(0)
                                    ->schema([
                                        Forms\Components\TextInput::make('title')->required()->maxLength(80),
                                        Forms\Components\Textarea::make('desc')->rows(2)->required(),
                                    ])
                                    ->columnSpanFull(),

                                Forms\Components\Repeater::make('faq_items')
                                    ->label('FAQ Items')
                                    ->visible(fn (Get $get) => $get('block_type') === 'faq')
                                    ->defaultItems(0)
                                    ->schema([
                                        Forms\Components\TextInput::make('q')->label('Question')->required(),
                                        Forms\Components\Textarea::make('a')->label('Answer')->rows(2)->required(),
                                    ])
                                    ->columnSpanFull(),

                                Forms\Components\Repeater::make('pricing_plans')
                                    ->label('Pricing Plans')
                                    ->visible(fn (Get $get) => $get('block_type') === 'pricing')
                                    ->defaultItems(0)
                                    ->schema([
                                        Forms\Components\TextInput::make('name')->required()->maxLength(60),
                                        Forms\Components\TextInput::make('price')->required()->maxLength(40),
                                        Forms\Components\TextInput::make('note')->maxLength(80),
                                        Forms\Components\Toggle::make('highlight')->default(false),

                                        Forms\Components\Repeater::make('benefits')
                                            ->label('Benefits')
                                            ->defaultItems(0)
                                            ->schema([
                                                Forms\Components\TextInput::make('text')->required()->maxLength(120),
                                            ])
                                            ->columnSpanFull(),

                                        Forms\Components\TextInput::make('cta_label')->maxLength(60),
                                        Forms\Components\TextInput::make('cta_url')->maxLength(255),

                                        Forms\Components\TextInput::make('payment_url')
                                            ->label('Payment URL (optional)')
                                            ->maxLength(255)
                                            ->placeholder('Override link bayar untuk paket ini'),
                                    ])
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless($this->merchant && $this->merchant->featureEnabled('landing_builder'), 403);

        $state = $this->form->getState();

        // landing page fields
        $this->pageModel->title = $state['title'] ?? $this->merchant->name;
        $this->pageModel->status = $state['status'] ?? 'published';

        // settings merge: SEO/meta + payment fields (5E-UI)
        $settings = $state['settings'] ?? [];
        $settings['payment_default_url'] = trim((string)($state['payment_default_url'] ?? '')) ?: null;
        $settings['payment_contact_label'] = trim((string)($state['payment_contact_label'] ?? '')) ?: null;
        $settings['payment_note'] = trim((string)($state['payment_note'] ?? '')) ?: null;

        // rapihin null key biar gak numpuk
        foreach (['payment_default_url','payment_contact_label','payment_note'] as $k) {
            if (array_key_exists($k, $settings) && ($settings[$k] === null || $settings[$k] === '')) {
                unset($settings[$k]);
            }
        }

        $this->pageModel->settings = $settings;
        $this->pageModel->save();

        // replace blocks (stable)
        $this->pageModel->blocks()->where('merchant_id', $this->merchant->id)->delete();

        $blocks = $state['blocks'] ?? [];
        foreach ($blocks as $b) {
            $type = $b['block_type'] ?? 'hero';
            $data = null;

            if ($type === 'features') {
                $items = collect($b['features_items'] ?? [])
                    ->map(fn ($it) => [
                        'title' => trim((string)($it['title'] ?? '')),
                        'desc' => trim((string)($it['desc'] ?? '')),
                    ])->filter(fn ($it) => $it['title'] !== '' || $it['desc'] !== '')
                    ->values()->all();

                $data = ['items' => $items];
            }

            if ($type === 'faq') {
                $items = collect($b['faq_items'] ?? [])
                    ->map(fn ($it) => [
                        'q' => trim((string)($it['q'] ?? '')),
                        'a' => trim((string)($it['a'] ?? '')),
                    ])->filter(fn ($it) => $it['q'] !== '' || $it['a'] !== '')
                    ->values()->all();

                $data = ['items' => $items];
            }

            if ($type === 'pricing') {
                $plans = collect($b['pricing_plans'] ?? [])
                    ->map(function ($p) {
                        $benefits = collect($p['benefits'] ?? [])
                            ->pluck('text')
                            ->map(fn ($t) => trim((string)$t))
                            ->filter()
                            ->values()
                            ->all();

                        return [
                            'name' => trim((string)($p['name'] ?? '')),
                            'price' => trim((string)($p['price'] ?? '')),
                            'note' => trim((string)($p['note'] ?? '')),
                            'highlight' => (bool)($p['highlight'] ?? false),
                            'benefits' => $benefits,
                            'cta_label' => trim((string)($p['cta_label'] ?? '')),
                            'cta_url' => trim((string)($p['cta_url'] ?? '')),
                            'payment_url' => trim((string)($p['payment_url'] ?? '')), // 5E
                        ];
                    })
                    ->filter(fn ($p) => $p['name'] !== '' || $p['price'] !== '')
                    ->values()->all();

                $data = ['plans' => $plans];
            }

            $this->pageModel->blocks()->create([
                'merchant_id' => $this->merchant->id,
                'landing_page_id' => $this->pageModel->id,
                'block_type' => $type,

                'heading' => $b['heading'] ?? null,
                'body' => $b['body'] ?? null,
                'content_html' => $b['content_html'] ?? null,
                'image_path' => $b['image_path'] ?? null,
                'cta_label' => $b['cta_label'] ?? null,
                'cta_url' => $b['cta_url'] ?? null,

                'data' => $data,
                'sort_order' => (int) ($b['sort_order'] ?? 1),
                'is_active' => (bool) ($b['is_active'] ?? true),
            ]);
        }

        Notification::make()->title('Landing updated')->success()->send();
    }
}
