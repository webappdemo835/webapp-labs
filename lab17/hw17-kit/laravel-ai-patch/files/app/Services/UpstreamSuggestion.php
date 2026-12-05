<?php

namespace App\Services;

/**
 * ตัวตรวจคำตอบของ ai-service แบบเข้ม (สัญญา I/O: POST /v1/suggestions)
 * รับเฉพาะ JSON object ที่มีคีย์ครบ ไม่เกิน ไม่ขาด: category, confidence, scores{design,code,test,docs}, model_version, needs_review
 * - คะแนนสี่ตัวเป็นตัวเลข JSON 0–1 (ไม่รับสตริง/NaN/Infinity) รวมกัน 1 ± 0.001
 * - category ต้องเป็นหมวดที่คะแนนสูงสุด (เสมอ = หมวดที่มาก่อนในลำดับ design, code, test, docs) และ confidence = คะแนนของหมวดนั้น
 * - needs_review ต้องเป็น boolean จริง · model_version ต้องตรง ^tinynb-[0-9a-f]{8}$
 */
final class UpstreamSuggestion
{
    public const CLASSES = ['design', 'code', 'test', 'docs'];

    public static function valid(mixed $j): bool
    {
        if (! is_array($j) || ($j !== [] && array_is_list($j))) {
            return false;
        }
        $keys = array_keys($j);
        sort($keys);
        if ($keys !== ['category', 'confidence', 'model_version', 'needs_review', 'scores']) {
            return false;
        }
        $scores = $j['scores'];
        if (! is_array($scores)) {
            return false;
        }
        $k = array_keys($scores);
        $want = self::CLASSES;
        sort($k);
        sort($want);
        if ($k !== $want) {
            return false;
        }
        $sum = 0.0;
        foreach ($scores as $v) {
            if (! (is_int($v) || is_float($v)) || ! is_finite((float) $v) || $v < 0 || $v > 1) {
                return false;
            }
            $sum += $v;
        }
        if (abs($sum - 1.0) > 0.001) {
            return false;
        }
        $best = null;
        foreach (self::CLASSES as $c) {
            if ($best === null || $scores[$c] > $scores[$best]) {
                $best = $c;
            }
        }
        if ($j['category'] !== $best) {
            return false;
        }
        if (! (is_int($j['confidence']) || is_float($j['confidence'])) || (float) $j['confidence'] !== (float) $scores[$best]) {
            return false;
        }
        if (! is_bool($j['needs_review'])) {
            return false;
        }

        return is_string($j['model_version']) && preg_match('/^tinynb-[0-9a-f]{8}$/', $j['model_version']) === 1;
    }
}
