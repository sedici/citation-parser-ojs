<?php

/* 
 * Copyright (C) 2025-2026 PREBI-SEDICI, Universidad Nacional de La Plata
 * Licensed under GPLv3: see LICENSE file for details.
 */

require_once __DIR__ . '/IeeeTitlePatterns.php';
require_once __DIR__ . '/../DateAnalyzer/IeeeDatePatterns.php';

class IeeeTitleAnalyzer {

    /**
     * Strips leading citation numbering prefix [X].
     */
    public function stripCitationNumber(string $text): string {
        return trim(preg_replace(IeeeTitlePatterns::CITATION_NUMBER_REGEX, '', $text));
    }

    /**
     * Detects publication type from container or reference text.
     */
    public function detectPublicationType(string $text, bool $hasQuotes, array $urlData = [], ?string $fullText = null): string {
        $context = $fullText ?? $text;

        if (preg_match(IeeeTitlePatterns::TYPE_CONFERENCE_REGEX, $text) || preg_match(IeeeTitlePatterns::TYPE_CONFERENCE_REGEX, $context)) {
            return 'confproc';
        }
        if (preg_match(IeeeTitlePatterns::TYPE_THESIS_REGEX, $text) || preg_match(IeeeTitlePatterns::TYPE_THESIS_REGEX, $context)) {
            return 'thesis';
        }

        if ($hasQuotes) {
            if (preg_match(IeeeTitlePatterns::CHAPTER_INDICATOR, $text) ||
                (preg_match('/^(?:in|en)\s+/i', $text) && preg_match(IeeeTitlePatterns::BOOK_PUBLISHER_REGEX, $text))) {
                return 'chapter';
            }

            // Check if webpage: has online markers or URL, but NO DOI and NO journal volume/issue/pages
            $hasDoi = !empty($urlData['doi']) || preg_match(IeeeUrlPatterns::DOI_REGEX, $context);
            $hasVolIssuePages = preg_match(IeeeTitlePatterns::VOLUME_REGEX, $text) ||
                                preg_match(IeeeTitlePatterns::ISSUE_REGEX, $text) ||
                                preg_match(IeeeTitlePatterns::PAGES_REGEX, $text);

            $hasOnlineMarkers = !empty($urlData['url']) ||
                                preg_match('/\[(?:Online|En\s*l[ií]nea|Online\s*Video)\]|Available:|Disponible:|Accessed:|Accedido:|Consultado:|Recuperado:/iu', $context);

            if ($hasOnlineMarkers && !$hasDoi && !$hasVolIssuePages) {
                return 'webpage';
            }

            return 'journal';
        }

        // Without quotes, if it has publisher pattern or edition, it is a book
        if (preg_match(IeeeTitlePatterns::BOOK_PUBLISHER_REGEX, $text) || preg_match(IeeeTitlePatterns::EDITION_REGEX, $text)) {
            return 'book';
        }

        $hasDoi = !empty($urlData['doi']) || preg_match(IeeeUrlPatterns::DOI_REGEX, $context);
        $hasVolIssuePages = preg_match(IeeeTitlePatterns::VOLUME_REGEX, $text) ||
                            preg_match(IeeeTitlePatterns::ISSUE_REGEX, $text) ||
                            preg_match(IeeeTitlePatterns::PAGES_REGEX, $text);

        $hasOnlineMarkers = !empty($urlData['url']) ||
                            preg_match('/\[(?:Online|En\s*l[ií]nea|Online\s*Video)\]|Available:|Disponible:|Accessed:|Accedido:|Consultado:|Recuperado:/iu', $context);

        if ($hasOnlineMarkers && !$hasDoi && !$hasVolIssuePages) {
            return 'webpage';
        }

        return 'book';
    }

    /**
     * Parses container metadata (journal, conference, etc.) when title is quoted.
     */
    public function parseQuotedContainer(string $rawTitle, string $containerText, string $pubType): array {
        $volume = '';
        if (preg_match(IeeeTitlePatterns::VOLUME_REGEX, $containerText, $m)) {
            $volume = $m[1];
        }

        $issue = '';
        if (preg_match(IeeeTitlePatterns::ISSUE_REGEX, $containerText, $m)) {
            $issue = $m[1];
        }

        $fpage = '';
        $lpage = '';
        $pages = '';
        if (preg_match(IeeeTitlePatterns::PAGES_REGEX, $containerText, $m)) {
            $fpage = $m[1];
            $lpage = isset($m[2]) && !empty($m[2]) ? $m[2] : $m[1];
            $pages = $fpage . (!empty($m[2]) ? '-' . $m[2] : '');
        }

        $elocationId = '';
        if (preg_match(IeeeTitlePatterns::ELOCATION_REGEX, $containerText, $m)) {
            $elocationId = $m[1];
        }

        $publisher = '';
        $city = '';
        if (preg_match(IeeeTitlePatterns::BOOK_PUBLISHER_REGEX, $containerText, $pm)) {
            $city = trim($pm[1]);
            $publisher = trim($pm[2]);
        }

        // Conference location
        $confLoc = '';
        if ($pubType === 'confproc' && preg_match(IeeeTitlePatterns::CONF_LOC_REGEX, $containerText, $clm)) {
            $candidateLoc = trim($clm[1]);
            if (!preg_match('/\b(?:vol|no|pp|jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)\b/i', $candidateLoc)) {
                $confLoc = $candidateLoc;
            }
        }

        // Chapter editors
        $chapterEditor = [];
        if ($pubType === 'chapter' && preg_match(IeeeTitlePatterns::CHAPTER_EDITOR_REGEX, $containerText, $cem)) {
            $rawEditor = trim($cem['editor']);
            if (preg_match('/^([A-Z]\.[\s[A-Z]\.]*)\s+([A-ZÁÉÍÓÚ][\p{L}\-\s]+)$/u', $rawEditor, $em)) {
                $chapterEditor = [
                    'contributorname1' => trim($em[1]),
                    'contributorsurname1' => trim($em[2]),
                ];
            }
        }

        // Thesis metadata in quoted container
        $degree = '';
        $institution = '';
        $thesisLoc = '';
        if ($pubType === 'thesis' && preg_match(IeeeTitlePatterns::THESIS_DEGREE_REGEX, $containerText, $tdm)) {
            $degree = $tdm[1];
            $afterDegree = preg_replace('/^.*?' . preg_quote($degree, '/') . '[\s\-\–—\]\)\}\>,.]*/iu', '', $containerText);
            $afterDegree = preg_replace('/(?:\s*,|\s*\-|\s*[\(\[])?\s*(?:19\d{2}|20\d{2})\b.*/u', '', $afterDegree);
            $afterDegree = trim($afterDegree, " \t\n\r,.;:[](){}<>-–—");

            if ($afterDegree !== '' && !preg_match('/^\d+$/', $afterDegree)) {
                if (strpos($afterDegree, ',') !== false) {
                    $parts = array_map(function($p) { return trim($p, " \t\n\r,.;:[](){}<>-–—"); }, explode(',', $afterDegree));
                    $parts = array_values(array_filter($parts));
                    if (!empty($parts) && preg_match('/^(?:no\s+publicada|unpublished)\b/iu', $parts[0])) {
                        array_shift($parts);
                    }
                    $institution = array_shift($parts) ?? '';
                    $thesisLoc = implode(', ', $parts);
                } else {
                    if (!preg_match('/^(?:no\s+publicada|unpublished)\b/iu', $afterDegree)) {
                        $institution = $afterDegree;
                    }
                }
            }

            $institution = trim($institution, " \t\n\r,.;:[](){}<>-–—");
            if (strlen($institution) <= 1) {
                $institution = '';
            }
            $thesisLoc = trim($thesisLoc, " \t\n\r,.;:[](){}<>-–—");
        }

        // Webpage access date
        $dateInCitation = '';
        if (preg_match(IeeeTitlePatterns::WEB_ACCESSED_REGEX, $containerText, $wam)) {
            $dateInCitation = trim($wam[1], " \t\n\r,.;");
        }

        if ($pubType === 'webpage') {
            $source = $this->extractWebSource($containerText);
        } else {
            // Extract container / source name: everything before volume, issue, pages, or year
            $source = $this->extractSourceFromContainer($containerText);
            if ($confLoc && strpos($source, $confLoc) !== false) {
                $source = trim(str_replace($confLoc, '', $source), " \t\n\r,.");
            }
            if (!empty($chapterEditor) && preg_match(IeeeTitlePatterns::CHAPTER_EDITOR_REGEX, $containerText, $cem)) {
                $source = trim($cem['source'], " \t\n\r,.");
            }
            if ($pubType === 'confproc') {
                $source = $this->cleanConferenceName($source);
            }
        }

        $loc = $confLoc ?: ($thesisLoc ?: $city);

        $result = [
            'title' => $rawTitle,
            'titulo' => $rawTitle,
            'article-title' => $rawTitle,
            'article_title' => $rawTitle,
            'source' => $source,
            'revista' => $source,
            'book' => $source,
            'conf-name' => $source,
            'conf-loc' => $confLoc,
            'publishername' => $pubType === 'thesis' ? $institution : ($publisher ?: ($institution ?: $source)),
            'publisher-name' => $pubType === 'thesis' ? $institution : ($publisher ?: ($institution ?: $source)),
            'institution' => $institution,
            'degree' => $degree,
            'comment' => !empty($degree) ? '[' . $degree . ']' : ($pubType === 'thesis' ? '' : $source),
            'volumen' => $volume,
            'volume' => $volume,
            'nedicio' => $issue,
            'issue' => $issue,
            'nedition' => '',
            'editorial' => $publisher,
            'publisher-loc' => $loc,
            'publisherloc' => $loc,
            'paginas' => $pages,
            'pages' => $pages,
            'page-range' => $pages,
            'fpage' => $fpage,
            'lpage' => $lpage,
            'elocation-id' => $elocationId,
            'date_in_citation' => $dateInCitation,
        ];

        if (!empty($chapterEditor)) {
            $result = array_merge($result, $chapterEditor);
        }

        return $result;
    }

    /**
     * Extracts source/container name before volume, issue, pages, edition, year, or month.
     */
    public function extractSourceFromContainer(string $containerText): string {
        $source = preg_replace('/^(?:in|en)\s+/iu', '', $containerText);

        $monthPatterns = substr(IeeeDatePatterns::MONTH_REGEX, 1, -2);
        $parts = preg_split('/,\s*(?:vol\.|no\.|issue|pp?\.|\b\d+(?:st|nd|rd|th)?\s+ed|\b(?:19\d{2}|20\d{2})\b|' . $monthPatterns . ')/iu', $source);
        $candidate = trim($parts[0] ?? $source, " \t\n\r,.");

        return $candidate;
    }

    /**
     * Cleans and extracts website name from container text for webpages.
     */
    public function extractWebSource(string $containerText): string {
        $s = preg_replace('/^(?:in|en)\s+/iu', '', $containerText);
        $s = preg_replace(IeeeUrlPatterns::ONLINE_ANNOTATION_REGEX, '', $s);
        $s = preg_replace('/(?:Available|Disponible)(?:\s*(?:at|en))?:?\s*/iu', '', $s);
        $s = preg_replace(IeeeUrlPatterns::GENERIC_URL_REGEX, '', $s);
        $s = preg_replace(IeeeTitlePatterns::WEB_ACCESSED_REGEX, '', $s);
        $monthPatterns = substr(IeeeDatePatterns::MONTH_REGEX, 1, -2);
        $s = preg_replace('/,?\s*(?:' . $monthPatterns . ')\.?,?\s*(?:\d{1,2},?)?\s*(?:19\d{2}|20\d{2})?.*/iu', '', $s);
        $s = preg_replace('/,?\s*(?:19\d{2}|20\d{2})\b.*/', '', $s);

        $s = trim($s, " \t\n\r,.;");
        if (preg_match('/^\d+$/', $s)) {
            return '';
        }
        return $s;
    }

    /**
     * Cleans conference name by stripping introductory formulas ("in proceedings of", "Proc.", etc.).
     */
    public function cleanConferenceName(string $name): string {
        $clean = trim($name, " \t\n\r,.");

        // 1. Strip leading "in" / "en" (with optional article: "in the", "en el", "en la", etc.)
        $clean = preg_replace('/^(?:in|en|nos|nas)(?:\s+(?:the|las?|los?|el))?(?:\s*:|\s+)/iu', '', $clean);

        // 2. Strip conference proceedings prefixes (English, Spanish, Portuguese)
        $prefixPattern = '/^(?:(?:the|las?|los?|el)\s+)?(?:proceedings|proc\.?|actas|memorias|anales|anais|res[uú]menes|trabajos)(?:\s+(?:of\s+the\b|of\b|de\s+(?:las?|los?)\b|del\b|de\b|do\b|da\b|dos\b|das\b)|\s*[-–—]\s*|\s*,|\s+)/iu';

        $stripped = preg_replace($prefixPattern, '', $clean);
        $stripped = trim($stripped, " \t\n\r,.");
        if (!empty($stripped)) {
            $clean = $stripped;
        }

        return $clean;
    }

    /**
     * Parses unquoted references (books, theses, webpages, etc.).
     */
    public function parseUnquotedContent(string $restText, string $pubType): array {
        // Handle Webpage references
        if ($pubType === 'webpage') {
            $dateInCitation = '';
            if (preg_match(IeeeTitlePatterns::WEB_ACCESSED_REGEX, $restText, $wam)) {
                $dateInCitation = trim($wam[1], " \t\n\r,.;");
            }

            $cleanRest = preg_replace(IeeeTitlePatterns::WEB_ACCESSED_REGEX, '', $restText);
            $cleanRest = preg_replace('/,?\s*\((?:19\d{2}|20\d{2})\)/', '', $cleanRest);
            $cleanRest = preg_replace('/,?\s*(?:19\d{2}|20\d{2})\b/', '', $cleanRest);
            $cleanRest = trim($cleanRest, " \t\n\r,.;");

            $title = $cleanRest;
            $source = '';
            if (preg_match('/^(.+?)\.\s+([A-ZÁÉÍÓÚ][\p{L}0-9\s\.\-]+)$/u', $cleanRest, $sm)) {
                $title = trim($sm[1], " \t\n\r,.;");
                $source = trim($sm[2], " \t\n\r,.;");
            }

            return [
                'title' => $title,
                'titulo' => $title,
                'article-title' => $title,
                'article_title' => $title,
                'source' => $source,
                'date_in_citation' => $dateInCitation,
                'publisher-loc' => '',
                'publisherloc' => '',
                'editorial' => '',
                'publisher-name' => '',
                'publishername' => '',
                'volumen' => '',
                'volume' => '',
                'paginas' => '',
                'pages' => '',
                'page-range' => '',
                'fpage' => '',
                'lpage' => '',
            ];
        }

        // Handle Thesis references
        if ($pubType === 'thesis' && preg_match(IeeeTitlePatterns::THESIS_DEGREE_REGEX, $restText, $tm, PREG_OFFSET_CAPTURE)) {
            $rawTitle = trim(substr($restText, 0, $tm[0][1]), " \t\n\r,.;:[](){}<>-–—");
            $degree = $tm[1][0];
            $afterDegree = substr($restText, $tm[0][1] + strlen($tm[0][0]));
            $afterDegree = preg_replace('/^[\s\-\–—\]\)\}\>,.]*/iu', '', $afterDegree);
            $cleanAfter = preg_replace('/(?:\s*,|\s*\-|\s*[\(\[])?\s*(?:19\d{2}|20\d{2})\b.*/u', '', $afterDegree);
            $cleanAfter = trim($cleanAfter, " \t\n\r,.;:[](){}<>-–—");

            $institution = '';
            $loc = '';
            if ($cleanAfter !== '' && !preg_match('/^\d+$/', $cleanAfter)) {
                if (strpos($cleanAfter, ',') !== false) {
                    $parts = array_map(function($p) { return trim($p, " \t\n\r,.;:[](){}<>-–—"); }, explode(',', $cleanAfter));
                    $parts = array_values(array_filter($parts));
                    if (!empty($parts) && preg_match('/^(?:no\s+publicada|unpublished)\b/iu', $parts[0])) {
                        array_shift($parts);
                    }
                    $institution = array_shift($parts) ?? '';
                    $loc = implode(', ', $parts);
                } else {
                    if (!preg_match('/^(?:no\s+publicada|unpublished)\b/iu', $cleanAfter)) {
                        $institution = $cleanAfter;
                    }
                }
            }

            $institution = trim($institution, " \t\n\r,.;:[](){}<>-–—");
            if (strlen($institution) <= 1) {
                $institution = '';
            }
            $loc = trim($loc, " \t\n\r,.;:[](){}<>-–—");

            return [
                'title' => $rawTitle,
                'titulo' => $rawTitle,
                'source' => $rawTitle,
                'comment' => '[' . $degree . ']',
                'degree' => $degree,
                'institution' => $institution,
                'publisher-name' => $institution,
                'publishername' => $institution,
                'publisher-loc' => $loc,
                'publisherloc' => $loc,
            ];
        }

        // Default: Book parsing
        $edition = '';
        $editionNum = '';
        if (preg_match(IeeeTitlePatterns::EDITION_REGEX, $restText, $em)) {
            $edition = $em[0];
            $editionNum = $em[1];
        }

        $publisher = '';
        $city = '';
        $titleEnd = strlen($restText);
        if (preg_match(IeeeTitlePatterns::BOOK_PUBLISHER_REGEX, $restText, $pm, PREG_OFFSET_CAPTURE)) {
            $city = trim($pm[1][0]);
            $publisher = trim($pm[2][0]);
            $titleEnd = $pm[0][1];
        }

        $rawTitle = substr($restText, 0, $titleEnd);
        if ($edition) {
            $rawTitle = preg_replace('/,\s*' . preg_quote($edition, '/') . '/i', '', $rawTitle);
        }
        $cleanTitle = trim($rawTitle, " \t\n\r,.");

        return [
            'title' => $cleanTitle,
            'titulo' => $cleanTitle,
            'source' => $cleanTitle,
            'editorial' => $publisher,
            'publisher-name' => $publisher,
            'publishername' => $publisher,
            'edicion' => $edition,
            'nedicion' => $editionNum,
            'publisher-loc' => $city,
            'publisherloc' => $city,
            'volumen' => '',
            'volume' => '',
            'paginas' => '',
            'pages' => '',
            'page-range' => '',
            'fpage' => '',
            'lpage' => '',
        ];
    }
}
