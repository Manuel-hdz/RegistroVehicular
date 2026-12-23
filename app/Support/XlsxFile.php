<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use RuntimeException;
use ZipArchive;

/** Lectura (y cambio puntual de celdas) de un .xlsx sin librerías. Requiere la extensión zip de PHP. */
class XlsxFile
{
    public const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private ZipArchive $zip;

    private ?array $strings = null;

    private array $paths = [];

    public function __construct(string $path, int $flags = 16 /* ZipArchive::RDONLY */)
    {
        $this->zip = self::open($path, 'El archivo no es un Excel .xlsx válido.', $flags);

        $targets = [];
        foreach ($this->xml('xl/_rels/workbook.xml.rels')->getElementsByTagName('Relationship') as $relation) {
            $targets[$relation->getAttribute('Id')] = 'xl/'.preg_replace('#^/?(xl/)?#', '', $relation->getAttribute('Target'));
        }
        foreach ($this->xml('xl/workbook.xml')->getElementsByTagNameNS(self::NS, 'sheet') as $sheet) {
            $this->paths[$sheet->getAttribute('name')] = $targets[$sheet->getAttributeNS(self::REL, 'id')] ?? '';
        }
    }

    /** Abre un archivo de Office (.xlsx, .docx), que por dentro es un zip. */
    public static function open(string $path, string $error, int $flags = 16): ZipArchive
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('El servidor no tiene activa la extensión zip de PHP.');
        }
        $zip = new ZipArchive;

        return $zip->open($path, $flags) === true ? $zip : throw new RuntimeException($error);
    }

    /** Nombres de las hojas, en su orden. */
    public function sheets(): array
    {
        return array_keys($this->paths);
    }

    public function path(string $sheet): string
    {
        return $this->paths[$sheet] ?? throw new RuntimeException("El archivo no tiene la hoja {$sheet}.");
    }

    /** Celdas con contenido: [número de fila => [columna => texto]]. */
    public function cells(string $sheet): array
    {
        $rows = [];
        foreach ($this->xml($this->path($sheet))->getElementsByTagNameNS(self::NS, 'row') as $row) {
            foreach ($row->childNodes as $cell) {
                if ($cell instanceof DOMElement && ($value = trim($this->value($cell))) !== '') {
                    $rows[(int) $row->getAttribute('r')][preg_replace('/\d/', '', $cell->getAttribute('r'))] = $value;
                }
            }
        }

        return $rows;
    }

    /** Filas bajo el encabezado que contiene $key: [número de fila => [encabezado => valor]]. */
    public function table(string $sheet, string $key): array
    {
        $headers = null;
        $rows = [];
        foreach ($this->cells($sheet) as $n => $cells) {
            if ($headers === null) {
                $headers = in_array($key, $cells, true) ? $cells : null;

                continue;
            }
            foreach ($headers as $column => $header) {
                // Si un encabezado se repite (un resumen al lado), gana la primera columna.
                $rows[$n][$header] ??= $cells[$column] ?? '';
            }
        }

        return $headers === null ? throw new RuntimeException("La hoja {$sheet} no tiene la columna {$key}.") : $rows;
    }

    public function value(DOMElement $cell): string
    {
        $value = $cell->getElementsByTagNameNS(self::NS, 'v')->item(0)?->textContent ?? '';

        return match ($cell->getAttribute('t')) {
            's' => $this->strings()[(int) $value] ?? '',
            'inlineStr' => $this->text($cell),
            default => $value,
        };
    }

    public function xml(string $entry): DOMDocument
    {
        return self::entry($this->zip, $entry);
    }

    public static function entry(ZipArchive $zip, string $entry): DOMDocument
    {
        $stat = $zip->statName($entry);
        $content = $stat === false || $stat['size'] > 20 * 1024 * 1024 ? false : $zip->getFromName($entry);
        $document = new DOMDocument;
        if ($content === false || str_contains($content, '<!DOCTYPE') || ! $document->loadXML($content, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_PARSEHUGE)) {
            throw new RuntimeException('El archivo no tiene el formato esperado.');
        }

        return $document;
    }

    public function replace(string $entry, DOMDocument $document): void
    {
        $this->zip->addFromString($entry, $document->saveXML());
    }

    public function save(): void
    {
        if (! $this->zip->close()) {
            throw new RuntimeException('No se pudo escribir el Excel.');
        }
    }

    private function strings(): array
    {
        if ($this->strings === null) {
            $this->strings = [];
            if ($this->zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach ($this->xml('xl/sharedStrings.xml')->getElementsByTagNameNS(self::NS, 'si') as $item) {
                    $this->strings[] = $this->text($item);
                }
            }
        }

        return $this->strings;
    }

    private function text(DOMElement $element): string
    {
        $text = '';
        foreach ($element->getElementsByTagNameNS(self::NS, 't') as $t) {
            $text .= $t->textContent;
        }

        return $text;
    }
}
