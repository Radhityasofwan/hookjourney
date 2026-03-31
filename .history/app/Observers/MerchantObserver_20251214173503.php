<?php

namespace App\Observers;

use App\Models\Merchant;
use App\Models\Package;
use Illuminate\Support\Facades\Schema;

class MerchantObserver
{
    public function created(Merchant $merchant): void
    {
        $this->seedDefaultPackagesIfMissing($merchant);
    }

    public function updated(Merchant $merchant): void
    {
        // optional: kalau mau tetap memastikan paket default selalu ada
        $this->seedDefaultPackagesIfMissing($merchant);
    }

    protected function seedDefaultPackagesIfMissing(Merchant $merchant): void
    {
        if (!Schema::hasColumn('packages', 'merchant_id')) {
            return;
        }

        $defaults = [
            ['code' => 'basic', 'name' => 'Basic', 'title' => 'Basic'],
            ['code' => 'intermediate', 'name' => 'Intermediate', 'title' => 'Intermediate'],
            ['code' => 'pro', 'name' => 'Pro', 'title' => 'Pro'],
        ];

        foreach ($defaults as $p) {
            $q = Package::query()->where('merchant_id', $merchant->id);

            if (Schema::hasColumn('packages', 'code')) {
                $q->where('code', $p['code']);
            } else {
                $q->where('name', $p['name']);
            }

            $exists = $q->exists();
            if ($exists) continue;

            $data = [
                'merchant_id' => $merchant->id,
                'name' => $p['name'],
            ];

            if (Schema::hasColumn('packages', 'title')) $data['title'] = $p['title'];
            if (Schema::hasColumn('packages', 'code')) $data['code'] = $p['code'];
            if (Schema::hasColumn('packages', 'slug')) $data['slug'] = $p['code'];
            if (Schema::hasColumn('packages', 'status')) $data['status'] = 'active';
            if (Schema::hasColumn('packages', 'price')) $data['price'] = 0;

            Package::create($data);
        }
    }
}
