<?php

/* 
 * Copyright (C) 2025-2026 PREBI-SEDICI, Universidad Nacional de La Plata
 * Licensed under GPLv3: see LICENSE file for details.
 */

class IeeeTitlePatterns {

    /**
     * Citation numbering prefix (e.g. "[1]", "[12]")
     */
    public const CITATION_NUMBER_REGEX = '/^\s*\[(\d+)\]\s*/u';

    /**
     * Title enclosed in quotation marks (English, Spanish, curly or straight quotes)
     */
    public const TITLE_QUOTED_REGEX = '/["“«]([^"”»]+)["”»][,\.]?\s*/u';

    /**
     * Volume, issue, pages, and elocation metadata
     */
    public const VOLUME_REGEX = '/\bvol\.\s*([a-zA-Z0-9]+)/i';
    public const ISSUE_REGEX = '/\b(?:no|n[oº]|issue)\.\s*([a-zA-Z0-9]+)/iu';
    public const PAGES_REGEX = '/\bpp?\.?\s*([a-zA-Z]?\d+)(?:\s*[-–—]\s*([a-zA-Z]?\d+))?/iu';
    public const ELOCATION_REGEX = '/\b(?:article\s*(?:no\.?)?|art\b\.?\s*(?:no\.?)?|elocation-id:?\s*)\s*([a-zA-Z0-9_-]+)/i';
    public const EDITION_REGEX = '/\b(\d+)(?:st|nd|rd|th|a|da|ra|ta)?\s+ed\b/i';

    /**
     * Publication type detection keywords
     */
    public const TYPE_CONFERENCE_REGEX = '/\b(?:in\s+proc|proc|proceedings|conference|congreso|symposium|simposio|workshop|conf|presented\s+at|presentado\s+en|apresentado\s+em)(?:\.|\b)/iu';
    public const TYPE_THESIS_REGEX = '/\b(?:ph\.?d\.?\s*(?:dissertation|thesis)|m\.?s\.?\s*thesis|master(?:\'s)?\s*thesis|tesis\s*(?:doctoral|de\s*maestr[ií]a|de\s*grado|de\s*licenciatura|fin\s*de\s*m[aá]ster)|tese\s*(?:de\s*doutorado|de\s*mestrado)|th[eè]se\s+(?:de\s+doctor(?:at|al)(?:\s+d[\'’]?[eé]tat)?|d[\'’]?[eé]tat|de\s+master)|dissertation|trabajo\s*(?:fin\s*de\s*|de\s*fin\s*de\s*)(?:m[aá]ster|grado))\b/iu';
    public const THESIS_DEGREE_REGEX = '/\b(Ph\.?D\.?\s*dissertation|Ph\.?D\.?\s*thesis|M\.?S\.?\s*thesis|Master(?:\'s)?\s*thesis|Tesis\s*(?:doctoral|de\s*maestr[ií]a|de\s*grado|de\s*licenciatura|fin\s*de\s*m[aá]ster)|Tese\s*(?:de\s*doutorado|de\s*mestrado)|Th[eè]se\s+(?:de\s+doctor(?:at|al)(?:\s+d[\'’]?[eé]tat)?|d[\'’]?[eé]tat|de\s+master)|Dissertation|Trabajo\s*(?:Fin\s*de\s*|de\s*Fin\s*de\s*)(?:M[aá]ster|Grado))\b/iu';
    public const THESIS_REPORT_REGEX = '/\b(?:Tech\.?\s*Rep\.?|Technical\s*Report|Rep\.?)\s*#?([A-Za-z0-9_-]+)/iu';

    /**
     * Institutional keyword pattern for separating institutions from locations (English, Spanish, Portuguese)
     */
    public const INSTITUTIONAL_KEYWORD_REGEX = '/\b(?:univ(?:ersit[yeéad]|ersidade|ersites?|\.)?|dept(?:[o\.]|\.)?|depart(?:ment[s]?|amento[s]?)|fac(?:ult(?:y|ies|ad(?:es)?|ade[s]?|\.))?|sch(?:ool[s]?|\.)?|esc(?:uela[s]?|ola[s]?|\.)?|div(?:is(?:ion[s]?|i[oó]n(?:es)?|ão|\.))?|sect(?:ion[s]?|or(?:es)?|i[oó]n|\.)?|lab(?:orat(?:ory|ories|orio[s]?|ório[s]?|oire[s]?|\.))?|cent(?:er[s]?|re[s]?|ro[s]?|\.)?|inst(?:itut(?:e[s]?|ion[s]?|o[s]?|\.))?|college[s]?|col(?:egio[s]?|égio[s]?|\.)?|acad(?:em(?:y|ies|ia[s]?|ic)|\.)?|polytech(?:nic|\.)?|polit[eé]c(?:nic[ao]s?|\.)?|found(?:ation[s]?|aci[oó]n(?:es)?|aç[aã]o(?:es)?|\.)?|res(?:earch|\.)?|tech\b|radiation\s+lab)/iu';
    public const CHAPTER_INDICATOR = '/\b(?:in|en)\s+(?:e-book|book|livro|libro)\b/i';

    /**
     * Publisher & City in books: "City, Country: Publisher, Year"
     */
    public const BOOK_PUBLISHER_REGEX = '/(?:\.|\,)\s*([A-ZÁÉÍÓÚ][\p{L}\s\.,\-]+?)\s*:\s*([A-ZÁÉÍÓÚ][\p{L}0-9\s\.\-&]+?)(?:,\s*(?:19\d{2}|20\d{2})\b|\s*\.\s*$|$)/u';

    /**
     * Conference location pattern: ", City, State, Country" before optional Month/Day and Year
     */
    public const CONF_LOC_REGEX = '/,\s*([A-ZÁÉÍÓÚ][a-zA-ZáéíóúÁÉÍÓÚ\s\.\-]+?(?:,\s*[A-Z]{2}\b)?(?:,\s*(?:The\s+)?[A-ZÁÉÍÓÚ][a-zA-ZáéíóúÁÉÍÓÚ\s\.\-]+)?)\s*(?=,\s*(?:(?:(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\.?|enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)\s*(?:\d{1,2}(?:\s*[-–—]\s*\d{1,2})?,?\s*)?)?(?:19\d{2}|20\d{2})\b)/u';

    /**
     * Conference editors: ", A. Editor and B. Editor, Eds."
     */
    public const CONFERENCE_EDITOR_REGEX = '/(?:,\s*|\s+)(?P<editor>(?:[A-ZÁÉÍÓÚ][\.\-])+[\s\p{L}\.\-\&\,]+?)\s*,\s*(?:Eds?|Coords?|Comps?)\b\.?,?\s*/iu';

    /**
     * Conference proceedings secondary collection/session subtitle: ", in Slot Ring Antennas II, vol. 3"
     */
    public const CONFERENCE_SUBTITLE_REGEX = '/(?:,\s*|\s+)in\s+([A-ZÁÉÍÓÚ][^,]+?)(?=,\s*(?:vol\.|no\.|issue|pp?\.|\b\d+(?:st|nd|rd|th)?\s+ed|\b(?:19\d{2}|20\d{2})\b))/iu';

    /**
     * Editor in book chapter: "in Title, Name Surname, Ed." or multiple editors
     */
    public const CHAPTER_EDITOR_REGEX = '/(?:in|en)\s+(?P<source>.+?),\s*(?P<editor>[A-ZÁÉÍÓÚ]\.[\s\p{L}\.\-\&\,]+?)\s*,\s*(?:Eds?|Coords?|Comps?)\b\.?,?\s*/iu';

    /**
     * Translator in books: "trans. James Grieve", "trad. Juan Pérez", etc.
     */
    public const TRANSLATOR_REGEX = '/(?:,\s*|\s+)(?:trans\.|trad\.|translated\s+by|traducci[oó]n\s+de|traduzido\s+por)\s+([A-ZÁÉÍÓÚ][\p{L}\.\-\&\,\s]+?)(?<!\b[A-ZÁÉÍÓÚ])(?=\.|\,|$)/iu';

    /**
     * Secondary editor in books: "edited by John Smith", "J. Smith, Ed.", etc.
     */
    public const BOOK_SECONDARY_EDITOR_REGEX = '/(?:,\s*|\s+)(?:(?:edited\s+by|ed\.\s*by|editado\s+por)\s+([A-ZÁÉÍÓÚ][\p{L}\.\-\&\,\s]+?)|([A-ZÁÉÍÓÚ]\.[\s\p{L}\.\-\&\,]+?)\s*,\s*(?:Eds?|Coords?|Comps?)\.?)(?<!\b[A-ZÁÉÍÓÚ])(?=\.|\,|$)/iu';

    /**
     * Web page access date: "Accessed: Feb. 1, 2009" or "Accedido: 10 de marzo de 2021"
     */
    public const WEB_ACCESSED_REGEX = '/(?:accessed|accedido|consultado|recuperado)(?:\s+el)?\s*:?\s*([a-zA-Z0-9\s\.,]+?)(?=\s*(?:de\s+https?:\/\/|de\s+www\.)|\s*\[|\s*(?:available|disponible)\b|\.?\s*$)/iu';
}
