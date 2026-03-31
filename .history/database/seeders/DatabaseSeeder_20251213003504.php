<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
                    // icons path (optional) — file boleh belum ada
                    'pwa_icon_192_path' => "merchants/{$merchantA->id}/pwa/icon-192.png",
                    'pwa_icon_512_path' => "merchants/{$merchantA->id}/pwa/icon-512.png",
                ]
            );

            // Feature entitlements (merchant-level)
            $featureKeys = array_keys(config('features.keys', []));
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

            // Student demo user (langsung active membership) - cocok untuk test gating cepat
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

            Membership::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'user_id' => $studentA->id],
                [
                    'status' => 'active',
                    'started_at' => $now,
                    'expires_at' => $now->copy()->addDays(30),
                ]
            );

            // Invite-only demo (belum di-accept) untuk test flow token
            MemberInvite::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'email' => 'student2@local.test'],
                [
                    'token' => Str::random(48),
                    'role' => 'student',
                    'expires_at' => $now->copy()->addDays(7),
                    'accepted_at' => null,
                ]
            );

            // -----------------------------
            // 2) Merchant B: Kelas Teh (untuk test isolasi tenant)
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

            Course::updateOrCreate(
                ['merchant_id' => $merchantB->id, 'title' => 'Belajar Teh'],
                [
                    'subtitle' => 'Dasar',
                    'status' => 'published',
                    'sort_order' => 1,
                ]
            );
        });

        $this->command?->info('✅ DatabaseSeeder done: super admin + 2 merchants + demo course + memberships + invites + feature entitlements');
    }
}
