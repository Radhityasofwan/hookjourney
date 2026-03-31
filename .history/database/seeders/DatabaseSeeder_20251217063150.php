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
use App\Models\MerchantFeatureEntitlement; 
use App\Models\Package;
use App\Models\ChatbotKbItem; // [NEW] Chatbot KB Item
use App\Models\CourseReview;  // [NEW] Course Review
use App\Models\LessonProgress; // [NEW] Progress

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            // --- Hapus data lama (safety measure) ---
            Schema::disableForeignKeyConstraints();
            ChatbotKbItem::truncate();
            // ... (Hapus model lain jika perlu, untuk seeder yang bersih)
            Schema::enableForeignKeyConstraints();

            // -----------------------------
            // 0) Super Admin
            // -----------------------------
            User::updateOrCreate(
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
                \App\Models\MerchantUser::updateOrCreate(
                    ['merchant_id' => $merchantA->id, 'user_id' => $ownerA->id],
                    ['role' => 'merchant_owner', 'status' => 'active']
                );
            }

            MerchantBranding::updateOrCreate(
                ['merchant_id' => $merchantA->id],
                [
                    'app_name' => 'Kelas Kopi App',
                    'app_short_name' => 'KelasKopi',
                    'theme_color' => '#3b82f6', // Biru
                    'background_color' => '#ffffff',
                    'updated_version' => 1,
                ]
            );

            // Hard Cap Features (Merchant Level)
            $featureKeys = array_keys((array) config('features.keys', []));
            $entitlementModel = \App\Models\MerchantFeatureEntitlement::class; 

            foreach ($featureKeys as $key) {
                // Beri semua fitur 'active' di level Merchant (Hard Cap)
                $entitlementModel::updateOrCreate(
                    ['merchant_id' => $merchantA->id, 'feature_key' => $key],
                    ['status' => 'active']
                );
            }

            // ✅ Create Packages (Basic)
            $pkgA = $this->ensurePackagesExist($merchantA);

            // -----------------------------
            // COURSE 1: Belajar Kopi
            // -----------------------------
            $courseA = Course::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'title' => 'Belajar Kopi dari Nol'],
                [
                    'subtitle' => 'Dasar Menyeduh hingga Level Profesional',
                    'status' => 'published',
                    'sort_order' => 1,
                ]
            );

            $moduleA1 = Module::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'course_id' => $courseA->id, 'title' => 'Module 1: Pengenalan'],
                ['sort_order' => 1]
            );

            $moduleA2 = Module::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'course_id' => $courseA->id, 'title' => 'Module 2: Evaluasi & Quiz'],
                ['sort_order' => 2]
            );


            // Lessons Module 1
            $lessonA1 = Lesson::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'module_id' => $moduleA1->id, 'title' => '1. Asal Muasal Biji Kopi'],
                [
                    'type' => 'video',
                    'video_url' => 'https://filesamples.com/samples/video/mp4/sample_640x360.mp4',
                    'duration_seconds' => 300,
                    'require_watch_full' => true,
                    'sort_order' => 1,
                    'is_published' => true, 
                    'is_preview' => true,
                ]
            );

            $lessonA2 = Lesson::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'module_id' => $moduleA1->id, 'title' => '2. Teknik Roasting Dasar'],
                [
                    'type' => 'text',
                    'content_html' => '<h1>Roasting</h1><p>Teknik roasting adalah kunci. Pastikan biji kopi dipanaskan secara merata.</p>',
                    'duration_seconds' => 120,
                    'require_watch_full' => false,
                    'sort_order' => 2,
                    'is_published' => true,
                ]
            );

            // Lesson Module 2 (Quiz)
            $lessonA3 = Lesson::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'module_id' => $moduleA2->id, 'title' => '3. Quiz Final (Wajib Lulus)'],
                [
                    'type' => 'quiz',
                    'require_quiz_pass' => true,
                    'sort_order' => 3,
                    'is_published' => true,
                ]
            );

            // -----------------------------
            // CHATBOT KNOWLEDGE BASE (KB)
            // -----------------------------
            ChatbotKbItem::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'title' => 'Kebijakan Refund'],
                ['content' => 'Kelas Kopi tidak menyediakan kebijakan pengembalian dana (refund) untuk kursus yang sudah dibeli. Semua penjualan bersifat final.']
            );
            ChatbotKbItem::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'title' => 'Jam Operasional Support'],
                ['content' => 'Tim Support tersedia dari Senin - Jumat, jam 09:00 - 17:00 WIB.']
            );

            // -----------------------------
            // Student Demo User
            // -----------------------------
            $studentA = User::updateOrCreate(
                ['email' => 'student1@local.test'],
                [
                    'name' => 'Student Demo',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                    'whatsapp_number' => '6281234567890',
                    'show_whatsapp' => true, // Mengizinkan WA tampil
                ]
            );

            if (class_exists(MerchantUser::class)) {
                \App\Models\MerchantUser::updateOrCreate(
                    ['merchant_id' => $merchantA->id, 'user_id' => $studentA->id],
                    ['role' => 'student', 'status' => 'active']
                );
            }

            // Membership (Aktif, terikat paket Basic)
            $membershipData = [
                'status' => 'active',
                'started_at' => $now,
                'expires_at' => $now->copy()->addDays(30),
                'package_id' => $pkgA ? $pkgA->id : null,
            ];

            $membershipA = Membership::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'user_id' => $studentA->id],
                $membershipData
            );
            
            // SIMULASI PROGRESS: User telah menyelesaikan Lesson 1 & 2
            LessonProgress::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'user_id' => $studentA->id, 'lesson_id' => $lessonA1->id],
                ['watched_percent' => 100, 'video_completed_at' => $now, 'completed_at' => $now]
            );
            LessonProgress::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'user_id' => $studentA->id, 'lesson_id' => $lessonA2->id],
                ['watched_percent' => 100, 'video_completed_at' => $now, 'completed_at' => $now]
            );
            
            // SIMULASI REVIEW: Tambahkan review dari user lain
            $otherStudent = User::firstOrCreate(['email' => 'student_review@local.test'], ['name' => 'Ulasan Kopi', 'password' => Hash::make(Str::random(10))]);
            CourseReview::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'user_id' => $otherStudent->id, 'course_id' => $courseA->id],
                [
                    'rating' => 5,
                    'review' => 'Kelasnya sangat mantap! Saya langsung bisa bikin kopi enak.',
                    'is_visible' => true,
                ]
            );

            $this->command?->info('✅ Database seeded successfully!');
        });
    }

    private function ensurePackagesExist(Merchant $merchant)
    {
        if (!Schema::hasTable('packages')) return null;

        return \App\Models\Package::firstOrCreate(
            ['merchant_id' => $merchant->id, 'code' => 'basic'],
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'price' => 150000,
                'status' => 'active',
                'description' => 'Paket dasar dengan akses materi penuh.',
            ]
        );
    }
}