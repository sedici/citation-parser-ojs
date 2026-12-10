<?php
/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/
include_once 'GenericPrinter.php';
class AuthorPrinter extends GenericPrinter {

    public function toPlainText(): string{
        $result = "";
        if (isset($this->reference['authors'])) {
            foreach ($this->reference['authors'] as $key => $author) {
                $result .= "$key:\n";
                $result .= "Apellido: " . $author['apellido'] . "\n";
                $result .= "Nombres: " . $author['nombres'] . "\n";
                $result .= "Role: " . $author['role'] . "\n";
                $result .= "\n";
            }
        } else {
            $result .= "No authors found.\n";
        }
        return $result;
    }

    public function createXMLElements(): array {
        $elements = [];
        $authorElement = null;

        // Manejar autores si existen
        if (isset($this->reference['authors'])) {
            $authorElement = $this->dom->createElement('person-group');
            $personGroupType = 'author';
            if ((isset($this->reference['role']) && $this->reference['role'] === 'editor') ||
                (isset($this->reference['authorType']) && $this->reference['authorType'] === 'editor') ||
                (!empty($this->reference['authors']) && isset($this->reference['authors'][0]['role']) && $this->reference['authors'][0]['role'] === 'editor')) {
                $personGroupType = 'editor';
            }
            $authorElement->setAttribute('person-group-type', $personGroupType);
            $elements[] = $authorElement;

            $authores = $this->reference['authors'] ?? [];
            foreach ($authores as $autor) {
                $nameElement = $this->dom->createElement('name');
                $surname = $this->dom->createElement('surname',$autor['apellido']);
                $given_names = $this->dom->createElement('given-names',$autor['nombres']);
                $nameElement->appendChild($surname);
                $nameElement->appendChild($given_names);
                $authorElement->appendChild($nameElement);
            }

            if (!empty($this->reference['etal'])) {
                $authorElement->appendChild($this->dom->createElement('etal'));
            }
        }
        
        // Manejar institución si existe
        if (isset($this->reference['institution'])) {
            // Si no existe un person-group de tipo "author", se crea
            if ($authorElement === null) {
                $authorElement = $this->dom->createElement('person-group');
                $authorElement->setAttribute('person-group-type', 'author');
                $elements[] = $authorElement;
            }
            
            // Crear la estructura collab para la institución
            $collabElement = $this->dom->createElement('collab');
            $namedContentElement = $this->dom->createElement('named-content');
            $namedContentElement->setAttribute('content-type', 'name');
            $namedContentElement->textContent = $this->reference['institution'];
            
            // Ensamblar la estructura
            $collabElement->appendChild($namedContentElement);
            $authorElement->appendChild($collabElement);
        }
        
        return $elements;
    }
}