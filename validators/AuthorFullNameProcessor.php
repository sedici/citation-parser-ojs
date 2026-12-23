<?php

/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/

/**
 * AuthorFullNameProcessor
 *
 * Small, reusable helper to apply a single strategy for:
 * - Matching an OpenAlex display_name against a reference author
 * - Splitting display_name into JATS parts: surname and given-names
 *
 * Strategy used in this class:
 * 1) Verify surname presence (case-insensitive) in the full OpenAlex name.
 * 2) Remove surname from the full name and consider the remainder as candidate given-names.
 * 3) If the reference gives given-name initials, check that each initial matches at least one
 *    token of the remainder. If not, treat as not matched.
 * 4) For output values, prefer:
 *    - surname: the reference surname (normalized), falling back to the chunk found in display_name
 *    - given-names: the remainder from display_name; if empty, fall back to reference given-names
 */
class AuthorFullNameProcessor {

    /**
     * Normaliza una cadena de texto eliminando diacríticos/acentos y pasando a minúsculas.
     */
    public static function normalizeString(string $s): string {
        if (function_exists('transliterator_transliterate')) {
            $trans = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $s);
            if ($trans !== false) {
                return trim(preg_replace('/\s+/u', ' ', $trans));
            }
        }
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        if ($ascii === false) {
            $ascii = $s;
        }
        return strtolower(trim(preg_replace('/\s+/u', ' ', $ascii)));
    }

    /**
     * Try to match a reference author against an OpenAlex display_name and return split parts.
     *
     * @param array $referenceAuthor Must contain keys 'apellido' and optionally 'nombres'
     * @param string $openAlexDisplayName Full author name from OpenAlex (e.g., "Jane Q. Doe")
     * @return array|null ['surname' => string, 'given-names' => string] or null if not matched
     */
    public static function matchReferenceToDisplayName(array $referenceAuthor, string $openAlexDisplayName): ?array {
        $expectedSurname = trim((string)($referenceAuthor['apellido'] ?? ''));
        $expectedGivenNames = trim((string)($referenceAuthor['nombres'] ?? ''));

        if ($expectedSurname === '') {
            return null;
        }

        // Tokenizar el nombre completo de OpenAlex
        $rawTokens = array_values(array_filter(preg_split('/\s+/u', trim($openAlexDisplayName)) ?: [], fn($t) => $t !== ''));
        if (empty($rawTokens)) {
            return null;
        }

        // Tokens normalizados (sin acentos y en minúsculas)
        $normTokens = array_map([self::class, 'normalizeString'], $rawTokens);

        // Componentes del apellido esperado (separando también por guiones)
        $normSurnameParts = array_values(array_filter(preg_split('/[\s\-–—\p{Pd}]+/u', self::normalizeString($expectedSurname)) ?: [], fn($t) => $t !== ''));
        if (empty($normSurnameParts)) {
            return null;
        }

        // 1) Buscar coincidencia del apellido en OpenAlex
        // Intento 1: Coincidencia completa del apellido compuesto
        $matchedIndices = self::findSurnameIndices($normTokens, $normSurnameParts);

        // Intento 2: Si es un apellido compuesto (ej. Cano-Restrepo) y no está completo en OpenAlex,
        // intentar con el primer apellido (ej. Cano) o el último apellido
        if ($matchedIndices === null && count($normSurnameParts) > 1) {
            $matchedIndices = self::findSurnameIndices($normTokens, [$normSurnameParts[0]]);
            if ($matchedIndices === null) {
                $lastPart = end($normSurnameParts);
                $matchedIndices = self::findSurnameIndices($normTokens, [$lastPart]);
            }
        }

        if ($matchedIndices === null) {
            return null;
        }

        // 2) Extraer tokens de nombres y tokens de apellidos
        $remainingTokens = [];
        $surnameTokens = [];
        foreach ($rawTokens as $idx => $tok) {
            if (in_array($idx, $matchedIndices, true)) {
                $surnameTokens[] = $tok;
            } else {
                $remainingTokens[] = $tok;
            }
        }

        $remainingStr = trim(implode(' ', $remainingTokens));

        // 3) Si hay iniciales/nombres en la referencia, verificar que coincidan en orden
        $matchedTokens = null;
        if ($expectedGivenNames !== '') {
            $initials = self::extractInitials($expectedGivenNames);
            $matchedTokens = self::collectMatchedTokens($remainingStr, $initials);

            // Tolerancia cuando OpenAlex solo registró 1 nombre de pila simple (ej. "Jorge", "Miguel")
            // y la referencia trae iniciales con segundo nombre no registrado en OpenAlex (ej. "J. L.", "M. Á.", "J. J.")
            if ($matchedTokens === null && count($initials) > 1 && count($remainingTokens) === 1 && !preg_match('/\p{Pd}/u', $remainingTokens[0])) {
                $normInitial0 = self::normalizeString($initials[0]);
                $normTok0 = self::normalizeString($remainingTokens[0]);
                if (stripos($normTok0, $normInitial0) === 0) {
                    $matchedTokens = [$remainingTokens[0]];
                }
            }

            if ($matchedTokens === null) {
                return null;
            }
        }

        // 4) Construir partes de salida
        $outSurname = $expectedSurname !== '' ? $expectedSurname : implode(' ', $surnameTokens);
        if ($matchedTokens !== null) {
            if (count(self::extractInitials($expectedGivenNames)) <= 1) {
                // Una sola inicial: conservar todos los tokens restantes de nombres
                $outGiven = $remainingStr;
            } else {
                // Múltiples iniciales: conservar solo los tokens coincidentes
                $outGiven = implode(' ', $matchedTokens);
            }
        } else {
            $outGiven = $remainingStr !== '' ? $remainingStr : $expectedGivenNames;
        }

        return [
            'surname' => trim($outSurname),
            'given-names' => trim($outGiven),
        ];
    }

    /**
     * Localiza los índices de los tokens en $normTokens que coinciden con los componentes del apellido.
     */
    private static function findSurnameIndices(array $normTokens, array $surnameParts): ?array {
        $numTokens = count($normTokens);
        $numParts = count($surnameParts);

        // Búsqueda de coincidencia contigua
        for ($i = 0; $i <= $numTokens - $numParts; $i++) {
            $match = true;
            $indices = [];
            for ($j = 0; $j < $numParts; $j++) {
                $tokenClean = preg_replace('/[\-–—\p{Pd}]+/u', ' ', $normTokens[$i + $j]);
                $tokenSubParts = array_values(array_filter(explode(' ', $tokenClean), fn($p) => $p !== ''));

                if ($normTokens[$i + $j] === $surnameParts[$j] || in_array($surnameParts[$j], $tokenSubParts, true)) {
                    $indices[] = $i + $j;
                } else {
                    $match = false;
                    break;
                }
            }
            if ($match && count($indices) === $numParts) {
                return $indices;
            }
        }

        // Coincidencia cuando múltiples componentes están unidos por guion en un único token (ej. "Smith-Jones")
        if ($numParts > 1) {
            $combined = implode('-', $surnameParts);
            $combinedSpace = implode(' ', $surnameParts);
            for ($i = 0; $i < $numTokens; $i++) {
                $t = $normTokens[$i];
                if ($t === $combined || preg_replace('/[\-–—\p{Pd}]+/u', ' ', $t) === $combinedSpace) {
                    return [$i];
                }
            }
        }

        return null;
    }

    /**
     * Extract initials from a given-names string like "J. P.", "M. d. P." or "Juan Pablo"
     * -> ["J", "P"] o ["M", "d", "P"]
     */
    private static function extractInitials(string $givenNames): array {
        $parts = preg_split('/\s+/u', trim($givenNames));
        $initials = [];
        foreach ($parts as $part) {
            $p = rtrim($part, '.');
            if ($p === '') { continue; }
            $initials[] = mb_substr($p, 0, 1);
        }
        return $initials;
    }

    /**
     * Check that each initial matches a distinct token in order.
     * Example: initials [T, T] vs tokens [Tomas, Nahuel] -> FAIL (second T cannot match Nahuel)
     * Example: initials [J, P] vs tokens [Juan, Pablo] -> OK
     * - Hyphenated tokens are split (e.g., "Jean-Pierre").
     */
    private static function collectMatchedTokens(string $remaining, array $initials): ?array {
        if (empty($initials)) { return []; }

        $tokens = array_values(array_filter(preg_split('/\s+/u', $remaining) ?: [], fn($t) => $t !== ''));
        $startIdx = 0; // enforce order; also remove matched tokens to avoid reuse
        $matchedSeq = [];

        foreach ($initials as $initial) {
            $normInitial = self::normalizeString((string)$initial);
            $matched = false;
            $count = count($tokens);

            for ($i = $startIdx; $i < $count; $i++) {
                $t = $tokens[$i] ?? '';
                if ($t === '') { continue; }

                $normT = self::normalizeString($t);

                // consider hyphenated parts
                $parts = preg_split('/[\-–—\p{Pd}]+/u', $normT) ?: [$normT];
                $parts = array_values(array_filter($parts, fn($p) => $p !== ''));

                $partMatch = false;
                foreach ($parts as $p) {
                    if (stripos($p, $normInitial) === 0) { $partMatch = true; break; }
                }

                if ($partMatch || stripos($normT, $normInitial) === 0) {
                    // capture matched token and remove to prevent reuse
                    $matchedSeq[] = $t;
                    array_splice($tokens, $i, 1);
                    $matched = true;
                    // next search must start at the same index since items shifted left
                    $startIdx = $i;
                    break;
                }
            }

            if (!$matched) { return null; }
        }

        return $matchedSeq;
    }
}

?>
