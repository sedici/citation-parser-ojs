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