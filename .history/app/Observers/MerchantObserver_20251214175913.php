<?php

namespace App\Observers;

use App\Models\Merchant;
use App\Models\Package;

class MerchantObserver
{
    /**
     * Handle the Merchant "created" event.
     */
    public function created(Merchant $merchant): void
    {
        $this->seedDefaultPackages($merchant);
    }

    /**
     * Handle the Merchant "saved" event (optional, backup check).
     */
    public function saved(Merchant $merchant): void
    {
        // Opsional: Cek jika packages kosong, seed ulang.
        if ($merchant->packages()->count() === 0) {
            $this->seedDefaultPackages($merchant);
        }
    }

    protected function seedDefaultPackages(Merchant $merchant): void
    {
        // Definisi Paket Default Standard
        $defaults = [
            [
                'name' => 'Basic',
                'code' => 'basic',
                'description' => 'Paket dasar untuk memulai belajar.',
                'price' => 0,
                'status' => 'active',
            ],
            [
                'name' => 'Intermediate',
                'code' => 'intermediate',
                'description' => 'Paket menengah dengan fitur tambahan.',
                'price' => 100000,
                'status' => 'active',
            ],
            [
                'name' => 'Pro',
                'code' => 'pro',
                'description' => 'Akses penuh ke seluruh materi dan fitur.',
                'price' => 250000,
                'status' => 'active',
            ],
        ];

        foreach ($defaults as $data) {
            // Gunakan updateOrCreate berdasarkan code agar tidak duplikat jika dijalankan berulang
            $merchant->packages()->updateOrCreate(
                ['code' => $data['code']], // Kunci pencarian unik per merchant
                $data
            );
        }
    }
}