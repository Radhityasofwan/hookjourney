<?php

namespace App\Support;

use App\Models\Merchant;
use App\Models\Package;
use Illuminate\Support\Str;

class PackageProvisioner
{
    public static function ensureDefaultsForMerchant(Merchant $merchant): void
    {
        // Kamu bisa taruh definisi default di config juga kalau mau.
        $defaults = [
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'description' => "Default package Basic untuk {$merchant->name}.",
                'price' => 0,
                'status' => 'active',
            ],
            [
                'name' => 'Intermediate',
                'slug' => 'intermediate',
                'description' => "Default package Intermediate untuk {$merchant->name}.",
                'price' => 0,
                'status' => 'active',
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'description' => "Default package Pro untuk {$merchant->name}.",
                'price' => 0,
                'status' => 'active',
            ],
        ];

        foreach ($defaults as $p) {
            Package::updateOrCreate(
                [
                    'merchant_id' => $merchant->id,
                    'slug' => $p['slug'],
                ],
                [
                    'name' => $p['name'],
                    'description' => $p['description'],
                    'price' => $p['price'],
                    'status' => $p['status'],
                    'meta' => ['seeded' => true],
                ]
            );
        }
    }
}
