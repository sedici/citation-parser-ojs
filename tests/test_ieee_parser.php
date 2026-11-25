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

assertCondition(strpos($xmlDoi, 'ERRORS FOUND IN THESE SECTIONS') === false, 'Ref 7 XML: No validation errors in mixed-citation');
assertCondition(strpos($xmlDoi, '<element-citation publication-type="journal">') !== false, 'Ref 7 XML: Has element-citation');
assertCondition(strpos($xmlDoi, '<surname>Meza-Martínez</surname>') !== false, 'Ref 7 XML: Has surname Meza-Martínez');
assertCondition(strpos($xmlDoi, '<given-names>Jorge Iván</given-names>') !== false, 'Ref 7 XML: Enriched given-names Jorge Iván');
assertCondition(strpos($xmlDoi, '<surname>Prado-Brand</surname>') !== false, 'Ref 7 XML: Has surname Prado-Brand');
assertCondition(strpos($xmlDoi, '<given-names>María del Pilar</given-names>') !== false, 'Ref 7 XML: Enriched given-names María del Pilar');
assertCondition(strpos($xmlDoi, '<surname>Cano-Restrepo</surname>') !== false, 'Ref 7 XML: Has surname Cano-Restrepo');
assertCondition(strpos($xmlDoi, '<given-names>Wbeimar</given-names>') !== false, 'Ref 7 XML: Enriched given-names Wbeimar');
assertCondition(strpos($xmlDoi, '<pub-id pub-id-type="doi">10.54988/cv.2025.1.1397</pub-id>') !== false, 'Ref 7 XML: Standard DOI generated');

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

assertCondition(strpos($xmlDoi11, 'ERRORS FOUND IN THESE SECTIONS') === false, 'Ref 11 XML: No validation errors in mixed-citation');
assertCondition(strpos($xmlDoi11, '<element-citation publication-type="confproc">') !== false, 'Ref 11 XML: Has element-citation');
assertCondition(strpos($xmlDoi11, '<surname>Bermeo Conto</surname>') !== false, 'Ref 11 XML: Has surname Bermeo Conto');
assertCondition(strpos($xmlDoi11, '<given-names>Jorge</given-names>') !== false, 'Ref 11 XML: Enriched given-names Jorge');
assertCondition(strpos($xmlDoi11, '<surname>Zúñiga Prieto</surname>') !== false, 'Ref 11 XML: Has surname Zúñiga Prieto');
assertCondition(strpos($xmlDoi11, '<given-names>Miguel</given-names>') !== false, 'Ref 11 XML: Enriched given-names Miguel');
assertCondition(strpos($xmlDoi11, '<surname>Cabrera</surname>') !== false, 'Ref 11 XML: Has surname Cabrera');
assertCondition(strpos($xmlDoi11, '<given-names>Boris</given-names>') !== false, 'Ref 11 XML: Enriched given-names Boris');
assertCondition(strpos($xmlDoi11, '<surname>Maldonado Mahauad</surname>') !== false, 'Ref 11 XML: Has surname Maldonado Mahauad');
assertCondition(strpos($xmlDoi11, '<pub-id pub-id-type="doi">10.1109/clei.2018.00051</pub-id>') !== false, 'Ref 11 XML: Standard DOI generated');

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
assertCondition(strpos($xmlCacic, '<source>') === false, 'CACIC 2016 XML: No redundant source tag generated');

echo "\n=========================================\n";
echo "RESULTADO: $passed superadas, $failed fallidas.\n";
echo "=========================================\n";

if ($failed > 0) {
    exit(1);
}
