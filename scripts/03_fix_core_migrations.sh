
#!/usr/bin/env bash
set -euo pipefail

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

COURSES="$(mig create_courses_table.php)"
MODULES="$(mig create_modules_table.php)"
LESSONS="$(mig create_lessons_table.php)"
INVITES="$(mig create_member_invites_table.php)"

echo "Found:"
echo "  COURSES=$COURSES"
echo "  MODULES=$MODULES"
echo "  LESSONS=$LESSONS"
echo "  INVITES=$INVITES"

# ---- Fix order: modules MUST run before lessons (FK lesson.module_id -> modules.id)
base_modules="$(basename "$MODULES")"
base_lessons="$(basename "$LESSONS")"

if [[ "$base_lessons" < "$base_modules" ]]; then
  echo "⚠️ Reordering migrations: modules should run before lessons"
  tmp="database/migrations/__tmp_swap__.php"
  mv "$MODULES" "$tmp"
  mv "$LESSONS" "$MODULES"
  mv "$tmp" "$LESSONS"

  # refresh variables after swap
  MODULES="$(mig create_modules_table.php)"
  LESSONS="$(mig create_lessons_table.php)"

  echo "Swapped:"
  echo "  MODULES=$MODULES"
  echo "  LESSONS=$LESSONS"
fi

# ---- Write migrations (NO blank line before <?php)

cat > "$INVITES" <<'PHP'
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

cat > "$COURSES" <<'PHP'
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
            $table->index(['merchant_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
PHP

cat > "$MODULES" <<'PHP'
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
            $table->index(['merchant_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
PHP

cat > "$LESSONS" <<'PHP'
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

echo "✅ Core migrations overwritten."

# Lint check (quick)
php -l "$INVITES" >/dev/null
php -l "$COURSES" >/dev/null
php -l "$MODULES" >/dev/null
php -l "$LESSONS" >/dev/null
echo "✅ Lint OK"
