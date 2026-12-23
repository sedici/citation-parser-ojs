<?php
/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/
include_once 'TitlePrinter.php';
class JournalPrinter extends TitlePrinter{

    public function toPlainText(): string{
        return $this->getTitle().$this->getJournal().', '.$this->getVolume().'('.$this->getEdition().'), '.$this->getPages().'.';
    }

    public function getJournal(): string{
        return $this->get('revista');
    }

    /** Issue number */
    public function getEdition(): string{
        return $this->get('nedicio');
    }

    public function getVolume(): string{
        return $this->get('volumen');
    }

    public function getPages(): string{
        return $this->get('paginas');
    }

    public function getFPages(): string{
        return $this->get('fpage');
    }

    public function getLPages(): string{
        return $this->get('lpage');
    }

    public function getArticleNumber(): string{
        return $this->get('elocation-id') ?: ($this->get('articlenumber') ?: '');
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
        return $this->getPages() ?: '';
    }

    public function getSource(): string{
        return $this->getJournal();
    }

    public function createXMLElements(): array {
        $elements = [];
        
        //<source> tag creation
        if (!empty($this->getSource())) {
            $elements[] = $this->createElement('source', $this->getSource());
        }

        //<article-title> tag creation
        if (!empty($this->getTitle())) {
            $elements[] = $this->createElement('article-title', $this->getTitle());
        }

        //<volume> tag creation (only if not empty)
        if (!empty($this->getVolume())) {
            $elements[] = $this->createElement('volume', $this->getVolume());
        }

        //<issue> tag creation (only if not empty)
        if (!empty($this->getEdition())) {
            $elements[] = $this->createElement('issue', $this->getEdition());
        }

        //<fpage> & <lpage> tag creation (only if not empty)
        if (!empty($this->getFPages())) {
            $elements[] = $this->createElement('fpage', $this->getFPages());
        }
        if (!empty($this->getLPages())) {
            $elements[] = $this->createElement('lpage', $this->getLPages());
        }

        //<page-range> tag creation (Texture standard)
        if (!empty($this->getPageRange())) {
            $elements[] = $this->createElement('page-range', $this->getPageRange());
        }

        //<elocation-id> tag creation
        $elocationId = $this->getArticleNumber();
        if (!empty($elocationId)) {
            $elements[] = $this->createElement('elocation-id', $elocationId);
        }

        return $elements;
    }

    /**
     * @deprecated Este método se conserva por compatibilidad hacia atrás.
     * La lógica de enriquecimiento ha sido migrada a Enricher/JournalOpenAlexEnricher.php.
     */
    public function enrichment(array $data): array {
        $elements = [];

        // Fecha (en formato plano: year, month, day al nivel de element-citation)
        $publicationDate = $data['publication_date'] ?? null;
        $year = $month = $day = null;
        if ($publicationDate) {
            $dateArray = $this->getPublicationDateArray($publicationDate);
            $year = $dateArray['year'];
            $month = $dateArray['month'];
            $day = $dateArray['day'];
        }

        // Autores: este printer NO procesa nombres; solo imprime autores pre-formateados
        if (!empty($data['__authors_formatted'])) {
            $personGroup = $this->dom->createElement('person-group');
            $personGroup->setAttribute('person-group-type', 'author');

            foreach ($data['__authors_formatted'] as $author) {
                $surname = $author['surname'] ?? null;
                $given = $author['given-names'] ?? null;
                if (!$surname) { continue; }

                $name = $this->dom->createElement('name');
                $name->appendChild($this->dom->createElement('surname', $surname));
                if (!empty($given)) {
                    $name->appendChild($this->dom->createElement('given-names', $given));
                }
                $personGroup->appendChild($name);
            }
            $elements[] = $personGroup;
        }

        // Campos simples (plano, como en createXMLElements)
        $simpleFields = [
            'year' => $year,
            'month' => $month,
            'day' => $day,
            'doi' => $data['doi'] ?? null,
            'source' => $data['primary_location']['source']['display_name'] ?? null,
            'issn-l' => $data['primary_location']['source']['issn_l'] ?? null,
            'issn' => $data['primary_location']['source']['issn'][1] ?? null,
            'article-title' => $data['title'] ?? null,
            'volume' => $data['biblio']['volume'] ?? null,
            'issue' => $data['biblio']['issue'] ?? null,
            'fpage' => $data['biblio']['first_page'] ?? null,
            'lpage' => $data['biblio']['last_page'] ?? null,
        ];
        foreach ($simpleFields as $tag => $val) {
            if ($val === null || $val === '') { continue; }
            $elements[] = $this->createElement($tag, (string)$val);
        }

        // ext-link con atributos (si existe)
        $extLink = $data['primary_location']['landing_page_url'] ?? null;
        if ($extLink) {
            $ext = $this->dom->createElement('ext-link', $extLink);
            $ext->setAttribute('ext-link-type', 'uri');
            $ext->setAttribute('xlink:href', $extLink);
            $elements[] = $ext;
        }

        return $elements;
    }

}
