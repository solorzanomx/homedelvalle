<?php

namespace App\Support\Contratos;

/**
 * Word (.docx) mínimo y real, sin librerías (2026-12-27): títulos, párrafos con negritas, listas simples y saltos de
 * página. Para mandar el contrato a revisión legal: quien lo recibe lo trabaja en Word con control de cambios.
 */
class DocxSimple
{
    private array $body = [];

    public function titulo(string $texto, int $nivel = 1): self
    {
        $this->body[] = $this->p([[$texto, true]], ['style' => $nivel === 1 ? 'Titulo' : 'Subtitulo']);

        return $this;
    }

    /** @param  string|array<int, array{0: string, 1?: bool, 2?: bool}>  $runs  texto, o [[texto, negrita, cursiva], …] */
    public function parrafo(string|array $runs, array $opc = []): self
    {
        $this->body[] = $this->p(is_string($runs) ? [[$runs]] : $runs, $opc);

        return $this;
    }

    public function vineta(string|array $runs): self
    {
        $runs = is_string($runs) ? [[$runs]] : $runs;
        array_unshift($runs, ['•  ']);

        return $this->parrafo($runs, ['indent' => 360]);
    }

    public function saltoDePagina(): self
    {
        $this->body[] = '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';

        return $this;
    }

    /** HTML sencillo de una cláusula (<p>, <br>, <strong>/<b>, <em>/<i>) → párrafos de Word. */
    public function html(string $html, array $opc = []): self
    {
        $html = preg_replace('#<br\s*/?>#i', "\n", $html);
        $partes = preg_split('#</p>|\n#i', $html) ?: [];
        foreach ($partes as $parte) {
            $runs = [];
            foreach (preg_split('#(<(?:strong|b|em|i)>.*?</(?:strong|b|em|i)>)#is', $parte, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $trozo) {
                $neg = (bool) preg_match('#^<(strong|b)>#i', $trozo);
                $cur = (bool) preg_match('#^<(em|i)>#i', $trozo);
                $t = html_entity_decode(strip_tags($trozo), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (trim($t) !== '') {
                    $runs[] = [$t, $neg, $cur];
                }
            }
            if ($runs) {
                $this->parrafo($runs, $opc);
            }
        }

        return $this;
    }

    public function guardar(string $ruta): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($ruta, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo crear el Word.');
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('word/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/><w:sz w:val="21"/><w:lang w:val="es-MX"/></w:rPr></w:rPrDefault><w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="276" w:lineRule="auto"/><w:jc w:val="both"/></w:pPr></w:pPrDefault></w:docDefaults><w:style w:type="paragraph" w:styleId="Titulo"><w:name w:val="Título HDV"/><w:pPr><w:jc w:val="center"/><w:spacing w:before="120" w:after="240"/></w:pPr><w:rPr><w:b/><w:sz w:val="28"/></w:rPr></w:style><w:style w:type="paragraph" w:styleId="Subtitulo"><w:name w:val="Subtítulo HDV"/><w:pPr><w:jc w:val="left"/><w:spacing w:before="240" w:after="120"/><w:keepNext/></w:pPr><w:rPr><w:b/><w:sz w:val="23"/></w:rPr></w:style></w:styles>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . implode('', $this->body)
            . '<w:sectPr><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1418" w:right="1418" w:bottom="1418" w:left="1418" w:header="709" w:footer="709" w:gutter="0"/></w:sectPr></w:body></w:document>');
        $zip->close();

        return $ruta;
    }

    private function p(array $runs, array $opc): string
    {
        $ppr = '';
        if (! empty($opc['style'])) {
            $ppr .= '<w:pStyle w:val="' . $opc['style'] . '"/>';
        }
        if (! empty($opc['indent'])) {
            $ppr .= '<w:ind w:left="' . (int) $opc['indent'] . '"/>';
        }
        if (! empty($opc['center'])) {
            $ppr .= '<w:jc w:val="center"/>';
        }
        $xml = '<w:p>' . ($ppr ? "<w:pPr>{$ppr}</w:pPr>" : '');
        foreach ($runs as $run) {
            [$t, $neg, $cur] = $run + [1 => false, 2 => false];
            $rpr = ($neg ? '<w:b/>' : '') . ($cur ? '<w:i/>' : '') . (! empty($opc['gris']) ? '<w:color w:val="64748B"/>' : '');
            $xml .= '<w:r>' . ($rpr ? "<w:rPr>{$rpr}</w:rPr>" : '') . '<w:t xml:space="preserve">' . htmlspecialchars($t, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</w:t></w:r>';
        }

        return $xml . '</w:p>';
    }
}
