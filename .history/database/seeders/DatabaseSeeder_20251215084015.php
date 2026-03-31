<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// Models
use App\Models\User;
use App\Models\Merchant;
use App\Models\MerchantBranding;
use App\Models\MerchantUser;
use App\Models\Course;
use App\Models\Module;
use App\Models\Lesson;
use App\Models\Membership;
use App\Models\MemberInvite;
use App\Models\MerchantFeatureEntitlement; // Pastikan model ini ada/sesuai
use App\Models\Package;
use App\Models\PackageFeatureEntitlement;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            // -----------------------------
            // 0) Super Admin
            // -----------------------------
            $super = User::updateOrCreate(
                ['email' => 'super@local.test'],
                [
                    'name' => 'Super Admin',
                    'password' => Hash::make('password123'),
                    'is_super_admin' => true,
                    'email_verified_at' => $now,
                ]
            );

            // -----------------------------
            // 1) Merchant A: Kelas Kopi
            // -----------------------------
            $ownerA = User::updateOrCreate(
                ['email' => 'owner@local.test'],
                [
                    'name' => 'Merchant Owner',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                ]
            );

            $merchantA = Merchant::updateOrCreate(
                ['slug' => 'kelas-kopi'],
                [
                    'owner_user_id' => $ownerA->id,
                    'name' => 'Kelas Kopi',
                    'status' => 'active',
                ]
            );

            // Assign role di pivot
            if (class_exists(MerchantUser::class)) {
                MerchantUser::updateOrCreate(
                    ['merchant_id' => $merchantA->id, 'user_id' => $ownerA->id],
                    ['role' => 'merchant_owner', 'status' => 'active']
                );
            }

            MerchantBranding::updateOrCreate(
                ['merchant_id' => $merchantA->id],
                [
                    'app_name' => 'Kelas Kopi App',
                    'app_short_name' => 'KelasKopi',
                    'theme_color' => '#111827',
                    'background_color' => '#ffffff',
                    'updated_version' => 1,
                    // Pastikan path ini valid atau null jika file tidak ada
                    'pwa_icon_192_path' => null, 
                    'pwa_icon_512_path' => null,
                ]
            );

            // Hard Cap Features (Merchant Level)
            // Menggunakan config sebagai acuan fitur yang tersedia
            $featureKeys = array_keys((array) config('features.keys', []));
            
            // Cek model mana yang dipakai untuk entitlement
            $entitlementModel = class_exists(\App\Models\MerchantFeatureEntitlement::class) 
                ? \App\Models\MerchantFeatureEntitlement::class 
                : \App\Models\FeatureEntitlement::class;

            foreach ($featureKeys as $key) {
                $entitlementModel::updateOrCreate(
                    ['merchant_id' => $merchantA->id, 'feature_key' => $key],
                    [
                        'status' => config("features.keys.$key.default_status", 'active'),
                        'starts_at' => null,
                        'expires_at' => null,
                        'meta' => null,
                    ]
                );
            }

            // ✅ Create Packages (Basic, Intermediate, Pro)
            // MerchantObserver mungkin sudah membuatnya otomatis, tapi kita pastikan di sini.
            $pkgA = $this->ensurePackagesExist($merchantA);

            // Course -> Module -> Lessons (published)
            $courseA = Course::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'title' => 'Belajar Kopi dari Nol'],
                [
                    'subtitle' => 'Basic sampai Pro',
                    'status' => 'published',
                    'sort_order' => 1,
                ]
            );

            $moduleA = Module::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'course_id' => $courseA->id, 'title' => 'Dasar-dasar'],
                ['sort_order' => 1]
            );

            // [FIX] Menggunakan kolom 'type' dan 'is_published' sesuai migrasi terbaru
            Lesson::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'module_id' => $moduleA->id, 'title' => 'Lesson 1 - Pengenalan'],
                [
                    'slug' => 'lesson-1-pengenalan',
                    'type' => 'video', // 'content_type' diganti 'type'
                    'video_url' => 'https://filesamples.com/samples/video/mp4/sample_640x360.mp4',
                    'duration_seconds' => 10,
                    // 'level' dihapus karena tidak ada di migrasi
                    'require_watch_full' => true,
                    'require_quiz_pass' => false,
                    'sort_order' => 1,
                    'is_published' => true, // 'status' diganti boolean
                    'is_preview' => true,
                ]
            );

            Lesson::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'module_id' => $moduleA->id, 'title' => 'Lesson 2 - Lanjutan'],
                [
                    'slug' => 'lesson-2-lanjutan',
                    'type' => 'text',
                    'content_html' => '<p>Ini adalah materi bacaan lanjutan tentang kopi.</p>',
                    'duration_seconds' => 120,
                    'require_watch_full' => true,
                    'require_quiz_pass' => false,
                    'sort_order' => 2,
                    'is_published' => true,
                    'is_preview' => false,
                ]
            );

            // -----------------------------
            // Student Demo User
            // -----------------------------
            $studentA = User::updateOrCreate(
                ['email' => 'student1@local.test'],
                [
                    'name' => 'Student 1',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                ]
            );

            if (class_exists(MerchantUser::class)) {
                MerchantUser::updateOrCreate(
                    ['merchant_id' => $merchantA->id, 'user_id' => $studentA->id],
                    ['role' => 'student', 'status' => 'active']
                );
            }

            // Membership
            $membershipData = [
                'status' => 'active',
                'started_at' => $now,
                'expires_at' => $now->copy()->addDays(30),
            ];
            if ($pkgA) {
                $membershipData['package_id'] = $pkgA->id;
            }

            Membership::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'user_id' => $studentA->id],
                $membershipData
            );

            // Invite Demo
            MemberInvite::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'email' => 'student2@local.test'],
                [
                    'token' => Str::random(48),
                    'role' => 'student',
                    'status' => 'issued',
                    'expires_at' => $now->copy()->addDays(7),
                    'package_id' => $pkgA ? $pkgA->id : null,
                ]
            );
        });

        $this->command?->info('✅ Database seeded successfully!');
    }

    private function ensurePackagesExist(Merchant $merchant)
    {
        // Pastikan tabel packages ada
        if (!Schema::hasTable('packages')) return null;

        // Buat paket Basic jika belum ada
        return Package::firstOrCreate(
            ['merchant_id' => $merchant->id, 'code' => 'basic'],
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'price' => 0,
                'status' => 'active',
                'description' => 'Paket dasar',
            ]
        );
    }
}