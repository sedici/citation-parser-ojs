<?php

/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/

include_once 'Reference.php';
include_once 'Printer/OpenAlexApi/OpenAlexTypeMapper.php';
include_once __DIR__ . '/Enricher/OpenAlexEnricherFactory.php';
class JATSReference {

    public $reference;
    public const JATS_REF_ID_PREFIX = 'parser_';
    private $dom;
    private $reflist;
    private $ref;
    private $element_citation;
    private $mixed_citation;

    private $enrichmentData = []; //Set an empty array if there is no DOI in OpenAlex and an array with data to enrich the JATS XML if that DOI exists in OpenAlex

    // Sections of the plain text that could not be parsed ("Author. Title. ...")
    private $errors = "";
    private bool $enrichmentHadErrors = false; 

    /**
     * Notices of the OpenAlex check (DOI not found, authors that do not match), for the user.
     * They never go into the XML: the reference keeps the structure parsed from its text.
     *
     * @var array<int, array{code: string, message: string, params: array}>
     */
    private array $warnings = [];

    public function __construct(?\DOMDocument $dom, ?\DOMElement $reflist, Reference $reference, int $id = 0) {
        $this->reference = $reference;
        $this->dom = $dom ?? new \DOMDocument('1.0', 'UTF-8');
        $this->reflist = $reflist;
        // Crear el elemento raíz <ref> con el prefijo de ID
        $this->ref = $this->dom->createElement('ref');
        $this->ref->setAttribute('id', self::JATS_REF_ID_PREFIX.$id );
        $this->reflist->appendChild($this->ref);
        
        $this->mixed_citation = $this->dom->createElement('mixed-citation');
        $this->mixed_citation->appendChild($this->dom->createTextNode($this->reference->getPlainTextReference()));

        $this->element_citation = $this->dom->createElement('element-citation');
        $this->element_citation->setAttribute('publication-type', (string) $this->reference->getTitleType());

        $this->ref->appendChild($this->element_citation);
        $this->ref->appendChild($this->mixed_citation);

    }

    /**
     * If parts of the text could not be parsed, the element-citation is incomplete: it is removed and
     * the reference keeps only its mixed-citation. The diagnostics are never written into the XML
     * (they would reach the editor, the citations and the HTML/PDF): read them with getErrors() and
     * getWarnings().
     */
    public function checkErrors(): void{
        // If we have enrichment data and no errors during enrichment
        // We suppress previous parsing errors to avoid dirtying the final XML.
        if (!empty($this->enrichmentData) && $this->enrichmentHadErrors === false) {
            $this->errors = ""; // no imprimir ni propagar errores si el enriquecimiento salió bien
            $this->warnings = [];
            return;
        }

        if (trim($this->errors) !== "" && $this->element_citation->parentNode === $this->ref) {
            $this->ref->removeChild($this->element_citation);
        }
    }

    public function createXMLElemetns(){
        $this->addAuthors();
        $this->addDate();
        $this->addTitle();
        $this->addURL();
        $this->enrichment();
        $this->checkErrors();
    }

    public function getJatsXML() {
        // Devolver el XML como una cadena
        $this->createXMLElemetns();
    }

    public function addError(String $errorText): String{
        return $this->errors .= $errorText;
    }

    /**
     * Sections of the text that could not be parsed, e.g. "Author. Title. " (empty if none).
     */
    public function getErrors(): string {
        return trim($this->errors);
    }

    /**
     * Notice of the OpenAlex check. It does not invalidate the structure parsed from the text.
     *
     * @param string $code doiNotFound|authorsNotReturned|authorNotFound|authorMismatch
     */
    public function addWarning(string $code, string $message, array $params = []): void {
        $this->warnings[] = ['code' => $code, 'message' => $message, 'params' => $params];
    }

    /**
     * @return array<int, array{code: string, message: string, params: array}>
     */
    public function getWarnings(): array {
        return $this->warnings;
    }

    /**
     * The <ref> element of this reference.
     */
    public function getRefElement(): \DOMElement {
        return $this->ref;
    }

    public function addAuthors() {
        // Return xml as a string

        $authorType = $this->reference->getAuthorType();
        if ($authorType === null || trim($authorType) === "" || $authorType === "No match found") {
            $this->addError("Author. ");
            return;
        }

        $authorPrinter = new AuthorPrinter($this->reference->getAuthor(),$this->dom);
        $elements = $authorPrinter->createXMLElements();
        foreach ($elements as $element) {
            $this->element_citation->appendChild($element);
        }
    }

    public function addDate() {
        // Return xml as a string

        $dateType = $this->reference->getDateType();
        if ($dateType === null || trim($dateType) === "" || $dateType === "No match found") {
            $this->addError("Date. ");
            return;
        }

        $datePrinter = new DatePrinter($this->reference->getDate(),$this->dom);
        $elements = $datePrinter->createXMLElements();
        foreach ($elements as $element) {
            $this->element_citation->appendChild($element);
        }
           
    }

    public function addURL() {
        // Return xml as a string
        
        $urlType = $this->reference->getURLType(); 
        if ($urlType === null || trim($urlType) === "" || $urlType === "No match found. ") {
            return;
        }

        $printerClassName = ucfirst($urlType).'Printer';
        $printer = new $printerClassName($this->reference->getURL(), $this->dom);

        $elements = $printer->createXMLElements();
        foreach ($elements as $element) {
            $this->element_citation->appendChild($element);
        }
    }

    public function addTitle(){     
        //Return xml as a string

        $titleType = $this->reference->getTitleType(); 
        if ($titleType === null || trim($titleType) === "" || $titleType === "No match found") {
            $this->addError("Title. ");
            return;
        }

        $printerClassName = ucfirst($titleType).'Printer';
        if (!class_exists($printerClassName)) {
            $printerClassName = 'GenericPrinter';
        }
        $printer = new $printerClassName($this->reference->getTitle(), $this->dom);
        $elements = $printer->createXMLElements();
        foreach ($elements as $element) {
            $this->element_citation->appendChild($element);
        }

    }

    public function getDoi(): ?string {
        $urlType = $this->reference->getURLType();
        // Verificar si el tipo de URL es 'doi', si no, retornar null
        if ($urlType !== 'DOI') {
            return null;
        }
        // Retornar el DOI si el tipo de URL es correcto
        return $this->reference->getURL()['doi'];
    }

    public function getInstitution(): ?string {
        return $this->reference->getAuthor()['institution'] ?? null;
    }

    public function setEnrichmentData(Array $enrichmentData) {
        // Inject original reference authors so printers can apply the same strategy when building JATS
        $this->enrichmentData = $enrichmentData;
    }

    /**
     * Enrich the JATS reference with data from OpenAlex
     * If there is enrichment data, it will add or replace elements in the element-citation tag
     * If there is no enrichment data, it will not modify the element-citation tag
     * If there are errors, it will remove the element-citation tag and add a comment in the mixed-citation tag
     * @return void
     */
    public function enrichment() {
        if (empty($this->enrichmentData)) { return; }

        $currentPubType = $this->element_citation->getAttribute('publication-type');
        $resolvedPubType = OpenAlexTypeMapper::resolveJatsPublicationType(
            $this->enrichmentData,
            !empty($currentPubType) ? $currentPubType : OpenAlexTypeMapper::JATS_TYPE_JOURNAL
        );
        $this->element_citation->setAttribute('publication-type', $resolvedPubType);

        // Si el tipo resultante es 'book' o 'chapter', Texture no admite <article-title> en element-citation
        if ($resolvedPubType === OpenAlexTypeMapper::JATS_TYPE_BOOK || $resolvedPubType === OpenAlexTypeMapper::JATS_TYPE_CHAPTER) {
            $articleTitle = $this->element_citation->getElementsByTagName('article-title')->item(0);
            if ($articleTitle) {
                $this->element_citation->removeChild($articleTitle);
            }
        }

        $enricher = OpenAlexEnricherFactory::getEnricher($this->enrichmentData);
        $elements = $enricher->enrich($this->dom, $this->enrichmentData);

        foreach ($elements as $newElement) {
            $tag = $newElement->tagName;
            $existing = $this->element_citation->getElementsByTagName($tag)->item(0);
            if ($existing) {
                $this->element_citation->replaceChild($newElement, $existing); // Reemplazar el existente por el nuevo
            } else {
                $this->element_citation->appendChild($newElement); // Agregar al final
            }
        }

        if ($this->mixed_citation && $this->mixed_citation->parentNode === $this->ref) {
            $this->ref->insertBefore($this->element_citation, $this->mixed_citation);
        } else {
            $this->ref->appendChild($this->element_citation);
        }
    }

}

?>
