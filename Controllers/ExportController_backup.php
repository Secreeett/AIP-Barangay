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
            
            // Get projects for this barangay
            $query = "
                SELECT 
                    p.*,
                    b.barangay_name
                FROM All_projects p
                LEFT JOIN all_barangay b ON p.barangay_id = b.id
                WHERE p.barangay_id = ?
            ";
            
            $params = [$barangay_id];
            
            if ($year) {
                $query .= " AND YEAR(p.start_date) = ?";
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
            
            // ===== HEADER SECTION =====
            $row = 1;
            
            // Title: Barangay Name
            $sheet->setCellValue('A' . $row, 'ANNUAL INVESTMENT PLAN - BARANGAY ' . strtoupper($barangay_name) . ' ' . $export_year);
            $sheet->mergeCells('A' . $row . ':K' . $row);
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
            $sheet->mergeCells('A' . $row . ':K' . $row);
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
            
            // Ensure headers start at row 4
            $row = 4;
            
            // ===== ROW 4: HEADERS =====
            // Columns A, B, C, F, G: Individual headers that will span rows 4-5 (merged vertically)
            $sheet->setCellValue('A' . $row, 'AIP Reference Code');
            $sheet->mergeCells('A' . $row . ':A5');
            
            $sheet->setCellValue('B' . $row, 'Program/Project/Activity Description');
            $sheet->mergeCells('B' . $row . ':B5');
            
            $sheet->setCellValue('C' . $row, 'Implementing Office/Department');
            $sheet->mergeCells('C' . $row . ':C5');
            
            $sheet->setCellValue('F' . $row, 'Expected Outputs');
            $sheet->mergeCells('F' . $row . ':F5');
            
            $sheet->setCellValue('G' . $row, 'Funding Source');
            $sheet->mergeCells('G' . $row . ':G5');
            
            // Schedule of Implementation (spans D and E horizontally in row 4)
            $sheet->setCellValue('D' . $row, 'Schedule of Implementation');
            $sheet->mergeCells('D' . $row . ':E' . $row);
            
            // AMOUNT (spans H, I, J, K horizontally in row 4)
            $sheet->setCellValue('H' . $row, 'AMOUNT');
            $sheet->mergeCells('H' . $row . ':K' . $row);
            
            // Apply style to row 4 (all cells)
            $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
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
            
            // ===== ROW 5: CHILD HEADERS (for merged sections only) =====
            $row = 5;
            
            // Only set headers for columns D, E, H, I, J, K (A, B, C, F, G are merged from row 4)
            $sheet->setCellValue('D' . $row, 'Start Date');
            $sheet->setCellValue('E' . $row, 'Completion Date');
            $sheet->setCellValue('H' . $row, 'Personal Services (PS)');
            $sheet->setCellValue('I' . $row, 'Maintenance and Other Operating Expenses (MOOE)');
            $sheet->setCellValue('J' . $row, 'Capital Outlay (CO)');
            $sheet->setCellValue('K' . $row, 'Total (H+I+J)');
            
            // Apply style to row 5
            $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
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
            
            $headerRow = 5; // Store header row for reference
            
            // Set column widths optimized for landscape legal size
            $sheet->getColumnDimension('A')->setWidth(16); // AIP Reference Code
            $sheet->getColumnDimension('B')->setWidth(35); // Program/Project/Activity Description
            $sheet->getColumnDimension('C')->setWidth(22); // Implementing Office/Department
            $sheet->getColumnDimension('D')->setWidth(12); // Start Date
            $sheet->getColumnDimension('E')->setWidth(12); // Completion Date
            $sheet->getColumnDimension('F')->setWidth(25); // Expected Outputs
            $sheet->getColumnDimension('G')->setWidth(20); // Funding Source
            $sheet->getColumnDimension('H')->setWidth(18); // Personal Services
            $sheet->getColumnDimension('I')->setWidth(18); // MOOE
            $sheet->getColumnDimension('J')->setWidth(18); // Capital Outlay
            $sheet->getColumnDimension('K')->setWidth(18); // Financial Expenses
            $sheet->getColumnDimension('L')->setWidth(18); // Total
            
            $row++;
            
            // Ensure row 7 is where first sector category appears
            // Row 6 is empty (spacing)
            
            // ===== DATA ROWS =====
            $total_ps = 0;
            $total_mooe = 0;
            $total_co = 0;
            $grand_total = 0;
            
            // Group projects by sector category
            $groupedProjects = [];
            foreach ($projects as $project) {
                $sector = $project['sector_category'] ?? 'Uncategorized';
                if (!isset($groupedProjects[$sector])) {
                    $groupedProjects[$sector] = [];
                }
                $groupedProjects[$sector][] = $project;
            }
            
            // Ensure we start at row 7 for first sector category
            if ($row < 7) {
                $row = 7;
            }
            
            // Display projects grouped by sector category
            foreach ($groupedProjects as $sectorCategory => $sectorProjects) {
                // Add sector category header (bold) - show for all sectors
                $sheet->setCellValue('A' . $row, $sectorCategory);
                $sheet->mergeCells('A' . $row . ':K' . $row);
                $sheet->getStyle('A' . $row)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 11,
                        'color' => ['rgb' => '000000']
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFFFFF']
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER
                    ],
                    'borders' => [
                        'bottom' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000']
                        ]
                    ]
                ]);
                $sheet->getRowDimension($row)->setRowHeight(20);
                $row++;
                
                foreach ($sectorProjects as $project) {
                    // Format dates
                    $start_date = $project['start_date'] ? date('Y-m-d', strtotime($project['start_date'])) : '';
                    $completion_date = $project['completion_date'] ? date('Y-m-d', strtotime($project['completion_date'])) : '';
                    
                    // Format amounts
                    $ps = floatval($project['personal_services'] ?? 0);
                    $mooe = floatval($project['mooe'] ?? 0);
                    $co = floatval($project['capital_outlay'] ?? 0);
                    $total = $ps + $mooe + $co; // Calculate total from PS + MOOE + CO
                    
                    // Accumulate totals
                    $total_ps += $ps;
                    $total_mooe += $mooe;
                    $total_co += $co;
                    $grand_total += $total;
                    
                    // Write data row (without sector category, barangay, and financial expenses)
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
                    $sheet->setCellValue('K' . $row, $total);
                    
                    // Format number columns
                    $sheet->getStyle('H' . $row . ':K' . $row)->applyFromArray([
                        'numberFormat' => [
                            'formatCode' => '#,##0.00'
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_RIGHT
                        ]
                    ]);
                    
                    // Apply borders to data row
                    $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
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
            $sheet->setCellValue('K' . $row, $grand_total);
            
            // Format summary row
            $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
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
        try {
            // Use next year (2026) as default for AIP planning
            $export_year = $year ? $year : (date('Y') + 1);
            
            // Get all projects
            $query = "
                SELECT 
                    p.*,
                    b.barangay_name
                FROM All_projects p
                LEFT JOIN all_barangay b ON p.barangay_id = b.id
                WHERE 1=1
            ";
            
            $params = [];
            
            if ($year) {
                $query .= " AND YEAR(p.start_date) = ?";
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
            
            // ===== HEADER SECTION =====
            $row = 1;
            
            // Title
            $sheet->setCellValue('A' . $row, 'ANNUAL INVESTMENT PLAN - ALL BARANGAYS ' . $export_year);
            $sheet->mergeCells('A' . $row . ':K' . $row);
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
            $sheet->mergeCells('A' . $row . ':K' . $row);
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
            
            // Ensure headers start at row 4
            $row = 4;
            
            // ===== ROW 4: HEADERS =====
            // Columns A, B, C, F, G: Individual headers that will span rows 4-5 (merged vertically)
            $sheet->setCellValue('A' . $row, 'AIP Reference Code');
            $sheet->mergeCells('A' . $row . ':A5');
            
            $sheet->setCellValue('B' . $row, 'Program/Project/Activity Description');
            $sheet->mergeCells('B' . $row . ':B5');
            
            $sheet->setCellValue('C' . $row, 'Implementing Office/Department');
            $sheet->mergeCells('C' . $row . ':C5');
            
            $sheet->setCellValue('F' . $row, 'Expected Outputs');
            $sheet->mergeCells('F' . $row . ':F5');
            
            $sheet->setCellValue('G' . $row, 'Funding Source');
            $sheet->mergeCells('G' . $row . ':G5');
            
            // Schedule of Implementation (spans D and E horizontally in row 4)
            $sheet->setCellValue('D' . $row, 'Schedule of Implementation');
            $sheet->mergeCells('D' . $row . ':E' . $row);
            
            // AMOUNT (spans H, I, J, K horizontally in row 4)
            $sheet->setCellValue('H' . $row, 'AMOUNT');
            $sheet->mergeCells('H' . $row . ':K' . $row);
            
            // Apply style to row 4 (all cells)
            $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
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
            
            // ===== ROW 5: CHILD HEADERS (for merged sections only) =====
            $row = 5;
            
            // Only set headers for columns D, E, H, I, J, K (A, B, C, F, G are merged from row 4)
            $sheet->setCellValue('D' . $row, 'Start Date');
            $sheet->setCellValue('E' . $row, 'Completion Date');
            $sheet->setCellValue('H' . $row, 'Personal Services (PS)');
            $sheet->setCellValue('I' . $row, 'Maintenance and Other Operating Expenses (MOOE)');
            $sheet->setCellValue('J' . $row, 'Capital Outlay (CO)');
            $sheet->setCellValue('K' . $row, 'Total (H+I+J)');
            
            // Apply style to row 5
            $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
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
            
            $headerRow = 5; // Store header row for reference
            
            // Set column widths optimized for landscape legal size
            $sheet->getColumnDimension('A')->setWidth(16);
            $sheet->getColumnDimension('B')->setWidth(35);
            $sheet->getColumnDimension('C')->setWidth(22);
            $sheet->getColumnDimension('D')->setWidth(12);
            $sheet->getColumnDimension('E')->setWidth(12);
            $sheet->getColumnDimension('F')->setWidth(25);
            $sheet->getColumnDimension('G')->setWidth(20);
            $sheet->getColumnDimension('H')->setWidth(18);
            $sheet->getColumnDimension('I')->setWidth(18);
            $sheet->getColumnDimension('J')->setWidth(18);
            $sheet->getColumnDimension('K')->setWidth(18);
            
            $row++;
            
            // Data rows
            $total_ps = 0;
            $total_mooe = 0;
            $total_co = 0;
            $grand_total = 0;
            
            foreach ($projects as $project) {
                $start_date = $project['start_date'] ? date('Y-m-d', strtotime($project['start_date'])) : '';
                $completion_date = $project['completion_date'] ? date('Y-m-d', strtotime($project['completion_date'])) : '';
                
                $ps = floatval($project['personal_services'] ?? 0);
                $mooe = floatval($project['mooe'] ?? 0);
                $co = floatval($project['capital_outlay'] ?? 0);
                $total = $ps + $mooe + $co; // Calculate total from PS + MOOE + CO
                
                $total_ps += $ps;
                $total_mooe += $mooe;
                $total_co += $co;
                $grand_total += $total;
                
                // Write data row (without sector category, barangay, and financial expenses)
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
                $sheet->setCellValue('K' . $row, $total);
                
                $sheet->getStyle('H' . $row . ':K' . $row)->applyFromArray([
                    'numberFormat' => [
                        'formatCode' => '#,##0.00'
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_RIGHT
                    ]
                ]);
                
                $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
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
            
            // Summary row
            $sheet->setCellValue('A' . $row, 'TOTAL');
            $sheet->mergeCells('A' . $row . ':G' . $row);
            $sheet->setCellValue('H' . $row, $total_ps);
            $sheet->setCellValue('I' . $row, $total_mooe);
            $sheet->setCellValue('J' . $row, $total_co);
            $sheet->setCellValue('K' . $row, $grand_total);
            
            $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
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

