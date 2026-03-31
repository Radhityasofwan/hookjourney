mkdir -p scripts

cat > scripts/01_fill_migrations.sh <<'BASH'
#!/usr/bin/env bash
set -euo pipefail

# Helper: ambil path migration terbaru berdasarkan pattern filename
mig () {
  local pattern="$1"
  local f
  f="$(ls -1 database/migrations/*"${pattern}" 2>/dev/null | tail -n 1 || true)"
  if [[ -z "$f" ]]; then
    echo "ERROR: migration not found for pattern: ${pattern}"
    exit 1
  fi
  echo "$f"
}

# 0) add_is_super_admin_to_users_table
IS_SUPER_ADMIN_MIG="$(mig add_is_super_admin_to_users_table.php)"
cat > "$IS_SUPER_ADMIN_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_super_admin')) {
                $table->boolean('is_super_admin')->default(false)->after('remember_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_super_admin')) {
                $table->dropColumn('is_super_admin');
            }
        });
    }
};
PHP

# 1) merchants
MERCHANTS_MIG="$(mig create_merchants_table.php)"
cat > "$MERCHANTS_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchants', function (Blueprint $table) {
            $table->id();

            $table->foreignId('owner_user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->unique(); // 1 user merchant hanya 1 merchant

            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('status', ['active', 'suspended'])->default('active');

            $table->string('support_email')->nullable();
            $table->string('timezone')->default('Asia/Jakarta');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchants');
    }
};
PHP

# 2) merchant_brandings (1:1)
BRANDING_MIG="$(mig create_merchant_brandings_table.php)"
cat > "$BRANDING_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_brandings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')
                ->constrained('merchants')
                ->cascadeOnDelete()
                ->unique();

            $table->string('app_name');
            $table->string('app_short_name');

            $table->string('logo_path')->nullable();
            $table->string('pwa_icon_192_path')->nullable();
            $table->string('pwa_icon_512_path')->nullable();

            $table->string('theme_color')->default('#111827');
            $table->string('background_color')->default('#ffffff');
            $table->string('accent_color')->nullable();
            $table->string('font_family')->nullable();

            $table->unsignedInteger('updated_version')->default(1);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_brandings');
    }
};
PHP

# 3) merchant_users (pivot)
MERCHANT_USERS_MIG="$(mig create_merchant_users_table.php)"
cat > "$MERCHANT_USERS_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_users', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->enum('role', ['merchant_owner', 'merchant_staff', 'student']);
            $table->enum('status', ['invited', 'active', 'disabled'])->default('active');

            $table->timestamps();

            $table->unique(['merchant_id', 'user_id']);
            $table->index(['merchant_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_users');
    }
};
PHP

# 4) member_invites
INVITES_MIG="$(mig create_member_invites_table.php)"
cat > "$INVITES_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_invites', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->string('email');
            $table->string('token')->unique();

            $table->enum('role', ['student'])->default('student');

            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();

            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->unique(['merchant_id', 'email']);
            $table->index(['merchant_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_invites');
    }
};
PHP

# 5) packages
PACKAGES_MIG="$(mig create_packages_table.php)"
cat > "$PACKAGES_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();

            $table->string('name');
            $table->unsignedBigInteger('price')->default(0); // IDR
            $table->string('currency')->default('IDR');
            $table->unsignedInteger('duration_days')->default(30);

            $table->enum('access_level', ['basic', 'pro', 'expert'])->default('basic');

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['merchant_id', 'is_active']);
            $table->index(['merchant_id', 'access_level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
PHP

# 6) memberships
MEMBERSHIPS_MIG="$(mig create_memberships_table.php)"
cat > "$MEMBERSHIPS_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();

            $table->enum('status', ['active', 'expired', 'suspended'])->default('active');

            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->string('notes')->nullable();

            $table->timestamps();

            $table->unique(['merchant_id', 'user_id']);
            $table->index(['merchant_id', 'status']);
            $table->index(['merchant_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
PHP

# 7) feature_entitlements
ENTITLE_MIG="$(mig create_feature_entitlements_table.php)"
cat > "$ENTITLE_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_entitlements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->string('feature_key'); // chatbot | pro_level | expert_level | bonus_material | etc

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['merchant_id', 'user_id', 'feature_key']);
            $table->index(['merchant_id', 'feature_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_entitlements');
    }
};
PHP

# 8) courses
COURSES_MIG="$(mig create_courses_table.php)"
cat > "$COURSES_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();

            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->longText('description')->nullable();

            $table->string('cover_image_path')->nullable();

            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['merchant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
PHP

# 9) modules
MODULES_MIG="$(mig create_modules_table.php)"
cat > "$MODULES_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();

            $table->string('title');
            $table->string('description')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['course_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
PHP

# 10) lessons
LESSONS_MIG="$(mig create_lessons_table.php)"
cat > "$LESSONS_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();

            $table->string('title');
            $table->string('summary')->nullable();

            $table->enum('content_type', ['video', 'text', 'file'])->default('video');

            $table->string('video_url')->nullable();
            $table->string('video_provider')->nullable();

            $table->longText('content_html')->nullable();
            $table->string('file_path')->nullable();

            $table->unsignedInteger('duration_seconds')->nullable();

            $table->enum('level', ['basic', 'pro', 'expert'])->default('basic');

            $table->boolean('is_free_preview')->default(false);
            $table->boolean('require_watch_full')->default(true);
            $table->boolean('require_quiz_pass')->default(true);

            $table->unsignedInteger('sort_order')->default(0);
            $table->enum('status', ['draft', 'published'])->default('draft');

            $table->timestamps();

            $table->index(['module_id', 'sort_order']);
            $table->index(['merchant_id', 'level']);
            $table->index(['merchant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
PHP

# 11) lesson_prerequisites (opsional)
PREREQ_MIG="$(mig create_lesson_prerequisites_table.php)"
cat > "$PREREQ_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_prerequisites', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->foreignId('required_lesson_id')->constrained('lessons')->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['lesson_id', 'required_lesson_id']);
            $table->index(['merchant_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_prerequisites');
    }
};
PHP

# 12) lesson_progress
PROGRESS_MIG="$(mig create_lesson_progress_table.php)"
cat > "$PROGRESS_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();

            $table->unsignedInteger('watched_seconds')->default(0);
            $table->decimal('watched_percent', 5, 2)->default(0);

            $table->timestamp('video_completed_at')->nullable();
            $table->timestamp('quiz_passed_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->unsignedInteger('last_position_seconds')->default(0);

            $table->timestamps();

            $table->unique(['merchant_id', 'user_id', 'lesson_id']);
            $table->index(['merchant_id', 'user_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_progress');
    }
};
PHP

# 13) quizzes
QUIZZES_MIG="$(mig create_quizzes_table.php)"
cat > "$QUIZZES_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();

            $table->string('title')->nullable();
            $table->unsignedInteger('passing_score')->default(70);
            $table->unsignedInteger('max_attempts')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['lesson_id']); // 1 quiz per lesson
            $table->index(['merchant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quizzes');
    }
};
PHP

# 14) quiz_questions
QQ_MIG="$(mig create_quiz_questions_table.php)"
cat > "$QQ_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();

            $table->enum('type', ['mcq'])->default('mcq');
            $table->text('question_text');

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['quiz_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_questions');
    }
};
PHP

# 15) quiz_options
QO_MIG="$(mig create_quiz_options_table.php)"
cat > "$QO_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_questions')->cascadeOnDelete();

            $table->text('option_text');
            $table->boolean('is_correct')->default(false);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['question_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_options');
    }
};
PHP

# 16) quiz_attempts
ATT_MIG="$(mig create_quiz_attempts_table.php)"
cat > "$ATT_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->unsignedInteger('attempt_no')->default(1);
            $table->unsignedInteger('score')->default(0);
            $table->boolean('passed')->default(false);

            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();

            $table->timestamps();

            $table->index(['merchant_id', 'user_id', 'quiz_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
PHP

# 17) quiz_attempt_answers
ANS_MIG="$(mig create_quiz_attempt_answers_table.php)"
cat > "$ANS_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempt_answers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('attempt_id')->constrained('quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_questions')->cascadeOnDelete();

            $table->foreignId('selected_option_id')->nullable()->constrained('quiz_options')->nullOnDelete();

            $table->boolean('is_correct')->default(false);

            $table->timestamps();

            $table->index(['attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_answers');
    }
};
PHP

# 18) landing_pages
LP_MIG="$(mig create_landing_pages_table.php)"
cat > "$LP_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete()->unique();

            $table->string('seo_title')->nullable();
            $table->string('seo_description')->nullable();

            $table->enum('status', ['draft', 'published'])->default('draft');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_pages');
    }
};
PHP

# 19) landing_blocks
LB_MIG="$(mig create_landing_blocks_table.php)"
cat > "$LB_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_blocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('landing_page_id')->constrained('landing_pages')->cascadeOnDelete();

            $table->enum('type', ['hero','features','curriculum','testimonials','pricing','faq','footer','custom_html']);
            $table->json('content')->nullable();

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);

            $table->timestamps();

            $table->index(['landing_page_id', 'sort_order']);
            $table->index(['merchant_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_blocks');
    }
};
PHP

# 20) chatbot_kb_items
KB_MIG="$(mig create_chatbot_kb_items_table.php)"
cat > "$KB_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_kb_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();

            $table->enum('type', ['qa', 'snippet', 'document'])->default('qa');

            $table->string('title')->nullable();
            $table->text('question')->nullable();
            $table->longText('answer')->nullable();

            $table->string('source_path')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['merchant_id', 'type']);
            $table->index(['merchant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_kb_items');
    }
};
PHP

# 21) chatbot_logs
LOG_MIG="$(mig create_chatbot_logs_table.php)"
cat > "$LOG_MIG" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->text('question_text');
            $table->longText('answer_text')->nullable();

            $table->tinyInteger('rating')->nullable();
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['merchant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_logs');
    }
};
PHP

echo "✅ All migrations filled successfully."
BASH

chmod +x scripts/01_fill_migrations.sh
