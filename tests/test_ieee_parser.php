<?php

/* 
 * Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
 * Licensed under GPLv3: see LICENSE file for details.
 */

require_once __DIR__ . '/../Reference.php';
require_once __DIR__ . '/../ReferencesManager.php';
require_once __DIR__ . '/../JATSReference.php';

echo "=== TESTING IEEE REFERENCE STRATEGY & PARSER ===\n\n";

$passed = 0;
$failed = 0;

function assertCondition(bool $condition, string $testName, string $detail = '') {
    global $passed, $failed;
    if ($condition) {
        echo "[PASS] $testName\n";
        $passed++;
    } else {
        echo "[FAIL] $testName" . ($detail ? " ($detail)" : '') . "\n";
        $failed++;
    }
}

// -------------------------------------------------------------
// 1. Journal Article with DOI & volume/issue/pages (TEyET dataset)
// -------------------------------------------------------------
echo "--- 1. Journal Articles ---\n";
$ref1 = '[3] W. Bao, “COVID-19 and online teaching in higher education: A case study of Peking University,” Human Behavior and Emerging Technologies, vol. 2, no. 2, pp. 113–115, 2020, doi: 10.1002/hbe2.191.';
$refObj1 = new Reference($ref1, 'ieee');
$parsed1 = $refObj1->getTitle();
$authors1 = $refObj1->getAuthor()['authors'] ?? [];
$date1 = $refObj1->getDate();
$url1 = $refObj1->getURL();

assertCondition($refObj1->getType() === 'journal', 'Ref 1: Type is journal');
assertCondition(count($authors1) === 1 && $authors1[0]['apellido'] === 'Bao' && $authors1[0]['nombres'] === 'W.', 'Ref 1: Author W. Bao parsed');
assertCondition($parsed1['title'] === 'COVID-19 and online teaching in higher education: A case study of Peking University', 'Ref 1: Article title parsed');
assertCondition($parsed1['revista'] === 'Human Behavior and Emerging Technologies', 'Ref 1: Journal name parsed');
assertCondition($parsed1['volumen'] === '2', 'Ref 1: Volume parsed');
assertCondition($parsed1['nedicio'] === '2', 'Ref 1: Issue parsed');
assertCondition($parsed1['fpage'] === '113' && $parsed1['lpage'] === '115', 'Ref 1: Pages parsed');
assertCondition($date1['year'] === '2020', 'Ref 1: Year 2020 parsed');
assertCondition(isset($url1['doi']) && $url1['doi'] === '10.1002/hbe2.191', 'Ref 1: DOI parsed');

// -------------------------------------------------------------
// 2. Journal Article with multiple authors & [Online]. Available
// -------------------------------------------------------------
$ref2 = '[1] C. B. Hodges, S. Moore, B. B. Lockee, T. Trust, and M. A. Bond, “The difference between emergency remote teaching and online learning,” EDUCAUSE Review, Mar. 27, 2020. [Online]. Available: https://er.educause.edu/articles/2020/3/the-difference-between-emergency-remote-teaching-and-online-learning';
$refObj2 = new Reference($ref2, 'ieee');
$authors2 = $refObj2->getAuthor()['authors'] ?? [];
$parsed2 = $refObj2->getTitle();
$url2 = $refObj2->getURL();
$date2 = $refObj2->getDate();

assertCondition(count($authors2) === 5, 'Ref 2: Exactly 5 authors detected');
assertCondition($authors2[0]['apellido'] === 'Hodges' && $authors2[0]['nombres'] === 'C. B.', 'Ref 2: Author 1 is C. B. Hodges');
assertCondition($authors2[4]['apellido'] === 'Bond' && $authors2[4]['nombres'] === 'M. A.', 'Ref 2: Author 5 is M. A. Bond');
assertCondition($parsed2['revista'] === 'EDUCAUSE Review', 'Ref 2: Source cleanly isolates EDUCAUSE Review');
assertCondition($date2['month'] === '3' && $date2['year'] === '2020', 'Ref 2: Date has month 3 and year 2020');
assertCondition(isset($url2['url']) && strpos($url2['url'], 'educause.edu') !== false, 'Ref 2: Online URL parsed');

// -------------------------------------------------------------
// 3. Conference Proceedings
// -------------------------------------------------------------
echo "\n--- 2. Conference Proceedings ---\n";
$refConf = '[8] A. V. dos Santos and C. T. W. da Rosa, “A gamificação no ensino de ciências: uma revisão sistemática,” in Proc. 2019 IEEE Int. Conf. on Advanced Learning Technologies (ICALT), Maceió, Brazil, 2019, pp. 234–238.';
$refObjConf = new Reference($refConf, 'ieee');
$parsedConf = $refObjConf->getTitle();
$authorsConf = $refObjConf->getAuthor()['authors'] ?? [];

assertCondition($refObjConf->getType() === 'confproc', 'Confproc: Type detected as confproc');
assertCondition(count($authorsConf) === 2, 'Confproc: 2 authors detected');
assertCondition($authorsConf[0]['apellido'] === 'dos Santos' && $authorsConf[0]['nombres'] === 'A. V.', 'Confproc: Author 1 compound surname dos Santos');
assertCondition($authorsConf[1]['apellido'] === 'da Rosa' && $authorsConf[1]['nombres'] === 'C. T. W.', 'Confproc: Author 2 compound surname da Rosa');
assertCondition($parsedConf['fpage'] === '234' && $parsedConf['lpage'] === '238', 'Confproc: Pages 234-238 parsed');

// -------------------------------------------------------------
// 4. Books (Unquoted)
// -------------------------------------------------------------
echo "\n--- 3. Books (Unquoted) ---\n";
$refBook1 = '[5] F. Appolinário, Metodologia da ciência: filosofia e prática da pesquisa. São Paulo: Pioneira Thomson Learning, 2006.';
$refObjBook1 = new Reference($refBook1, 'ieee');
$parsedBook1 = $refObjBook1->getTitle();
$authorsBook1 = $refObjBook1->getAuthor()['authors'] ?? [];

assertCondition($refObjBook1->getType() === 'book', 'Book 1: Type detected as book');
assertCondition(count($authorsBook1) === 1 && $authorsBook1[0]['apellido'] === 'Appolinário', 'Book 1: Author F. Appolinário parsed');
assertCondition($parsedBook1['title'] === 'Metodologia da ciência: filosofia e prática da pesquisa', 'Book 1: Book subtitle included without city/publisher');
assertCondition($parsedBook1['editorial'] === 'Pioneira Thomson Learning', 'Book 1: Publisher is Pioneira Thomson Learning');
assertCondition($parsedBook1['publisher-loc'] === 'São Paulo', 'Book 1: City is São Paulo');

$refBook2 = '[6] P. L. Alreck and R. B. Settle, The Survey Research Handbook, 2nd ed. Chicago, IL, USA: Irwin, 1995.';
$refObjBook2 = new Reference($refBook2, 'ieee');
$parsedBook2 = $refObjBook2->getTitle();
$authorsBook2 = $refObjBook2->getAuthor()['authors'] ?? [];

assertCondition(count($authorsBook2) === 2, 'Book 2: 2 authors detected');
assertCondition($authorsBook2[0]['apellido'] === 'Alreck' && $authorsBook2[0]['nombres'] === 'P. L.', 'Book 2: Author 1 P. L. Alreck');
assertCondition($authorsBook2[1]['apellido'] === 'Settle' && $authorsBook2[1]['nombres'] === 'R. B.', 'Book 2: Author 2 R. B. Settle');
assertCondition($parsedBook2['title'] === 'The Survey Research Handbook', 'Book 2: Title cleanly extracted without edition');
assertCondition($parsedBook2['nedicion'] === '2', 'Book 2: Edition number 2 extracted');
assertCondition($parsedBook2['editorial'] === 'Irwin', 'Book 2: Publisher Irwin');

// -------------------------------------------------------------
// 5. Book Chapters
// -------------------------------------------------------------
echo "\n--- 4. Book Chapters ---\n";
$refChapter = '[4] M. J. S. da Silva and R. M. da Silva, “Educação e ensino remoto em tempos de pandemia: desafios e desencontros,” in E-book VII CONEDU (Conedu em Casa), vol. 3, Campina Grande: Realize Editora, 2021, pp. 827–841.';
$refObjChap = new Reference($refChapter, 'ieee');
$parsedChap = $refObjChap->getTitle();

assertCondition($refObjChap->getType() === 'chapter', 'Chapter: Type detected as chapter');
assertCondition($parsedChap['title'] === 'Educação e ensino remoto em tempos de pandemia: desafios e desencontros', 'Chapter: Title extracted');
assertCondition($parsedChap['editorial'] === 'Realize Editora', 'Chapter: Publisher Realize Editora extracted');
assertCondition($parsedChap['volumen'] === '3', 'Chapter: Volume 3 extracted');

// -------------------------------------------------------------
// 6. Theses
// -------------------------------------------------------------
echo "\n--- 5. Theses ---\n";
$refThesis = '[14] F. Delano, A Study of the Effectiveness of a Computer When Used as a Teaching and Learning Tool in High School Mathematics. Tesis doctoral, Univ. Nairobi, 1971. [En línea]. Disponible: http://erepository.uonbi.ac.ke/handle/11295/107680';
$refObjThesis = new Reference($refThesis, 'ieee');
$parsedThesis = $refObjThesis->getTitle();
$authorsThesis = $refObjThesis->getAuthor()['authors'] ?? [];

assertCondition($refObjThesis->getType() === 'thesis', 'Thesis: Type detected as thesis');
assertCondition(count($authorsThesis) === 1 && $authorsThesis[0]['apellido'] === 'Delano', 'Thesis: Author F. Delano');
assertCondition($parsedThesis['title'] === 'A Study of the Effectiveness of a Computer When Used as a Teaching and Learning Tool in High School Mathematics', 'Thesis: Title extracted');
assertCondition($parsedThesis['comment'] === '[Tesis doctoral]', 'Thesis: Degree comment [Tesis doctoral] extracted');
assertCondition($parsedThesis['publisher-name'] === 'Univ. Nairobi', 'Thesis: Institution Univ. Nairobi extracted');

// Thesis 2: bracketed degree and no explicit institution (TEyET dataset)
$refThesis2 = '[10] M. L. Violini, C. V. Sanz, P. M. Pesado, “Objetos de Aprendizaje. Un framework para su creación, basado en la metodología CROA” [Tesis doctoral], 2025. Versión entregada: https://drive.google.com/file/d/1D1_KkO3ydmzmamwLaAdq-Z2SJygs9so0/view?usp=sharing';
$refObjThesis2 = new Reference($refThesis2, 'ieee');
$parsedThesis2 = $refObjThesis2->getTitle();

assertCondition($refObjThesis2->getType() === 'thesis', 'Thesis 2: Type detected as thesis');
assertCondition($parsedThesis2['degree'] === 'Tesis doctoral', 'Thesis 2: Degree cleanly extracted without brackets');
assertCondition(empty($parsedThesis2['institution']), 'Thesis 2: Institution is cleanly empty (no brackets)');

// -------------------------------------------------------------
// 6. Webpages & Online Resources
// -------------------------------------------------------------
echo "\n--- 6. Webpages & Online Resources ---\n";
$refWeb1 = '[10] B. Appleton, “Agile self-organizing teams,” ACME Blog, Jun. 16, 2009. [Online]. Available: http://bradapp.blogspot.com/2009/06/agile-self-organizing-teams.html';
$refObjWeb1 = new Reference($refWeb1, 'ieee');
$parsedWeb1 = $refObjWeb1->getTitle();
$authorsWeb1 = $refObjWeb1->getAuthor()['authors'] ?? [];
$dateWeb1 = $refObjWeb1->getDate();
$urlWeb1 = $refObjWeb1->getURL();

assertCondition($refObjWeb1->getType() === 'webpage', 'Webpage 1: Type detected as webpage');
assertCondition(count($authorsWeb1) === 1 && $authorsWeb1[0]['apellido'] === 'Appleton', 'Webpage 1: Author B. Appleton');
assertCondition($parsedWeb1['article-title'] === 'Agile self-organizing teams', 'Webpage 1: Article title extracted');
assertCondition($parsedWeb1['source'] === 'ACME Blog', 'Webpage 1: Website source ACME Blog');
assertCondition($dateWeb1['year'] === '2009' && $dateWeb1['month'] === '6' && $dateWeb1['day'] === '16', 'Webpage 1: Date parsed');
assertCondition(isset($urlWeb1['url']) && strpos($urlWeb1['url'], 'bradapp.blogspot.com') !== false, 'Webpage 1: URL parsed');

// Webpage with Accessed date
$refWeb2 = 'J. Smith, “Obama inaugurated as President,” CNN.com. Accessed: Feb. 1, 2009. [Online.] Available: http://www.cnn.com/POLITICS/01/21/obama_inaugurated/index.html';
$refObjWeb2 = new Reference($refWeb2, 'ieee');
$parsedWeb2 = $refObjWeb2->getTitle();

assertCondition($refObjWeb2->getType() === 'webpage', 'Webpage 2: Type detected as webpage');
assertCondition($parsedWeb2['source'] === 'CNN.com', 'Webpage 2: Website source CNN.com');
assertCondition($parsedWeb2['date_in_citation'] === 'Feb. 1, 2009', 'Webpage 2: Access date Feb. 1, 2009 extracted');

// -------------------------------------------------------------
// 7. Institutional Authors
// -------------------------------------------------------------
echo "\n--- 7. Institutional Authors ---\n";
$refInst = '[10] IEEE Standards Association, “IEEE Standard for Learning Object Metadata,” IEEE Std 1484.12.1-2020, 2020.';
$refObjInst = new Reference($refInst, 'ieee');
$authorData = $refObjInst->getAuthor();

assertCondition(isset($authorData['institution']) && $authorData['institution'] === 'IEEE Standards Association', 'Institution: IEEE Standards Association detected');
assertCondition($refObjInst->getAuthorType() === 'collab', 'Institution: AuthorType is collab');

// -------------------------------------------------------------
// 8. Backward Compatibility with APA 7
// -------------------------------------------------------------
echo "\n--- 7. Backward Compatibility with APA 7 ---\n";
$apaRef = 'Bao, W. (2020). COVID-19 and online teaching in higher education: A case study of Peking University. Human Behavior and Emerging Technologies, 2(2), 113-115. https://doi.org/10.1002/hbe2.191';
$refObjApa = new Reference($apaRef, 'apa');

assertCondition($refObjApa->getType() === 'journal', 'APA: Type is journal');
assertCondition($refObjApa->getAuthorType() === 'authors', 'APA: AuthorType is authors');
assertCondition($refObjApa->getDate()['year'] === '2020', 'APA: Date year is 2020');

// -------------------------------------------------------------
// 9. Full JATS XML Generation
// -------------------------------------------------------------
echo "\n--- 8. JATS XML Generation Integration ---\n";
$dom = new DOMDocument('1.0', 'UTF-8');
$dom->formatOutput = true;
$back = $dom->createElement('back');
$dom->appendChild($back);

$manager = new ReferencesManager($dom, $back, [$ref1, $refBook1], 'ieee');
$xml = $dom->saveXML();

assertCondition(strpos($xml, '<ref id="parser_0">') !== false, 'JATS XML: Contains parser_0');
assertCondition(strpos($xml, '<ref id="parser_1">') !== false, 'JATS XML: Contains parser_1');
assertCondition(strpos($xml, '<article-title>') !== false, 'JATS XML: Journal has article-title');
assertCondition(strpos($xml, '<source>Metodologia da ciência: filosofia e prática da pesquisa</source>') !== false, 'JATS XML: Book has clean source');
assertCondition(strpos($xml, '<publisher-name>Pioneira Thomson Learning</publisher-name>') !== false, 'JATS XML: Book has publisher-name');
assertCondition(strpos($xml, '<publisher-loc>São Paulo</publisher-loc>') !== false, 'JATS XML: Book has publisher-loc');
assertCondition(strpos($xml, '<page-range>113-115</page-range>') !== false, 'JATS XML: Journal has page-range');

// XML generation for confproc, chapter, thesis and webpage
$dom2 = new DOMDocument('1.0', 'UTF-8');
$back2 = $dom2->createElement('back');
$dom2->appendChild($back2);
$manager2 = new ReferencesManager($dom2, $back2, [$refConf, $refChapter, $refThesis, $refThesis2, $refWeb1, $refWeb2], 'ieee');
$xml2 = $dom2->saveXML();

assertCondition(strpos($xml2, '<fpage>234</fpage>') !== false, 'JATS XML: Confproc has fpage');
assertCondition(strpos($xml2, '<page-range>234-238</page-range>') !== false, 'JATS XML: Confproc has page-range');
assertCondition(strpos($xml2, '<conf-name>2019 IEEE Int. Conf. on Advanced Learning Technologies (ICALT)</conf-name>') !== false, 'JATS XML: Confproc conf-name is cleaned of in Proc.');
assertCondition(strpos($xml2, '<publisher-loc>Campina Grande</publisher-loc>') !== false, 'JATS XML: Chapter has publisher-loc');
assertCondition(strpos($xml2, '<page-range>827-841</page-range>') !== false, 'JATS XML: Chapter has page-range');
assertCondition(strpos($xml2, '<degree>Tesis doctoral</degree>') !== false, 'JATS XML: Thesis has degree tag');
assertCondition(strpos($xml2, '<institution>Univ. Nairobi</institution>') !== false, 'JATS XML: Thesis has institution tag');
assertCondition(strpos($xml2, '<institution>]</institution>') === false, 'JATS XML: No bracketed institution tag generated');
assertCondition(strpos($xml2, 'publication-type="webpage"') !== false, 'JATS XML: Webpage publication-type exists');
assertCondition(strpos($xml2, '<source>ACME Blog</source>') !== false, 'JATS XML: Webpage has source ACME Blog');
assertCondition(strpos($xml2, '<article-title>Agile self-organizing teams</article-title>') !== false, 'JATS XML: Webpage has article-title');
assertCondition(strpos($xml2, '<date-in-citation iso-8601-date="2009-02-01">Feb. 1, 2009</date-in-citation>') !== false, 'JATS XML: Webpage has date-in-citation with ISO date');

// --- 9. IEEE Reference with DOI and OpenAlex Authors ---
echo "\n--- 9. IEEE Reference with DOI and OpenAlex Authors ---\n";
$refDoi7 = '[7] J. I. Meza-Martínez, C. Márquez-Narvaez, M. d. P. Prado-Brand, W. Cano-Restrepo, F. N. Jiménez-García, “OAUAM: sistema para la creación y gestión de objetos de aprendizaje en línea”, Campus Virtuales, vol. 14, no. 1, pp. 21-38, 2025. https://doi.org/10.54988/cv.2025.1.1397';
$parsedDoi7 = new Reference($refDoi7, 'ieee');
$authorsDoi7 = $parsedDoi7->getAuthor()['authors'] ?? [];
assertCondition(count($authorsDoi7) === 5, 'Ref 7: 5 authors detected');
assertCondition(($authorsDoi7[0]['apellido'] ?? '') === 'Meza-Martínez', 'Ref 7: Author 0 surname Meza-Martínez');
assertCondition(($authorsDoi7[0]['nombres'] ?? '') === 'J. I.', 'Ref 7: Author 0 given names J. I.');
assertCondition(($authorsDoi7[1]['apellido'] ?? '') === 'Márquez-Narvaez', 'Ref 7: Author 1 surname Márquez-Narvaez');
assertCondition(($authorsDoi7[2]['apellido'] ?? '') === 'Prado-Brand', 'Ref 7: Author 2 surname Prado-Brand cleanly separated from M. d. P.');
assertCondition(($authorsDoi7[2]['nombres'] ?? '') === 'M. d. P.', 'Ref 7: Author 2 given names M. d. P.');
assertCondition(($authorsDoi7[3]['apellido'] ?? '') === 'Cano-Restrepo', 'Ref 7: Author 3 surname Cano-Restrepo');
assertCondition(($authorsDoi7[4]['apellido'] ?? '') === 'Jiménez-García', 'Ref 7: Author 4 surname Jiménez-García');

// Integration with ReferencesManager and OpenAlex
$domDoi = new DOMDocument('1.0', 'UTF-8');
$backDoi = $domDoi->createElement('back');
$domDoi->appendChild($backDoi);
$managerDoi = new ReferencesManager($domDoi, $backDoi, [$refDoi7], 'ieee');
$xmlDoi = $domDoi->saveXML();

$isOpenAlexEnriched = strpos($xmlDoi, '<given-names>Jorge Iván</given-names>') !== false;
assertCondition(strpos($xmlDoi, 'ERRORS FOUND IN THESE SECTIONS') === false, 'Ref 7 XML: No validation errors in mixed-citation');
assertCondition(strpos($xmlDoi, '<element-citation publication-type="journal">') !== false, 'Ref 7 XML: Has element-citation');
assertCondition(strpos($xmlDoi, '<surname>Meza-Martínez</surname>') !== false, 'Ref 7 XML: Has surname Meza-Martínez');
assertCondition(strpos($xmlDoi, '<surname>Prado-Brand</surname>') !== false, 'Ref 7 XML: Has surname Prado-Brand');
assertCondition(strpos($xmlDoi, '<surname>Cano-Restrepo</surname>') !== false, 'Ref 7 XML: Has surname Cano-Restrepo');
if ($isOpenAlexEnriched) {
    assertCondition(strpos($xmlDoi, '<given-names>María del Pilar</given-names>') !== false, 'Ref 7 XML: Enriched given-names María del Pilar');
    assertCondition(strpos($xmlDoi, '<given-names>Wbeimar</given-names>') !== false, 'Ref 7 XML: Enriched given-names Wbeimar');
} else {
    echo "[INFO] OpenAlex API daily rate limit (429) or offline; skipping live enrichment assertions for Ref 7.\n";
}
assertCondition(stripos($xmlDoi, '10.54988/cv.2025.1.1397') !== false, 'Ref 7 XML: Standard DOI generated');

// --- 10. IEEE Reference 11 with DOI, Single OpenAlex Names and Unicode Hyphens ---
echo "\n--- 10. IEEE Reference 11 with DOI and OpenAlex Authors ---\n";
$refDoi11 = '[11] J. L. Bermeo Conto, M. Á. Zúñiga Prieto, B. Cabrera, J. J. Maldonado Mahauad, “Proposal of an Assistant for the Automation of the Design and Creation Process of Learning Objects” in proceedings of 2018 XLIV Latin American Computer Conference (CLEI), 2018. https://doi.org/10.1109/CLEI.2018.00051';
$parsedDoi11 = new Reference($refDoi11, 'ieee');
$authorsDoi11 = $parsedDoi11->getAuthor()['authors'] ?? [];
assertCondition(count($authorsDoi11) === 4, 'Ref 11: 4 authors detected');
assertCondition(($authorsDoi11[0]['apellido'] ?? '') === 'Bermeo Conto', 'Ref 11: Author 0 surname Bermeo Conto');
assertCondition(($authorsDoi11[1]['apellido'] ?? '') === 'Zúñiga Prieto', 'Ref 11: Author 1 surname Zúñiga Prieto');
assertCondition(($authorsDoi11[2]['apellido'] ?? '') === 'Cabrera', 'Ref 11: Author 2 surname Cabrera');
assertCondition(($authorsDoi11[3]['apellido'] ?? '') === 'Maldonado Mahauad', 'Ref 11: Author 3 surname Maldonado Mahauad');

// Integration with ReferencesManager and OpenAlex
$domDoi11 = new DOMDocument('1.0', 'UTF-8');
$backDoi11 = $domDoi11->createElement('back');
$domDoi11->appendChild($backDoi11);
$managerDoi11 = new ReferencesManager($domDoi11, $backDoi11, [$refDoi11], 'ieee');
$xmlDoi11 = $domDoi11->saveXML();

$isOpenAlexEnriched11 = strpos($xmlDoi11, '<given-names>Jorge</given-names>') !== false;
assertCondition(strpos($xmlDoi11, 'ERRORS FOUND IN THESE SECTIONS') === false, 'Ref 11 XML: No validation errors in mixed-citation');
assertCondition(strpos($xmlDoi11, '<element-citation publication-type="confproc">') !== false, 'Ref 11 XML: Has element-citation');
assertCondition(strpos($xmlDoi11, '<surname>Bermeo Conto</surname>') !== false, 'Ref 11 XML: Has surname Bermeo Conto');
assertCondition(strpos($xmlDoi11, '<surname>Zúñiga Prieto</surname>') !== false, 'Ref 11 XML: Has surname Zúñiga Prieto');
assertCondition(strpos($xmlDoi11, '<surname>Cabrera</surname>') !== false, 'Ref 11 XML: Has surname Cabrera');
assertCondition(strpos($xmlDoi11, '<surname>Maldonado Mahauad</surname>') !== false, 'Ref 11 XML: Has surname Maldonado Mahauad');
if ($isOpenAlexEnriched11) {
    assertCondition(strpos($xmlDoi11, '<given-names>Miguel</given-names>') !== false, 'Ref 11 XML: Enriched given-names Miguel');
    assertCondition(strpos($xmlDoi11, '<given-names>Boris</given-names>') !== false, 'Ref 11 XML: Enriched given-names Boris');
} else {
    echo "[INFO] OpenAlex API daily rate limit (429) or offline; skipping live enrichment assertions for Ref 11.\n";
}
assertCondition(stripos($xmlDoi11, '10.1109/CLEI.2018.00051') !== false, 'Ref 11 XML: Standard DOI generated');

// --- 11. Conference Name Extraction Cleaning ---
echo "\n--- 11. Conference Name Extraction Cleaning ---\n";
$refCacic = '[9] M. L. Violini, C. V. Sanz, “Herramientas de Autor para la creación de Objetos de Aprendizaje. Estado del arte” in proceedings of XXII Congreso Argentino de Ciencias de la Computación (CACIC 2016), 2016. http://sedici.unlp.edu.ar/handle/10915/55813';
$refObjCacic = new Reference($refCacic, 'ieee');
$titleCacic = $refObjCacic->getTitle();
assertCondition($refObjCacic->getType() === 'confproc', 'CACIC 2016: Detected as confproc');
assertCondition($titleCacic['conf-name'] === 'XXII Congreso Argentino de Ciencias de la Computación (CACIC 2016)', 'CACIC 2016: Conf-name is stripped of in proceedings of');

$domCacic = new DOMDocument('1.0', 'UTF-8');
$backCacic = $domCacic->createElement('back');
$domCacic->appendChild($backCacic);
$managerCacic = new ReferencesManager($domCacic, $backCacic, [$refCacic], 'ieee');
$xmlCacic = $domCacic->saveXML();
assertCondition(strpos($xmlCacic, '<conf-name>XXII Congreso Argentino de Ciencias de la Computación (CACIC 2016)</conf-name>') !== false, 'CACIC 2016 XML: Clean conf-name tag generated');
assertCondition(strpos($xmlCacic, '<source>proceedings of XXII Congreso Argentino de Ciencias de la Computación (CACIC 2016)</source>') !== false, 'CACIC 2016 XML: Proceedings source tag generated for in proceedings of');

// --- 12. Book & Chapter Editors, Translators, and Publishers ---
echo "\n--- 12. Book & Chapter Editors, Translators, and Publishers ---\n";

// Ref 12: Chapter without editor
$ref12 = '[12] A. Histace, “Image restoration—Recent advances and applications,” in Super-Resolution Restoration and Image Reconstruction for Passive Millimeter Wave Imaging. Rijeka, Croatia: InTech, 2012, pp. 25–45.';
$refObj12 = new Reference($ref12, 'ieee');
$title12 = $refObj12->getTitle();
$authors12 = $refObj12->getAuthor()['authors'] ?? [];
assertCondition($refObj12->getType() === 'chapter', 'Ref 12: Type detected as chapter');
assertCondition(count($authors12) === 1 && $authors12[0]['apellido'] === 'Histace', 'Ref 12: Author A. Histace');
assertCondition($title12['title'] === 'Image restoration—Recent advances and applications', 'Ref 12: Chapter title extracted');
assertCondition($title12['source'] === 'Super-Resolution Restoration and Image Reconstruction for Passive Millimeter Wave Imaging', 'Ref 12: Source book title cleanly isolated without publisher');
assertCondition($title12['publisher-loc'] === 'Rijeka, Croatia', 'Ref 12: Publisher loc is Rijeka, Croatia');
assertCondition($title12['editorial'] === 'InTech', 'Ref 12: Publisher name is InTech');
assertCondition($title12['fpage'] === '25' && $title12['lpage'] === '45', 'Ref 12: Pages 25-45');

$dom12 = new DOMDocument('1.0', 'UTF-8');
$back12 = $dom12->createElement('back');
$dom12->appendChild($back12);
$manager12 = new ReferencesManager($dom12, $back12, [$ref12], 'ieee');
$xml12 = $dom12->saveXML();
assertCondition(strpos($xml12, '<element-citation publication-type="chapter">') !== false, 'Ref 12 XML: publication-type="chapter"');
assertCondition(strpos($xml12, '<chapter-title>Image restoration—Recent advances and applications</chapter-title>') !== false, 'Ref 12 XML: chapter-title tag');
assertCondition(strpos($xml12, '<publisher-loc>Rijeka, Croatia</publisher-loc>') !== false, 'Ref 12 XML: publisher-loc tag');
assertCondition(strpos($xml12, '<publisher-name>InTech</publisher-name>') !== false, 'Ref 12 XML: publisher-name tag');

// Ref 13: Book with primary editors
$ref13 = '[13] M. Abramowitz and I. A. Stegun, Eds., Handbook of Mathematical Functions (Applied Mathematics Series 55). Washington, DC: NBS, 1964.';
$refObj13 = new Reference($ref13, 'ieee');
$title13 = $refObj13->getTitle();
$authors13 = $refObj13->getAuthor()['authors'] ?? [];
assertCondition($refObj13->getType() === 'book', 'Ref 13: Type detected as book');
assertCondition($refObj13->getAuthorType() === 'editor', 'Ref 13: AuthorType detected as editor');
assertCondition(count($authors13) === 2, 'Ref 13: 2 editors detected');
assertCondition($authors13[0]['apellido'] === 'Abramowitz' && $authors13[0]['role'] === 'editor', 'Ref 13: Editor 1 Abramowitz with role editor');
assertCondition($authors13[1]['apellido'] === 'Stegun' && $authors13[1]['role'] === 'editor', 'Ref 13: Editor 2 Stegun with role editor');
assertCondition($title13['title'] === 'Handbook of Mathematical Functions (Applied Mathematics Series 55)', 'Ref 13: Clean book title without Eds.');
assertCondition($title13['publisher-loc'] === 'Washington, DC', 'Ref 13: Publisher loc Washington, DC');
assertCondition($title13['editorial'] === 'NBS', 'Ref 13: Publisher name NBS');

$dom13 = new DOMDocument('1.0', 'UTF-8');
$back13 = $dom13->createElement('back');
$dom13->appendChild($back13);
$manager13 = new ReferencesManager($dom13, $back13, [$ref13], 'ieee');
$xml13 = $dom13->saveXML();
assertCondition(strpos($xml13, '<element-citation publication-type="book">') !== false, 'Ref 13 XML: publication-type="book"');
assertCondition(strpos($xml13, '<person-group person-group-type="editor">') !== false, 'Ref 13 XML: person-group-type="editor"');
assertCondition(strpos($xml13, '<surname>Abramowitz</surname>') !== false, 'Ref 13 XML: surname Abramowitz');
assertCondition(strpos($xml13, '<surname>Stegun</surname>') !== false, 'Ref 13 XML: surname Stegun');

// Ref 14: Book with primary editors, Kurland (no truncation) and Univ. of Chicago Press
$ref14 = '[14] P. B. Kurland and R. Lerner, Eds., The Founders’ Constitution. Chicago: Univ. of Chicago Press, 1987.';
$refObj14 = new Reference($ref14, 'ieee');
$title14 = $refObj14->getTitle();
$authors14 = $refObj14->getAuthor()['authors'] ?? [];
assertCondition($refObj14->getType() === 'book', 'Ref 14: Type detected as book');
assertCondition(count($authors14) === 2, 'Ref 14: 2 editors detected');
assertCondition($authors14[0]['apellido'] === 'Kurland', 'Ref 14: Surname Kurland is not truncated to Kurl');
assertCondition($authors14[1]['apellido'] === 'Lerner', 'Ref 14: Surname Lerner');
assertCondition($title14['title'] === 'The Founders’ Constitution', 'Ref 14: Clean book title without Eds.');
assertCondition($title14['publisher-loc'] === 'Chicago', 'Ref 14: City Chicago');
assertCondition($title14['editorial'] === 'Univ. of Chicago Press', 'Ref 14: Publisher Univ. of Chicago Press is not truncated to Univ');

$dom14 = new DOMDocument('1.0', 'UTF-8');
$back14 = $dom14->createElement('back');
$dom14->appendChild($back14);
$manager14 = new ReferencesManager($dom14, $back14, [$ref14], 'ieee');
$xml14 = $dom14->saveXML();
assertCondition(strpos($xml14, '<person-group person-group-type="editor">') !== false, 'Ref 14 XML: person-group-type="editor"');
assertCondition(strpos($xml14, '<surname>Kurland</surname>') !== false, 'Ref 14 XML: surname Kurland');
assertCondition(strpos($xml14, '<publisher-name>Univ. of Chicago Press</publisher-name>') !== false, 'Ref 14 XML: publisher Univ. of Chicago Press');

// Ref 15: Book with translator
$ref15 = '[15] J.-L. Dessalles, Why We Talk: The Evolutionary Origins of Language, trans. James Grieve. Oxford: Oxford Univ. Press, 2007.';
$refObj15 = new Reference($ref15, 'ieee');
$title15 = $refObj15->getTitle();
$authors15 = $refObj15->getAuthor()['authors'] ?? [];
assertCondition($refObj15->getType() === 'book', 'Ref 15: Type detected as book');
assertCondition(count($authors15) === 1 && $authors15[0]['apellido'] === 'Dessalles', 'Ref 15: Author Dessalles');
assertCondition($title15['title'] === 'Why We Talk: The Evolutionary Origins of Language', 'Ref 15: Clean title without translator');
assertCondition(($title15['translatorname1'] ?? '') === 'James' && ($title15['translatorsurname1'] ?? '') === 'Grieve', 'Ref 15: Translator James Grieve');
assertCondition($title15['publisher-loc'] === 'Oxford', 'Ref 15: Publisher loc Oxford');
assertCondition($title15['editorial'] === 'Oxford Univ. Press', 'Ref 15: Publisher Oxford Univ. Press not truncated');

$dom15 = new DOMDocument('1.0', 'UTF-8');
$back15 = $dom15->createElement('back');
$dom15->appendChild($back15);
$manager15 = new ReferencesManager($dom15, $back15, [$ref15], 'ieee');
$xml15 = $dom15->saveXML();
assertCondition(strpos($xml15, '<person-group person-group-type="author">') !== false, 'Ref 15 XML: person-group-type="author" for Dessalles');
assertCondition(strpos($xml15, '<person-group person-group-type="translator">') !== false, 'Ref 15 XML: person-group-type="translator" generated');
assertCondition(strpos($xml15, '<surname>Grieve</surname>') !== false, 'Ref 15 XML: translator surname Grieve');
assertCondition(strpos($xml15, '<given-names>James</given-names>') !== false, 'Ref 15 XML: translator given-names James');
assertCondition(strpos($xml15, '<publisher-name>Oxford Univ. Press</publisher-name>') !== false, 'Ref 15 XML: publisher Oxford Univ. Press');

// Ref 16: Chapter with single editor
$ref16 = '[16] A. Histace, “Image restoration—Recent advances and applications,” in Super-Resolution Restoration and Image Reconstruction for Passive Millimeter Wave Imaging, A. Histace, Ed. Rijeka, Croatia: InTech, 2012, pp. 25–45.';
$refObj16 = new Reference($ref16, 'ieee');
$title16 = $refObj16->getTitle();
$authors16 = $refObj16->getAuthor()['authors'] ?? [];
assertCondition($refObj16->getType() === 'chapter', 'Ref 16: Type detected as chapter');
assertCondition(count($authors16) === 1 && $authors16[0]['apellido'] === 'Histace', 'Ref 16: Author Histace');
assertCondition($title16['title'] === 'Image restoration—Recent advances and applications', 'Ref 16: Chapter title');
assertCondition($title16['source'] === 'Super-Resolution Restoration and Image Reconstruction for Passive Millimeter Wave Imaging', 'Ref 16: Clean container book title');
assertCondition(($title16['contributorname1'] ?? '') === 'A.' && ($title16['contributorsurname1'] ?? '') === 'Histace', 'Ref 16: Editor A. Histace');
assertCondition($title16['publisher-loc'] === 'Rijeka, Croatia', 'Ref 16: Publisher loc Rijeka, Croatia');
assertCondition($title16['editorial'] === 'InTech', 'Ref 16: Publisher InTech');

$dom16 = new DOMDocument('1.0', 'UTF-8');
$back16 = $dom16->createElement('back');
$dom16->appendChild($back16);
$manager16 = new ReferencesManager($dom16, $back16, [$ref16], 'ieee');
$xml16 = $dom16->saveXML();
assertCondition(strpos($xml16, '<person-group person-group-type="author">') !== false, 'Ref 16 XML: author person-group');
assertCondition(strpos($xml16, '<person-group person-group-type="editor">') !== false, 'Ref 16 XML: editor person-group');
assertCondition(strpos($xml16, '<publisher-loc>Rijeka, Croatia</publisher-loc>') !== false, 'Ref 16 XML: publisher-loc Rijeka, Croatia');
assertCondition(strpos($xml16, '<publisher-name>InTech</publisher-name>') !== false, 'Ref 16 XML: publisher-name InTech');

// Ref 17: Chapter with multiple editors & subtitle
$ref17 = '[17] E. Zureik and M. Salter, “Global surveillance for the war on terror,” in Global Surveillance and Policing: Borders, Security, Identity, E. Zureik and M. Salter, Eds. Cullompton: Willan, 2005, pp. 20–42.';
$refObj17 = new Reference($ref17, 'ieee');
$title17 = $refObj17->getTitle();
$authors17 = $refObj17->getAuthor()['authors'] ?? [];
assertCondition($refObj17->getType() === 'chapter', 'Ref 17: Type detected as chapter');
assertCondition(count($authors17) === 2, 'Ref 17: 2 authors');
assertCondition($title17['source'] === 'Global Surveillance and Policing: Borders, Security, Identity', 'Ref 17: Container source includes subtitle without publisher-loc corruption');
assertCondition(($title17['contributorsurname1'] ?? '') === 'Zureik' && ($title17['contributorsurname2'] ?? '') === 'Salter', 'Ref 17: 2 editors Zureik and Salter');
assertCondition($title17['publisher-loc'] === 'Cullompton', 'Ref 17: Publisher loc Cullompton');
assertCondition($title17['editorial'] === 'Willan', 'Ref 17: Publisher name Willan');

$dom17 = new DOMDocument('1.0', 'UTF-8');
$back17 = $dom17->createElement('back');
$dom17->appendChild($back17);
$manager17 = new ReferencesManager($dom17, $back17, [$ref17], 'ieee');
$xml17 = $dom17->saveXML();
assertCondition(strpos($xml17, '<person-group person-group-type="author">') !== false, 'Ref 17 XML: author person-group');
assertCondition(strpos($xml17, '<person-group person-group-type="editor">') !== false, 'Ref 17 XML: editor person-group');
assertCondition(strpos($xml17, '<surname>Zureik</surname>') !== false, 'Ref 17 XML: editor surname Zureik');
assertCondition(strpos($xml17, '<surname>Salter</surname>') !== false, 'Ref 17 XML: editor surname Salter');
assertCondition(strpos($xml17, '<publisher-loc>Cullompton</publisher-loc>') !== false, 'Ref 17 XML: publisher-loc Cullompton');
assertCondition(strpos($xml17, '<publisher-name>Willan</publisher-name>') !== false, 'Ref 17 XML: publisher-name Willan');

// Ref 18: Book with primary editors (no series)
$ref18 = '[18] M. Abramowitz and I. A. Stegun, Eds., Handbook of Mathematical Functions. Washington, DC: NBS, 1964.';
$refObj18 = new Reference($ref18, 'ieee');
$title18 = $refObj18->getTitle();
assertCondition($refObj18->getType() === 'book', 'Ref 18: Type detected as book');
assertCondition($title18['title'] === 'Handbook of Mathematical Functions', 'Ref 18: Clean title');
assertCondition($refObj18->getAuthorType() === 'editor', 'Ref 18: AuthorType is editor');

// Ref 22: Book with Volume & Edition
$ref22 = '[22] D. E. Knuth, The Art of Computer Programming, vol. 1, 3rd ed. Reading, MA: Addison-Wesley, 1997.';
$refObj22 = new Reference($ref22, 'ieee');
$title22 = $refObj22->getTitle();
assertCondition($refObj22->getType() === 'book', 'Ref 22: Detected as book');
assertCondition($title22['title'] === 'The Art of Computer Programming', 'Ref 22: Clean title without volume');
assertCondition($title22['volumen'] === '1', 'Ref 22: Volume 1 extracted');
assertCondition($title22['nedicion'] === '3', 'Ref 22: Edition 3 extracted');
$dom22 = new DOMDocument('1.0', 'UTF-8');
$back22 = $dom22->createElement('back');
$dom22->appendChild($back22);
$manager22 = new ReferencesManager($dom22, $back22, [$ref22], 'ieee');
$xml22 = $dom22->saveXML();
assertCondition(strpos($xml22, '<volume>1</volume>') !== false, 'Ref 22 XML: Has volume tag');
assertCondition(strpos($xml22, '<edition>3</edition>') !== false, 'Ref 22 XML: Has edition tag');

// Ref 23: Chapter with Edition, Volume and Editor
$ref23 = '[23] G. O. Young, “Synthetic structure of industrial plastics,” in Plastics, 2nd ed., vol. 3, J. Peters, Ed. New York: McGraw-Hill, 1964, pp. 15–64.';
$refObj23 = new Reference($ref23, 'ieee');
$title23 = $refObj23->getTitle();
assertCondition($refObj23->getType() === 'chapter', 'Ref 23: Detected as chapter');
assertCondition($title23['source'] === 'Plastics', 'Ref 23: Clean source without edition or volume');
assertCondition($title23['nedicion'] === '2', 'Ref 23: Edition 2 extracted');
assertCondition($title23['volumen'] === '3', 'Ref 23: Volume 3 extracted');
$dom23 = new DOMDocument('1.0', 'UTF-8');
$back23 = $dom23->createElement('back');
$dom23->appendChild($back23);
$manager23 = new ReferencesManager($dom23, $back23, [$ref23], 'ieee');
$xml23 = $dom23->saveXML();
assertCondition(strpos($xml23, '<source>Plastics</source>') !== false, 'Ref 23 XML: Clean source tag');
assertCondition(strpos($xml23, '<edition>2</edition>') !== false, 'Ref 23 XML: Edition tag in chapter');
assertCondition(strpos($xml23, '<volume>3</volume>') !== false, 'Ref 23 XML: Volume tag in chapter');

// Ref 24: Unquoted Book with Institutional Author
$ref24 = '[24] World Health Organization, Guidelines on Physical Activity and Sedentary Behaviour. Geneva: World Health Organization, 2020.';
$refObj24 = new Reference($ref24, 'ieee');
$title24 = $refObj24->getTitle();
$authors24 = $refObj24->getAuthor();
assertCondition($refObj24->getType() === 'book', 'Ref 24: Detected as book');
assertCondition($refObj24->getAuthorType() === 'collab', 'Ref 24: AuthorType is collab');
assertCondition(($authors24['institution'] ?? '') === 'World Health Organization', 'Ref 24: Institution is WHO');
assertCondition($title24['title'] === 'Guidelines on Physical Activity and Sedentary Behaviour', 'Ref 24: Clean book title');
$dom24 = new DOMDocument('1.0', 'UTF-8');
$back24 = $dom24->createElement('back');
$dom24->appendChild($back24);
$manager24 = new ReferencesManager($dom24, $back24, [$ref24], 'ieee');
$xml24 = $dom24->saveXML();
assertCondition(strpos($xml24, '<collab><named-content content-type="name">World Health Organization</named-content></collab>') !== false, 'Ref 24 XML: Institutional collab tag');

// --- 13. IEEE Conference Proceedings Variants (confproc) ---
echo "\n--- 13. IEEE Conference Proceedings Variants (confproc) ---\n";

// Ref 19: Unpublished presentation with location
$refConf19 = '[19] D. Caratelli, M. C. Viganó, G. Toso, and P. Angeletti, “Analytical placement technique for sparse arrays,” presented at the 32nd ESA Antenna Workshop, Noordwijk, The Netherlands, Oct. 5–8, 2010.';
$refObjConf19 = new Reference($refConf19, 'ieee');
$titleConf19 = $refObjConf19->getTitle();
assertCondition($refObjConf19->getType() === 'confproc', 'Confproc 19: Type detected as confproc');
assertCondition($titleConf19['conf-name'] === '32nd ESA Antenna Workshop', 'Confproc 19: Clean conf-name without presented at the or location');
assertCondition($titleConf19['conf-loc'] === 'Noordwijk, The Netherlands', 'Confproc 19: Location extracted');
$domConf19 = new DOMDocument('1.0', 'UTF-8');
$backConf19 = $domConf19->createElement('back');
$domConf19->appendChild($backConf19);
$managerConf19 = new ReferencesManager($domConf19, $backConf19, [$refConf19], 'ieee');
$xmlConf19 = $domConf19->saveXML();
assertCondition(strpos($xmlConf19, '<conf-name>32nd ESA Antenna Workshop</conf-name>') !== false, 'Confproc 19 XML: Clean conf-name tag');
assertCondition(strpos($xmlConf19, '<conf-loc>Noordwijk, The Netherlands</conf-loc>') !== false, 'Confproc 19 XML: conf-loc tag');

// Ref 22: Conference proceedings with multiple editors
$refConf22 = '[22] A. Amador-Perez and R. A. Rodriguez-Solis, “Analysis of a CPW-fed annular slot ring antenna using DOE,” in Proc. IEEE Antennas Propag. Soc. Int. Symp., A. Amador-Perez and R. A. Rodriguez-Solis, Eds. Jul. 2006, pp. 4301–4304.';
$refObjConf22 = new Reference($refConf22, 'ieee');
$titleConf22 = $refObjConf22->getTitle();
assertCondition($refObjConf22->getType() === 'confproc', 'Confproc 22: Type detected as confproc');
assertCondition($titleConf22['conf-name'] === 'IEEE Antennas Propag. Soc. Int. Symp', 'Confproc 22: Clean conf-name without editors');
assertCondition(($titleConf22['contributorsurname1'] ?? '') === 'Amador-Perez' && ($titleConf22['contributorsurname2'] ?? '') === 'Rodriguez-Solis', 'Confproc 22: 2 editors extracted');
$domConf22 = new DOMDocument('1.0', 'UTF-8');
$backConf22 = $domConf22->createElement('back');
$domConf22->appendChild($backConf22);
$managerConf22 = new ReferencesManager($domConf22, $backConf22, [$refConf22], 'ieee');
$xmlConf22 = $domConf22->saveXML();
assertCondition(strpos($xmlConf22, '<conf-name>IEEE Antennas Propag. Soc. Int. Symp</conf-name>') !== false, 'Confproc 22 XML: Clean conf-name tag');
assertCondition(strpos($xmlConf22, '<person-group person-group-type="editor">') !== false, 'Confproc 22 XML: person-group editor tag');
assertCondition(strpos($xmlConf22, '<surname>Amador-Perez</surname>') !== false, 'Confproc 22 XML: editor surname Amador-Perez');
assertCondition(strpos($xmlConf22, '<surname>Rodriguez-Solis</surname>') !== false, 'Confproc 22 XML: editor surname Rodriguez-Solis');

// Ref 23: Conference proceedings with single editor (hyphenated initial)
$refConf23 = '[23] D. B. Armstrong, G. J. Fogarty, and D. Dingsdag, “Scales measuring characteristics of small business information systems,” in Proc. Res., Relevance Rigour: Coming of Age: 18th Australasian Conf. Inf. Syst., W-G. Tan, Ed. 2007, pp. 163–171.';
$refObjConf23 = new Reference($refConf23, 'ieee');
$titleConf23 = $refObjConf23->getTitle();
assertCondition($refObjConf23->getType() === 'confproc', 'Confproc 23: Type detected as confproc');
assertCondition($titleConf23['conf-name'] === 'Res., Relevance Rigour: Coming of Age: 18th Australasian Conf. Inf. Syst', 'Confproc 23: Clean conf-name without editor');
assertCondition(($titleConf23['contributorsurname1'] ?? '') === 'Tan', 'Confproc 23: Editor Tan extracted');
$domConf23 = new DOMDocument('1.0', 'UTF-8');
$backConf23 = $domConf23->createElement('back');
$domConf23->appendChild($backConf23);
$managerConf23 = new ReferencesManager($domConf23, $backConf23, [$refConf23], 'ieee');
$xmlConf23 = $domConf23->saveXML();
assertCondition(strpos($xmlConf23, '<person-group person-group-type="editor">') !== false, 'Confproc 23 XML: person-group editor tag');
assertCondition(strpos($xmlConf23, '<surname>Tan</surname>') !== false, 'Confproc 23 XML: editor surname Tan');

// Ref 24: Conference with location Tuskegee, AL, USA
$refConf24 = '[24] L. S. Carmichael, N. Ghani, P. K. Rajan, K. O’Donoghue, and R. Holt, “Characterization and comparison of modern layer-2 Ethernet survivability protocols,” in Proc. 37th Southeastern Symp. Syst. Theory (SSST 2005), Tuskegee, AL, USA, Mar. 20–22, 2005, pp. 124–129.';
$refObjConf24 = new Reference($refConf24, 'ieee');
$titleConf24 = $refObjConf24->getTitle();
assertCondition($refObjConf24->getType() === 'confproc', 'Confproc 24: Type detected as confproc');
assertCondition($titleConf24['conf-name'] === '37th Southeastern Symp. Syst. Theory (SSST 2005)', 'Confproc 24: Clean conf-name');
assertCondition($titleConf24['conf-loc'] === 'Tuskegee, AL, USA', 'Confproc 24: Location extracted');
$domConf24 = new DOMDocument('1.0', 'UTF-8');
$backConf24 = $domConf24->createElement('back');
$domConf24->appendChild($backConf24);
$managerConf24 = new ReferencesManager($domConf24, $backConf24, [$refConf24], 'ieee');
$xmlConf24 = $domConf24->saveXML();
assertCondition(strpos($xmlConf24, '<conf-loc>Tuskegee, AL, USA</conf-loc>') !== false, 'Confproc 24 XML: conf-loc tag');

// Ref 25: Conference proceedings with subtitle, volume, and edition
$refConf25 = '[25] A. Amador-Perez and R. A. Rodriguez-Solis, “Analysis of a CPW-fed annular slot ring antenna using DOE,” in Proc. IEEE Antennas Propag. Soc. Int. Symp., in Slot Ring Antennas II, vol. 3, 2nd ed., Jul. 2006, pp. 4301–4304.';
$refObjConf25 = new Reference($refConf25, 'ieee');
$titleConf25 = $refObjConf25->getTitle();
assertCondition($refObjConf25->getType() === 'confproc', 'Confproc 25: Type detected as confproc');
assertCondition($titleConf25['conf-name'] === 'IEEE Antennas Propag. Soc. Int. Symp', 'Confproc 25: Clean conf-name');
assertCondition($titleConf25['source'] === 'Slot Ring Antennas II', 'Confproc 25: Subtitle extracted to source');
assertCondition($titleConf25['volumen'] === '3', 'Confproc 25: Volume 3 extracted');
assertCondition($titleConf25['nedicion'] === '2', 'Confproc 25: Edition 2 extracted');
$domConf25 = new DOMDocument('1.0', 'UTF-8');
$backConf25 = $domConf25->createElement('back');
$domConf25->appendChild($backConf25);
$managerConf25 = new ReferencesManager($domConf25, $backConf25, [$refConf25], 'ieee');
$xmlConf25 = $domConf25->saveXML();
assertCondition(strpos($xmlConf25, '<source>Slot Ring Antennas II</source>') !== false, 'Confproc 25 XML: source tag');
assertCondition(strpos($xmlConf25, '<volume>3</volume>') !== false, 'Confproc 25 XML: volume tag');
assertCondition(strpos($xmlConf25, '<edition>2</edition>') !== false, 'Confproc 25 XML: edition tag');

// Ref 26: Unquoted Online Conference Presentation
$refConf26 = '[26] V. Chandrasekaran, S. Sanghavi, P. A. Parrilo, and A. S. Willsky. (2009). Sparse and low-rank matrix decompositions. Presented at IFAC 2009. [Online]. Available: http://www.sciencedirect.com/science/article/pii/S1474667016388632';
$refObjConf26 = new Reference($refConf26, 'ieee');
$titleConf26 = $refObjConf26->getTitle();
$authorsConf26 = $refObjConf26->getAuthor()['authors'] ?? [];
assertCondition($refObjConf26->getType() === 'confproc', 'Confproc 26: Type detected as confproc');
assertCondition(count($authorsConf26) === 4, 'Confproc 26: 4 authors detected');
assertCondition(($authorsConf26[0]['apellido'] ?? '') === 'Chandrasekaran', 'Confproc 26: Author 1 Chandrasekaran');
assertCondition(($authorsConf26[3]['apellido'] ?? '') === 'Willsky', 'Confproc 26: Author 4 Willsky');
assertCondition($titleConf26['title'] === 'Sparse and low-rank matrix decompositions', 'Confproc 26: Clean article title');
assertCondition($titleConf26['conf-name'] === 'IFAC 2009', 'Confproc 26: Clean conference name');
$domConf26 = new DOMDocument('1.0', 'UTF-8');
$backConf26 = $domConf26->createElement('back');
$domConf26->appendChild($backConf26);
$managerConf26 = new ReferencesManager($domConf26, $backConf26, [$refConf26], 'ieee');
$xmlConf26 = $domConf26->saveXML();
assertCondition(strpos($xmlConf26, '<article-title>Sparse and low-rank matrix decompositions</article-title>') !== false, 'Confproc 26 XML: article-title tag');
assertCondition(strpos($xmlConf26, '<conf-name>IFAC 2009</conf-name>') !== false, 'Confproc 26 XML: conf-name tag');
assertCondition(strpos($xmlConf26, '<ext-link') !== false, 'Confproc 26 XML: ext-link tag');

// Ref 27: Conference online with location
$refConf27 = '[27] J. Yanamadala et al., “Segmentation of the visible human project (VHP) female cryosection images within MATLAB environment,” in Proc. 23rd Int. Meshing Roundtable, London, U.K., Oct. 2014. [Online]. Available: https://feup.libguides.com/ieee/comunicacoes';
$refObjConf27 = new Reference($refConf27, 'ieee');
$titleConf27 = $refObjConf27->getTitle();
assertCondition($refObjConf27->getType() === 'confproc', 'Confproc 27: Type detected as confproc');
assertCondition($titleConf27['conf-name'] === '23rd Int. Meshing Roundtable', 'Confproc 27: Clean conf-name without location');
assertCondition($titleConf27['conf-loc'] === 'London, U.K.', 'Confproc 27: Location London, U.K.');
$domConf27 = new DOMDocument('1.0', 'UTF-8');
$backConf27 = $domConf27->createElement('back');
$domConf27->appendChild($backConf27);
$managerConf27 = new ReferencesManager($domConf27, $backConf27, [$refConf27], 'ieee');
$xmlConf27 = $domConf27->saveXML();
assertCondition(strpos($xmlConf27, '<conf-name>23rd Int. Meshing Roundtable</conf-name>') !== false, 'Confproc 27 XML: conf-name tag');
assertCondition(strpos($xmlConf27, '<conf-loc>London, U.K.</conf-loc>') !== false, 'Confproc 27 XML: conf-loc tag');

// --- 14. IEEE Theses and Dissertations Variants (thesis) ---
echo "\n--- 14. IEEE Theses and Dissertations Variants (thesis) ---\n";

// Ref 28: Ph.D. dissertation with Department, University, and Location
$refThesis28 = '[28] J. O. Williams, “Narrow-band analyzer,” Ph.D. dissertation, Dept. Elect. Eng., Harvard Univ., Cambridge, MA, USA, 1993.';
$refObjThesis28 = new Reference($refThesis28, 'ieee');
$titleThesis28 = $refObjThesis28->getTitle();
assertCondition($refObjThesis28->getType() === 'thesis', 'Thesis 28: Type detected as thesis');
assertCondition($titleThesis28['degree'] === 'Ph.D. dissertation', 'Thesis 28: Degree extracted');
assertCondition($titleThesis28['institution'] === 'Dept. Elect. Eng., Harvard Univ.', 'Thesis 28: Institution combines department and university');
assertCondition($titleThesis28['publisher-loc'] === 'Cambridge, MA, USA', 'Thesis 28: Location isolated without university');
$domThesis28 = new DOMDocument('1.0', 'UTF-8');
$backThesis28 = $domThesis28->createElement('back');
$domThesis28->appendChild($backThesis28);
$managerThesis28 = new ReferencesManager($domThesis28, $backThesis28, [$refThesis28], 'ieee');
$xmlThesis28 = $domThesis28->saveXML();
assertCondition(strpos($xmlThesis28, '<institution>Dept. Elect. Eng., Harvard Univ.</institution>') !== false, 'Thesis 28 XML: Clean institution tag');
assertCondition(strpos($xmlThesis28, '<publisher-loc>Cambridge, MA, USA</publisher-loc>') !== false, 'Thesis 28 XML: Clean publisher-loc tag');
assertCondition(strpos($xmlThesis28, '<degree>Ph.D. dissertation</degree>') !== false, 'Thesis 28 XML: degree tag');

// Ref 29: M.S. thesis with Department, University, and International Location
$refThesis29 = '[29] N. Kawasaki, “Parametric study of thermal and chemical nonequilibrium nozzle flow,” M.S. thesis, Dept. Electron. Eng., Osaka Univ., Osaka, Japan, 1993.';
$refObjThesis29 = new Reference($refThesis29, 'ieee');
$titleThesis29 = $refObjThesis29->getTitle();
assertCondition($refObjThesis29->getType() === 'thesis', 'Thesis 29: Type detected as thesis');
assertCondition($titleThesis29['institution'] === 'Dept. Electron. Eng., Osaka Univ.', 'Thesis 29: Institution combines Dept and Osaka Univ.');
assertCondition($titleThesis29['publisher-loc'] === 'Osaka, Japan', 'Thesis 29: Location isolated');
$domThesis29 = new DOMDocument('1.0', 'UTF-8');
$backThesis29 = $domThesis29->createElement('back');
$domThesis29->appendChild($backThesis29);
$managerThesis29 = new ReferencesManager($domThesis29, $backThesis29, [$refThesis29], 'ieee');
$xmlThesis29 = $domThesis29->saveXML();
assertCondition(strpos($xmlThesis29, '<institution>Dept. Electron. Eng., Osaka Univ.</institution>') !== false, 'Thesis 29 XML: Clean institution tag');
assertCondition(strpos($xmlThesis29, '<publisher-loc>Osaka, Japan</publisher-loc>') !== false, 'Thesis 29 XML: Clean publisher-loc tag');

// Ref 30: Thesis with Technical Report number
$refThesis30 = '[30] N. M. Amer, “The effects of homogeneous magnetic fields on developments of tribolium confusum,” Ph.D. dissertation, Radiation Lab., Univ. California, Berkeley, Tech. Rep. 16854, 1995. *** The state abbreviation is omitted if the name of the university includes the state name, i.e., “Univ. California, Berkeley.”***';
$refObjThesis30 = new Reference($refThesis30, 'ieee');
$titleThesis30 = $refObjThesis30->getTitle();
assertCondition($refObjThesis30->getType() === 'thesis', 'Thesis 30: Type detected as thesis');
assertCondition($titleThesis30['institution'] === 'Radiation Lab., Univ. California', 'Thesis 30: Institution combines Lab and University');
assertCondition($titleThesis30['publisher-loc'] === 'Berkeley', 'Thesis 30: Location isolated without Tech. Rep.');
assertCondition(strpos($titleThesis30['comment'], 'Tech. Rep. 16854') !== false, 'Thesis 30: Technical report extracted to comment');
$domThesis30 = new DOMDocument('1.0', 'UTF-8');
$backThesis30 = $domThesis30->createElement('back');
$domThesis30->appendChild($backThesis30);
$managerThesis30 = new ReferencesManager($domThesis30, $backThesis30, [$refThesis30], 'ieee');
$xmlThesis30 = $domThesis30->saveXML();
assertCondition(strpos($xmlThesis30, '<institution>Radiation Lab., Univ. California</institution>') !== false, 'Thesis 30 XML: Clean institution tag');
assertCondition(strpos($xmlThesis30, '<publisher-loc>Berkeley</publisher-loc>') !== false, 'Thesis 30 XML: Clean publisher-loc tag');
assertCondition(strpos($xmlThesis30, '<comment>Tech. Rep. 16854</comment>') !== false, 'Thesis 30 XML: Clean comment tag for technical report');

// Ref 31: Unquoted French Thesis (Becle)
$refThesis31 = '[31] C. Becle, These de doctoral d’etat, Univ. Grenoble, Grenoble, France, 1968.';
$refObjThesis31 = new Reference($refThesis31, 'ieee');
$titleThesis31 = $refObjThesis31->getTitle();
assertCondition($refObjThesis31->getType() === 'thesis', 'Thesis 31: Type detected as thesis');
assertCondition($titleThesis31['degree'] === 'These de doctoral d’etat', 'Thesis 31: Degree extracted');
assertCondition($titleThesis31['institution'] === 'Univ. Grenoble', 'Thesis 31: Institution Univ. Grenoble');
assertCondition($titleThesis31['publisher-loc'] === 'Grenoble, France', 'Thesis 31: Location Grenoble, France');
$domThesis31 = new DOMDocument('1.0', 'UTF-8');
$backThesis31 = $domThesis31->createElement('back');
$domThesis31->appendChild($backThesis31);
$managerThesis31 = new ReferencesManager($domThesis31, $backThesis31, [$refThesis31], 'ieee');
$xmlThesis31 = $domThesis31->saveXML();
assertCondition(strpos($xmlThesis31, 'publication-type="thesis"') !== false, 'Thesis 31 XML: publication-type thesis');
assertCondition(strpos($xmlThesis31, '<institution>Univ. Grenoble</institution>') !== false, 'Thesis 31 XML: institution tag');
assertCondition(strpos($xmlThesis31, '<publisher-loc>Grenoble, France</publisher-loc>') !== false, 'Thesis 31 XML: publisher-loc tag');

// Ref 32: Thesis with www. URL without http:// prefix
$refThesis32 = '[32] F. Jensen, “Electromagnetic near-field far-field correlations,” Ph.D. dissertation, Dept. Elect. Eng., Tech. Univ. Denmark, Lyngby, Denmark, 1970. [Online]. Available: www.tud.ed/jensen/diss';
$refObjThesis32 = new Reference($refThesis32, 'ieee');
$titleThesis32 = $refObjThesis32->getTitle();
$urlThesis32 = $refObjThesis32->getURL();
assertCondition($refObjThesis32->getType() === 'thesis', 'Thesis 32: Type detected as thesis');
assertCondition($titleThesis32['institution'] === 'Dept. Elect. Eng., Tech. Univ. Denmark', 'Thesis 32: Institution combines Dept and Tech. Univ.');
assertCondition($titleThesis32['publisher-loc'] === 'Lyngby, Denmark', 'Thesis 32: Location Lyngby, Denmark');
assertCondition(isset($urlThesis32['url']) && strpos($urlThesis32['url'], 'tud.ed/jensen/diss') !== false, 'Thesis 32: URL extracted from www.');
$domThesis32 = new DOMDocument('1.0', 'UTF-8');
$backThesis32 = $domThesis32->createElement('back');
$domThesis32->appendChild($backThesis32);
$managerThesis32 = new ReferencesManager($domThesis32, $backThesis32, [$refThesis32], 'ieee');
$xmlThesis32 = $domThesis32->saveXML();
assertCondition(strpos($xmlThesis32, '<institution>Dept. Elect. Eng., Tech. Univ. Denmark</institution>') !== false, 'Thesis 32 XML: institution tag');
assertCondition(strpos($xmlThesis32, '<publisher-loc>Lyngby, Denmark</publisher-loc>') !== false, 'Thesis 32 XML: publisher-loc tag');
assertCondition(strpos($xmlThesis32, '<ext-link ext-link-type="uri" xlink:href="http://www.tud.ed/jensen/diss">') !== false, 'Thesis 32 XML: ext-link tag normalized');

// Ref 33: Thesis with Ph.D. thesis
$refThesis33 = '[33] H. Bordaouin, “ Unmanned aerial vehicles in flight simulations,”Ph.D. thesis, Dept. Aerospace Eng., Rutgers Univ., New Brunswick, NJ, USA, 2021. [Online]. Available: https://its.not-a-real-thesis.pdf';
$refObjThesis33 = new Reference($refThesis33, 'ieee');
$titleThesis33 = $refObjThesis33->getTitle();
assertCondition($refObjThesis33->getType() === 'thesis', 'Thesis 33: Type detected as thesis');
assertCondition($titleThesis33['institution'] === 'Dept. Aerospace Eng., Rutgers Univ.', 'Thesis 33: Institution combines Dept and Rutgers Univ.');
assertCondition($titleThesis33['publisher-loc'] === 'New Brunswick, NJ, USA', 'Thesis 33: Location isolated');
$domThesis33 = new DOMDocument('1.0', 'UTF-8');
$backThesis33 = $domThesis33->createElement('back');
$domThesis33->appendChild($backThesis33);
$managerThesis33 = new ReferencesManager($domThesis33, $backThesis33, [$refThesis33], 'ieee');
$xmlThesis33 = $domThesis33->saveXML();
assertCondition(strpos($xmlThesis33, '<institution>Dept. Aerospace Eng., Rutgers Univ.</institution>') !== false, 'Thesis 33 XML: institution tag');
assertCondition(strpos($xmlThesis33, '<publisher-loc>New Brunswick, NJ, USA</publisher-loc>') !== false, 'Thesis 33 XML: publisher-loc tag');

// Ref 34: Joint University School with abbreviation dot preserved in Sci.
$refThesis34 = '[34] D. Schwartz, “Development of a computationally efficient full human body finite element model,” M.S. thesis, Virginia Tech – Wake Forest Univ. School of Biomed. Eng. Sci., Winston-Salem, NC, USA, 2015. [Online]. Available: https://wakespace.lib.wfu.edu/bitstream/handle/10339/57119/Schwartz_wfu_0248M_10697.pdf';
$refObjThesis34 = new Reference($refThesis34, 'ieee');
$titleThesis34 = $refObjThesis34->getTitle();
assertCondition($refObjThesis34->getType() === 'thesis', 'Thesis 34: Type detected as thesis');
assertCondition($titleThesis34['institution'] === 'Virginia Tech – Wake Forest Univ. School of Biomed. Eng. Sci.', 'Thesis 34: Institution preserves abbreviation dot in Sci.');
assertCondition($titleThesis34['publisher-loc'] === 'Winston-Salem, NC, USA', 'Thesis 34: Location Winston-Salem, NC, USA');
$domThesis34 = new DOMDocument('1.0', 'UTF-8');
$backThesis34 = $domThesis34->createElement('back');
$domThesis34->appendChild($backThesis34);
$managerThesis34 = new ReferencesManager($domThesis34, $backThesis34, [$refThesis34], 'ieee');
$xmlThesis34 = $domThesis34->saveXML();
assertCondition(strpos($xmlThesis34, '<institution>Virginia Tech – Wake Forest Univ. School of Biomed. Eng. Sci.</institution>') !== false, 'Thesis 34 XML: institution tag preserves dot');
assertCondition(strpos($xmlThesis34, '<publisher-loc>Winston-Salem, NC, USA</publisher-loc>') !== false, 'Thesis 34 XML: publisher-loc tag');

// --- 15. Webpage with Split URLs, Elocation-ID in Journals, and Canonical JATS Tag Order ---
echo "\n--- 15. Webpage with Split URLs, Elocation-ID in Journals, and Canonical JATS Tag Order ---\n";

// Ref 36: Webpage with split URL and Accessed: marker
$refWeb36 = '[36] J. Smith and J. Doe. “Obama inaugurated as President.” CNN.com. Accessed: Feb. 1, 2009. [Online.] Available:  http://www.cnn.com/POLITICS/01/21/ obama_inaugurated/index.html';
$refObjWeb36 = new Reference($refWeb36, 'ieee');
$titleWeb36 = $refObjWeb36->getTitle();
$authorsWeb36 = $refObjWeb36->getAuthor()['authors'] ?? [];
$urlWeb36 = $refObjWeb36->getURL();

assertCondition($refObjWeb36->getType() === 'webpage', 'Web 36: Type detected as webpage');
assertCondition(count($authorsWeb36) === 2, 'Web 36: 2 authors detected');
assertCondition($authorsWeb36[0]['apellido'] === 'Smith' && $authorsWeb36[1]['apellido'] === 'Doe', 'Web 36: Surnames Smith and Doe');
assertCondition($titleWeb36['source'] === 'CNN.com', 'Web 36: Clean source CNN.com without Accessed:');
assertCondition($urlWeb36['url'] === 'http://www.cnn.com/POLITICS/01/21/obama_inaugurated/index.html', 'Web 36: Split URL joined correctly');

$domWeb36 = new DOMDocument('1.0', 'UTF-8');
$backWeb36 = $domWeb36->createElement('back');
$domWeb36->appendChild($backWeb36);
$managerWeb36 = new ReferencesManager($domWeb36, $backWeb36, [$refWeb36], 'ieee');
$xmlWeb36 = $domWeb36->saveXML();
assertCondition(strpos($xmlWeb36, '<source>CNN.com</source>') !== false, 'Web 36 XML: <source>CNN.com</source>');
assertCondition(strpos($xmlWeb36, 'xlink:href="http://www.cnn.com/POLITICS/01/21/obama_inaugurated/index.html"') !== false, 'Web 36 XML: Valid xlink:href with joined URL');

// Ref 39: Journal with Art no. 2600111
$refJournal39 = '[39] J. Zhang and N. Tansu, “Optical gain and laser characteristics of InGaN quantum wells on ternary InGaN substrates,” IEEE Photon. J., vol. 5, no. 2, Apr. 2013, Art no. 2600111.';
$refObjJournal39 = new Reference($refJournal39, 'ieee');
$titleJournal39 = $refObjJournal39->getTitle();

assertCondition($refObjJournal39->getType() === 'journal', 'Journal 39: Type detected as journal');
assertCondition($titleJournal39['volume'] === '5', 'Journal 39: Volume 5');
assertCondition($titleJournal39['issue'] === '2', 'Journal 39: Issue 2');
assertCondition($titleJournal39['elocation-id'] === '2600111', 'Journal 39: Elocation-id 2600111 captured from Art no.');

$domJournal39 = new DOMDocument('1.0', 'UTF-8');
$backJournal39 = $domJournal39->createElement('back');
$domJournal39->appendChild($backJournal39);
$managerJournal39 = new ReferencesManager($domJournal39, $backJournal39, [$refJournal39], 'ieee');
$xmlJournal39 = $domJournal39->saveXML();
assertCondition(strpos($xmlJournal39, '<elocation-id>2600111</elocation-id>') !== false, 'Journal 39 XML: <elocation-id> tag generated');
assertCondition(strpos($xmlJournal39, '<volume>5</volume>') !== false, 'Journal 39 XML: <volume> tag');
assertCondition(strpos($xmlJournal39, '<issue>2</issue>') !== false, 'Journal 39 XML: <issue> tag');

// Ref 40: Journal enriched with OpenAlex - Canonical tag order
$refJournal40 = '[40] F. Vatta, A. Soranzo, and F. Babich, “More accurate analysis of sum-product decoding of LDPC codes using a Gaussian approximation,” IEEE Commun. Lett., early access, Dec. 11, 2018, doi: 10.1109/LCOMM.2018.2886261.';
$domJournal40 = new DOMDocument('1.0', 'UTF-8');
$backJournal40 = $domJournal40->createElement('back');
$domJournal40->appendChild($backJournal40);
$managerJournal40 = new ReferencesManager($domJournal40, $backJournal40, [$refJournal40], 'ieee');
$xmlJournal40 = $domJournal40->saveXML();

$posElem = strpos($xmlJournal40, '<element-citation');
$posMixed = strpos($xmlJournal40, '<mixed-citation');
assertCondition($posElem !== false && $posMixed !== false && $posElem < $posMixed, 'Journal 40 XML: <element-citation> precedes <mixed-citation> canonically');

// Ref 41: Journal with language note preserved in source
$refJournal41 = '[41] E. P. Wigner, “On a modification of the Rayleigh–Schrodinger perturbation theory,” (in German), Math. Naturwiss. Anz. Ungar. Akad. Wiss., vol. 53, p. 475, 1935.';
$refObjJournal41 = new Reference($refJournal41, 'ieee');
$titleJournal41 = $refObjJournal41->getTitle();

assertCondition($refObjJournal41->getType() === 'journal', 'Journal 41: Type detected as journal');
assertCondition($titleJournal41['volume'] === '53', 'Journal 41: Volume 53');
assertCondition($titleJournal41['fpage'] === '475' && $titleJournal41['lpage'] === '475', 'Journal 41: Page 475');
assertCondition(strpos($titleJournal41['source'], '(in German)') !== false, 'Journal 41: Language note preserved in source');

// Ref 42: Book title starting with "Computer..." or "Education..." must NOT trigger editor prefix ("Comp" / "Ed")
$refBookComp = '[7] A. N. Kumar, R. K. Raj, S. G. Aly, M. D. Anderson, B. A. Becker, R. L. Blumenthal, E. Eaton, S. L. Epstein, M. Goldweber, P. Jalote, D. Lea, M. J. Oudshoorn, M. Pias, S. Reiser, C. Servin, R. Simha, T. Winters, and Q. Xiang, Computer Science Curricula 2023. New York, NY, USA: ACM Press, IEEE Computer Society Press, and AAAI Press, 2024, doi: 10.1145/3664191.';
$refObjBookComp = new Reference($refBookComp, 'ieee');
$titleBookComp = $refObjBookComp->getTitle();
$authorBookComp = $refObjBookComp->getAuthor();
assertCondition($refObjBookComp->getAuthorType() !== 'editor', 'Book Computer: Authors NOT misclassified as editors');
assertCondition(($authorBookComp['authors'][0]['role'] ?? 'author') === 'author', 'Book Computer: First author role is author');
assertCondition(strpos($titleBookComp['title'], 'Computer Science Curricula 2023') === 0, 'Book Computer: Title preserves leading "Comp"');

$refBookEd = '[8] J. Dewey, Education and Experience. New York, NY, USA: Macmillan, 1938.';
$refObjBookEd = new Reference($refBookEd, 'ieee');
$titleBookEd = $refObjBookEd->getTitle();
assertCondition($refObjBookEd->getAuthorType() !== 'editor', 'Book Education: Author NOT misclassified as editor');
assertCondition(strpos($titleBookEd['title'], 'Education and Experience') === 0, 'Book Education: Title preserves leading "Ed"');

echo "\n=========================================\n";
echo "RESULTADO: $passed superadas, $failed fallidas.\n";
echo "=========================================\n";

if ($failed > 0) {
    exit(1);
}
