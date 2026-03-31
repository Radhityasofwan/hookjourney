<?php

namespace App\Filament\Merchant\Pages;

use App\Models\LandingPage;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;

class Payments extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationLabel = 'Payment Links';
    protected static ?string $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 30;

    // biarkan sesuai file blade kamu yang sudah ada
    protected static string $view = 'filament.pages.payments';

    public ?array $data = [];
    public ?Merchant $merchant = null;
    public ?LandingPage $pageModel = null;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) MerchantContext::id();
    }

    public function mount(): void
    {
        $merchantId = MerchantContext::id();
        abort_unless($merchantId, 403);

        $this->merchant = Merchant::findOrFail($merchantId);

        // ✅ Cari dulu
        $this->pageModel = LandingPage::query()
            ->where('merchant_id', $this->merchant->id)
            ->first();

        // ✅ Kalau belum ada, buat dengan slug yang valid (NOT NULL)
        if (! $this->pageModel) {
            $title = trim((string) ($this->merchant->name ?? ''));
            if ($title === '') {
                $title = 'Landing Page';
            }

            $slug = $this->generateUniqueLandingSlug($title, $this->merchant->id);

            $this->pageModel = LandingPage::create([
                'merchant_id' => $this->merchant->id,
                'title'       => $title,
                'slug'        => $slug,
                'status'      => 'published',
                'settings'    => [],
            ]);
        }

        $settings = is_array($this->pageModel->settings) ? $this->pageModel->settings : [];

        $this->form->fill([
            'payment_default_url'   => $settings['payment_default_url'] ?? '',
            'payment_contact_label' => $settings['payment_contact_label'] ?? 'Hubungi Admin',
            'payment_note'          => $settings['payment_note'] ?? '',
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
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        if (! $this->pageModel) {
            Notification::make()
                ->title('Gagal menyimpan')
                ->body('LandingPage belum terbentuk. Refresh halaman lalu coba lagi.')
                ->danger()
                ->send();
            return;
        }

        $state = $this->form->getState();

        $settings = is_array($this->pageModel->settings) ? $this->pageModel->settings : [];
        $settings['payment_default_url'] = trim((string) ($state['payment_default_url'] ?? ''));
        $settings['payment_contact_label'] = trim((string) ($state['payment_contact_label'] ?? 'Hubungi Admin'));
        $settings['payment_note'] = trim((string) ($state['payment_note'] ?? ''));

        $this->pageModel->settings = $settings;
        $this->pageModel->save();

        Notification::make()->title('Payment settings saved')->success()->send();
    }

    private function generateUniqueLandingSlug(string $title, int $merchantId): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'landing-page';
        }

        $slug = $base;

        // kalau slug sudah dipakai merchant lain, bikin unik
        $i = 0;
        while (
            LandingPage::query()
                ->where('slug', $slug)
                ->where('merchant_id', '!=', $merchantId)
                ->exists()
        ) {
            $i++;
            // batasi loop aman
            $suffix = $i <= 3 ? (string) $i : Str::lower(Str::random(6));
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
