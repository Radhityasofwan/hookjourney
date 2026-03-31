<?php

namespace App\Filament\Merchant\Pages;

use App\Models\LandingPage;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class Payments extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationLabel = 'Payment Links';
    protected static ?string $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 30;

    protected static string $view = 'filament.pages.payments';

    public ?array $data = [];
    public ?Merchant $merchant = null;
    public ?LandingPage $pageModel = null;

    public static function shouldRegisterNavigation(): bool
    {
        $merchantId = MerchantContext::id();
        return (bool) $merchantId;
    }

    public function mount(): void
    {
        $merchantId = MerchantContext::id();
        abort_unless($merchantId, 403);

        $this->merchant = Merchant::findOrFail($merchantId);

        $this->pageModel = LandingPage::firstOrCreate(
            ['merchant_id' => $this->merchant->id],
            ['title' => $this->merchant->name, 'status' => 'published', 'settings' => []]
        );

        $settings = $this->pageModel->settings ?? [];

        $this->form->fill([
            'payment_default_url' => $settings['payment_default_url'] ?? '',
            'payment_contact_label' => $settings['payment_contact_label'] ?? 'Hubungi Admin',
            'payment_note' => $settings['payment_note'] ?? '',
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Default Payment Link')
                    ->description('Dipakai sebagai fallback jika paket belum punya link sendiri.')
                    ->schema([
                        Forms\Components\TextInput::make('payment_default_url')
                            ->label('Default Payment URL')
                            ->placeholder('https://wa.me/62xxxx?text=... atau link checkout')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('payment_contact_label')
                            ->label('CTA Label')
                            ->maxLength(40)
                            ->default('Hubungi Admin'),

                        Forms\Components\Textarea::make('payment_note')
                            ->label('Catatan (opsional)')
                            ->rows(3)
                            ->maxLength(255)
                            ->placeholder('Contoh: Setelah bayar, admin akan kirim invite via email.'),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $settings = $this->pageModel->settings ?? [];
        $settings['payment_default_url'] = trim((string)($state['payment_default_url'] ?? ''));
        $settings['payment_contact_label'] = trim((string)($state['payment_contact_label'] ?? 'Hubungi Admin'));
        $settings['payment_note'] = trim((string)($state['payment_note'] ?? ''));

        $this->pageModel->settings = $settings;
        $this->pageModel->save();

        Notification::make()->title('Payment settings saved')->success()->send();
    }
}
