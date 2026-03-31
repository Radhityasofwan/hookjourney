
set -euo pipefail

MODELS=(
  MerchantBranding MerchantUser MemberInvite Package Membership FeatureEntitlement
  Course Module Lesson LessonPrerequisite LessonProgress
  Quiz QuizQuestion QuizOption QuizAttempt QuizAttemptAnswer
  LandingPage LandingBlock
  ChatbotKbItem ChatbotLog
)

for m in "${MODELS[@]}"; do
  f="app/Models/${m}.php"
  if [[ ! -f "$f" ]]; then
    echo "Skip missing: $f"
    continue
  fi

  # Tambahkan import trait jika belum ada (optional; kita pakai fully qualified di class use)
  if ! grep -q "BelongsToMerchant" "$f"; then
    # Sisipkan 'use BelongsToMerchant;' setelah use HasFactory;
    perl -0777 -i -pe 's/use HasFactory;\s*/use HasFactory;\n    use \\App\\Models\\Concerns\\BelongsToMerchant;\n/s' "$f"
  fi
done

echo "✅ Merchant scoping trait applied."
