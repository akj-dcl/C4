<?php
require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = __DIR__ . '/data_user_upt.xlsx';
if (!file_exists($file)) {
    echo "File not found.";
    exit;
}

$spreadsheet = IOFactory::load($file);
$worksheet = $spreadsheet->getActiveSheet();

$roles = [];
$firstRow = true;
$roleColIndex = -1;

foreach ($worksheet->getRowIterator() as $row) {
    $cellIterator = $row->getCellIterator();
    $cellIterator->setIterateOnlyExistingCells(false);
    
    $rowData = [];
    foreach ($cellIterator as $cell) {
        $rowData[] = $cell->getValue();
    }
    
    if ($firstRow) {
        // Find 'role' or 'Role' column
        foreach ($rowData as $index => $header) {
            if (stripos($header, 'role') !== false) {
                $roleColIndex = $index;
                break;
            }
        }
        $firstRow = false;
        continue;
    }
    
    if ($roleColIndex !== -1 && isset($rowData[$roleColIndex])) {
        $role = trim($rowData[$roleColIndex]);
        if (!empty($role)) {
            $roles[] = $role;
        }
    }
}

$uniqueRoles = array_unique($roles);
$mapping = [];

foreach ($uniqueRoles as $role) {
    // Normalization logic: uppercase, remove extra spaces
    $normalized = trim(preg_replace('/\s+/', ' ', strtoupper($role)));
    if (!isset($mapping[$normalized])) {
        $mapping[$normalized] = [];
    }
    $mapping[$normalized][] = $role;
}

echo "Total Unique Roles Found: " . count($uniqueRoles) . "\n";
echo "Total Canonical Roles: " . count($mapping) . "\n\n";

foreach ($mapping as $canonical => $originals) {
    echo "== $canonical ==\n";
    foreach ($originals as $orig) {
        echo " - '$orig'\n";
    }
    echo "\n";
}
