<?php

/* 
 * Copyright (C) 2025-2026 PREBI-SEDICI, Universidad Nacional de La Plata
 * Licensed under GPLv3: see LICENSE file for details.
 */

class IeeeAuthorPatterns {

    /**
     * Pattern matching initials preceding surname (e.g. "J. K. Author", "C. B. Hodges", "M. J. S. da Silva", "M. d. P. Prado-Brand")
     */
    public const INITIALS_SURNAME_REGEX = '/^((?:(?:[A-ZÁÉÍÓÚ]\.|[a-z]{1,4}\.)[\s\-–]*)+)\s+(.+)$/u';

    /**
     * Pattern normalizing author list conjunctions (and, y, e, &) to commas
     */
    public const CONJUNCTIONS_REGEX = '/\s*(?:,\s*)?\b(?:and|y|e)\b\s+|\s*&\s+/iu';

    /**
     * Pattern matching editor role suffixes (e.g. ", Eds.", " Eds", " (Ed.)")
     */
    public const EDITORS_SUFFIX_REGEX = '/(?:,\s*|\s+)(?:Eds?|Coords?|Comps?|\((?:Eds?|Coords?|Comps?)\))\.?$/iu';

    /**
     * Pattern matching 'et al.' suffix
     */
    public const ET_AL_REGEX = '/\b(?:et\s+al\.?)\b/i';

    /**
     * Keywords identifying institutional/corporate authors
     */
    public const INSTITUTION_KEYWORDS = [
        'universidad', 'university', 'instituto', 'institute', 'department',
        'departamento', 'ministerio', 'ministry', 'secretar[ií]a', 'comisi[oó]n',
        'corporation', 'corp', 'inc', 'association', 'asociaci[oó]n', 'ieee',
        'astm', 'ansi', 'iso', 'unesco', 'who', 'oas', 'center', 'centre',
        'grupo', 'group', 'diretrizes', 'decreto', 'lei nº',
        'organization', 'organisation', 'organizaci[oó]n', 'organizaç[aã]o',
        'government', 'gobierno', 'governo', 'agency', 'agencia', 'agência',
        'foundation', 'fundaci[oó]n', 'fundaç[aã]o', 'banco', 'bank',
        'committee', 'comit[eé]', 'council', 'consejo', 'conselho',
        'society', 'sociedad', 'sociedade'
    ];

    public static function getInstitutionPattern(): string {
        return '/\b(' . implode('|', self::INSTITUTION_KEYWORDS) . ')\b/iu';
    }
}
