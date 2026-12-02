<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Exportacao generica de relatorios gerenciais: cada relatorio
 * define seus cabecalhos e linhas ja formatadas e este servico
 * gera o arquivo XLSX ou o PDF em tabela unica.
 */
class RelatorioExportService
{
    /**
     * Planilha XLSX com uma aba: titulo na primeira linha,
     * cabecalhos em destaque e uma linha por registro.
     *
     * @param  array<int, string>  $cabecalhos
     * @param  iterable<int, array<int, string|int|float|null>>  $linhas
     */
    public function excelDownload(string $titulo, array $cabecalhos, iterable $linhas, string $arquivo)
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $titulo), 0, 28) ?: 'Relatório');

        $ultimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($cabecalhos));

        $sheet->setCellValue('A1', $titulo);
        $sheet->mergeCells("A1:{$ultimaColuna}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->setCellValue('A2', 'Emitido em '.now()->format('d/m/Y H:i'));
        $sheet->mergeCells("A2:{$ultimaColuna}2");
        $sheet->getStyle('A2')->getFont()->setSize(9)->setItalic(true);

        $linhaCab = 4;
        foreach (array_values($cabecalhos) as $i => $cabecalho) {
            $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$coluna}{$linhaCab}", $cabecalho);
        }
        $sheet->getStyle("A{$linhaCab}:{$ultimaColuna}{$linhaCab}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $linhaAtual = $linhaCab + 1;
        foreach ($linhas as $linha) {
            foreach (array_values($linha) as $i => $valor) {
                $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValueExplicit(
                    "{$coluna}{$linhaAtual}",
                    $valor ?? '',
                    is_numeric($valor) && ! is_string($valor)
                        ? \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC
                        : \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                );
            }
            $linhaAtual++;
        }

        for ($i = 1; $i <= count($cabecalhos); $i++) {
            $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($coluna)->setAutoSize(true);
        }

        $caminho = tempnam(sys_get_temp_dir(), 'relatorio').'.xlsx';
        (new Xlsx($spreadsheet))->save($caminho);

        return response()->download($caminho, $arquivo)->deleteFileAfterSend(true);
    }

    /**
     * PDF em tabela unica (paisagem A4) com os mesmos
     * cabecalhos e linhas do XLSX.
     *
     * @param  array<int, string>  $cabecalhos
     * @param  iterable<int, array<int, string|int|float|null>>  $linhas
     */
    public function pdfDownload(string $titulo, array $cabecalhos, iterable $linhas, string $arquivo)
    {
        return app(PdfService::class)->download(
            'pdf.relatorio-generico',
            [
                'titulo' => $titulo,
                'cabecalhos' => array_values($cabecalhos),
                'linhas' => collect($linhas)->map(fn ($l) => array_values($l))->all(),
            ],
            $arquivo,
            'a4',
            'landscape'
        );
    }
}
