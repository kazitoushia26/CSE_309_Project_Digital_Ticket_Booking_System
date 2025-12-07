<?php
// debug_tcpdf.php
echo "<h3>TCPDF Debug Information</h3>";

echo "Current directory: " . __DIR__ . "<br>";
echo "Working directory: " . getcwd() . "<br><br>";

// Check different paths
$paths = [
    'tcpdf/tcpdf.php',
    './tcpdf/tcpdf.php',
    __DIR__ . '/tcpdf/tcpdf.php',
    'TCPDF-main/tcpdf.php',
    './TCPDF-main/tcpdf.php',
    __DIR__ . '/TCPDF-main/tcpdf.php'
];

foreach ($paths as $path) {
    $exists = file_exists($path);
    echo "Path: <strong>$path</strong> - ";
    echo $exists ? "✅ EXISTS" : "❌ NOT FOUND";
    echo "<br>";
    
    if ($exists) {
        echo "Real path: " . realpath($path) . "<br>";
    }
    echo "<br>";
}

// List files in current directory
echo "<h4>Files in current directory:</h4>";
$files = scandir(__DIR__);
foreach ($files as $file) {
    if ($file != '.' && $file != '..') {
        echo "- $file<br>";
    }
}
?>