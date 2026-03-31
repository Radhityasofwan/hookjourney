
set -euo pipefail

cd "$(dirname "$0")/.."

mig () {
  ls -1 database/migrations/*"$1" 2>/dev/null | tail -n 1
}

# Ambil file saat ini
COURSES="$(mig create_courses_table.php)"
MODULES="$(mig create_modules_table.php)"
LESSONS="$(mig create_lessons_table.php)"
PREREQ="$(mig create_lesson_prerequisites_table.php)"
PROGRESS="$(mig create_lesson_progress_table.php)"

QUIZZES="$(mig create_quizzes_table.php)"
QQ="$(mig create_quiz_questions_table.php)"
QO="$(mig create_quiz_options_table.php)"
ATT="$(mig create_quiz_attempts_table.php)"
ANS="$(mig create_quiz_attempt_answers_table.php)"

LP="$(mig create_landing_pages_table.php)"
LB="$(mig create_landing_blocks_table.php)"

# Rename supaya urutan FK aman (modules sebelum lessons, quizzes sebelum questions, landing_pages sebelum landing_blocks)
# Kamu bebas pakai angka lain, yang penting urutannya benar.
mv "$COURSES"  "database/migrations/2025_12_12_120001_create_courses_table.php"
mv "$MODULES"  "database/migrations/2025_12_12_120002_create_modules_table.php"
mv "$LESSONS"  "database/migrations/2025_12_12_120003_create_lessons_table.php"
mv "$PREREQ"   "database/migrations/2025_12_12_120004_create_lesson_prerequisites_table.php"
mv "$PROGRESS" "database/migrations/2025_12_12_120005_create_lesson_progress_table.php"

mv "$QUIZZES"  "database/migrations/2025_12_12_120010_create_quizzes_table.php"
mv "$QQ"       "database/migrations/2025_12_12_120011_create_quiz_questions_table.php"
mv "$QO"       "database/migrations/2025_12_12_120012_create_quiz_options_table.php"
mv "$ATT"      "database/migrations/2025_12_12_120013_create_quiz_attempts_table.php"
mv "$ANS"      "database/migrations/2025_12_12_120014_create_quiz_attempt_answers_table.php"

mv "$LP"       "database/migrations/2025_12_12_120020_create_landing_pages_table.php"
mv "$LB"       "database/migrations/2025_12_12_120021_create_landing_blocks_table.php"

echo "✅ Migration filenames reordered for stable FK execution."
