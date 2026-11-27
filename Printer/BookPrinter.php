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
        
        return $elements;
    }
}