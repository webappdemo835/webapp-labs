import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from './ui/Button.tsx'

function Bomb(): never {
  throw new Error('ทดสอบ: คอมโพเนนต์โยน error ตอน render')
}

// ปุ่มทดสอบของ Lab (ไม่อยู่ในแอปจริง): ปุ่มแรก = error ตอน render → Error Boundary จับ; ปุ่มที่สอง = error ใน onClick → boundary ไม่จับ (ดู Console)
export function CrashTestButton() {
  const [broken, setBroken] = useState(false)
  const { t } = useTranslation()
  if (broken) return <Bomb />
  return (
    <div className="mt-4 flex flex-wrap gap-2">
      <Button variant="secondary" onClick={() => setBroken(true)}>
        {t('boundary.crashRender')}
      </Button>
      <Button
        variant="secondary"
        onClick={() => {
          throw new Error('ทดสอบ: error ใน onClick (Error Boundary ไม่จับ)')
        }}
      >
        {t('boundary.crashClick')}
      </Button>
    </div>
  )
}
