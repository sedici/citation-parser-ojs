<?php
/* 
* Copyright (C) 2025 PREBI-SEDICI, Universidad Nacional de La Plata
* Licensed under GPLv3: see LICENSE file for details.
*/

include_once('GenericExpression.php');

    class JournalExpression extends GenericExpression{

        // "Revista, 14(2), 45-61": volume 14 ("volumen"), issue 2 ("nedicio"), as in the IEEE strategy
        private static $journalExpression = ['/(?P<title>[A-Z][A-Za-zÀ-ÿ\s\:\,\;\-]+)\.\s(?P<revista>[A-Z][A-Za-zÀ-ÿ\s\:\.]+)\,\s(?P<volumen>([IVXLCDM]+|\d{1,3}))?(\((?P<nedicio>\d{1,3})\))?(\,\s(?P<paginas>((?P<fpage>\d{1,4})(\–|\-)(?P<lpage>\d{1,4}))))?\./' => 'journal'];

        public static function getPattern(){
            return self::$journalExpression;
        }

    }