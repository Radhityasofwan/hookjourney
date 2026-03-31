<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

use App\Models\User;
use App\Models\Merchant;
use App\Models\MerchantBranding;
use App\Models\Course;
use App\Models\Module;
use App\Models\Lesson;
use App\Models\Membership;
use App\Models\MerchantFeatureEntitlement;
use App\Models\Package;
use App\Models\ChatbotKbItem;
use App\Models\CourseReview;
use App\Models\LessonProgress;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            // ------------------------------------------------------------
            // 0) CLEAN (aman)
            // ------------------------------------------------------------
            $this->safeTruncate([
                'chatbot_kb_items',
                'chatbot_logs',
                'chatbot_messages',

                'lesson_comments',
                'lesson_assets',
                'course_reviews',
                'lesson_progress',
                'quiz_questions',
                'quiz_options',
                'quiz_attempts',
                'quiz_attempt_answers',
                'certificates',
                'certificate_templates',

                'landing_pages',
                'landing_page_items',
                'landing_contents',
                'exchange_rates',
                'nilai_tukar',

                'merchant_feature_entitlements',
                'package_feature_entitlements',

                'member_invites',
                'merchant_users',
            ]);

            // ------------------------------------------------------------
            // 1) SUPER ADMIN
            // ------------------------------------------------------------
            User::updateOrCreate(
                ['email' => 'super@local.test'],
                [
                    'name' => 'Super Admin',
                    'password' => Hash::make('password123'),
                    'is_super_admin' => true,
                    'email_verified_at' => $now,
                ]
            );

            // ------------------------------------------------------------
            // 2) MERCHANT + STAFF (menu Pengguna)
            // ------------------------------------------------------------
            $owner = User::updateOrCreate(
                ['email' => 'owner@local.test'],
                [
                    'name' => 'Raka (Owner)',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                ]
            );

            $admin = User::updateOrCreate(
                ['email' => 'admin@local.test'],
                [
                    'name' => 'Dina (Admin)',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                ]
            );

            $staff = User::updateOrCreate(
                ['email' => 'staff@local.test'],
                [
                    'name' => 'Bayu (Staff)',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                ]
            );

            // status merchant aman (kalau ada CHECK)
            $merchantStatus = $this->enumValue('merchants', 'status', ['active', 'enabled', 'published', 'live'], 'active');

            $merchant = Merchant::updateOrCreate(
                ['slug' => 'kelas-kopi'],
                [
                    'owner_user_id' => $owner->id,
                    'name' => 'Kelas Kopi',
                    'status' => $merchantStatus,
                ]
            );

            // Merchant users (AUTO-pick enum role/status yang valid di SQLite)
            $this->seedMerchantUsersSafe($merchant->id, [
                ['user_id' => $owner->id, 'role_candidates' => ['owner', 'merchant_owner', 'supervisor', 'admin']],
                ['user_id' => $admin->id, 'role_candidates' => ['admin', 'merchant_admin', 'manager', 'staff']],
                ['user_id' => $staff->id, 'role_candidates' => ['staff', 'merchant_staff', 'operator', 'admin']],
            ]);

            // Branding / PWA menu
            if (class_exists(MerchantBranding::class)) {
                MerchantBranding::updateOrCreate(
                    ['merchant_id' => $merchant->id],
                    [
                        'app_name' => 'Kelas Kopi App',
                        'app_short_name' => 'KelasKopi',
                        'theme_color' => '#3b82f6',
                        'background_color' => '#ffffff',
                        'updated_version' => 3,
                    ]
                );
            }

            // ------------------------------------------------------------
            // 3) MERCHANT FEATURE ENTITLEMENTS (ikut config default_status)
            // ------------------------------------------------------------
            $this->seedMerchantEntitlementsFromConfig($merchant);

            // ------------------------------------------------------------
            // 4) PACKAGES: basic / intermediate / pro
            // ------------------------------------------------------------
            [$pkgBasic, $pkgInter, $pkgPro] = $this->ensurePackages3Tiers($merchant);

            // ------------------------------------------------------------
            // 5) PACKAGE FEATURE ENTITLEMENTS (tiering makin mahal makin banyak)
            // ------------------------------------------------------------
            $this->seedPackageFeatureEntitlements3TiersIfSupported($merchant, $pkgBasic, $pkgInter, $pkgPro);

            // ------------------------------------------------------------
            // 6) COURSES / MODULES / LESSONS (realistic)
            // ------------------------------------------------------------
            $courseStatusPublished = $this->enumValue('courses', 'status', ['published', 'active', 'live'], 'published');

            $course1 = Course::updateOrCreate(
                ['merchant_id' => $merchant->id, 'title' => 'Belajar Kopi dari Nol'],
                [
                    'subtitle' => 'Dasar Menyeduh sampai memahami rasa',
                    'status' => $courseStatusPublished,
                    'sort_order' => 1,
                ]
            );

            $m11 = Module::updateOrCreate(
                ['merchant_id' => $merchant->id, 'course_id' => $course1->id, 'title' => 'Module 1: Dasar Kopi'],
                ['sort_order' => 1]
            );
            $m12 = Module::updateOrCreate(
                ['merchant_id' => $merchant->id, 'course_id' => $course1->id, 'title' => 'Module 2: Evaluasi & Quiz'],
                ['sort_order' => 2]
            );

            $lessonTypeVideo = $this->enumValue('lessons', 'type', ['video', 'stream', 'mp4'], 'video');
            $lessonTypeText  = $this->enumValue('lessons', 'type', ['text', 'article', 'html'], 'text');
            $lessonTypeQuiz  = $this->enumValue('lessons', 'type', ['quiz', 'assessment', 'test'], 'quiz');

            $l111 = Lesson::updateOrCreate(
                ['merchant_id' => $merchant->id, 'module_id' => $m11->id, 'title' => '1. Asal Muasal Biji Kopi'],
                [
                    'type' => $lessonTypeVideo,
                    'video_url' => 'https://filesamples.com/samples/video/mp4/sample_640x360.mp4',
                    'duration_seconds' => 420,
                    'require_watch_full' => true,
                    'sort_order' => 1,
                    'is_published' => true,
                    'is_preview' => true,
                ]
            );

            $l112 = Lesson::updateOrCreate(
                ['merchant_id' => $merchant->id, 'module_id' => $m11->id, 'title' => '2. Roast Level: Light vs Medium vs Dark'],
                [
                    'type' => $lessonTypeText,
                    'content_html' => '<h2>Roast Level</h2><p>Light: lebih asam & floral. Medium: balance. Dark: pahit & bold.</p>',
                    'duration_seconds' => 180,
                    'require_watch_full' => false,
                    'sort_order' => 2,
                    'is_published' => true,
                ]
            );

            $l121 = Lesson::updateOrCreate(
                ['merchant_id' => $merchant->id, 'module_id' => $m12->id, 'title' => '3. Quiz Final (Wajib Lulus)'],
                [
                    'type' => $lessonTypeQuiz,
                    'require_quiz_pass' => true,
                    'sort_order' => 3,
                    'is_published' => true,
                ]
            );

            $course2 = Course::updateOrCreate(
                ['merchant_id' => $merchant->id, 'title' => 'Manual Brew: V60 & Aeropress'],
                [
                    'subtitle' => 'Praktik teknik seduh harian (ringkas & jelas)',
                    'status' => $courseStatusPublished,
                    'sort_order' => 2,
                ]
            );

            $m21 = Module::updateOrCreate(
                ['merchant_id' => $merchant->id, 'course_id' => $course2->id, 'title' => 'Module 1: Setup & Tools'],
                ['sort_order' => 1]
            );

            $l211 = Lesson::updateOrCreate(
                ['merchant_id' => $merchant->id, 'module_id' => $m21->id, 'title' => '1. Tools yang Wajib Punya'],
                [
                    'type' => $lessonTypeVideo,
                    'video_url' => 'https://filesamples.com/samples/video/mp4/sample_640x360.mp4',
                    'duration_seconds' => 240,
                    'require_watch_full' => true,
                    'sort_order' => 1,
                    'is_published' => true,
                ]
            );

            $l212 = Lesson::updateOrCreate(
                ['merchant_id' => $merchant->id, 'module_id' => $m21->id, 'title' => '2. Ratio, Grind, dan Timing'],
                [
                    'type' => $lessonTypeText,
                    'content_html' => '<p>Mulai dari ratio 1:15. Adjust grind untuk kontrol ekstraksi.</p>',
                    'duration_seconds' => 120,
                    'sort_order' => 2,
                    'is_published' => true,
                ]
            );

            // ------------------------------------------------------------
            // 7) CHATBOT KB (natural)
            // ------------------------------------------------------------
            if (class_exists(ChatbotKbItem::class)) {
                ChatbotKbItem::updateOrCreate(
                    ['merchant_id' => $merchant->id, 'title' => 'Jam Operasional Support'],
                    ['content' => 'Support tersedia Senin–Jumat, 09:00–17:00 WIB.']
                );
                ChatbotKbItem::updateOrCreate(
                    ['merchant_id' => $merchant->id, 'title' => 'Akses Kelas & Masa Aktif'],
                    ['content' => 'Akses mengikuti paket aktif. Jika masa aktif habis, akses premium akan terkunci sampai diperpanjang.']
                );
                ChatbotKbItem::updateOrCreate(
                    ['merchant_id' => $merchant->id, 'title' => 'Sertifikat'],
                    ['content' => 'Sertifikat tersedia untuk paket Pro setelah menyelesaikan seluruh materi & lulus quiz yang diwajibkan.']
                );
            }
            // pakai user yang pasti sudah ada (owner/admin)
            $this->seedChatbotLogsIfSupported($merchant, $owner->id);

            // ------------------------------------------------------------
            // 8) LANDING PAGE CONTENT
            // ------------------------------------------------------------
            $this->seedLandingContentIfSupported($merchant, $now);

            // ------------------------------------------------------------
            // 9) NILAI TUKAR / EXCHANGE RATES
            // ------------------------------------------------------------
            $this->seedExchangeRatesIfSupported($merchant, $now);

            // ------------------------------------------------------------
            // 10) STUDENTS: basic / intermediate / pro
            // ------------------------------------------------------------
            $studentBasic = User::updateOrCreate(
                ['email' => 'student-basic@local.test'],
                [
                    'name' => 'Salsa (Basic)',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                    'whatsapp_number' => '628111111111',
                    'show_whatsapp' => true,
                ]
            );

            $studentInter = User::updateOrCreate(
                ['email' => 'student-intermediate@local.test'],
                [
                    'name' => 'Fajar (Intermediate)',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                    'whatsapp_number' => '628222222222',
                    'show_whatsapp' => true,
                ]
            );

            $studentPro = User::updateOrCreate(
                ['email' => 'student-pro@local.test'],
                [
                    'name' => 'Nadia (Pro)',
                    'password' => Hash::make('password123'),
                    'email_verified_at' => $now,
                    'whatsapp_number' => '628333333333',
                    'show_whatsapp' => true,
                ]
            );

            // Merchant users untuk student (safe enum)
            $this->seedMerchantUsersSafe($merchant->id, [
                ['user_id' => $studentBasic->id, 'role_candidates' => ['student', 'member', 'user']],
                ['user_id' => $studentInter->id, 'role_candidates' => ['student', 'member', 'user']],
                ['user_id' => $studentPro->id, 'role_candidates' => ['student', 'member', 'user']],
            ]);

            // Membership + package (safe status)
            $membershipStatus = $this->enumValue('memberships', 'status', ['active', 'enabled'], 'active');
            $this->seedMembership($merchant, $studentBasic, $pkgBasic, $now, 30, $membershipStatus);
            $this->seedMembership($merchant, $studentInter, $pkgInter, $now, 30, $membershipStatus);
            $this->seedMembership($merchant, $studentPro, $pkgPro, $now, 30, $membershipStatus);

            // ------------------------------------------------------------
            // 11) STUDENT DATA
            // ------------------------------------------------------------
            LessonProgress::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $studentBasic->id, 'lesson_id' => $l111->id],
                ['watched_percent' => 45, 'created_at' => $now, 'updated_at' => $now]
            );

            LessonProgress::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $studentInter->id, 'lesson_id' => $l111->id],
                ['watched_percent' => 100, 'video_completed_at' => $now->copy()->subDays(2), 'completed_at' => $now->copy()->subDays(2)]
            );
            LessonProgress::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $studentInter->id, 'lesson_id' => $l112->id],
                ['watched_percent' => 100, 'completed_at' => $now->copy()->subDays(1)]
            );
            LessonProgress::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $studentInter->id, 'lesson_id' => $l211->id],
                ['watched_percent' => 30]
            );

            LessonProgress::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $studentPro->id, 'lesson_id' => $l111->id],
                ['watched_percent' => 100, 'video_completed_at' => $now->copy()->subDays(5), 'completed_at' => $now->copy()->subDays(5)]
            );
            LessonProgress::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $studentPro->id, 'lesson_id' => $l112->id],
                ['watched_percent' => 100, 'completed_at' => $now->copy()->subDays(4)]
            );
            LessonProgress::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $studentPro->id, 'lesson_id' => $l121->id],
                ['watched_percent' => 100, 'completed_at' => $now->copy()->subDays(3)]
            );

            $this->seedLessonCommentsIfSupported($merchant, $l112->id, $studentInter->id, $now->copy()->subDays(1), [
                'Aku masih bingung bedanya aftertaste dan acidity, ada tips latihan?'
            ]);
            $this->seedLessonCommentsIfSupported($merchant, $l112->id, $studentPro->id, $now->copy()->subDays(2), [
                'Kalau roast medium tapi terasa pahit, biasanya variabel apa yang harus dicek dulu?'
            ]);

            $this->seedLessonAssetsIfSupported($merchant, $l112->id, $now, [
                [
                    'title' => 'Cheat Sheet Roast Level (PDF)',
                    'file_path' => 'seed/demo/cheatsheet-roast-level.pdf',
                    'mime_type' => 'application/pdf',
                    'size_bytes' => 182400,
                ],
                [
                    'title' => 'Brew Ratio Quick Guide (PNG)',
                    'file_path' => 'seed/demo/brew-ratio-guide.png',
                    'mime_type' => 'image/png',
                    'size_bytes' => 86400,
                ],
            ]);

            $this->seedQuizScenarioIfSupported($merchant, $l121->id, $studentInter->id, $studentPro->id, $now);
            $this->seedCertificateIfSupported($merchant, $course1->id, $studentPro->id, $now->copy()->subDays(2));

            if (class_exists(CourseReview::class)) {
                CourseReview::updateOrCreate(
                    ['merchant_id' => $merchant->id, 'user_id' => $studentInter->id, 'course_id' => $course1->id],
                    [
                        'rating' => 5,
                        'review' => 'Materinya rapi dan enak diikuti. Paling suka bagian roast level.',
                        'is_visible' => true,
                    ]
                );

                CourseReview::updateOrCreate(
                    ['merchant_id' => $merchant->id, 'user_id' => $studentPro->id, 'course_id' => $course2->id],
                    [
                        'rating' => 4,
                        'review' => 'Praktis, tapi pengen ada contoh grind size lebih banyak.',
                        'is_visible' => true,
                    ]
                );
            }

            $this->seedMemberInvitesIfSupported($merchant, $pkgInter?->id, $now);

            $this->command?->info('✅ Seed complete (enum-safe for SQLite constraints).');
        });
    }

    // ============================================================
    // FIX UTAMA: Merchant users role/status yang aman untuk CHECK constraint
    // ============================================================

    private function seedMerchantUsersSafe(int $merchantId, array $rows): void
    {
        if (!Schema::hasTable('merchant_users')) return;

        $statusActive = $this->enumValue('merchant_users', 'status', ['active', 'enabled', 'verified', 'on'], 'active');

        foreach ($rows as $r) {
            $userId = (int) $r['user_id'];
            $role = $this->enumValue('merchant_users', 'role', $r['role_candidates'] ?? ['student'], ($r['role_candidates'][0] ?? 'student'));

            DB::table('merchant_users')->updateOrInsert(
                [
                    'merchant_id' => $merchantId,
                    'user_id' => $userId,
                ],
                array_filter([
                    'role' => $role,
                    'status' => $statusActive,
                    'updated_at' => now(),
                    'created_at' => now(),
                ], fn ($v) => $v !== null)
            );
        }
    }

    // ============================================================
    // PACKAGES (3 Tiers)
    // ============================================================

    private function ensurePackages3Tiers(Merchant $merchant): array
    {
        if (!Schema::hasTable('packages')) return [null, null, null];

        $pkgStatus = $this->enumValue('packages', 'status', ['active', 'enabled', 'published'], 'active');

        $basic = Package::firstOrCreate(
            ['merchant_id' => $merchant->id, 'code' => 'basic'],
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'price' => 149000,
                'status' => $pkgStatus,
                'description' => 'Akses course + video streaming.',
            ]
        );

        $inter = Package::firstOrCreate(
            ['merchant_id' => $merchant->id, 'code' => 'intermediate'],
            [
                'name' => 'Intermediate',
                'slug' => 'intermediate',
                'price' => 249000,
                'status' => $pkgStatus,
                'description' => 'Basic + diskusi + download materi + quiz.',
            ]
        );

        $pro = Package::firstOrCreate(
            ['merchant_id' => $merchant->id, 'code' => 'pro'],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'price' => 349000,
                'status' => $pkgStatus,
                'description' => 'Semua fitur student + sertifikat + chatbot AI.',
            ]
        );

        return [$basic, $inter, $pro];
    }

    private function seedPackageFeatureEntitlements3TiersIfSupported(
        Merchant $merchant,
        ?Package $basic,
        ?Package $inter,
        ?Package $pro
    ): void {
        if (!$basic || !$inter || !$pro) return;
        $table = 'package_feature_entitlements';
        if (!Schema::hasTable($table)) return;

        // Wajib minimal ada package_id + feature_key
        if (!Schema::hasColumn($table, 'package_id') || !Schema::hasColumn($table, 'feature_key')) return;

        $statusActive = $this->enumValue('package_feature_entitlements', 'status', ['active', 'enabled', 'on'], 'active');
        $statusInactive = $this->enumValue('package_feature_entitlements', 'status', ['inactive', 'disabled', 'off'], 'inactive');

        $features = (array) config('features.keys', []);
        $studentKeys = [];
        foreach ($features as $k => $meta) {
            if (($meta['target'] ?? null) === 'student') $studentKeys[] = $k;
        }

        $basicOn = ['course.access', 'video.streaming'];
        $interOn = array_values(array_unique(array_merge($basicOn, ['lesson_comments', 'download_assets', 'quiz'])));
        $proOn   = $studentKeys;

        foreach ($studentKeys as $key) {
            $this->upsertPackageFeature($merchant->id, $basic->id, $key, in_array($key, $basicOn, true) ? $statusActive : $statusInactive);
            $this->upsertPackageFeature($merchant->id, $inter->id, $key, in_array($key, $interOn, true) ? $statusActive : $statusInactive);
            $this->upsertPackageFeature($merchant->id, $pro->id, $key, in_array($key, $proOn, true) ? $statusActive : $statusInactive);
        }
    }

    private function upsertPackageFeature(int $merchantId, int $packageId, string $key, string $status): void
        {
            $table = 'package_feature_entitlements';
            if (!Schema::hasTable($table)) return;

            // Build "where keys" sesuai kolom yang benar-benar ada
            $where = [
                'package_id' => $packageId,
                'feature_key' => $key,
            ];

            if (Schema::hasColumn($table, 'merchant_id')) {
                $where['merchant_id'] = $merchantId;
            }

            // Build values (hanya kolom yang ada)
            $values = [];
            if (Schema::hasColumn($table, 'status')) $values['status'] = $status;
            if (Schema::hasColumn($table, 'updated_at')) $values['updated_at'] = now();
            if (Schema::hasColumn($table, 'created_at')) $values['created_at'] = now();

            DB::table($table)->updateOrInsert($where, $values);
        }

    // ============================================================
    // Merchant entitlements
    // ============================================================

    private function seedMerchantEntitlementsFromConfig(Merchant $merchant): void
    {
        $features = (array) config('features.keys', []);
        $statusCol = 'status';

        $active = $this->enumValue('merchant_feature_entitlements', $statusCol, ['active', 'enabled', 'on'], 'active');
        $inactive = $this->enumValue('merchant_feature_entitlements', $statusCol, ['inactive', 'disabled', 'off'], 'inactive');

        foreach ($features as $key => $meta) {
            $defaultStatus = $meta['default_status'] ?? 'active';
            $status = ($defaultStatus === 'inactive') ? $inactive : $active;

            MerchantFeatureEntitlement::updateOrCreate(
                ['merchant_id' => $merchant->id, 'feature_key' => $key],
                ['status' => $status]
            );
        }
    }

    // ============================================================
    // Membership
    // ============================================================

    private function seedMembership(Merchant $merchant, User $user, ?Package $package, $now, int $days, string $status): void
    {
        Membership::updateOrCreate(
            ['merchant_id' => $merchant->id, 'user_id' => $user->id],
            [
                'status' => $status,
                'started_at' => $now,
                'expires_at' => $now->copy()->addDays($days),
                'package_id' => $package?->id,
            ]
        );
    }

    // ============================================================
    // Landing content (Berita/Video/Layanan/Publikasi/Regulasi)
    // ============================================================

    private function seedLandingContentIfSupported(Merchant $merchant, $now): void
    {
        $tables = ['landing_pages', 'landing_contents', 'landing_page_items'];
        $target = null;
        foreach ($tables as $t) {
            if (Schema::hasTable($t)) { $target = $t; break; }
        }
        if (!$target) return;

        $statusPublished = $this->enumValue($target, 'status', ['published', 'active', 'live'], 'published');

        $items = [
            ['type' => 'berita', 'title' => 'Batch Januari Dibuka', 'content' => 'Pendaftaran batch Januari sudah dibuka. Kuota terbatas.'],
            ['type' => 'berita', 'title' => 'Update Materi Roast Level', 'content' => 'Ada tambahan penjelasan roast profile dan contoh rasa.'],
            ['type' => 'video', 'title' => 'Cara Blooming yang Benar', 'content' => 'Video singkat 3 menit tentang blooming & timing.'],
            ['type' => 'video', 'title' => 'V60: Mengontrol Flow Rate', 'content' => 'Tips menjaga flow agar hasil konsisten.'],
            ['type' => 'layanan', 'title' => 'Mentoring 1-on-1', 'content' => 'Sesi konsultasi 30 menit untuk evaluasi brew harian.'],
            ['type' => 'layanan', 'title' => 'Audit Resep', 'content' => 'Review recipe: ratio, grind, timing, dan koreksi rasa.'],
            ['type' => 'publikasi', 'title' => 'E-Book Dasar Kopi', 'content' => 'Ringkasan materi dasar kopi dalam format PDF.'],
            ['type' => 'publikasi', 'title' => 'Checklist Brew Harian', 'content' => 'Template checklist agar hasil seduh stabil.'],
            ['type' => 'regulasi', 'title' => 'Syarat & Ketentuan', 'content' => 'Ketentuan penggunaan platform dan pembelian paket.'],
            ['type' => 'regulasi', 'title' => 'Kebijakan Privasi', 'content' => 'Penjelasan pengelolaan data pengguna dan keamanan.'],
        ];

        $sort = 1;
        foreach ($items as $it) {
            $this->safeInsert($target, [
                'merchant_id' => $merchant->id,
                'type' => $it['type'],
                'category' => $it['type'],
                'title' => $it['title'],
                'slug' => Str::slug($it['title']),
                'status' => $statusPublished,
                'is_published' => 1,
                'content' => $it['content'],
                'content_html' => '<p>' . e($it['content']) . '</p>',
                'url' => null,
                'sort_order' => $sort++,
                'published_at' => $now->copy()->subDays(rand(1, 10)),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    // ============================================================
    // Exchange rates (Nilai Tukar)
    // ============================================================

    private function seedExchangeRatesIfSupported(Merchant $merchant, $now): void
    {
        $table = null;
        foreach (['exchange_rates', 'nilai_tukar'] as $t) {
            if (Schema::hasTable($t)) { $table = $t; break; }
        }
        if (!$table) return;

        $rates = [
            ['code' => 'USD', 'name' => 'US Dollar', 'buy' => 15550, 'sell' => 15650],
            ['code' => 'EUR', 'name' => 'Euro', 'buy' => 16800, 'sell' => 16950],
            ['code' => 'JPY', 'name' => 'Japanese Yen', 'buy' => 104, 'sell' => 106],
        ];

        foreach ($rates as $r) {
            $this->safeInsert($table, [
                'merchant_id' => $merchant->id,
                'currency_code' => $r['code'],
                'kode_mata_uang' => $r['code'],
                'currency_name' => $r['name'],
                'nama_mata_uang' => $r['name'],
                'rate_buy' => $r['buy'],
                'kurs_beli' => $r['buy'],
                'rate_sell' => $r['sell'],
                'kurs_jual' => $r['sell'],
                'date' => $now->toDateString(),
                'tanggal' => $now->toDateString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    // ============================================================
    // Chatbot logs (optional)
    // ============================================================

    private function seedChatbotLogsIfSupported(Merchant $merchant, int $userId): void
    {
        $table = null;
        foreach (['chatbot_logs', 'chatbot_messages'] as $t) {
            if (Schema::hasTable($t)) { $table = $t; break; }
        }
        if (!$table) return;

        $payload = [
            'merchant_id' => $merchant->id,
            'channel' => 'student_app',
            'question' => 'Sertifikat bisa didapat kapan?',
            'answer' => 'Sertifikat tersedia untuk paket Pro setelah menyelesaikan materi dan lulus quiz wajib.',
            'is_grounded' => 1,
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ];

        // ✅ Tuntas: kalau tabel punya kolom user_id, selalu isi (menghindari NOT NULL error)
        if (Schema::hasColumn($table, 'user_id')) {
            $payload['user_id'] = $userId;
        }

        // opsional: beberapa skema pakai actor_id / created_by
        if (Schema::hasColumn($table, 'actor_id')) {
            $payload['actor_id'] = $userId;
        }
        if (Schema::hasColumn($table, 'created_by')) {
            $payload['created_by'] = $userId;
        }

        $this->safeInsert($table, $payload);
    }

    // ============================================================
    // Comments (optional)
    // ============================================================

    private function seedLessonCommentsIfSupported(Merchant $merchant, int $lessonId, int $userId, $createdAt, array $messages): void
    {
        $table = null;
        foreach (['lesson_comments', 'comments'] as $t) {
            if (Schema::hasTable($t)) { $table = $t; break; }
        }
        if (!$table) return;

        foreach ($messages as $msg) {
            $this->safeInsert($table, [
                'merchant_id' => $merchant->id,
                'lesson_id' => $lessonId,
                'user_id' => $userId,
                'content' => $msg,
                'body' => $msg,
                'is_question' => 1,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }

    // ============================================================
    // Assets (optional)
    // ============================================================

    private function seedLessonAssetsIfSupported(Merchant $merchant, int $lessonId, $now, array $assets): void
    {
        if (!Schema::hasTable('lesson_assets')) return;

        foreach ($assets as $a) {
            $this->safeInsert('lesson_assets', [
                'merchant_id' => $merchant->id,
                'lesson_id' => $lessonId,
                'title' => $a['title'],
                'name' => $a['title'],
                'file_path' => $a['file_path'],
                'path' => $a['file_path'],
                'mime_type' => $a['mime_type'],
                'size_bytes' => $a['size_bytes'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    // ============================================================
    // Quiz scenario (Intermediate fail, Pro pass) — optional
    // ============================================================

    private function seedQuizScenarioIfSupported(Merchant $merchant, int $lessonId, int $userInterId, int $userProId, $now): void
    {
        if (!Schema::hasTable('quiz_questions')) return;

        $q1 = $this->safeInsertGetId('quiz_questions', [
            'merchant_id' => $merchant->id,
            'lesson_id' => $lessonId,
            'question' => 'Apa fungsi roasting terhadap rasa?',
            'type' => 'single',
            'sort_order' => 1,
            'created_at' => $now->copy()->subDays(10),
            'updated_at' => $now->copy()->subDays(10),
        ]);

        $q2 = $this->safeInsertGetId('quiz_questions', [
            'merchant_id' => $merchant->id,
            'lesson_id' => $lessonId,
            'question' => 'Variabel yang paling berpengaruh pada ekstraksi adalah…',
            'type' => 'single',
            'sort_order' => 2,
            'created_at' => $now->copy()->subDays(10),
            'updated_at' => $now->copy()->subDays(10),
        ]);

        if (Schema::hasTable('quiz_options')) {
            $this->safeInsert('quiz_options', [
                'merchant_id' => $merchant->id, 'question_id' => $q1,
                'label' => 'Mengembangkan aroma & karakter rasa biji kopi',
                'is_correct' => 1, 'sort_order' => 1,
                'created_at' => $now, 'updated_at' => $now
            ]);
            $this->safeInsert('quiz_options', [
                'merchant_id' => $merchant->id, 'question_id' => $q1,
                'label' => 'Membuat biji kopi basah kembali',
                'is_correct' => 0, 'sort_order' => 2,
                'created_at' => $now, 'updated_at' => $now
            ]);

            $this->safeInsert('quiz_options', [
                'merchant_id' => $merchant->id, 'question_id' => $q2,
                'label' => 'Grind size dan waktu seduh',
                'is_correct' => 1, 'sort_order' => 1,
                'created_at' => $now, 'updated_at' => $now
            ]);
            $this->safeInsert('quiz_options', [
                'merchant_id' => $merchant->id, 'question_id' => $q2,
                'label' => 'Warna gelas saja',
                'is_correct' => 0, 'sort_order' => 2,
                'created_at' => $now, 'updated_at' => $now
            ]);
        }

        if (!Schema::hasTable('quiz_attempts')) return;

        $this->safeInsert('quiz_attempts', [
            'merchant_id' => $merchant->id,
            'lesson_id' => $lessonId,
            'user_id' => $userInterId,
            'score' => 50,
            'passed' => 0,
            'submitted_at' => $now->copy()->subDays(1),
            'created_at' => $now->copy()->subDays(1),
            'updated_at' => $now->copy()->subDays(1),
        ]);

        $this->safeInsert('quiz_attempts', [
            'merchant_id' => $merchant->id,
            'lesson_id' => $lessonId,
            'user_id' => $userProId,
            'score' => 100,
            'passed' => 1,
            'submitted_at' => $now->copy()->subDays(3),
            'created_at' => $now->copy()->subDays(3),
            'updated_at' => $now->copy()->subDays(3),
        ]);
    }

    // ============================================================
    // Certificate (optional)
    // ============================================================

    private function seedCertificateIfSupported(Merchant $merchant, int $courseId, int $userId, $issuedAt): void
    {
        if (Schema::hasTable('certificate_templates')) {
            $this->safeInsert('certificate_templates', [
                'merchant_id' => $merchant->id,
                'name' => 'Default Template',
                'html' => '<h1>Sertifikat</h1><p>Selamat atas kelulusan Anda.</p>',
                'created_at' => $issuedAt,
                'updated_at' => $issuedAt,
            ]);
        }

        if (!Schema::hasTable('certificates')) return;

        $this->safeInsert('certificates', [
            'merchant_id' => $merchant->id,
            'course_id' => $courseId,
            'user_id' => $userId,
            'certificate_no' => 'KK-' . strtoupper(Str::random(8)),
            'issued_at' => $issuedAt,
            'created_at' => $issuedAt,
            'updated_at' => $issuedAt,
        ]);
    }

    // ============================================================
    // Member invites (optional)
    // ============================================================

    private function seedMemberInvitesIfSupported(Merchant $merchant, ?int $packageId, $now): void
    {
        if (!Schema::hasTable('member_invites')) return;

        $inviteStatus = $this->enumValue('member_invites', 'status', ['pending', 'waiting', 'active'], 'pending');

        $this->safeInsert('member_invites', [
            'merchant_id' => $merchant->id,
            'email' => 'undangan@local.test',
            'package_id' => $packageId,
            'role' => $this->enumValue('member_invites', 'role', ['student', 'member', 'user'], 'student'),
            'status' => $inviteStatus,
            'note' => 'Undangan trial 7 hari (seed demo).',
            'token' => Str::random(40),
            'expires_at' => $now->copy()->addDays(7),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    // ============================================================
    // SAFE DB utilities
    // ============================================================

    private function safeTruncate(array $tables): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ($tables as $t) {
            if (!Schema::hasTable($t)) continue;
            // SQLite: truncate ok, tapi kalau ada edge-case bisa fallback delete
            try {
                DB::table($t)->truncate();
            } catch (\Throwable $e) {
                DB::table($t)->delete();
            }
        }
        Schema::enableForeignKeyConstraints();
    }

    private function safeInsert(string $table, array $data): void
    {
        if (!Schema::hasTable($table)) return;

        $filtered = [];
        foreach ($data as $k => $v) {
            if (Schema::hasColumn($table, $k)) $filtered[$k] = $v;
        }
        if (!$filtered) return;

        DB::table($table)->insert($filtered);
    }

    private function safeInsertGetId(string $table, array $data): int
    {
        if (!Schema::hasTable($table)) return 0;

        $filtered = [];
        foreach ($data as $k => $v) {
            if (Schema::hasColumn($table, $k)) $filtered[$k] = $v;
        }
        if (!$filtered) return 0;

        try {
            if (Schema::hasColumn($table, 'id')) {
                return (int) DB::table($table)->insertGetId($filtered);
            }
            DB::table($table)->insert($filtered);
            return 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function firstExistingColumn(string $table, array $candidates): ?string
    {
        if (!Schema::hasTable($table)) return null;
        foreach ($candidates as $c) {
            if (Schema::hasColumn($table, $c)) return $c;
        }
        return null;
    }

    /**
     * Future-proof enum picker:
     * - SQLite: parse CHECK(column IN ('a','b',...)) dari CREATE TABLE SQL
     * - Non-sqlite: pakai kandidat pertama
     */
    private function enumValue(string $table, string $column, array $preferredCandidates, string $fallback): string
    {
        // kalau tabel/kolom tidak ada, jangan bikin seeder crash
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
            return $preferredCandidates[0] ?? $fallback;
        }

        $candidates = array_values(array_filter($preferredCandidates, fn ($v) => is_string($v) && $v !== ''));

        try {
            if (DB::getDriverName() !== 'sqlite') {
                return $candidates[0] ?? $fallback;
            }

            $row = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name=?", [$table]);
            if (!$row || empty($row->sql)) return $candidates[0] ?? $fallback;

            $sql = (string) $row->sql;

            // cari CHECK untuk kolom tsb: CHECK (column IN ('a','b'))
            $pattern = '/CHECK\s*\(\s*"?'.preg_quote($column, '/').'"?\s+IN\s*\(([^)]+)\)\s*\)/i';
            if (!preg_match($pattern, $sql, $m)) {
                return $candidates[0] ?? $fallback;
            }

            preg_match_all("/'([^']+)'/", $m[1], $mm);
            $allowed = $mm[1] ?? [];
            if (!$allowed) return $candidates[0] ?? $fallback;

            // kandidat cocok dulu
            foreach ($candidates as $cand) {
                if (in_array($cand, $allowed, true)) return $cand;

                // juga coba case-insensitive match (biar tahan banting)
                foreach ($allowed as $a) {
                    if (mb_strtolower($a) === mb_strtolower($cand)) return $a; // return versi yang valid dari DB
                }
            }

            // kalau tidak ada kandidat yang match, pakai allowed pertama
            return $allowed[0];
        } catch (\Throwable $e) {
            return $candidates[0] ?? $fallback;
        }
    }
}
