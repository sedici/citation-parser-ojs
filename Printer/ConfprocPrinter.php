<?php
/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/
include_once 'TitlePrinter.php';
include_once 'OpenAlexApi/EnrichmentInstitutionInterface.php';
include_once 'OpenAlexApi/OpenAlexApi.php';

class ConfprocPrinter extends TitlePrinter implements EnrichmentInstitutionInterface{

    public function toPlainText(): string{
        //'Apellido Autor, N. N. (10 de abril de 2023). Título del trabajo. (3ª ed., Vol. 4). Editorial.';
        return $this->reference['book'].' ('.$this->reference['edicion'].'). '.$this->reference['editorial'].'.';
    }

    public function getPublisherName(): string{
        return $this->get('publishername') ?: ($this->get('publisher-name') ?: '');
    }

    public function getConfName(): string{
        $raw = $this->get('conf-name') ?: ($this->get('publishername') ?: ($this->get('event') ?: ''));
        return $this->cleanConferenceName($raw);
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

    public function getTitle(): string{
        return $this->get('title') ?: ($this->get('article-title') ?: '');
    }

    public function getEdition(): string {
        return $this->get('nedition') ?: ($this->get('nedicion') ?: ($this->get('edition') ?: ''));
    }

    public function getVolume(): string {
        return $this->get('volume') ?: ($this->get('volumen') ?: '');
    }

    public function getEditorsArray(): array {
        $editorsArray = [];
        $counter = 1;
        while (isset($this->reference['contributorname' . $counter]) && isset($this->reference['contributorsurname' . $counter])) {
            $editorsArray['editor' . $counter] = [
                'name' => $this->reference['contributorname' . $counter],
                'surname' => $this->reference['contributorsurname' . $counter]
            ];
            $counter++;
        }
        return $editorsArray;
    }

    public function getSource(): string{
        $source = $this->get('source') ?: ($this->get('book') ?: ($this->get('event') ?: ''));
        // If source is identical to title, don't duplicate
        if ($source === $this->getTitle()) {
            return '';
        }
        return $source;
    }

    public function getPublisherLoc(): string{
        return $this->get('conf-loc') ?: ($this->get('publisher-loc') ?: ($this->get('publisherloc') ?: ''));
    }

    public function getFPages(): string{
        return $this->get('fpage') ?: '';
    }

    public function getLPages(): string{
        return $this->get('lpage') ?: '';
    }

    public function getPageRange(): string{
        if ($this->get('page-range')) {
            return $this->get('page-range');
        }
        $fpage = $this->getFPages();
        $lpage = $this->getLPages();
        if (!empty($fpage) && !empty($lpage)) {
            return ($fpage === $lpage) ? (string)$fpage : $fpage . '-' . $lpage;
        }
        return $this->get('pages') ?: ($this->get('paginas') ?: '');
    }

    public function getElocationId(): string{
        return $this->get('elocation-id') ?: '';
    }

    public function getEvent(): string{
        return $this->get('event') ?: '';
    }

    public function getComment(): string{
        return $this->get('comment') ?: '';
    }

    public function createXMLElements(): array {
        $elements = [];

        //<conf-name> tag creation if exists
        $confName = $this->getConfName();
        if (!empty($confName)) {
            $elements[] = $this->createElement('conf-name', $confName);
            $result = $this->enrichInstitutionData($confName);
            if ($result) $elements[] = $result;
        }

        //<conf-loc> tag creation only if exists
        $confLoc = $this->getPublisherLoc();
        if (!empty($confLoc)) {
            $elements[] = $this->createElement('conf-loc', $confLoc);
        }

        //<edition> tag creation if exists
        if (!empty($this->getEdition())) {
            $elements[] = $this->createElement('edition', $this->getEdition());
        }

        //<volume> tag creation if exists
        if (!empty($this->getVolume())) {
            $elements[] = $this->createElement('volume', $this->getVolume());
        }

        //<fpage> & <lpage>
        if (!empty($this->getFPages())) {
            $elements[] = $this->createElement('fpage', $this->getFPages());
        }
        if (!empty($this->getLPages())) {
            $elements[] = $this->createElement('lpage', $this->getLPages());
        }

        //<page-range>
        if (!empty($this->getPageRange())) {
            $elements[] = $this->createElement('page-range', $this->getPageRange());
        }

        //<elocation-id>
        if (!empty($this->getElocationId())) {
            $elements[] = $this->createElement('elocation-id', $this->getElocationId());
        }

        //<source> tag creation if proceedings title exists
        $source = $this->getSource();
        $isExplicitProceedings = !empty($this->reference['is_proceedings']);
        if (!empty($source) && ($isExplicitProceedings || ($source !== $confName && $this->cleanConferenceName($source) !== $confName))) {
            $elements[] = $this->createElement('source', $source);
        }

        //<article-title> tag creation
        if (!empty($this->getTitle())) {
            $elements[] = $this->createElement('article-title', $this->getTitle());
        }

        //<person-group person-group-type="editor"> tag creation if editors exist
        $editorsArray = $this->getEditorsArray();
        if (!empty($editorsArray)) {
            $editorsElement = $this->dom->createElement('person-group');
            $editorsElement->setAttribute('person-group-type', 'editor');
            $elements[] = $editorsElement;

            foreach ($editorsArray as $editor) {
                $nameElement = $this->dom->createElement('name');
                $surname = $this->dom->createElement('surname', $editor['surname']);
                $given_names = $this->dom->createElement('given-names', $editor['name']);
                $nameElement->appendChild($surname);
                $nameElement->appendChild($given_names);
                $editorsElement->appendChild($nameElement);
            }
        }

        //<comment> tag creation only if not empty and not identical to conf-name/source
        $comment = $this->getComment();
        if (!empty($comment) && $comment !== $confName && $comment !== $source) {
            $elements[] = $this->createElement('comment', $comment);
        }

        return $elements;
    }


    public function enrichInstitutionData(string $name) {
        try {
            if (empty($name)) return false;
            
            // Llama a la API de OpenAlex para obtener la información
            $api = new OpenAlexAPI();
            $response = $api->searchInstitutions($name);
    
            // Verifica si la respuesta contiene los datos necesarios
            if (!isset($response['ror']) || !isset($response['display_name']) || !isset($response['type'])) {
                // Si la respuesta no tiene los datos necesarios, devuelve false
                return false;
            }
    
            // Si la respuesta es válida, crea los elementos
            $institutionWrap = $this->dom->createElement('institution-wrap');
    
            $institutionId = $this->createElement('institution-id', $response['ror']);
            $institutionId->setAttribute('institution-id-type', "ROR");
            $institutionWrap->appendChild($institutionId);
    
            $institution = $this->createElement('institution', $response['display_name']);
            $institution->setAttribute('content-type', $response['type']);
            $institutionWrap->appendChild($institution);
    
            return $institutionWrap;
    
        } catch (\Throwable $e) {
            // En caso de error en la llamada a la API, captura el error/excepción y devuelve false
            return false;
        }
    }
}