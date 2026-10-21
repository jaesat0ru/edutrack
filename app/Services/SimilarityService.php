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
     * The word-for-word passages two texts share, so a lecturer can see what matched.
     * A passage is a run of at least $minWords words that appears in both texts.
     *
     * @return array{passages: array<int, string>, left_share: float, right_share: float}
     */
    public function matchingPassages(string $left, string $right, int $minWords = 8): array
    {
        [$leftWords, $leftKeys] = $this->words($left);
        [$rightWords, $rightKeys] = $this->words($right);
        $size = 5;

        if (count($leftKeys) < $size || count($rightKeys) < $size) {
            return ['passages' => [], 'left_share' => 0.0, 'right_share' => 0.0];
        }

        $leftCovered = $this->covered($leftKeys, $this->grams($rightKeys, $size), $size);
        $rightCovered = $this->covered($rightKeys, $this->grams($leftKeys, $size), $size);

        // Runs of covered words in the left text become passages.
        $passages = [];
        $run = [];

        foreach (array_keys($leftKeys) as $i) {
            if (isset($leftCovered[$i])) {
                $run[] = $leftWords[$i];

                continue;
            }

            if (count($run) >= $minWords) {
                $passages[] = $run;
            }
            $run = [];
        }

        if (count($run) >= $minWords) {
            $passages[] = $run;
        }

        usort($passages, fn (array $a, array $b): int => count($b) <=> count($a));

        return [
            'passages' => array_map(
                fn (array $words): string => count($words) > 60 ? implode(' ', array_slice($words, 0, 60)).' …' : implode(' ', $words),
                array_slice($passages, 0, 20),
            ),
            'left_share' => round(count($leftCovered) / count($leftKeys) * 100, 1),
            'right_share' => round(count($rightCovered) / count($rightKeys) * 100, 1),
        ];
    }

    /**
     * The words as written (for showing) and in compare form (lower case, letters and digits only).
     *
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private function words(string $text): array
    {
        $shown = [];
        $keys = [];

        foreach (preg_split('/\s+/u', trim(strip_tags($text))) ?: [] as $word) {
            $key = preg_replace('/[^\p{L}\p{N}]/u', '', mb_strtolower($word)) ?? '';

            if ($key !== '') {
                $shown[] = $word;
                $keys[] = $key;
            }
        }

        return [$shown, $keys];
    }

    /** @return array<string, true> */
    private function grams(array $keys, int $size): array
    {
        $grams = [];

        for ($i = 0; $i <= count($keys) - $size; $i++) {
            $grams[implode(' ', array_slice($keys, $i, $size))] = true;
        }

        return $grams;
    }

    /** @return array<int, true> positions of words that are part of a shared run */
    private function covered(array $keys, array $otherGrams, int $size): array
    {
        $covered = [];

        for ($i = 0; $i <= count($keys) - $size; $i++) {
            if (isset($otherGrams[implode(' ', array_slice($keys, $i, $size))])) {
                for ($j = $i; $j < $i + $size; $j++) {
                    $covered[$j] = true;
                }
            }
        }

        return $covered;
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
