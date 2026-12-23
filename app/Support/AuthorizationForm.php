<?php

namespace App\Support;

use DOMElement;
use RuntimeException;

/** Lee el «Formato de autorización» (.docx): pares etiqueta y valor de su tabla, sin la resolución ni las firmas. */
class AuthorizationForm
{
    private const NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /** @return list<array{section: string, label: string, value: string}> */
    public static function read(string $path): array
    {
        $zip = XlsxFile::open($path, 'El archivo no es un documento de Word .docx válido.');
        $document = XlsxFile::entry($zip, 'word/document.xml');
        $zip->close();

        $fields = [];
        $section = '';
        foreach ($document->getElementsByTagNameNS(self::NS, 'tr') as $row) {
            $cells = [];
            foreach ($row->getElementsByTagNameNS(self::NS, 'tc') as $cell) {
                $cells[] = self::text($cell);
            }
            if (count($cells) === 1) {
                $section = trim(preg_replace('/^\d+\.\s*/', '', $cells[0]));
                if (preg_match('/^resoluci/iu', $section)) {
                    break; // el dictamen se llena al firmar
                }

                continue;
            }
            for ($i = 0; $i + 1 < count($cells); $i += 2) {
                if (str_ends_with($cells[$i], ':')) {
                    $fields[] = ['section' => $section, 'label' => rtrim($cells[$i], ': '), 'value' => mb_substr($cells[$i + 1], 0, 3000)];
                }
            }
        }
        foreach (['Nombre', 'Concepto', 'Justificación'] as $label) {
            if (blank(self::value($fields, $label))) {
                throw new RuntimeException("El formato no tiene lleno el campo «{$label}».");
            }
        }

        return $fields;
    }

    public static function value(array $fields, string $label): ?string
    {
        return collect($fields)->first(fn ($field) => mb_strtolower($field['label']) === mb_strtolower($label))['value'] ?? null;
    }

    private static function text(DOMElement $cell): string
    {
        $lines = [];
        foreach ($cell->getElementsByTagNameNS(self::NS, 'p') as $paragraph) {
            $line = '';
            foreach ($paragraph->getElementsByTagNameNS(self::NS, '*') as $node) {
                $line .= match ($node->localName) {
                    't' => $node->textContent, 'br', 'tab' => $node->parentNode->localName === 'r' ? ' ' : '', default => '',
                };
            }
            $lines[] = trim($line);
        }

        return trim(implode("\n", $lines));
    }
}
