# How to Add Financial Expenses to Export

## Problem
The `financial_expences` column is missing from Excel exports. The total currently only includes:
- Personal Services (PS)
- MOOE
- Capital Outlay (CO)

But it should also include:
- **Financial Expenses**

## Solution

You need to update the `Controllers/ExportController.php` file in TWO functions:
1. `exportBarangayAIP()` - Lines 74-469
2. `exportAllProjects()` - Lines 477-791

### Changes Needed (Apply to BOTH functions):

#### 1. Update Title Row (Change K to L)
**Find:** `$sheet->mergeCells('A' . $row . ':K' . $row);`  
**Replace with:** `$sheet->mergeCells('A' . $row . ':L' . $row);`  
**(Do this for lines: ~142, ~160, ~310, ~535, ~553)**

#### 2. Update AMOUNT Header Span
**Find:**
```php
// AMOUNT (spans H, I, J, K horizontally in row 4)
$sheet->setCellValue('H' . $row, 'AMOUNT');
$sheet->mergeCells('H' . $row . ':K' . $row);
```

**Replace with:**
```php
// AMOUNT (spans H, I, J, K, L horizontally in row 4)
$sheet->setCellValue('H' . $row, 'AMOUNT');
$sheet->mergeCells('H' . $row . ':L' . $row);
```

#### 3. Add Financial Expenses Column Header  
**Find:**
```php
$sheet->setCellValue('J' . $row, 'Capital Outlay (CO)');
$sheet->setCellValue('K' . $row, 'Total (H+I+J)');
```

**Replace with:**
```php
$sheet->setCellValue('J' . $row, 'Capital Outlay (CO)');
$sheet->setCellValue('K' . $row, 'Financial Expenses');
$sheet->setCellValue('L' . $row, 'Total (H+I+J+K)');
```

#### 4. Update Header Styles (K to L)
**Find:** `$sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([`  
**Replace with:** `$sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([`  
**(Multiple occurrences - around lines 203, 240, 310, 376, 596, 633, 717)**

#### 5. Add Column Width for Financial Expenses
**Find:**
```php
$sheet->getColumnDimension('J')->setWidth(18); // Capital Outlay
$sheet->getColumnDimension('K')->setWidth(18); // Total
```

**Replace with:**
```php
$sheet->getColumnDimension('J')->setWidth(18); // Capital Outlay
$sheet->getColumnDimension('K')->setWidth(18); // Financial Expenses
$sheet->getColumnDimension('L')->setWidth(18); // Total
```

#### 6. Update Data Row Calculation & Output
**Find:**
```php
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
```

**Replace with:**
```php
$ps = floatval($project['personal_services'] ?? 0);
$mooe = floatval($project['mooe'] ?? 0);
$co = floatval($project['capital_outlay'] ?? 0);
$fe = floatval($project['financial_expences'] ?? 0);
$total = $ps + $mooe + $co + $fe; // Calculate total from PS + MOOE + CO + FE

// Accumulate totals
$total_ps += $ps;
$total_mooe += $mooe;
$total_co += $co;
$total_fe += $fe;
$grand_total += $total;

// Write data row (with financial expenses)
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

// Format number columns
$sheet->getStyle('H' . $row . ':L' . $row)->applyFromArray([
```

#### 7. Initialize Total Variables
**Find:**
```php
$total_ps = 0;
$total_mooe = 0;
$total_co = 0;
$grand_total = 0;
```

**Replace with:**
```php
$total_ps = 0;
$total_mooe = 0;
$total_co = 0;
$total_fe = 0;
$grand_total = 0;
```

#### 8. Update Summary/Total Row
**Find:**
```php
$sheet->setCellValue('A' . $row, 'TOTAL');
$sheet->mergeCells('A' . $row . ':G' . $row);
$sheet->setCellValue('H' . $row, $total_ps);
$sheet->setCellValue('I' . $row, $total_mooe);
$sheet->setCellValue('J' . $row, $total_co);
$sheet->setCellValue('K' . $row, $grand_total);

// Format summary row
$sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
```

**Replace with:**
```php
$sheet->setCellValue('A' . $row, 'TOTAL');
$sheet->mergeCells('A' . $row . ':G' . $row);
$sheet->setCellValue('H' . $row, $total_ps);
$sheet->setCellValue('I' . $row, $total_mooe);
$sheet->setCellValue('J' . $row, $total_co);
$sheet->setCellValue('K' . $row, $total_fe);
$sheet->setCellValue('L' . $row, $grand_total);

// Format summary row
$sheet->getStyle('A' . $row . ':L' . $row)->applyFromArray([
```

## Summary

These changes will:
1. ✅ Add "Financial Expenses" as column K
2. ✅ Move "Total" to column L
3. ✅ Include financial_expences in the total calculation
4. ✅ Show financial expenses data in exports
5. ✅ Update all summary/total rows

Remember to make these changes in **BOTH** functions:
- `exportBarangayAIP()` (around line 74-469)
- `exportAllProjects()` (around line 477-791)

