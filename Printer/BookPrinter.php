<?php
/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/
include_once 'TitlePrinter.php';
class BookPrinter extends TitlePrinter{

    public function getSource(){
        return $this->getBook();
    }

    public function toPlainText(): string{
        return $this->getBook().' ('.$this->getEdition().'). '.$this->getEditorial().'.';
    }

    public function getBook(){
        return $this->get('title');
    }

    public function getEdition(){
        return $this->get('edicion');
    }

    public function getEditionNumber(){
        return $this->get('nedicion');
    }

    public function getVolumen(){
        return $this->get('volumen');
    }

    public function getEditorial(){
        return $this->get('editorial');
    }

    public function getPublisherLoc(){
        return $this->get('publisher-loc') ?: $this->get('publisherloc');
    }

    public function getTranslatorsArray(): array {
        $translatorsArray = [];
        $counter = 1;
        while (isset($this->reference['translatorname' . $counter]) && isset($this->reference['translatorsurname' . $counter])) {
            $translatorsArray['translator' . $counter] = [
                'name' => $this->reference['translatorname' . $counter],
                'surname' => $this->reference['translatorsurname' . $counter]
            ];
            $counter++;
        }
        return $translatorsArray;
    }

    public function getSecondaryEditorsArray(): array {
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

    public function createXMLElements(): array {
        $elements = [];
        
        //<source> tag creation
        if (!empty($this->getSource())) {
            $elements[] = $this->createElement('source', $this->getSource());
        }

        //<edition> tag creation
        $edition = $this->getEditionNumber() ?: $this->getEdition();
        if (!empty($edition)) {
            $elements[] = $this->createElement('edition', $edition);
        }

        //<person-group person-group-type="editor"> tag creation if secondary editors exist
        $editorsArray = $this->getSecondaryEditorsArray();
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

        //<person-group person-group-type="translator"> tag creation if translators exist
        $translatorsArray = $this->getTranslatorsArray();
        if (!empty($translatorsArray)) {
            $transElement = $this->dom->createElement('person-group');
            $transElement->setAttribute('person-group-type', 'translator');
            $elements[] = $transElement;

            foreach ($translatorsArray as $trans) {
                $nameElement = $this->dom->createElement('name');
                $surname = $this->dom->createElement('surname', $trans['surname']);
                $given_names = $this->dom->createElement('given-names', $trans['name']);
                $nameElement->appendChild($surname);
                $nameElement->appendChild($given_names);
                $transElement->appendChild($nameElement);
            }
        }

        //<publisher-loc> tag creation
        if (!empty($this->getPublisherLoc())) {
            $elements[] = $this->createElement('publisher-loc', $this->getPublisherLoc());
        }

        //<publisher-name> tag creation (only if not empty)
        if (!empty($this->getEditorial())) {
            $elements[] = $this->createElement('publisher-name', $this->getEditorial());
        }

        //<volume> tag creation
        if (!empty($this->getVolumen())) {
            $elements[] = $this->createElement('volume', $this->getVolumen());
        }

        //<fpage>, <lpage> & <page-range> tag creation if present
        $fpage = $this->get('fpage');
        $lpage = $this->get('lpage');
        $pageRange = $this->get('page-range') ?: $this->get('pages');
        if (!empty($fpage)) {
            $elements[] = $this->createElement('fpage', $fpage);
        }
        if (!empty($lpage)) {
            $elements[] = $this->createElement('lpage', $lpage);
        }
        if (!empty($pageRange)) {
            $elements[] = $this->createElement('page-range', $pageRange);
        }

        //<date-in-citation> tag creation if access date is present
        $rawAccessDate = $this->get('date_in_citation');
        if (!empty($rawAccessDate)) {
            $isoDate = $this->formatIsoDate($rawAccessDate);
            $dateEl = $this->createElement('date-in-citation', $rawAccessDate);
            $dateEl->setAttribute('iso-8601-date', $isoDate);
            $elements[] = $dateEl;
        }
        
        return $elements;
    }

    private function formatIsoDate(string $rawDate): string {
        $clean = trim($rawDate, " \t\n\r,.");
        $timestamp = strtotime($clean);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }
        $months = [
            'enero' => '01', 'febrero' => '02', 'marzo' => '03', 'abril' => '04',
            'mayo' => '05', 'junio' => '06', 'julio' => '07', 'agosto' => '08',
            'septiembre' => '09', 'octubre' => '10', 'noviembre' => '11', 'diciembre' => '12'
        ];
        if (preg_match('/(\d{1,2})\s+de\s+([a-zA-Z]+)\s+de\s+(\d{4})/iu', $clean, $m)) {
            $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $month = $months[strtolower($m[2])] ?? '01';
            $year = $m[3];
            return "{$year}-{$month}-{$day}";
        }
        if (preg_match('/^\b(19\d{2}|20\d{2})\b$/', $clean, $m)) {
            return $m[1];
        }
        return $clean;
    }
}