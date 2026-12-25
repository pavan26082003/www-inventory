<?php

namespace App\Services\Inventory;

/**
 * Blank Item Masters import workbook.
 * Sheet 1 is the only sheet the importer should read. Examples stay separate.
 * PHP 7.4.33 compatible. No Zip extension required.
 */
class InventoryItemImportTemplate
{
    /**
     * @param array<string,mixed> $schema
     * @return string
     */
    public function xlsx(array $schema): string
    {
        $columns = isset($schema['columns']) && is_array($schema['columns']) ? $schema['columns'] : array();
        $files = array(
            '[Content_Types].xml' => $this->contentTypes(),
            '_rels/.rels' => $this->rootRels(),
            'xl/workbook.xml' => $this->workbook(),
            'xl/_rels/workbook.xml.rels' => $this->workbookRels(),
            'xl/styles.xml' => $this->styles(),
            'xl/worksheets/sheet1.xml' => $this->itemsSheet($columns, isset($schema['lists']) && is_array($schema['lists']) ? $schema['lists'] : array()),
            'xl/worksheets/sheet2.xml' => $this->examplesSheet(isset($schema['examples']) && is_array($schema['examples']) ? $schema['examples'] : array()),
            'xl/worksheets/sheet3.xml' => $this->instructionsSheet($schema),
        );

        return $this->storeZip($files);
    }

    /**
     * Header row only. Example products are not included.
     *
     * @param array<string,mixed> $schema
     * @return string
     */
    public function csv(array $schema): string
    {
        $headers = array();
        foreach ((array) ($schema['columns'] ?? array()) as $column) {
            if (is_array($column) && trim((string) ($column['header'] ?? '')) !== '') {
                $headers[] = (string) $column['header'];
            }
        }
        $handle = fopen('php://temp', 'w+');
        if ($handle === false) {
            return '';
        }
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    /**
     * @param array<int,array<string,mixed>> $columns
     * @param array<string,array<int,string>> $lists
     */
    private function itemsSheet(array $columns, array $lists): string
    {
        $cells = '';
        $widths = '';
        $validations = '';
        $validationCount = 0;
        $lastCol = 'A';
        foreach ($columns as $index => $column) {
            $header = (string) ($column['header'] ?? '');
            $letter = $this->columnLetter($index);
            $lastCol = $letter;
            $style = !empty($column['required']) ? 1 : 2;
            $cells .= '<c r="' . $letter . '1" t="inlineStr" s="' . $style . '"><is><t>' . $this->xml($header) . '</t></is></c>';
            $width = max(14, min(36, strlen($header) + 4));
            $widths .= '<col min="' . ($index + 1) . '" max="' . ($index + 1) . '" width="' . $width . '" customWidth="1"/>';
            $choices = isset($lists[$header]) && is_array($lists[$header]) ? $lists[$header] : array();
            if ($choices) {
                $validationCount++;
                $validations .= '<dataValidation type="list" allowBlank="1" showErrorMessage="1" errorTitle="Choose a listed value" error="Use one of the values from the list." sqref="' . $letter . '2:' . $letter . '201"><formula1>"' . $this->xml(implode(',', $choices)) . '"</formula1></dataValidation>';
            }
        }

        $validationXml = $validationCount > 0
            ? '<dataValidations count="' . $validationCount . '">' . $validations . '</dataValidations>'
            : '';

        return $this->worksheet(
            $lastCol . '1',
            $widths,
            '<row r="1">' . $cells . '</row>',
            $validationXml
        );
    }

    /**
     * @param array<int,array<string,string>> $examples
     */
    private function examplesSheet(array $examples): string
    {
        $headers = array('Item', 'Type', 'Unit');
        $rows = '<row r="1">';
        foreach ($headers as $index => $header) {
            $rows .= '<c r="' . $this->columnLetter($index) . '1" t="inlineStr" s="2"><is><t>' . $this->xml($header) . '</t></is></c>';
        }
        $rows .= '</row>';
        $line = 2;
        foreach ($examples as $example) {
            if (!is_array($example)) {
                continue;
            }
            $values = array(
                (string) ($example['Item'] ?? ''),
                (string) ($example['Type'] ?? ''),
                (string) ($example['Unit'] ?? ''),
            );
            $rows .= '<row r="' . $line . '">';
            foreach ($values as $index => $value) {
                $rows .= '<c r="' . $this->columnLetter($index) . $line . '" t="inlineStr"><is><t>' . $this->xml($value) . '</t></is></c>';
            }
            $rows .= '</row>';
            $line++;
        }

        return $this->worksheet('C' . max(1, $line - 1), '<col min="1" max="1" width="28" customWidth="1"/><col min="2" max="2" width="24" customWidth="1"/><col min="3" max="3" width="12" customWidth="1"/>', $rows, '');
    }

    /**
     * @param array<string,mixed> $schema
     */
    private function instructionsSheet(array $schema): string
    {
        $rows = array(
            array('How to use this file', 'Fill the Items - Import Data sheet only. Upload that sheet in Item Masters → Import / Export. The Examples sheet is guidance and is not imported.'),
            array('Required fields', 'ITEM NAME, CATEGORY and UNIT are required. Required headers are highlighted.'),
            array('Item code', 'Leave ITEM CODE blank to let Inventory generate one. A typed code must be unique for this brand.'),
            array('Item type', 'Finished Goods, Raw Materials, or Packaging Materials.'),
            array('Supply method', 'Purchased, Manufactured, or Purchased or Manufactured.'),
            array('Status', 'Active or Inactive. A blank status is saved as Active.'),
            array('Opening stock', 'Post opening stock defaults to No. OPENING QTY is kept on the row but is not added to stock unless you change that option to Yes and choose a warehouse and location.'),
            array('Not included', 'Barcode/QR and retired Batch/Serial columns are not part of this template and are ignored if an older file contains them.'),
        );
        foreach ((array) ($schema['columns'] ?? array()) as $column) {
            if (!is_array($column)) {
                continue;
            }
            $rows[] = array(
                (string) ($column['header'] ?? ''),
                (!empty($column['required']) ? 'Required. ' : 'Optional. ') . (string) ($column['note'] ?? ''),
            );
        }
        $units = isset($schema['units']) && is_array($schema['units']) ? $schema['units'] : array();
        $rows[] = array(
            'Units for this brand',
            $units ? implode(', ', $units) : 'No units yet. PCS and KG can be entered; new unit codes are created during import when that option is on.',
        );
        $categories = isset($schema['categories']) && is_array($schema['categories']) ? $schema['categories'] : array();
        $rows[] = array(
            'Categories for this brand',
            $categories ? implode(', ', $categories) : 'No categories yet. Type a category name and the importer can create it.',
        );

        $xml = '<row r="1"><c r="A1" t="inlineStr" s="1"><is><t>Topic</t></is></c><c r="B1" t="inlineStr" s="1"><is><t>Detail</t></is></c></row>';
        $line = 2;
        foreach ($rows as $row) {
            $xml .= '<row r="' . $line . '">';
            $xml .= '<c r="A' . $line . '" t="inlineStr" s="2"><is><t>' . $this->xml($row[0]) . '</t></is></c>';
            $xml .= '<c r="B' . $line . '" t="inlineStr"><is><t xml:space="preserve">' . $this->xml($row[1]) . '</t></is></c>';
            $xml .= '</row>';
            $line++;
        }

        return $this->worksheet('B' . max(1, $line - 1), '<col min="1" max="1" width="28" customWidth="1"/><col min="2" max="2" width="110" customWidth="1"/>', $xml, '');
    }

    private function worksheet(string $dimension, string $cols, string $rows, string $validations): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:' . $dimension . '"/>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>' . $cols . '</cols>'
            . '<sheetData>' . $rows . '</sheetData>'
            . $validations
            . '</worksheet>';
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
    }

    private function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Items - Import Data" sheetId="1" r:id="rId1"/>'
            . '<sheet name="Examples" sheetId="2" r:id="rId2"/>'
            . '<sheet name="Instructions" sheetId="3" r:id="rId3"/>'
            . '</sheets></workbook>';
    }

    private function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/>'
            . '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D4ED8"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function columnLetter(int $index): string
    {
        $index++;
        $letters = '';
        while ($index > 0) {
            $index--;
            $letters = chr(65 + ($index % 26)) . $letters;
            $index = (int) floor($index / 26);
        }

        return $letters;
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /**
     * @param array<string,string> $files
     */
    private function storeZip(array $files): string
    {
        $locals = '';
        $central = '';
        $offset = 0;
        $count = 0;
        foreach ($files as $name => $data) {
            $name = str_replace('\\', '/', (string) $name);
            $crc = crc32($data);
            if ($crc < 0) {
                $crc += 4294967296;
            }
            $size = strlen($data);
            $nameLen = strlen($name);
            $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 0, $crc, $size, $size, $nameLen, 0) . $name . $data;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 0, $crc, $size, $size, $nameLen, 0, 0, 0, 0, 0, $offset) . $name;
            $locals .= $local;
            $offset += strlen($local);
            $count++;
        }
        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($central), $offset, 0);

        return $locals . $central . $end;
    }
}
