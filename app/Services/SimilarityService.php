<?php

namespace App\Services;

class SimilarityService
{
    private const MIN_WORDS = 10;

    private const SHINGLE_SIZE = 3;

    /**
     * Jaccard similarity (0-100) over word-shingle sets.
     */
    public function score(string $left, string $right): float
    {
        $leftShingles = $this->shingles($left);
        $rightShingles = $this->shingles($right);

        if ($leftShingles === [] || $rightShingles === []) {
            return 0.0;
        }

        $intersection = count(array_intersect_key($leftShingles, $rightShingles));
        $union = count($leftShingles + $rightShingles);

        return round($intersection / $union * 100, 2);
    }

    /**
     * @return array<string, true>
     */
    private function shingles(string $text): array
    {
        $normalized = preg_replace('/\s+/u', ' ', mb_strtolower(strip_tags($text))) ?? '';
        $normalized = trim(preg_replace('/[^\p{L}\p{N} ]/u', '', $normalized) ?? '') ?? '';

        if ($normalized === '') {
            return [];
        }

        $words = explode(' ', $normalized);

        if (count($words) < self::MIN_WORDS) {
            return [];
        }

        $size = min(self::SHINGLE_SIZE, count($words));
        $shingles = [];

        for ($i = 0; $i <= count($words) - $size; $i++) {
            $shingles[implode(' ', array_slice($words, $i, $size))] = true;
        }

        return $shingles;
    }
}
