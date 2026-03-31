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
use App\Models\FeatureEntitlement;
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

            MerchantUser::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'user_id' => $ownerA->id],
                [
                    'role' => 'merchant_owner',
                    'status' => 'active',
                ]
            );

            MerchantBranding::updateOrCreate(
                ['merchant_id' => $merchantA->id],
                [
                    'app_name' => 'Kelas Kopi App',
                    'app_short_name' => 'KelasKopi',
                    'theme_color' => '#111827',
                    'background_color' => '#ffffff',
                    'updated_version' => 1,
                    'pwa_icon_192_path' => "merchants/{$merchantA->id}/pwa/icon-192.png",
                    'pwa_icon_512_path' => "merchants/{$merchantA->id}/pwa/icon-512.png",
                ]
            );

            // Feature entitlements (merchant-level baseline)
            $featureKeys = array_keys((array) config('features.keys', []));
            foreach ($featureKeys as $key) {
                FeatureEntitlement::updateOrCreate(
                    ['merchant_id' => $merchantA->id, 'feature_key' => $key],
                    [
                        'status' => config("features.keys.$key.default_status", 'active'),
                        'starts_at' => null,
                        'expires_at' => null,
                        'meta' => null,
                    ]
                );
            }

            // ✅ CREATE PACKAGE(S) for Merchant A (so dropdown not empty)
            $pkgA = $this->seedDefaultPackageForMerchant($merchantA, 'Basic', $now);

            // ✅ Package feature entitlements (optional) - safe if table exists
            $this->seedPackageFeatureEntitlements($pkgA, $featureKeys);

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
                [
                    'sort_order' => 1,
                ]
            );

            Lesson::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'module_id' => $moduleA->id, 'title' => 'Lesson 1 - Pengenalan'],
                [
                    'content_type' => 'video',
                    'video_url' => 'https://filesamples.com/samples/video/mp4/sample_640x360.mp4',
                    'duration_seconds' => 10,
                    'level' => 'basic',
                    'require_watch_full' => true,
                    'require_quiz_pass' => false,
                    'sort_order' => 1,
                    'status' => 'published',
                ]
            );

            Lesson::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'module_id' => $moduleA->id, 'title' => 'Lesson 2 - Lanjutan'],
                [
                    'content_type' => 'text',
                    'content_html' => 'Materi lanjutan.',
                    'duration_seconds' => null,
                    'level' => 'basic',
                    'require_watch_full' => true,
                    'require_quiz_pass' => false,
                    'sort_order' => 2,
                    'status' => 'published',
                ]
            );

            // Student demo user (langsung active membership)
            $studentA = User::updateOrCreate(
                ['email' => 'student1@local.test'],
                [
                    'name' => 'Student 1',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                ]
            );

            MerchantUser::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'user_id' => $studentA->id],
                [
                    'role' => 'student',
                    'status' => 'active',
                ]
            );

            $membershipValues = [
                'status' => 'active',
                'started_at' => $now,
                'expires_at' => $now->copy()->addDays(30),
            ];

            // ✅ attach package_id to membership if column exists
            if (Schema::hasColumn('memberships', 'package_id') && $pkgA) {
                $membershipValues['package_id'] = $pkgA->id;
            }

            Membership::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'user_id' => $studentA->id],
                $membershipValues
            );

            // Invite-only demo (belum di-accept)
            $inviteValues = [
                'token' => Str::random(48),
                'role' => 'student',
                'status' => 'issued',
                'expires_at' => $now->copy()->addDays(7),
                'accepted_at' => null,
            ];

            // ✅ attach package_id to invite if column exists
            if (Schema::hasColumn('member_invites', 'package_id') && $pkgA) {
                $inviteValues['package_id'] = $pkgA->id;
            }

            MemberInvite::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'email' => 'student2@local.test'],
                $inviteValues
            );

            // -----------------------------
            // 2) Merchant B: Kelas Teh
            // -----------------------------
            $ownerB = User::updateOrCreate(
                ['email' => 'ownerb@local.test'],
                [
                    'name' => 'Owner B',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                ]
            );

            $merchantB = Merchant::updateOrCreate(
                ['slug' => 'kelas-teh'],
                [
                    'owner_user_id' => $ownerB->id,
                    'name' => 'Kelas Teh',
                    'status' => 'active',
                ]
            );

            MerchantUser::updateOrCreate(
                ['merchant_id' => $merchantB->id, 'user_id' => $ownerB->id],
                [
                    'role' => 'merchant_owner',
                    'status' => 'active',
                ]
            );

            MerchantBranding::updateOrCreate(
                ['merchant_id' => $merchantB->id],
                [
                    'app_name' => 'Kelas Teh App',
                    'app_short_name' => 'KelasTeh',
                    'theme_color' => '#111827',
                    'background_color' => '#ffffff',
                    'updated_version' => 1,
                ]
            );

            foreach ($featureKeys as $key) {
                FeatureEntitlement::updateOrCreate(
                    ['merchant_id' => $merchantB->id, 'feature_key' => $key],
                    [
                        'status' => config("features.keys.$key.default_status", 'active'),
                        'starts_at' => null,
                        'expires_at' => null,
                        'meta' => null,
                    ]
                );
            }

            // ✅ package for merchant B
            $pkgB = $this->seedDefaultPackageForMerchant($merchantB, 'Basic', $now);
            $this->seedPackageFeatureEntitlements($pkgB, $featureKeys);

            Course::updateOrCreate(
                ['merchant_id' => $merchantB->id, 'title' => 'Belajar Teh'],
                [
                    'subtitle' => 'Dasar',
                    'status' => 'published',
                    'sort_order' => 1,
                ]
            );
        });

        $this->command?->info('✅ DatabaseSeeder done: super admin + 2 merchants + packages + demo course + memberships + invites + feature entitlements');
    }

    private function seedDefaultPackageForMerchant(Merchant $merchant, string $name, $now): ?Package
    {
        if (!Schema::hasTable('packages')) {
            return null;
        }

        $where = [];
        if (Schema::hasColumn('packages', 'merchant_id')) {
            $where['merchant_id'] = $merchant->id;
        }
        if (Schema::hasColumn('packages', 'name')) {
            $where['name'] = $name;
        } else {
            // fallback: kalau tidak ada kolom name, tidak bisa seed aman
            return null;
        }

        $values = [];

        if (Schema::hasColumn('packages', 'slug')) {
            $values['slug'] = Str::slug($name);
        }
        if (Schema::hasColumn('packages', 'description')) {
            $values['description'] = "Default package {$name} untuk {$merchant->name}.";
        }
        if (Schema::hasColumn('packages', 'price')) {
            $values['price'] = 0;
        }
        if (Schema::hasColumn('packages', 'status')) {
            $values['status'] = 'active';
        }
        if (Schema::hasColumn('packages', 'meta')) {
            $values['meta'] = ['seeded' => true];
        }

        return Package::updateOrCreate($where, $values);
    }

    private function seedPackageFeatureEntitlements(?Package $package, array $featureKeys): void
    {
        if (!$package) return;
        if (!Schema::hasTable('package_feature_entitlements')) return;

        foreach ($featureKeys as $key) {
            PackageFeatureEntitlement::updateOrCreate(
                ['package_id' => $package->id, 'feature_key' => $key],
                [
                    'status' => config("features.keys.$key.default_status", 'inactive'),
                    'starts_at' => null,
                    'expires_at' => null,
                    'meta' => null,
                ]
            );
        }
    }
}
