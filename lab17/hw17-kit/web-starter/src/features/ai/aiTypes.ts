// สัญญา I/O ของคำแนะนำจาก AI (Laravel ส่งต่อจาก ai-service): POST /api/v1/ai/suggestions → { data: Suggestion }
export const CATEGORIES = ['design', 'code', 'test', 'docs'] as const
export type Category = (typeof CATEGORIES)[number]

export interface Suggestion {
  category: Category
  confidence: number
  scores: Record<Category, number>
  model_version: string
  needs_review: boolean
}

function isRecord(x: unknown): x is Record<string, unknown> {
  return typeof x === 'object' && x !== null && !Array.isArray(x)
}
function isUnit(x: unknown): x is number {
  return typeof x === 'number' && Number.isFinite(x) && x >= 0 && x <= 1
}

// ตรวจรูปร่างตอนรัน (ไม่ใช้ `as`): คีย์ครบ ชนิดถูก ค่า 0–1
export function isSuggestion(x: unknown): x is Suggestion {
  if (!isRecord(x) || !isRecord(x.scores)) return false
  const s = x.scores
  return (
    typeof x.category === 'string' &&
    (CATEGORIES as readonly string[]).includes(x.category) &&
    isUnit(x.confidence) &&
    CATEGORIES.every((c) => isUnit(s[c])) &&
    typeof x.model_version === 'string' &&
    typeof x.needs_review === 'boolean'
  )
}

export function isSuggestionEnvelope(x: unknown): x is { data: Suggestion } {
  return isRecord(x) && isSuggestion(x.data)
}
