# Citation Parser OJS

PHP library that turns plain-text references in APA 7 into structured JATS XML (`<element-citation>`), and checks them against [OpenAlex](https://openalex.org/) when they have a DOI.

[docxToJats](https://github.com/sedici/docxToJats) includes it as a submodule. To use it in OJS, install [docxConverter](https://github.com/sedici/docxConverter).

## Example

Input:

```text
Pérez, A. (2020). Lectura en pantalla. Revista de Ejemplo, 12(3), 45-60.
```

Output:

```xml
<ref id="parser_0">
  <element-citation publication-type="journal">
    <person-group person-group-type="author">
      <name>
        <surname>Pérez</surname>
        <given-names>A. </given-names>
      </name>
    </person-group>
    <year>2020</year>
    <source>Revista de Ejemplo</source>
    <article-title>Lectura en pantalla</article-title>
    <volume>12</volume>
    <issue>3</issue>
    <fpage>45</fpage>
    <lpage>60</lpage>
  </element-citation>
  <mixed-citation>Pérez, A. (2020). Lectura en pantalla. Revista de Ejemplo, 12(3), 45-60.</mixed-citation>
</ref>
```

## Requirements

PHP 8.2 or later with the `dom`, `json` and `curl` extensions. It has no Composer dependencies.

## Usage

`ReferencesManager` adds a `<ref-list>` to the element it receives:

```php
require 'citation-parser-ojs/ReferencesManager.php';

$dom = new DOMDocument('1.0', 'UTF-8');
$back = $dom->appendChild($dom->createElement('back'));

new ReferencesManager($dom, $back, [
    'Pérez, A. (2020). Lectura en pantalla. Revista de Ejemplo, 12(3), 45-60.',
]);

echo $dom->saveXML($back);
```

## How it works

1. `Expression/` finds the authors, date, title and URL with regular expressions, and deduces the type of reference: journal article, book, chapter, conference paper, thesis, newspaper article, law or web page.
2. If the reference has a DOI, its data is requested from OpenAlex.
3. If the authors match, `Enricher/` completes the reference with the OpenAlex data. If they do not match, or the DOI is unknown, the reference keeps the data taken from its text and gets a warning.
4. `Printer/` writes the JATS XML.

The original text is kept in `<mixed-citation>`. When a reference has no DOI and its author looks like an institution, the name is searched in OpenAlex.

Author matching is described in [tests/doc.md](tests/doc.md) (in Spanish).

## Limitations

- APA 7 is the only supported style.
- OpenAlex limits the free requests per day and IP address. When the limit is reached, references are not completed.

## Tests

```bash
php tests/test_enrichers.php
php tests/test_type_mapper.php
```

## Part of SUMARC

[SUMARC](https://portalderevistas.unlp.edu.ar/sumarc) is the set of OJS plugins that [PREBI-SEDICI](https://prebi-sedici.unlp.edu.ar/) (Universidad Nacional de La Plata) uses to publish articles from a single JATS XML file. In OJS 3.5 that file is the JATS XML of the publication, and every plugin reads or writes it.

This library is the reference parser of [docxToJats](https://github.com/sedici/docxToJats).

| Plugin | Role |
|---|---|
| [docxConverter](https://github.com/sedici/docxConverter) | Converts the DOCX of a submission to JATS XML |
| [texture](https://github.com/sedici/texture) | Edits the JATS XML in the browser |
| [XMLMetadataBuilder](https://github.com/sedici/XMLMetadataBuilder) | Writes the OJS metadata into the JATS XML |
| [JATSParserPlugin](https://github.com/sedici/JATSParserPlugin) | Produces the HTML, PDF and EPUB versions |
| scieloAdapter | Exports packages for SciELO (repository not public) |

## Support

Report problems in the [issue tracker](https://github.com/sedici/citation-parser-ojs/issues), with the full text of the reference.

## License

Developed by PREBI-SEDICI, Universidad Nacional de La Plata. Distributed under the GNU GPL v3. See [LICENSE](LICENSE).
