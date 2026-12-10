<?php

/* 
 * Copyright (C) 2025-2026 PREBI-SEDICI, Universidad Nacional de La Plata
 * Licensed under GPLv3: see LICENSE file for details.
 */

require_once __DIR__ . '/IeeeDatePatterns.php';

class IeeeDateAnalyzer {

    /**
     * Extracts date components (year and month) from reference text.
     *
     * @param string $text
     * @return array ['expression' => 'year'|null, 'value' => ['year' => string, 'month' => string]]
     */
    public function analyze(string $text): array {
        // Strip Accessed/Retrieved clause first so access dates do not overwrite publication year/month/day
        $accessedPattern = '/\.?\s*(?:accessed|accedido|consultado|recuperado)(?:\s+el)?\s*:?\s*[a-zA-Z0-9\s\.,]+?(?=\s*(?:de\s+https?:\/\/|de\s+www\.)|\s*\[|\s*(?:available|disponible)\b|\.?\s*$)/iu';
        $hasAccessed = (bool)preg_match($accessedPattern, $text);
        $hasNoDateMarker = (bool)preg_match('/\((?:n\.\s*d\.|s\.\s*f\.|no\s+date|sin\s+fecha)\)/iu', $text);
        $pubText = preg_replace($accessedPattern, '', $text);

        $year = '';
        if (preg_match_all(IeeeDatePatterns::YEAR_REGEX, $pubText, $m)) {
            // In IEEE references, publication year typically appears near the end
            $year = (string)end($m[1]);
        }

        $month = '';
        $day = '';
        if (preg_match(IeeeDatePatterns::DAY_MONTH_REGEX, $pubText, $dm)) {
            $monthStr = !empty($dm['month1']) ? $dm['month1'] : (!empty($dm['month2']) ? $dm['month2'] : '');
            $dayStr = !empty($dm['day1']) ? $dm['day1'] : (!empty($dm['day2']) ? $dm['day2'] : '');
            if (!empty($monthStr)) {
                $monthKey = strtolower(rtrim($monthStr, '.'));
                if (isset(IeeeDatePatterns::MONTH_MAP[$monthKey])) {
                    $month = (string)IeeeDatePatterns::MONTH_MAP[$monthKey];
                }
            }
            if (!empty($dayStr)) {
                $d = (int)$dayStr;
                if ($d >= 1 && $d <= 31) {
                    $day = (string)$d;
                }
            }
        } elseif (preg_match(IeeeDatePatterns::MONTH_REGEX, $pubText, $m)) {
            $monthKey = strtolower(rtrim($m[1], '.'));
            if (isset(IeeeDatePatterns::MONTH_MAP[$monthKey])) {
                $month = (string)IeeeDatePatterns::MONTH_MAP[$monthKey];
            }
        }

        $expression = !empty($year) ? 'year' : (($hasAccessed || $hasNoDateMarker) ? 'n.d.' : null);

        return [
            'expression' => $expression,
            'value' => [
                'year' => $year,
                'month' => $month,
                'day' => $day,
            ]
        ];
    }
}
