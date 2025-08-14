<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class ExcelExportService
{
    private Spreadsheet $spreadsheet;
    private array $styleCache = [];

    public function __construct()
    {
        $this->spreadsheet = new Spreadsheet();
        $this->initializeStyles();
    }

    /**
     * Initialize common styles for Excel exports
     */
    private function initializeStyles(): void
    {
        // Title style
        $this->styleCache['title'] = [
            'font' => [
                'bold' => true,
                'size' => 16,
                'color' => ['rgb' => '2F4F4F']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'F0F8FF']
            ]
        ];

        // Header style
        $this->styleCache['header'] = [
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => '4472C4']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ];

        // Data style
        $this->styleCache['data'] = [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC']
                ]
            ]
        ];

        // Number style
        $this->styleCache['number'] = array_merge($this->styleCache['data'], [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_RIGHT,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'numberFormat' => [
                'formatCode' => '#,##0.00'
            ]
        ]);

        // Currency style
        $this->styleCache['currency'] = array_merge($this->styleCache['number'], [
            'numberFormat' => [
                'formatCode' => '#,##0.00 "FCFA"'
            ]
        ]);

        // Date style
        $this->styleCache['date'] = array_merge($this->styleCache['data'], [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'numberFormat' => [
                'formatCode' => 'dd/mm/yyyy'
            ]
        ]);
    }

    /**
     * Create a new worksheet for a specific report
     */
    public function createWorksheet(string $title): Worksheet
    {
        if ($this->spreadsheet->getSheetCount() === 1 && $this->spreadsheet->getActiveSheet()->getTitle() === 'Worksheet') {
            // First sheet, rename it
            $worksheet = $this->spreadsheet->getActiveSheet();
            $worksheet->setTitle($title);
        } else {
            // Additional sheet
            $worksheet = $this->spreadsheet->createSheet();
            $worksheet->setTitle($title);
        }

        return $worksheet;
    }

    /**
     * Add title and summary information to worksheet
     */
    public function addReportHeader(
        Worksheet $worksheet,
        string $reportTitle,
        array $summary = [],
        ?string $dateRange = null
    ): int {
        $currentRow = 1;

        // Main title
        $worksheet->setCellValue('A' . $currentRow, $reportTitle);
        $worksheet->mergeCells('A' . $currentRow . ':' . $this->getColumnLetter(6) . $currentRow);
        $worksheet->getStyle('A' . $currentRow)->applyFromArray($this->styleCache['title']);
        $worksheet->getRowDimension($currentRow)->setRowHeight(30);
        $currentRow += 2;

        // Date range if provided
        if ($dateRange) {
            $worksheet->setCellValue('A' . $currentRow, 'Période: ' . $dateRange);
            $worksheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
            $currentRow += 1;
        }

        // Generation date
        $worksheet->setCellValue('A' . $currentRow, 'Généré le: ' . Carbon::now()->format('d/m/Y à H:i'));
        $worksheet->getStyle('A' . $currentRow)->getFont()->setItalic(true);
        $currentRow += 2;

        // Summary information
        if (!empty($summary)) {
            $worksheet->setCellValue('A' . $currentRow, 'Résumé:');
            $worksheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
            $currentRow += 1;

            foreach ($summary as $key => $value) {
                $worksheet->setCellValue('A' . $currentRow, $key . ':');
                $worksheet->setCellValue('B' . $currentRow, $value);
                $worksheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
                $currentRow += 1;
            }
            $currentRow += 1;
        }

        return $currentRow;
    }

    /**
     * Add data table to worksheet
     */
    public function addDataTable(
        Worksheet $worksheet,
        array $headers,
        Collection $data,
        int $startRow,
        array $columnTypes = []
    ): void {
        $currentRow = $startRow;
        $numColumns = count($headers);

        // Add headers
        foreach ($headers as $index => $header) {
            $column = $this->getColumnLetter($index + 1);
            $worksheet->setCellValue($column . $currentRow, $header);
        }

        // Style headers
        $headerRange = 'A' . $currentRow . ':' . $this->getColumnLetter($numColumns) . $currentRow;
        $worksheet->getStyle($headerRange)->applyFromArray($this->styleCache['header']);
        $worksheet->getRowDimension($currentRow)->setRowHeight(25);
        $currentRow += 1;

        // Add data
        foreach ($data as $row) {
            foreach ($headers as $index => $header) {
                $column = $this->getColumnLetter($index + 1);
                $value = $row[$header] ?? '';
                
                $worksheet->setCellValue($column . $currentRow, $value);
                
                // Apply column-specific formatting
                $columnType = $columnTypes[$header] ?? 'data';
                if (isset($this->styleCache[$columnType])) {
                    $worksheet->getStyle($column . $currentRow)->applyFromArray($this->styleCache[$columnType]);
                }
            }
            $currentRow += 1;
        }

        // Auto-size columns
        for ($i = 1; $i <= $numColumns; $i++) {
            $column = $this->getColumnLetter($i);
            $worksheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Set minimum column width
        for ($i = 1; $i <= $numColumns; $i++) {
            $column = $this->getColumnLetter($i);
            $currentWidth = $worksheet->getColumnDimension($column)->getWidth();
            if ($currentWidth < 15) {
                $worksheet->getColumnDimension($column)->setWidth(15);
            }
        }
    }

    /**
     * Get column letter from number (1=A, 2=B, etc.)
     */
    private function getColumnLetter(int $columnNumber): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnNumber);
    }

    /**
     * Create a multi-sheet export with all reports
     */
    public function createMultiSheetExport(array $reports): Spreadsheet
    {
        foreach ($reports as $reportData) {
            $worksheet = $this->createWorksheet($reportData['title']);
            
            $currentRow = $this->addReportHeader(
                $worksheet,
                $reportData['title'],
                $reportData['summary'] ?? [],
                $reportData['dateRange'] ?? null
            );

            $this->addDataTable(
                $worksheet,
                $reportData['headers'],
                $reportData['data'],
                $currentRow,
                $reportData['columnTypes'] ?? []
            );
        }

        return $this->spreadsheet;
    }

    /**
     * Export single report
     */
    public function exportSingleReport(
        string $reportTitle,
        array $headers,
        Collection $data,
        array $summary = [],
        ?string $dateRange = null,
        array $columnTypes = []
    ): Spreadsheet {
        $worksheet = $this->createWorksheet($reportTitle);
        
        $currentRow = $this->addReportHeader(
            $worksheet,
            $reportTitle,
            $summary,
            $dateRange
        );

        $this->addDataTable(
            $worksheet,
            $headers,
            $data,
            $currentRow,
            $columnTypes
        );

        return $this->spreadsheet;
    }

    /**
     * Get the spreadsheet instance
     */
    public function getSpreadsheet(): Spreadsheet
    {
        return $this->spreadsheet;
    }

    /**
     * Generate filename with timestamp
     */
    public function generateFileName(string $reportName, bool $isMultiSheet = false): string
    {
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $suffix = $isMultiSheet ? '_tous-rapports' : '';
        
        return "rapport_{$reportName}{$suffix}_{$timestamp}.xlsx";
    }

    /**
     * Format currency value for display
     */
    public function formatCurrency($value): string
    {
        return number_format((float)$value, 2, ',', ' ') . ' FCFA';
    }

    /**
     * Format number for display
     */
    public function formatNumber($value, int $decimals = 2): string
    {
        return number_format((float)$value, $decimals, ',', ' ');
    }

    /**
     * Format date for display
     */
    public function formatDate($date): string
    {
        if (!$date) return '';
        
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }
        
        return $date->format('d/m/Y');
    }
}
