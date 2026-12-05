import { useTranslation } from 'react-i18next'
import { useUiStore, type Language } from '../stores/uiStore.ts'

const LANGUAGES: Language[] = ['th', 'en']

// ภาษาเก็บใน store (persist) เป็นแหล่งเดียว — i18next ตามค่านี้ (ดู i18n/i18n.ts) ไม่มีสองแหล่งแย่งกัน
export function LanguageSwitch() {
  const { t } = useTranslation()
  const language = useUiStore((s) => s.language)
  const setLanguage = useUiStore((s) => s.setLanguage)
  return (
    <div role="group" aria-label={t('nav.language')} className="flex gap-1">
      {LANGUAGES.map((l) => (
        <button
          key={l}
          type="button"
          lang={l}
          aria-pressed={language === l}
          onClick={() => setLanguage(l)}
          className="min-h-8 min-w-10 rounded-md border border-slate-500 px-2 text-sm aria-pressed:bg-brand-700 aria-pressed:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-1"
        >
          {l === 'th' ? 'ไทย' : 'EN'}
        </button>
      ))}
    </div>
  )
}
