<?php
/**
 * ExportController.php
 * Handles Excel export functionality for AIP Barangay data
 * 
 * This controller generates Excel files based on the format from
 * "BARANGAY MALARUHATAN AIP 2026.xlsx"
 * 
 * REQUIREMENTS:
 * - PhpSpreadsheet library must be installed
 * - Install via: composer require phpoffice/phpspreadsheet
 * - Or download from: https://github.com/PHPOffice/PhpSpreadsheet
 */

require_once __DIR__ . '/../Database/connection.php';

// Load composer autoloader for PhpSpreadsheet
$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

// Check if PhpSpreadsheet is available
if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
    die("PhpSpreadsheet library is not installed. Please run: composer require phpoffice/phpspreadsheet");
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class ExportController {
    private $conn;
    private $auditLogger;
    
    public function __construct() {
        $this->conn = getDB();
        
        // Initialize audit logger with output buffering safety
        if (file_exists(__DIR__ . '/AuditLogger.php')) {
            require_once __DIR__ . '/AuditLogger.php';
            $this->auditLogger = new AuditLogger($this->conn);
        }
    }
    
    /**
     * Log export action safely (without output)
     */
    private function logExportSafely($type, $description) {
        if ($this->auditLogger) {
            try {
                // Use output buffering to catch any stray output
                ob_start();
                $this->auditLogger->logExport($type, $description);
                ob_end_clean();
            } catch (Exception $e) {
                // Silently fail - don't break export
                ob_end_clean();
            }
        }
    }
    
    /**
     * Export AIP projects for a specific barangay to Excel
     * 
     * @param int $barangay_id The barangay ID to export
     * @param int|null $year Optional year filter
     * @return void Sends Excel file as download
     */
    public function exportBarangayAIP($barangay_id, $year = null) {
        try {
            // Get barangay information
            $stmt = $this->conn->prepare("SELECT barangay_name FROM all_barangay WHERE id = ?");
            $stmt->execute([$barangay_id]);
            $barangay = $stmt->fetch();
            
            if (!$barangay) {
                throw new Exception("Barangay not found");
            }
            
            $barangay_name = $barangay['barangay_name'];
            // Use next year (2026) as default for AIP planning
            $export_year = $year ? $year : (date('Y') + 1);
            
            // Get projects for this barangay (table: all_projects to match schema)
            $query = "
                SELECT 
                    p.*,
                    b.barangay_name
                FROM all_projects p
                LEFT JOIN all_barangay b ON p.barangay_id = b.id
                WHERE p.barangay_id = ?
            ";
            
            $params = [$barangay_id];
            
            if ($year) {
                $query .= " AND (p.start_date IS NULL OR YEAR(p.start_date) = ?)";
                $params[] = $year;
            }
            
            $query .= " ORDER BY p.sector_category ASC, p.aip_reference_code ASC, p.start_date ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            $projects = $stmt->fetchAll();
            
            // Create new Spreadsheet
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            // Set page setup for landscape and legal size
            $sheet->getPageSetup()
                ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                ->setPaperSize(PageSetup::PAPERSIZE_LEGAL)
                ->setFitToWidth(1)
                ->setFitToHeight(0);
            
            // Set margins
            $sheet->getPageMargins()
                ->setTop(0.5)
                ->setRight(0.5)
                ->setBottom(0.5)
                ->setLeft(1);
            
            // Set document properties
            $spreadsheet->getProperties()
                ->setCreator("AIP Barangay Management System")
                ->setTitle("AIP - " . $barangay_name . " " . $export_year)
                ->setSubject("Annual Investment Plan")
                ->setDescription("Annual Investment Plan for " . $barangay_name . " - " . $export_year);
            
            // ===== HEADER SECTION (BARANGAY EXPORT) =====
            $row = 1;
            
            // Title: Barangay Name
            $sheet->setCellValue('A' . $row, 'ANNUAL INVESTMENT PLAN - BARANGAY ' . strtoupper($barangay_name) . ' ' . $export_year);
            $sheet->mergeCells('A' . $row . ':L' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 16,
                    'color' => ['rgb' => '000000']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            $sheet->getRowDimension($row)->setRowHeight(30);
            
            $row++;
            
            // Subtitle: Municipality
            $sheet->setCellValue('A' . $row, 'MUNICIPALITY OF LIAN');
            $sheet->mergeCells('A' . $row . ':L' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['rgb' => '000000']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            $sheet->getRowDimension($row)->setRowHeight(20);
            
            // Ensure headers start at row 7 (matching Excel template format)
            $row = 7;
            
            // ===== ROW 7: HEADERS (matching Excel template) =====
            // Columns A, B, C, F, G: Individual headers that will span rows 7-8 (merged vertically)
            $sheet->setCellValue('A' . $row, 'AIP REFERENCE CODE');
            $sheet->mergeCells('A' . $row . ':A8');
            
            $sheet->setCellValue('B' . $row, 'Program/Project/Activity DESCRIPTION');
            $sheet->mergeCells('B' . $row . ':B8');
            
            $sheet->setCellValue('C' . $row, 'IMPLEMENTING OFFICE');
            $sheet->mergeCells('C' . $row . ':C8');
            
            $sheet->setCellValue('F' . $row, 'EXPECTED OUTPUT');
            $sheet->mergeCells('F' . $row . ':F8');
            
            $sheet->setCellValue('G' . $row, 'FUNDING SOURCE');
            $sheet->mergeCells('G' . $row . ':G8');
            
            // IMPLEMENTATION SCHEDULE (spans D and E horizontally in row 7)
            $sheet->setCellValue('D' . $row, 'IMPLEMENTATION SCHEDULE');
            $sheet->mergeCells('D' . $row . ':E' . $row);
            
            // ESTIMATED COST (spans H, I, J, K, L horizontally in row 7)
            $sheet->setCellValue('H' . $row, 'ESTIMATED COST');
            $sheet->mergeCells('H' . $row . ':L' . $row);
            
            // Apply style to row 7 (all cells)
            $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 9,
                    'color' => ['rgb' => '000000'] // Black font
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFFFFF'] // White background
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
            
            $sheet->getRowDimension($row)->setRowHeight(25);
            
            // ===== ROW 8: CHILD HEADERS (for merged sections only) =====
            $row = 8;
            
            // Only set headers for columns D, E, H, I, J, K, L (A, B, C, F, G are merged from row 7)
            $sheet->setCellValue('D' . $row, 'START DATE');
            $sheet->setCellValue('E' . $row, 'COMPLETION DATE');
            $sheet->setCellValue('H' . $row, 'PS');
            $sheet->setCellValue('I' . $row, 'MOOE');
            $sheet->setCellValue('J' . $row, 'CO');
            $sheet->setCellValue('K' . $row, 'FE');
            $sheet->setCellValue('L' . $row, 'TOTAL');
            
            // Apply style to row 8
            $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 9,
                    'color' => ['rgb' => '000000'] // Black font
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFFFFF'] // White background
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
            
            $sheet->getRowDimension($row)->setRowHeight(30);
            
            $headerRow = 8; // Store header row for reference
            
            // Set column widths optimized for landscape legal size
            $sheet->getColumnDimension('A')->setWidth(16); // AIP Reference Code
            $sheet->getColumnDimension('B')->setWidth(35); // Program/Project/Activity Description
            $sheet->getColumnDimension('C')->setWidth(22); // Implementing Office/Department
            $sheet->getColumnDimension('D')->setWidth(12); // Start Date
            $sheet->getColumnDimension('E')->setWidth(12); // Completion Date
            $sheet->getColumnDimension('F')->setWidth(25); // Expected Outputs
            $sheet->getColumnDimension('G')->setWidth(20); // Funding Source
            $sheet->getColumnDimension('H')->setWidth(16); // Personal Services
            $sheet->getColumnDimension('I')->setWidth(16); // MOOE
            $sheet->getColumnDimension('J')->setWidth(16); // Capital Outlay
            $sheet->getColumnDimension('K')->setWidth(16); // Financial Expenses
            $sheet->getColumnDimension('L')->setWidth(16); // Total
            
            $row++;
            
            // ===== DATA ROWS =====
            $total_ps = 0;
            $total_mooe = 0;
            $total_co = 0;
            $total_fe = 0;
            $grand_total = 0;
            
            // Group projects by sector category so row 9 starts with category header
            $groupedProjects = [];
            foreach ($projects as $project) {
                $sectorCategory = trim((string)($project['sector_category'] ?? ''));
                if ($sectorCategory === '') {
                    $sectorCategory = 'UNCATEGORIZED';
                }
                if (!isset($groupedProjects[$sectorCategory])) {
                    $groupedProjects[$sectorCategory] = [];
                }
                $groupedProjects[$sectorCategory][] = $project;
            }

            // Display rows starting from row 9
            foreach ($groupedProjects as $sectorCategory => $categoryProjects) {

                // Category header row (appears starting row 9)
                $sheet->setCellValue('A' . $row, '');
                $sheet->setCellValue('B' . $row, strtoupper($sectorCategory));
                $sheet->mergeCells('B' . $row . ':G' . $row);
                $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 10,
                        'color' => ['rgb' => '000000']
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F2F2F2']
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CCCCCC']
                        ]
                    ]
                ]);
                $row++;

                // Project rows under the category
                foreach ($categoryProjects as $project) {
                    $start_date = $project['start_date'] ? date('Y-m-d', strtotime($project['start_date'])) : '';
                    $completion_date = $project['completion_date'] ? date('Y-m-d', strtotime($project['completion_date'])) : '';

                    $ps = floatval($project['personal_services'] ?? 0);
                    $mooe = floatval($project['mooe'] ?? 0);
                    $co = floatval($project['capital_outlay'] ?? 0);
                    $fe = floatval($project['financial_expences'] ?? 0);
                    $total = $ps + $mooe + $co + $fe;

                    $total_ps += $ps;
                    $total_mooe += $mooe;
                    $total_co += $co;
                    $total_fe += $fe;
                    $grand_total += $total;

                    $sheet->setCellValue('A' . $row, $project['aip_reference_code'] ?? 'N/A');
                    $sheet->setCellValue('B' . $row, $project['ppa_description'] ?? '');
                    $sheet->setCellValue('C' . $row, $project['implementing_office'] ?? '');
                    $sheet->setCellValue('D' . $row, $start_date);
                    $sheet->setCellValue('E' . $row, $completion_date);
                    $sheet->setCellValue('F' . $row, $project['expected_output'] ?? '');
                    $sheet->setCellValue('G' . $row, $project['funding_source'] ?? '');
                    $sheet->setCellValue('H' . $row, $ps);
                    $sheet->setCellValue('I' . $row, $mooe);
                    $sheet->setCellValue('J' . $row, $co);
                    $sheet->setCellValue('K' . $row, $fe);
                    $sheet->setCellValue('L' . $row, $total);

                    $sheet->getStyle('H' . $row . ':L' . $row)->applyFromArray([
                        'numberFormat' => [
                            'formatCode' => '#,##0.00'
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_RIGHT
                        ]
                    ]);

                    $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['rgb' => 'CCCCCC']
                            ]
                        ],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_TOP,
                            'wrapText' => true
                        ]
                    ]);

                    $row++;
                }
            }
            
            
            // ===== SUMMARY ROW =====
            $sheet->setCellValue('A' . $row, 'TOTAL');
            $sheet->mergeCells('A' . $row . ':G' . $row);
            $sheet->setCellValue('H' . $row, $total_ps);
            $sheet->setCellValue('I' . $row, $total_mooe);
            $sheet->setCellValue('J' . $row, $total_co);
            $sheet->setCellValue('K' . $row, $total_fe);
            $sheet->setCellValue('L' . $row, $grand_total);
            
            // Format summary row
            $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 11
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E0E0E0'] // Light gray
                ],
                'numberFormat' => [
                    'formatCode' => '#,##0.00'
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_RIGHT,
                    'vertical' => Alignment::VERTICAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
            
            $sheet->getStyle('A' . $row)->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER
                ]
            ]);
            
            // ===== FOOTER/REMARKS SECTION =====
            $row += 2;
            $sheet->setCellValue('A' . $row, 'Prepared by:');
            $sheet->mergeCells('A' . $row . ':C' . $row);
            $row += 2;
            $sheet->setCellValue('A' . $row, '_________________________');
            $sheet->mergeCells('A' . $row . ':C' . $row);
            $row++;
            $sheet->setCellValue('A' . $row, 'Signature over Printed Name');
            $sheet->mergeCells('A' . $row . ':C' . $row);
            
            $row += 2;
            $sheet->setCellValue('A' . $row, 'Date: ' . date('F d, Y'));
            $sheet->mergeCells('A' . $row . ':C' . $row);
            
            // ===== OUTPUT FILE =====
            $filename = 'AIP_BARANGAY_' . strtoupper(str_replace(' ', '_', $barangay_name)) . '_' . $export_year . '.xlsx';
            
            // Log export action BEFORE sending headers
            $this->logExportSafely(
                'Barangay_AIP',
                "Exported barangay AIP to Excel: $barangay_name (Year: $export_year)"
            );
            
            // Set headers for download
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            
            // Write file
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            exit;
            
        } catch (Exception $e) {
            die("Error exporting file: " . $e->getMessage());
        }
    }
    
    /**
     * Export all projects (for admin) to Excel
     * 
     * @param int|null $year Optional year filter
     * @return void Sends Excel file as download
     */
    public function exportAllProjects($year = null) {
        // SECOND EXPORT FUNCTION - ALL PROJECTS
        try {
            // Use next year (2026) as default for AIP planning
            $export_year = $year ? $year : (date('Y') + 1);
            
            // Get all projects (table: all_projects to match schema)
            $query = "
                SELECT 
                    p.*,
                    b.barangay_name
                FROM all_projects p
                LEFT JOIN all_barangay b ON p.barangay_id = b.id
                WHERE 1=1
            ";
            
            $params = [];
            
            if ($year) {
                $query .= " AND (p.start_date IS NULL OR YEAR(p.start_date) = ?)";
                $params[] = $year;
            }
            
            $query .= " ORDER BY b.barangay_name ASC, p.aip_reference_code ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            $projects = $stmt->fetchAll();
            
            // Create new Spreadsheet
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            // Set page setup for landscape and legal size
            $sheet->getPageSetup()
                ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                ->setPaperSize(PageSetup::PAPERSIZE_LEGAL)
                ->setFitToWidth(1)
                ->setFitToHeight(0);
            
            // Set margins
            $sheet->getPageMargins()
                ->setTop(0.5)
                ->setRight(0.5)
                ->setBottom(0.5)
                ->setLeft(1);
            
            // Set document properties
            $spreadsheet->getProperties()
                ->setCreator("AIP Barangay Management System")
                ->setTitle("All AIP Projects " . $export_year)
                ->setSubject("Annual Investment Plan - All Projects")
                ->setDescription("Complete Annual Investment Plan for all barangays - " . $export_year);
            
            // ===== HEADER SECTION (ALL PROJECTS) =====
            $row = 1;
            
            // Title
            $sheet->setCellValue('A' . $row, 'ANNUAL INVESTMENT PLAN - ALL BARANGAYS ' . $export_year);
            $sheet->mergeCells('A' . $row . ':L' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 16,
                    'color' => ['rgb' => '000000']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            $sheet->getRowDimension($row)->setRowHeight(30);
            
            $row++;
            
            // Subtitle
            $sheet->setCellValue('A' . $row, 'MUNICIPALITY OF LIAN');
            $sheet->mergeCells('A' . $row . ':L' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['rgb' => '000000']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            $sheet->getRowDimension($row)->setRowHeight(20);
            
            // Ensure headers start at row 7 (matching Excel template format)
            $row = 7;
            
            // ===== ROW 7: HEADERS (matching Excel template) =====
            // Columns A, B, C, F, G: Individual headers that will span rows 7-8 (merged vertically)
            $sheet->setCellValue('A' . $row, 'AIP REFERENCE CODE');
            $sheet->mergeCells('A' . $row . ':A8');
            
            $sheet->setCellValue('B' . $row, 'PPA DESCRIPTION');
            $sheet->mergeCells('B' . $row . ':B8');
            
            $sheet->setCellValue('C' . $row, 'IMPLEMENTING OFFICE');
            $sheet->mergeCells('C' . $row . ':C8');
            
            $sheet->setCellValue('F' . $row, 'EXPECTED OUTPUT');
            $sheet->mergeCells('F' . $row . ':F8');
            
            $sheet->setCellValue('G' . $row, 'FUNDING SOURCE');
            $sheet->mergeCells('G' . $row . ':G8');
            
            // IMPLEMENTATION SCHEDULE (spans D and E horizontally in row 7)
            $sheet->setCellValue('D' . $row, 'IMPLEMENTATION SCHEDULE');
            $sheet->mergeCells('D' . $row . ':E' . $row);
            
            // ESTIMATED COST (spans H, I, J, K, L horizontally in row 7)
            $sheet->setCellValue('H' . $row, 'ESTIMATED COST');
            $sheet->mergeCells('H' . $row . ':L' . $row);
            
            // Apply style to row 7 (all cells)
            $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 9,
                    'color' => ['rgb' => '000000'] // Black font
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFFFFF'] // White background
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
            
            $sheet->getRowDimension($row)->setRowHeight(25);
            
            // ===== ROW 8: CHILD HEADERS (for merged sections only) =====
            $row = 8;
            
            // Only set headers for columns D, E, H, I, J, K, L (A, B, C, F, G are merged from row 7)
            $sheet->setCellValue('D' . $row, 'START DATE');
            $sheet->setCellValue('E' . $row, 'COMPLETION DATE');
            $sheet->setCellValue('H' . $row, 'PS');
            $sheet->setCellValue('I' . $row, 'MOOE');
            $sheet->setCellValue('J' . $row, 'CO');
            $sheet->setCellValue('K' . $row, 'FE');
            $sheet->setCellValue('L' . $row, 'TOTAL');
            
            // Apply style to row 8
            $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 9,
                    'color' => ['rgb' => '000000'] // Black font
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFFFFF'] // White background
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
            
            $sheet->getRowDimension($row)->setRowHeight(30);
            
            $headerRow = 8; // Store header row for reference
            
            // Set column widths optimized for landscape legal size
            $sheet->getColumnDimension('A')->setWidth(16);
            $sheet->getColumnDimension('B')->setWidth(35);
            $sheet->getColumnDimension('C')->setWidth(22);
            $sheet->getColumnDimension('D')->setWidth(12);
            $sheet->getColumnDimension('E')->setWidth(12);
            $sheet->getColumnDimension('F')->setWidth(25);
            $sheet->getColumnDimension('G')->setWidth(20);
            $sheet->getColumnDimension('H')->setWidth(16);
            $sheet->getColumnDimension('I')->setWidth(16);
            $sheet->getColumnDimension('J')->setWidth(16);
            $sheet->getColumnDimension('K')->setWidth(16);
            $sheet->getColumnDimension('L')->setWidth(16);
            
            $row++;
            
            // Data rows - row 9 starts with sector category and projects under it
            $total_ps = 0;
            $total_mooe = 0;
            $total_co = 0;
            $total_fe = 0;
            $grand_total = 0;

            $groupedProjects = [];
            foreach ($projects as $project) {
                $sectorCategory = trim((string)($project['sector_category'] ?? ''));
                if ($sectorCategory === '') {
                    $sectorCategory = 'UNCATEGORIZED';
                }
                if (!isset($groupedProjects[$sectorCategory])) {
                    $groupedProjects[$sectorCategory] = [];
                }
                $groupedProjects[$sectorCategory][] = $project;
            }
            
            foreach ($groupedProjects as $sectorCategory => $categoryProjects) {
                $sheet->setCellValue('A' . $row, '');
                $sheet->setCellValue('B' . $row, strtoupper($sectorCategory));
                $sheet->mergeCells('B' . $row . ':G' . $row);
                $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 10,
                        'color' => ['rgb' => '000000']
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F2F2F2']
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CCCCCC']
                        ]
                    ]
                ]);
                $row++;

                foreach ($categoryProjects as $project) {
                    $start_date = $project['start_date'] ? date('Y-m-d', strtotime($project['start_date'])) : '';
                    $completion_date = $project['completion_date'] ? date('Y-m-d', strtotime($project['completion_date'])) : '';
                    $ps = floatval($project['personal_services'] ?? 0);
                    $mooe = floatval($project['mooe'] ?? 0);
                    $co = floatval($project['capital_outlay'] ?? 0);
                    $fe = floatval($project['financial_expences'] ?? 0);
                    $total = $ps + $mooe + $co + $fe;

                    $total_ps += $ps;
                    $total_mooe += $mooe;
                    $total_co += $co;
                    $total_fe += $fe;
                    $grand_total += $total;

                    $sheet->setCellValue('A' . $row, $project['aip_reference_code'] ?? 'N/A');
                    $sheet->setCellValue('B' . $row, $project['ppa_description'] ?? '');
                    $sheet->setCellValue('C' . $row, $project['implementing_office'] ?? '');
                    $sheet->setCellValue('D' . $row, $start_date);
                    $sheet->setCellValue('E' . $row, $completion_date);
                    $sheet->setCellValue('F' . $row, $project['expected_output'] ?? '');
                    $sheet->setCellValue('G' . $row, $project['funding_source'] ?? '');
                    $sheet->setCellValue('H' . $row, $ps);
                    $sheet->setCellValue('I' . $row, $mooe);
                    $sheet->setCellValue('J' . $row, $co);
                    $sheet->setCellValue('K' . $row, $fe);
                    $sheet->setCellValue('L' . $row, $total);

                    $sheet->getStyle('H' . $row . ':L' . $row)->applyFromArray([
                        'numberFormat' => ['formatCode' => '#,##0.00'],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]
                    ]);
                    $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true]
                    ]);
                    $row++;
                }
            }
            
            // Summary row
            $sheet->setCellValue('A' . $row, 'TOTAL');
            $sheet->mergeCells('A' . $row . ':G' . $row);
            $sheet->setCellValue('H' . $row, $total_ps);
            $sheet->setCellValue('I' . $row, $total_mooe);
            $sheet->setCellValue('J' . $row, $total_co);
            $sheet->setCellValue('K' . $row, $total_fe);
            $sheet->setCellValue('L' . $row, $grand_total);
            
            $sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 11
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E0E0E0']
                ],
                'numberFormat' => [
                    'formatCode' => '#,##0.00'
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_RIGHT,
                    'vertical' => Alignment::VERTICAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
            
            $sheet->getStyle('A' . $row)->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER
                ]
            ]);
            
            // Output file
            $filename = 'ALL_BARANGAYS_AIP_' . $export_year . '.xlsx';
            
            // Log export action BEFORE sending headers
            $this->logExportSafely(
                'All_Projects',
                "Exported all projects to Excel (Year: $export_year)"
            );
            
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            exit;
            
        } catch (Exception $e) {
            die("Error exporting file: " . $e->getMessage());
        }
    }
}

