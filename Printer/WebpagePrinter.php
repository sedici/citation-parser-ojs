<?php
/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/
include_once 'TitlePrinter.php';

class WebpagePrinter extends TitlePrinter {

    public function createXMLElements(): array {
        $elements = [];

        if ($this->getArticleTitle()) {
            $elements[] = $this->createElement('article-title', $this->getArticleTitle());
        }

        if ($this->getSource()) {
            $elements[] = $this->createElement('source', $this->getSource());
        }

        if ($this->getCitationDay()) {
            $elements[] = $this->createElement('day', $this->getCitationDay());
        }

        if ($this->getCitationMonth()) {
            $elements[] = $this->createElement('month', $this->getCitationMonth());
        }

        if ($this->getCitationYear()) {
            $elements[] = $this->createElement('year', $this->getCitationYear());
        }

        if ($this->getDateInCitation()) {
            $rawDate = $this->getDateInCitation();
            $isoDate = $this->formatIsoDate($rawDate);
            $dateInCitationElement = $this->createElement('date-in-citation', $rawDate);
            $dateInCitationElement->setAttribute('iso-8601-date', $isoDate);
            $elements[] = $dateInCitationElement;
        } elseif ($this->getCitationYear() && $this->getCitationMonth() && $this->getCitationDay()) {
            $dateInCitationText = $this->getCitationYear() . '-' . $this->getCitationMonth() . '-' . $this->getCitationDay();
            $dateInCitationElement = $this->createElement('date-in-citation', $dateInCitationText);
            $dateInCitationElement->setAttribute('iso-8601-date', $this->getDateInCitation() ?: $dateInCitationText);
            $elements[] = $dateInCitationElement;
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

    public function getSource() {
        $source = $this->get('source');
        return !empty($source) ? trim($source) : false;
    }

    public function toPlainText(): string {
        return "";
    }

    public function getDateInCitation() {
        return $this->get('date_in_citation');
    }

    public function getCitationDay() {
        return $this->get('citation_day');
    }

    public function getCitationMonth() {
        return $this->get('citation_month');
    }

    public function getCitationYear() {
        return $this->get('citation_year');
    }

    public function getArticleTitle() {
        $title = $this->get('article_title') ?: ($this->get('article-title') ?: $this->get('title'));
        return !empty($title) ? trim($title) : false;
    }

}