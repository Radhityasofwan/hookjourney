<?php

namespace App\Filament\Merchant\Pages;

use App\Models\Merchant;
use App\Models\MerchantBranding;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;

class BrandingSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-paint-brush';
    protected static ?string $navigationLabel = 'Branding PWA';
    protected static ?string $navigationGroup = 'Settings';
    protected static string $view = 'filament.merchant.pages.branding-settings';

    public ?array $data = [];

    protected function getMerchantId(): int
    {
        $id = MerchantContext::id();
        if ($id) return (int) $id;

        // fallback aman (kalau context belum terset)
        $user = auth()->user();
        $mu = $user?->merchantUsers()?->first();
        return (int) ($mu?->merchant_id ?? 0);
    }

    public function mount(): void
    {
        $merchantId = $this->getMerchantId();
        $merchant = Merchant::findOrFail($merchantId);

        $branding = MerchantBranding::firstOrCreate(
            ['merchant_id' => $merchant->id],
            [
                'app_name' => $merchant->name,
                'app_short_name' => substr($merchant->name, 0, 12),
                'theme_color' => '#111827',
                'background_color' => '#ffffff',
                'updated_version' => 1,
            ]
        );

        $this->form->fill([
            'app_name' => $branding->app_name,
            'app_short_name' => $branding->app_short_name,
            'theme_color' => $branding->theme_color,
            'background_color' => $branding->background_color,
            'logo_path' => $branding->logo_path,
            'pwa_icon_192_path' => $branding->pwa_icon_192_path,
            'pwa_icon_512_path' => $branding->pwa_icon_512_path,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Branding')
                    ->schema([
                        Forms\Components\TextInput::make('app_name')
                            ->label('Nama App')
                            ->required()
                            ->maxLength(60),

                        Forms\Components\TextInput::make('app_short_name')
                            ->label('Short Name')
                            ->required()
                            ->maxLength(12)
                            ->helperText('Dipakai di homescreen PWA.'),

                        Forms\Components\TextInput::make('theme_color')
                            ->label('Theme Color')
                            ->default('#111827'),

                        Forms\Components\TextInput::make('background_color')
                            ->label('Background Color')
                            ->default('#ffffff'),
                    ])->columns(2),

                Forms\Components\Section::make('Assets')
                    ->schema([
                        Forms\Components\FileUpload::make('logo_path')
                            ->label('Logo (opsional)')
                            ->disk('public')
                            ->directory(fn () => 'merchants/'.$this->getMerchantId().'/pwa')
                            ->visibility('public')
                            ->image()
                            ->imageEditor()
                            ->maxSize(2048)
                            ->helperText('Disarankan PNG/SVG raster (PNG).'),

                        Forms\Components\FileUpload::make('pwa_icon_192_path')
                            ->label('PWA Icon 192x192 (PNG)')
                            ->disk('public')
                            ->directory(fn () => 'merchants/'.$this->getMerchantId().'/pwa')
                            ->visibility('public')
                            ->image()
                            ->imageEditor()
                            ->maxSize(2048)
                            ->required(),

                        Forms\Components\FileUpload::make('pwa_icon_512_path')
                            ->label('PWA Icon 512x512 (PNG)')
                            ->disk('public')
                            ->directory(fn () => 'merchants/'.$this->getMerchantId().'/pwa')
                            ->visibility('public')
                            ->image()
                            ->imageEditor()
                            ->maxSize(4096)
                            ->required(),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $merchantId = $this->getMerchantId();
        $branding = MerchantBranding::where('merchant_id', $merchantId)->firstOrFail();

        $data = $this->form->getState();

        // Hapus file lama jika diganti (biar rapi)
        foreach (['logo_path','pwa_icon_192_path','pwa_icon_512_path'] as $k) {
            if (!empty($data[$k]) && $branding->{$k} && $branding->{$k} !== $data[$k]) {
                Storage::disk('public')->delete($branding->{$k});
            }
        }

        $branding->fill([
            'app_name' => $data['app_name'],
            'app_short_name' => $data['app_short_name'],
            'theme_color' => $data['theme_color'] ?: '#111827',
            'background_color' => $data['background_color'] ?: '#ffffff',
            'logo_path' => $data['logo_path'] ?? null,
            'pwa_icon_192_path' => $data['pwa_icon_192_path'] ?? null,
            'pwa_icon_512_path' => $data['pwa_icon_512_path'] ?? null,
        ]);

        // ✅ bump version agar manifest refresh
        $branding->updated_version = ((int) $branding->updated_version) + 1;

        $branding->save();

        Notification::make()
            ->title('Branding tersimpan')
            ->body('Manifest PWA akan ikut ter-refresh (version bumped).')
            ->success()
            ->send();
    }
}
