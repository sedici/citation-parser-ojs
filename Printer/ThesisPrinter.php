<?php
/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/
include_once 'GenericPrinter.php';
include_once 'OpenAlexApi/EnrichmentInstitutionInterface.php';
include_once 'OpenAlexApi/OpenAlexApi.php';

class ThesisPrinter extends TitlePrinter implements EnrichmentInstitutionInterface{

    public function toPlainText(): string{
        //'Apellido Autor, N. N. (10 de abril de 2023). Título del trabajo. (3ª ed., Vol. 4). Editorial.';
        return "";
    }

    public function getDegree(){
        $degree = $this->get('degree');
        if (!empty($degree)) {
            return trim($degree, " \t\n\r,.;:[](){}<>-–—");
        }
        $comment = $this->get('comment');
        if (!empty($comment) && preg_match('/(?:dissertation|thesis|tesis|grado|m[aá]ster)/i', $comment)) {
            return trim($comment, " \t\n\r,.;:[](){}<>-–—");
        }
        return '';
    }

    public function getInstitution(){
        $inst = $this->get('institution') ?: ($this->get('publisher-name') ?: ($this->get('publishername') ?: ''));
        $inst = trim($inst, " \t\n\r,;:[](){}<>-–—");
        if (str_ends_with($inst, '.') && !preg_match('/\b(?:[A-Za-z]{1,5}|[A-Z][a-z]{1,4})\.$/u', $inst)) {
            $inst = rtrim($inst, '.');
        }
        if (preg_match('/(?:dissertation|thesis|tesis|grado|m[aá]ster|no\s+publicada)/i', $inst) || strlen($inst) <= 1) {
            return '';
        }
        return $inst;
    }

    public function getPublisherLoc(){
        $loc = $this->get('publisher-loc') ?: ($this->get('publisherloc') ?: '');
        $loc = trim($loc, " \t\n\r,.;:[](){}<>-–—");
        return strlen($loc) > 1 ? $loc : '';
    }

    public function getComment(){
        return $this->get('comment') ?: '';
    }

    public function getPublisherName(){
        return $this->get('publisher-name') ?: ($this->get('publishername') ?: '');
    }

    public function getSource(){
        return $this->getTitle();
    }

    public function createXMLElements(): array {
        $elements = [];

        //<article-title> tag creation
        if (!empty($this->getSource())) {
            $elements[] = $this->createElement('article-title', $this->getSource());
        }

        //<degree> tag creation (Texture standard)
        $degree = $this->getDegree();
        if (!empty($degree)) {
            $elements[] = $this->createElement('degree', $degree);
        }

        //<institution> tag creation (Texture standard)
        $institution = $this->getInstitution();
        if (!empty($institution)) {
            $elements[] = $this->createElement('institution', $institution);
            $result = $this->enrichInstitutionData($institution);
            if ($result) $elements[] = $result;
        }

        //<publisher-loc> tag creation only if exists
        $loc = $this->getPublisherLoc();
        if (!empty($loc)) {
            $elements[] = $this->createElement('publisher-loc', $loc);
        }

        //<publisher-name> tag creation if exists and distinct from institution
        $pubName = $this->getPublisherName();
        if (!empty($pubName) && $pubName !== $institution) {
            $elements[] = $this->createElement('publisher-name', $pubName);
        }

        //<comment> tag creation only if exists and distinct from degree
        $comment = $this->getComment();
        if (!empty($comment) && trim($comment, '[] ') !== $degree && $comment !== $institution) {
            $elements[] = $this->createElement('comment', $comment);
        }
        
        return $elements;
    }

    public function enrichInstitutionData(string $name) {
        try {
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