<?php
/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/
include_once 'TitlePrinter.php';
class ChapterPrinter extends TitlePrinter{

    public function toPlainText(): string{
        return $this->getChapter().' ('.$this->getBook().'). '.$this->getEdition().'.'.$this->getEditorial().'.';
    }

    public function getEditorsArray(){
        $editorsArray = array();
        $counter = 1;
        while (isset($this->reference['contributorname' . $counter]) && isset($this->reference['contributorsurname' . $counter])){
            $editorsArray['editor'.$counter] = [
                'name' => $this->reference['contributorname' . $counter],
                'surname' => $this->reference['contributorsurname' . $counter]
            ];
            $counter++;
        }
        return $editorsArray;
    }

    public function getSource(){
        return $this->getBook();
    }

    public function getChapter(){
        return $this->getTitle();
    }

    public function getBook(){
        return $this->get('book');
    }

    public function getEdition(){
        return $this->get('nedition');
    }

    public function getEditorial(){
        return $this->get('editorial');
    }

    public function getVolume(){
        return $this->get('volume');
    }

    public function getPublisherLoc(){
        return $this->get('publisher-loc') ?: $this->get('publisherloc');
    }

    public function getFPages(){
        return $this->get('fpage');
    }

    public function getLPages(){
        return $this->get('lpage');
    }

    public function getPageRange(){
        if ($this->get('page-range')) {
            return $this->get('page-range');
        }
        $fpage = $this->getFPages();
        $lpage = $this->getLPages();
        if (!empty($fpage) && !empty($lpage)) {
            return ($fpage === $lpage) ? (string)$fpage : $fpage . '-' . $lpage;
        }
        return $this->get('pages') ?: $this->get('paginas');
    }

    public function getElocationId(){
        return $this->get('elocation-id');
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

    public function createXMLElements(): array {
        $elements = [];

        //<chapter-title> tag creation
        if (!empty($this->getTitle())) {
            $elements[] = $this->createElement('chapter-title', $this->getTitle());
        }
        
        //<source> tag creation
        if (!empty($this->getSource())) {
            $elements[] = $this->createElement('source', $this->getSource());
        }

        //<edition> tag creation if exists
        if (!empty($this->getEdition())) {
            $elements[] = $this->createElement('edition', $this->getEdition());   
        }

        //<publisher-loc> tag creation
        if (!empty($this->getPublisherLoc())) {
            $elements[] = $this->createElement('publisher-loc', $this->getPublisherLoc());
        }

        //<publisher-name> tag creation
        if (!empty($this->getEditorial())) {
            $elements[] = $this->createElement('publisher-name', $this->getEditorial());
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

        //<person-group-type="editor"> tag creation if editors exist
        $editorsArray = $this->getEditorsArray();
        if (!empty($editorsArray)) {
            $editorsElement = $this->dom->createElement('person-group');
            $editorsElement->setAttribute('person-group-type', 'editor');
            $elements[] = $editorsElement;

            foreach ($editorsArray as $editor){
                $nameElement = $this->dom->createElement('name');
                $surname = $this->dom->createElement('surname', $editor['surname']);
                $given_names = $this->dom->createElement('given-names', $editor['name']);
                $nameElement->appendChild($surname);
                $nameElement->appendChild($given_names);
                $editorsElement->appendChild($nameElement);
            }
        }

        //<person-group-type="translator"> tag creation if translators exist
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
        
        return $elements;
    }
}