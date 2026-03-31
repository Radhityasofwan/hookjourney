<?php

namespace App\Filament\Merchant\Pages;

use App\Models\Merchant;
use App\Models\MerchantBranding;
use App\Support\MerchantContext;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class Branding extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-paint-brush';
    protected static ?string $navigationLabel = 'Branding';
    protected static ?string $navigationGroup = 'Settings';
    protected static string $view = 'filament.merchant.pages.branding';

    public ?array $data = [];
    public ?Merchant $merchant = null;
    public ?MerchantBranding $branding = null;

    /**
     * Logic Sidebar: Tampilkan menu walaupun fitur mati (biar terlihat ada fitur ini).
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
        
        if ($m && ! $m->featureEnabled('pwa_branding')) {
            return 'heroicon-o-lock-closed';
        }

        return 'heroicon-o-paint-brush';
    }

    /**
     * Ubah Label jadi "(Locked)" jika fitur mati.
     */
    public static function getNavigationLabel(): string
    {
        $m = Merchant::find(MerchantContext::id());
        $label = 'Branding';

        if ($m && ! $m->featureEnabled('pwa_branding')) {
            return $label . ' (Locked)';
        }

        return $label;
    }

    public function mount(): void
    {
        $merchantId = MerchantContext::id();
        abort_unless($merchantId, 403);

        $this->merchant = Merchant::findOrFail($merchantId);

        // [GATING CHECK] Redirect & Notif jika fitur PWA Branding mati
        if (! $this->merchant->featureEnabled('pwa_branding')) {
            Notification::make()
                ->title('Fitur Terkunci')
                ->body('Upgrade paket Anda untuk membuka fitur Branding & PWA.')
                ->warning()
                ->duration(5000)
                ->send();

            // Redirect ke Dashboard
            $this->redirect(route('filament.merchant.pages.dashboard'));
            return;
        }

        $this->branding = MerchantBranding::firstOrCreate(
            ['merchant_id' => $this->merchant->id],
            [
                'app_name' => $this->merchant->name . ' App',
                'app_short_name' => substr($this->merchant->name, 0, 12),
                'theme_color' => '#111827',
                'background_color' => '#ffffff',
                'updated_version' => 1,
            ]
        );

        $this->form->fill([
            'slug' => $this->merchant->slug,
            'app_name' => $this->branding->app_name,
            'app_short_name' => $this->branding->app_short_name,
            'theme_color' => $this->branding->theme_color,
            'background_color' => $this->branding->background_color,
            'logo_path' => $this->branding->logo_path,
            'pwa_icon_192_path' => $this->branding->pwa_icon_192_path,
            'pwa_icon_512_path' => $this->branding->pwa_icon_512_path,
            'signature_path' => $this->branding->signature_path,
        ]);
    }

    public function form(Form $form): Form
    {
        $merchantId = MerchantContext::id() ?: 0;

        // [LOCK CHECK] Cek fitur sertifikat untuk input Tanda Tangan
        $canUploadSignature = $this->merchant && $this->merchant->featureEnabled('certificate');

        return $form
            ->schema([
                Forms\Components\Section::make('App Identity')
                    ->schema([
                        Forms\Components\TextInput::make('slug')
                            ->label('Slug URL')
                            ->helperText('Contoh: kelas-konten (huruf kecil, angka, strip). Mengubah URL student login/app.')
                            ->required()
                            ->maxLength(64)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),

                        Forms\Components\TextInput::make('app_name')
                            ->label('App name')
                            ->required()
                            ->maxLength(64),

                        Forms\Components\TextInput::make('app_short_name')
                            ->label('App short name')
                            ->required()
                            ->maxLength(20),

                        Forms\Components\TextInput::make('theme_color')
                            ->label('Theme color')
                            ->helperText('Contoh: #111827')
                            ->required()
                            ->maxLength(20),

                        Forms\Components\TextInput::make('background_color')
                            ->label('Background color')
                            ->helperText('Contoh: #ffffff')
                            ->required()
                            ->maxLength(20),
                    ])->columns(2),

                Forms\Components\Section::make('Brand Assets')
                    ->schema([
                        Forms\Components\FileUpload::make('logo_path')
                            ->label('Logo (optional)')
                            ->disk('public')
                            ->directory("merchants/{$merchantId}/pwa")
                            ->visibility('public')
                            ->image()
                            ->imagePreviewHeight('120')
                            ->maxSize(2048),
                        
                        // [SIGNATURE] Disabled jika tidak punya fitur 'certificate'
                        Forms\Components\FileUpload::make('signature_path')
                            ->label('Tanda Tangan Digital (Sertifikat)')
                            ->disk('public')
                            ->directory("merchants/{$merchantId}/branding")
                            ->visibility('public')
                            ->image()
                            ->imagePreviewHeight('80')
                            ->maxSize(1024)
                            ->disabled(! $canUploadSignature)
                            ->helperText($canUploadSignature 
                                ? 'Format PNG Transparan. Akan muncul di sertifikat siswa.' 
                                : '🔒 Fitur Terkunci. Upgrade paket Merchant Anda untuk mengaktifkan fitur Sertifikat & Tanda Tangan.')
                            ->hint($canUploadSignature ? '' : 'Butuh Akses Fitur Sertifikat'),

                        Forms\Components\FileUpload::make('pwa_icon_192_path')
                            ->label('PWA Icon 192x192 (PNG)')
                            ->disk('public')
                            ->directory("merchants/{$merchantId}/pwa")
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/png'])
                            ->maxSize(1024)
                            ->required(),

                        Forms\Components\FileUpload::make('pwa_icon_512_path')
                            ->label('PWA Icon 512x512 (PNG)')
                            ->disk('public')
                            ->directory("merchants/{$merchantId}/pwa")
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/png'])
                            ->maxSize(2048)
                            ->required(),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Branding')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        // Double check saat save
        abort_unless($this->merchant && $this->merchant->featureEnabled('pwa_branding'), 403);

        $state = $this->form->getState();

        // 1. Update Slug
        $newSlug = trim((string)($state['slug'] ?? ''));
        if ($newSlug === '') {
            Notification::make()->title('Slug wajib diisi')->danger()->send();
            return;
        }

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $newSlug)) {
            Notification::make()->title('Format slug tidak valid')->danger()->send();
            return;
        }

        if ($newSlug !== $this->merchant->slug) {
            $exists = Merchant::where('slug', $newSlug)
                ->where('id', '!=', $this->merchant->id)
                ->exists();

            if ($exists) {
                Notification::make()->title('Slug sudah dipakai')->danger()->send();
                return;
            }

            $this->merchant->slug = $newSlug;
            $this->merchant->save();
        }

        // 2. Update Branding Fields
        $this->branding->app_name = $state['app_name'];
        $this->branding->app_short_name = $state['app_short_name'];
        $this->branding->theme_color = $state['theme_color'];
        $this->branding->background_color = $state['background_color'];
        $this->branding->logo_path = $state['logo_path'] ?? null;
        
        // Simpan signature hanya jika input tersedia di form state (tidak disabled)
        if (array_key_exists('signature_path', $state)) {
            $this->branding->signature_path = $state['signature_path'] ?? null;
        }
        
        $this->branding->pwa_icon_192_path = $state['pwa_icon_192_path'] ?? null;
        $this->branding->pwa_icon_512_path = $state['pwa_icon_512_path'] ?? null;

        $this->branding->updated_version = (int) ($this->branding->updated_version ?? 1) + 1;

        $this->branding->save();

        Notification::make()
            ->title('Branding updated')
            ->body('URL student sekarang: /'.$this->merchant->slug.'/login dan /'.$this->merchant->slug.'/app')
            ->success()
            ->send();
    }
}