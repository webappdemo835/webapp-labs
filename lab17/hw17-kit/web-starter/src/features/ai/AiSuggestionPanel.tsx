import { useTranslation } from 'react-i18next'
import { Button } from '../../components/ui/Button.tsx'
import type { Category } from './aiTypes.ts'
import { useAiSuggestion } from './useAiSuggestion.ts'

interface Props {
  title: string // ชื่องานที่พิมพ์อยู่ (ว่าง = ปิดปุ่ม)
  onApply: (category: Category) => void // ต้องเรียกเมื่อผู้ใช้ "กดยืนยัน" เท่านั้น
  ai: ReturnType<typeof useAiSuggestion>
}

export function AiSuggestionPanel({ title, onApply, ai }: Props) {
  const { t } = useTranslation()
  const { state, suggest } = ai
  const loading = state.status === 'loading'
  void onApply // STUDENT: ใช้ onApply ในปุ่มยืนยันด้านล่าง แล้วลบบรรทัดนี้
  return (
    <section aria-label={t('ai.region')} className="mb-4 rounded-md border border-slate-300 bg-slate-50 p-3">
      <Button variant="secondary" disabled={loading || title.trim() === ''} onClick={() => void suggest(title.trim())}>
        {loading ? t('ai.loading') : t('ai.button')}
      </Button>
      <div aria-live="polite" className="mt-2">
        {state.status === 'success' ? (
          <div data-testid="ai-result">
            <p className="text-sm font-medium text-slate-800">{t('ai.label')}</p>
            <p className="mt-1">
              {t('ai.suggested', { category: t(`ai.category_${state.suggestion.category}`) })} ({Math.round(state.suggestion.confidence * 100)}%)
            </p>
            {/* STUDENT: (ข้อ 5.1) ถ้า needs_review = true ให้แสดง t('ai.needsReview') */}
            {/* STUDENT: (ข้อ 5.1) ปุ่ม t('ai.apply') เรียก onApply(state.suggestion.category) และปุ่ม t('ai.manual') เรียก ai.reset() — ห้ามเติมค่าก่อนผู้ใช้กดยืนยัน */}
          </div>
        ) : null}
        {/* STUDENT: (ข้อ 5.1) state.status === 'error' → <p role="alert"> แสดงข้อความ t(`ai.error_${failure.kind}`) (503 ส่ง seconds = retryAfter ?? 30) + t('ai.manualHint') */}
      </div>
    </section>
  )
}
