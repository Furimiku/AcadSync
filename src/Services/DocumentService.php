<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use Dompdf\Dompdf;
use Dompdf\Options;
use PDO;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class DocumentService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function streamPdf(
        string $html,
        string $filename,
        string $orientation = 'landscape',
        string $paper = 'A4'
    ): void {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();
        $dompdf->stream($filename, ['Attachment' => true]);
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, scalar|null>> $rows
     */
    public function streamExcel(string $title, array $headers, array $rows, string $filename): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr(preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $title) ?: 'Report', 0, 31));

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells([1, 1, count($headers), 1]);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0C2D57');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $headerRow = 3;
        $col = 1;
        foreach ($headers as $header) {
            $sheet->setCellValue([$col, $headerRow], $header);
            $col++;
        }

        $rowNum = $headerRow + 1;
        foreach ($rows as $row) {
            $col = 1;
            foreach ($row as $cell) {
                $sheet->setCellValue([$col, $rowNum], $cell);
                $col++;
            }
            $rowNum++;
        }

        foreach (range(1, count($headers)) as $colIdx) {
            $sheet->getColumnDimensionByColumn($colIdx)->setAutoSize(true);
        }

        $sheet->getStyle([1, $headerRow, count($headers), $headerRow])->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
        $sheet->getStyle([1, $headerRow, count($headers), $headerRow])->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('154C91');
        $sheet->getStyle([1, $headerRow, count($headers), max($headerRow, $rowNum - 1)])->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle([1, $headerRow, count($headers), max($headerRow, $rowNum - 1)])->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->freezePane('A4');

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }

    /**
     * Export a timetable grid using the same time rows and day columns as the web timetable.
     *
     * @param array{slots: array<int, string>, grid: array<string, array<string, mixed>>} $gridData
     */
    public function streamTimetableExcel(
        string $title,
        string $subtitle,
        array $gridData,
        string $mode,
        string $filename
    ): void {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr(preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $title) ?: 'Timetable', 0, 31));

        $days = TimetableGridBuilder::DAYS;
        $lastCol = count($days) + 1;

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells([1, 1, $lastCol, 1]);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0C2D57');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $sheet->setCellValue('A2', $subtitle);
        $sheet->mergeCells([1, 2, $lastCol, 2]);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A4', 'Time');
        foreach ($days as $index => $day) {
            $sheet->setCellValue([$index + 2, 4], $day);
        }

        $headerStyle = $sheet->getStyle([1, 4, $lastCol, 4]);
        $headerStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('154C91');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $firstDataRow = 5;
        foreach ($gridData['slots'] as $slotIndex => $slot) {
            $rowNum = $firstDataRow + $slotIndex;
            $sheet->setCellValue([1, $rowNum], TimetableGridBuilder::formatSlotLabel($slot));
            $sheet->getStyle([1, $rowNum, 1, $rowNum])->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('475569');
            $sheet->getStyle([1, $rowNum, 1, $rowNum])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getRowDimension($rowNum)->setRowHeight(25);

            foreach ($days as $dayIndex => $day) {
                $cell = $gridData['grid'][$slot][$day];
                $colNum = $dayIndex + 2;
                if ($cell['type'] === 'skip') {
                    continue;
                }
                if ($cell['type'] === 'cell') {
                    $rowspan = max(1, (int) $cell['rowspan']);
                    $endRow = $rowNum + $rowspan - 1;
                    if ($rowspan > 1) {
                        $sheet->mergeCells([$colNum, $rowNum, $colNum, $endRow]);
                    }
                    $texts = [];
                    foreach ($cell['items'] as $item) {
                        $parts = [
                            (string) $item['subject_code'],
                            (string) $item['subject_name'],
                        ];
                        if ($mode === 'room') {
                            $parts[] = (string) $item['section_name'];
                            $parts[] = (string) ($item['faculty_names'] ?: 'Unassigned');
                        } elseif ($mode === 'student') {
                            $parts[] = (string) ($item['room_code'] ?: strtoupper((string) $item['delivery_mode']));
                            $parts[] = (string) ($item['faculty_names'] ?: 'Unassigned');
                        } else {
                            $parts[] = (string) $item['section_name'] . ' • ' . (string) ($item['room_code'] ?: strtoupper((string) $item['delivery_mode']));
                        }
                        $parts[] = ucfirst((string) $item['session_type']) . ' (' . substr((string) $item['start_time'], 0, 5) . '-' . substr((string) $item['end_time'], 0, 5) . ')';
                        $texts[] = implode("\n", $parts);
                    }
                    $sheet->setCellValue([$colNum, $rowNum], implode("\n\n", $texts));
                    $style = $sheet->getStyle([$colNum, $rowNum, $colNum, $endRow]);
                    $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCEBFF');
                    $style->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('154C91');
                    $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
                }
            }
        }

        $lastDataRow = $firstDataRow + count($gridData['slots']) - 1;
        $sheet->getStyle([1, 4, $lastCol, $lastDataRow])->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('94A3B8');
        $sheet->getColumnDimension('A')->setWidth(18);
        foreach (range('B', chr(66 + count($days) - 1)) as $column) {
            $sheet->getColumnDimension($column)->setWidth(24);
        }
        $sheet->freezePane('B5');
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }

    public function logGeneration(
        string $documentType,
        int $periodId,
        ?string $subjectReference,
        ?int $referenceId,
        string $filePath,
        ?int $userId
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO document_generations (document_type, academic_period_id, subject_reference, reference_id, file_path, generated_by)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$documentType, $periodId, $subjectReference, $referenceId, $filePath, $userId]);
    }

    public function getRecentGenerations(int $limit = 30): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT dg.*, ap.academic_year_label, ap.semester, u.name AS user_name
             FROM document_generations dg
             JOIN academic_periods ap ON ap.id = dg.academic_period_id
             LEFT JOIN users u ON u.id = dg.generated_by
             ORDER BY dg.generated_at DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
