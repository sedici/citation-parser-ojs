<?php

/* 
 * Copyright (C) 2025-2026 PREBI-SEDICI, Universidad Nacional de La Plata
 * Licensed under GPLv3: see LICENSE file for details.
 */

require_once __DIR__ . '/IeeeTitlePatterns.php';
require_once __DIR__ . '/../DateAnalyzer/IeeeDatePatterns.php';
require_once __DIR__ . '/../AuthorAnalyzer/IeeeAuthorAnalyzer.php';

class IeeeTitleAnalyzer {

    private IeeeAuthorAnalyzer $authorAnalyzer;

    public function __construct(?IeeeAuthorAnalyzer $authorAnalyzer = null) {
        $this->authorAnalyzer = $authorAnalyzer ?? new IeeeAuthorAnalyzer();
    }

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
                preg_match(IeeeTitlePatterns::CHAPTER_EDITOR_REGEX, $text) ||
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
        $chapterEditor = [];
        $chapterSource = null;

        $edition = '';
        $editionNum = '';
        if (preg_match(IeeeTitlePatterns::EDITION_REGEX, $containerText, $em)) {
            $edition = $em[0];
            $editionNum = $em[1];
        }

        $chapterTranslators = [];
        if (preg_match(IeeeTitlePatterns::TRANSLATOR_REGEX, $containerText, $ctm)) {
            $rawTrans = trim($ctm[1]);
            $transRes = $this->authorAnalyzer->analyze($rawTrans);
            $tCount = 1;
            foreach ($transRes['value']['authors'] ?? [] as $t) {
                $chapterTranslators['translatorname' . $tCount] = $t['nombres'];
                $chapterTranslators['translatorsurname' . $tCount] = $t['apellido'];
                $tCount++;
            }
        }

        if ($pubType === 'chapter') {
            if (preg_match(IeeeTitlePatterns::CHAPTER_EDITOR_REGEX, $containerText, $cem, PREG_OFFSET_CAPTURE)) {
                $chapterSource = $this->extractSourceFromContainer(trim($cem['source'][0]));
                $rawEditor = trim($cem['editor'][0]);

                $editorResult = $this->authorAnalyzer->analyze($rawEditor);
                $authorsList = $editorResult['value']['authors'] ?? [];
                $counter = 1;
                foreach ($authorsList as $ed) {
                    $chapterEditor['contributorname' . $counter] = $ed['nombres'];
                    $chapterEditor['contributorsurname' . $counter] = $ed['apellido'];
                    $counter++;
                }

                $afterEditor = substr($containerText, $cem[0][1] + strlen($cem[0][0]));
                if (preg_match('/(?:^|[\.,])\s*([A-ZÁÉÍÓÚ][\p{L}\s\.,\-]+?)\s*:\s*([A-ZÁÉÍÓÚ][\p{L}0-9\s\.\-&]+?)(?:,\s*(?:19\d{2}|20\d{2})\b|\s*\.\s*$|$)/u', $afterEditor, $pm)) {
                    $city = trim($pm[1]);
                    $publisher = trim($pm[2]);
                }
            } else {
                if (preg_match(IeeeTitlePatterns::BOOK_PUBLISHER_REGEX, $containerText, $pm, PREG_OFFSET_CAPTURE)) {
                    $city = trim($pm[1][0]);
                    $publisher = trim($pm[2][0]);
                    $beforePub = substr($containerText, 0, $pm[0][1]);
                    $chapterSource = $this->extractSourceFromContainer($beforePub);
                }
            }
        } elseif (preg_match(IeeeTitlePatterns::BOOK_PUBLISHER_REGEX, $containerText, $pm)) {
            $city = trim($pm[1]);
            $publisher = trim($pm[2]);
        }

        // Conference editors
        $confEditors = [];
        if ($pubType === 'confproc' && preg_match(IeeeTitlePatterns::CONFERENCE_EDITOR_REGEX, $containerText, $cem, PREG_OFFSET_CAPTURE)) {
            $editorRaw = $cem['editor'][0];
            $parsedEditors = $this->authorAnalyzer->analyze($editorRaw);
            if (!empty($parsedEditors['value']['authors'])) {
                $counter = 1;
                foreach ($parsedEditors['value']['authors'] as $ed) {
                    $confEditors['contributorname' . $counter] = $ed['nombres'];
                    $confEditors['contributorsurname' . $counter] = $ed['apellido'];
                    $counter++;
                }
            }
            $beforeEd = rtrim(substr($containerText, 0, $cem[0][1]), " \t\n\r,");
            $afterEd = trim(substr($containerText, $cem[0][1] + strlen($cem[0][0])), " \t\n\r,.");
            $containerText = $beforeEd . ($afterEd !== '' ? ', ' . $afterEd : '');
        }

        // Conference secondary collection / session subtitle
        $confSubTitle = '';
        if ($pubType === 'confproc' && preg_match(IeeeTitlePatterns::CONFERENCE_SUBTITLE_REGEX, $containerText, $csm, PREG_OFFSET_CAPTURE)) {
            $confSubTitle = trim($csm[1][0]);
            $beforeSub = rtrim(substr($containerText, 0, $csm[0][1]), " \t\n\r,");
            $afterSub = trim(substr($containerText, $csm[0][1] + strlen($csm[0][0])), " \t\n\r,.");
            $containerText = $beforeSub . ($afterSub !== '' ? ', ' . $afterSub : '');
        }

        // Conference location
        $confLoc = '';
        if ($pubType === 'confproc' && preg_match(IeeeTitlePatterns::CONF_LOC_REGEX, $containerText, $clm)) {
            $candidateLoc = trim($clm[1], " \t\n\r,");
            if (!preg_match('/\b(?:vol|no|pp|jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec|symp|symposium|conf|conference|workshop|roundtable|proc|proceedings|eds?|coords?|comps?)\b/i', $candidateLoc)) {
                $confLoc = $candidateLoc;
            }
        }

        // Thesis metadata in quoted container
        $degree = '';
        $institution = '';
        $thesisLoc = '';
        $thesisComment = '';
        if ($pubType === 'thesis' && preg_match(IeeeTitlePatterns::THESIS_DEGREE_REGEX, $containerText, $tdm)) {
            $degree = $tdm[1];
            $afterDegree = preg_replace('/^.*?' . preg_quote($degree, '/') . '[\s\-\–—\]\)\}\>,.]*/iu', '', $containerText);
            $meta = $this->parseThesisMetadata($afterDegree, $degree);
            $institution = $meta['institution'];
            $thesisLoc = $meta['loc'];
            $thesisComment = $meta['comment'];
        }

        // Webpage access date
        $dateInCitation = '';
        if (preg_match(IeeeTitlePatterns::WEB_ACCESSED_REGEX, $containerText, $wam)) {
            $dateInCitation = trim($wam[1], " \t\n\r,.;");
        }

        $isProceedings = false;
        $confNameForTag = '';
        if ($pubType === 'webpage') {
            $source = $this->extractWebSource($containerText);
        } else {
            // Extract container / source name: everything before volume, issue, pages, or year
            if ($pubType === 'chapter' && !empty($chapterSource)) {
                $source = $chapterSource;
            } else {
                $isPresentedAt = (bool)preg_match('/^(?:presented\s+at|presentado\s+en|apresentado\s+em)\b/iu', $containerText);
                $isProceedings = ($pubType === 'confproc' && !$isPresentedAt && (bool)preg_match('/^(?:in|en|nos|nas)\s+/iu', $containerText));

                $source = $this->extractSourceFromContainer($containerText);
                if ($confLoc !== '') {
                    $cleanConfLoc = rtrim($confLoc, '.');
                    if ($cleanConfLoc !== '' && strpos($source, $cleanConfLoc) !== false) {
                        $source = rtrim(str_replace([$confLoc, $cleanConfLoc], '', $source), " \t\n\r,");
                    }
                }
                if ($pubType === 'confproc') {
                    $confNameForTag = $this->cleanConferenceName($source);
                    if (!$isProceedings && empty($confSubTitle)) {
                        // Unpublished presentation ("presented at ..."): only <conf-name>, no <source>
                        $source = '';
                    }
                }
            }
        }

        $loc = $confLoc ?: ($thesisLoc ?: $city);
        $finalSource = !empty($confSubTitle) ? $confSubTitle : $source;
        $finalConfName = $pubType === 'confproc' ? $confNameForTag : $source;

        $result = [
            'title' => $rawTitle,
            'titulo' => $rawTitle,
            'article-title' => $rawTitle,
            'article_title' => $rawTitle,
            'source' => $finalSource,
            'revista' => $source,
            'book' => $finalSource,
            'conf-name' => $finalConfName,
            'is_proceedings' => $isProceedings,
            'conf-loc' => $confLoc,
            'publishername' => $pubType === 'thesis' ? $institution : ($publisher ?: ($institution ?: ($finalConfName ?: $source))),
            'publisher-name' => $pubType === 'thesis' ? $institution : ($publisher ?: ($institution ?: ($finalConfName ?: $source))),
            'institution' => $institution,
            'degree' => $degree,
            'comment' => !empty($thesisComment) ? $thesisComment : (!empty($degree) ? '[' . $degree . ']' : (($pubType === 'thesis' || $pubType === 'confproc') ? '' : $source)),
            'volumen' => $volume,
            'volume' => $volume,
            'nedicio' => $issue,
            'issue' => $issue,
            'nedition' => $editionNum,
            'nedicion' => $editionNum,
            'edicion' => $edition,
            'edition' => $edition,
            'editorial' => $publisher,
            'publisher-loc' => $loc,
            'publisherloc' => $loc,
            'paginas' => $pages,
            'pages' => $pages,
            'page-range' => $pages,
            'fpage' => $fpage,
            'lpage' => $lpage,
            'elocation-id' => $elocationId,
            'articlenumber' => $elocationId,
            'date_in_citation' => $dateInCitation,
        ];

        if (!empty($confEditors)) {
            $result = array_merge($result, $confEditors);
        }

        if (!empty($chapterEditor)) {
            $result = array_merge($result, $chapterEditor);
        }

        if (!empty($chapterTranslators)) {
            $result = array_merge($result, $chapterTranslators);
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
        $rawPart = $parts[0] ?? $source;

        // If followed by a comma-separated locator/date ($parts > 1), a dot before that comma is an abbreviation dot (e.g. "Opt. Lett., vol. 11", "Symp., Jul. 2006")
        if (count($parts) > 1) {
            return trim($rawPart, " \t\n\r,");
        }

        return trim($rawPart, " \t\n\r,.");
    }

    /**
     * Cleans and extracts website name from container text for webpages.
     */
    public function extractWebSource(string $containerText): string {
        $s = preg_replace('/^(?:in|en)\s+/iu', '', $containerText);
        $s = preg_replace(IeeeUrlPatterns::ONLINE_ANNOTATION_REGEX, '', $s);
        $s = preg_replace('/(?:Available|Disponible)(?:\s*(?:at|en))?:?\s*/iu', '', $s);
        $s = preg_replace(IeeeUrlPatterns::ONLINE_AVAILABLE_REGEX, '', $s);
        $s = preg_replace(IeeeUrlPatterns::GENERIC_URL_REGEX, '', $s);
        $s = preg_replace(IeeeTitlePatterns::WEB_ACCESSED_REGEX, '', $s);
        $s = preg_replace('/\.?\s*(?:accessed|accedido|consultado|recuperado)(?:\s+el)?(?:\s*:)?\b.*/iu', '', $s);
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

        // 1. Strip leading "in" / "en" / "presented at" / "presentado en"
        $clean = preg_replace('/^(?:in|en|nos|nas|presented\s+at|presentado\s+en|apresentado\s+em)(?:\s+(?:the|las?|los?|el))?(?:\s*:|\s+)/iu', '', $clean);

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
        // Handle Confproc references (e.g. unquoted online presentations)
        if ($pubType === 'confproc') {
            $confName = '';
            $confLoc = '';
            $procSource = '';
            $isProceedings = false;
            $title = $restText;
            if (preg_match('/^(.+?)\.\s*((?:presented\s+at(?:\s+the)?|presentado\s+en(?:\s+(?:el|la|los|las))?|apresentado\s+em(?:\s+(?:o|a|os|as))?|in\s+Proc\.\s*|in\s+proceedings\s+of\s*))(.+)$/iu', $restText, $cm)) {
                $title = trim($cm[1], " \t\n\r,.");
                $intro = trim($cm[2]);
                $isProceedings = (bool)preg_match('/^in\b/iu', $intro);
                $confBody = trim($cm[3], " \t\n\r,.");
                if (preg_match(IeeeTitlePatterns::CONF_LOC_REGEX, ', ' . $confBody, $clm)) {
                    $candidateLoc = trim($clm[1], " \t\n\r,");
                    if (!preg_match('/\b(?:vol|no|pp|jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec|symp|symposium|conf|conference|workshop|roundtable|proc|proceedings|eds?|coords?|comps?)\b/i', $candidateLoc)) {
                        $confLoc = $candidateLoc;
                        $confBody = trim(str_replace($confLoc, '', $confBody), " \t\n\r,.");
                    }
                }
                $confName = $this->cleanConferenceName($confBody);
                if ($isProceedings) {
                    $procSource = trim(preg_replace('/^in\s+/iu', '', $intro . ' ' . $confBody), " \t\n\r,");
                }
            }

            return [
                'title' => $title,
                'titulo' => $title,
                'article-title' => $title,
                'article_title' => $title,
                'source' => $procSource,
                'revista' => $procSource,
                'book' => $procSource,
                'conf-name' => $confName,
                'is_proceedings' => $isProceedings,
                'conf-loc' => $confLoc,
                'publisher-loc' => $confLoc,
                'publisherloc' => $confLoc,
                'editorial' => '',
                'publisher-name' => $confName,
                'publishername' => $confName,
                'volumen' => '',
                'volume' => '',
                'paginas' => '',
                'pages' => '',
                'page-range' => '',
                'fpage' => '',
                'lpage' => '',
                'nedition' => '',
                'nedicion' => '',
                'edition' => '',
                'edicion' => '',
            ];
        }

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
            $meta = $this->parseThesisMetadata($afterDegree, $degree);

            return [
                'title' => $rawTitle,
                'titulo' => $rawTitle,
                'article-title' => $rawTitle,
                'article_title' => $rawTitle,
                'source' => $rawTitle,
                'comment' => $meta['comment'],
                'degree' => $degree,
                'institution' => $meta['institution'],
                'publisher-name' => $meta['institution'],
                'publishername' => $meta['institution'],
                'publisher-loc' => $meta['loc'],
                'publisherloc' => $meta['loc'],
            ];
        }

        // Default: Book parsing
        $dateInCitation = '';
        if (preg_match(IeeeTitlePatterns::WEB_ACCESSED_REGEX, $restText, $wam)) {
            $dateInCitation = trim($wam[1], " \t\n\r,.;");
            $restText = preg_replace('/\.?\s*(?:accessed|accedido|consultado|recuperado)(?:\s+el)?\s*:?\s*[a-zA-Z0-9\s\.,]+?(?=\s*(?:de\s+https?:\/\/|de\s+www\.)|\s*\[|\s*(?:available|disponible)\b|\.?\s*$)/iu', '', $restText);
            $restText = trim($restText, " \t\n\r,.");
        }
        $edition = '';
        $editionNum = '';
        if (preg_match(IeeeTitlePatterns::EDITION_REGEX, $restText, $em)) {
            $edition = $em[0];
            $editionNum = $em[1];
            $restText = preg_replace('/,\s*' . preg_quote($edition, '/') . '/i', '', $restText);
        }

        $volume = '';
        if (preg_match(IeeeTitlePatterns::VOLUME_REGEX, $restText, $vm)) {
            $volume = $vm[1];
            $restText = preg_replace('/,\s*' . preg_quote($vm[0], '/') . '/i', '', $restText);
        }

        $fpage = '';
        $lpage = '';
        $pages = '';
        if (preg_match(IeeeTitlePatterns::PAGES_REGEX, $restText, $pm2)) {
            $fpage = $pm2[1];
            $lpage = isset($pm2[2]) && !empty($pm2[2]) ? $pm2[2] : $pm2[1];
            $pages = $fpage . (!empty($pm2[2]) ? '-' . $pm2[2] : '');
            $restText = preg_replace('/,\s*' . preg_quote($pm2[0], '/') . '/i', '', $restText);
        }

        // Translators in books (e.g. trans. James Grieve)
        $translators = [];
        if (preg_match(IeeeTitlePatterns::TRANSLATOR_REGEX, $restText, $tm, PREG_OFFSET_CAPTURE)) {
            $rawTranslator = trim($tm[1][0]);
            $transResult = $this->authorAnalyzer->analyze($rawTranslator);
            $transList = $transResult['value']['authors'] ?? [];
            $tCount = 1;
            foreach ($transList as $trans) {
                $translators['translatorname' . $tCount] = $trans['nombres'];
                $translators['translatorsurname' . $tCount] = $trans['apellido'];
                $tCount++;
            }
            $restText = substr($restText, 0, $tm[0][1]) . substr($restText, $tm[0][1] + strlen($tm[0][0]));
        }

        // Secondary editors in books (e.g. edited by John Smith or J. Smith, Ed.)
        $secondaryEditors = [];
        if (preg_match(IeeeTitlePatterns::BOOK_SECONDARY_EDITOR_REGEX, $restText, $sem, PREG_OFFSET_CAPTURE)) {
            $rawSecEditor = trim(!empty($sem[1][0]) ? $sem[1][0] : ($sem[2][0] ?? ''));
            if (!empty($rawSecEditor)) {
                $secEdResult = $this->authorAnalyzer->analyze($rawSecEditor);
                $secEdList = $secEdResult['value']['authors'] ?? [];
                $eCount = 1;
                foreach ($secEdList as $secEd) {
                    $secondaryEditors['contributorname' . $eCount] = $secEd['nombres'];
                    $secondaryEditors['contributorsurname' . $eCount] = $secEd['apellido'];
                    $eCount++;
                }
            }
            $restText = substr($restText, 0, $sem[0][1]) . substr($restText, $sem[0][1] + strlen($sem[0][0]));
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
        $cleanTitle = trim($rawTitle, " \t\n\r,.");

        $bookResult = [
            'title' => $cleanTitle,
            'titulo' => $cleanTitle,
            'source' => $cleanTitle,
            'editorial' => $publisher,
            'publisher-name' => $publisher,
            'publishername' => $publisher,
            'edicion' => $edition,
            'edition' => $edition,
            'nedicion' => $editionNum,
            'nedition' => $editionNum,
            'publisher-loc' => $city,
            'publisherloc' => $city,
            'volumen' => $volume,
            'volume' => $volume,
            'paginas' => $pages,
            'pages' => $pages,
            'page-range' => $pages,
            'fpage' => $fpage,
            'lpage' => $lpage,
            'date_in_citation' => $dateInCitation,
        ];

        if (!empty($translators)) {
            $bookResult = array_merge($bookResult, $translators);
        }
        if (!empty($secondaryEditors)) {
            $bookResult = array_merge($bookResult, $secondaryEditors);
        }

        return $bookResult;
    }

    /**
     * Parses thesis metadata (institution, location, report number) from the text following the degree.
     * Supports English, Spanish, and Portuguese institutional terms and IEEE abbreviations.
     *
     * @param string $afterDegree
     * @param string $degree
     * @return array ['institution' => string, 'loc' => string, 'report' => string, 'comment' => string]
     */
    public function parseThesisMetadata(string $afterDegree, string $degree): array {
        // 1. Strip year and anything after year
        $clean = preg_replace('/(?:\s*,|\s*\-|\s*[\(\[])?\s*(?:19\d{2}|20\d{2})\b.*/u', '', $afterDegree);
        $clean = trim($clean, " \t\n\r,.;:[](){}<>-–—");

        // 2. Extract technical report number if present (e.g. "Tech. Rep. 16854")
        $report = '';
        if (preg_match(IeeeTitlePatterns::THESIS_REPORT_REGEX, $clean, $rm)) {
            $report = trim($rm[0], " \t\n\r,.;");
            $clean = preg_replace('/,?\s*' . preg_quote($rm[0], '/') . '/i', '', $clean);
            $clean = trim($clean, " \t\n\r,.;:[](){}<>-–—");
        }

        // 3. Strip "unpublished" / "no publicada"
        $clean = preg_replace('/^(?:no\s+publicada|unpublished)\b[\s,]*/iu', '', $clean);
        $clean = trim($clean, " \t\n\r,.;:[](){}<>-–—");

        $institution = '';
        $loc = '';

        if ($clean !== '' && !preg_match('/^\d+$/', $clean)) {
            if (strpos($clean, ',') !== false) {
                // Split parts preserving internal and abbreviation dots
                $rawParts = explode(',', $clean);
                $parts = [];
                foreach ($rawParts as $p) {
                    $pTrimmed = trim($p, " \t\n\r;:[](){}<>-–—");
                    if ($pTrimmed !== '') {
                        $parts[] = $pTrimmed;
                    }
                }

                $instParts = [];
                $locParts = [];
                $foundLocation = false;

                foreach ($parts as $part) {
                    if (!$foundLocation && preg_match(IeeeTitlePatterns::INSTITUTIONAL_KEYWORD_REGEX, $part)) {
                        $instParts[] = $part;
                    } else {
                        $foundLocation = true;
                        $locParts[] = $part;
                    }
                }

                // Fallback: if no institutional keyword matched the first part, assign first part to institution
                if (empty($instParts) && !empty($locParts)) {
                    $instParts[] = array_shift($locParts);
                }

                $institution = implode(', ', $instParts);
                $loc = implode(', ', $locParts);
            } else {
                $institution = $clean;
            }
        }

        // Clean trailing punctuation on institution while preserving abbreviation dot (e.g. Eng., Sci., Univ., Dept., Lab.)
        $institution = trim($institution, " \t\n\r,;:[](){}<>-–—");
        if (str_ends_with($institution, '.') && !preg_match('/\b(?:[A-Za-z]{1,6}|[A-Z][a-z]{1,5})\.$/u', $institution)) {
            $institution = rtrim($institution, '.');
        }

        $loc = trim($loc, " \t\n\r,.;:[](){}<>-–—");

        $comment = !empty($report) ? $report : (!empty($degree) ? '[' . $degree . ']' : '');

        return [
            'institution' => $institution,
            'loc' => $loc,
            'report' => $report,
            'comment' => $comment,
        ];
    }
}
