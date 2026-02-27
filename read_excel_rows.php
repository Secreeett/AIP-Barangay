<?php
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

try {
    $filePath = 'BARANGAY MALARUHATAN AIP 2026.xlsx';
    
    if (!file_exists($filePath)) {
        die("File not found: $filePath\n");
    }
    
    $spreadsheet = IOFactory::load($filePath);
    $worksheet = $spreadsheet->getActiveSheet();
    
    echo "Reading rows 7-11 from: $filePath\n";
    echo str_repeat("=", 80) . "\n\n";
    
    for ($row = 7; $row <= 11; $row++) {
        echo "ROW $row:\n";
        echo str_repeat("-", 80) . "\n";
        
        $highestColumn = $worksheet->getHighestColumn();
        $columnIndex = 'A';
        
        while ($columnIndex <= $highestColumn) {
            $cellValue = $worksheet->getCell($columnIndex . $row)->getValue();
            $cellAddress = $columnIndex . $row;
            
            // Check if cell has formatting or is merged
            $isMerged = false;
            foreach ($worksheet->getMergeCells() as $mergedRange) {
                if ($worksheet->getCell($cellAddress)->isInRange($mergedRange)) {
                    $isMerged = true;
                    break;
                }
            }
            
            $displayValue = $cellValue !== null ? $cellValue : '(empty)';
            $mergedInfo = $isMerged ? ' [MERGED]' : '';
            
            echo "  $cellAddress: $displayValue$mergedInfo\n";
            
            $columnIndex++;
        }
        
        echo "\n";
    }
    
    // Also check merged cells that might affect these rows
    echo "\nMERGED CELLS affecting rows 7-11:\n";
    echo str_repeat("-", 80) . "\n";
    foreach ($worksheet->getMergeCells() as $mergedRange) {
        $rangeArray = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::rangeBoundaries($mergedRange);
        $startRow = $rangeArray[0][1];
        $endRow = $rangeArray[1][1];
        
        if ($startRow <= 11 && $endRow >= 7) {
            echo "  $mergedRange (rows $startRow-$endRow)\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

