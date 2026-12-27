<?php
// Usage: php extract_pdf_metadata.php /path/to/file.pdf

if ($argc < 2) {
    fwrite(STDERR, "Usage: php extract_pdf_metadata.php /path/to/file.pdf\n");
    exit(1);
}

$pdf_path = $argv[1];
if (!file_exists($pdf_path)) {
    fwrite(STDERR, "File not found: $pdf_path\n");
    exit(1);
}

$postscript = sprintf(
    '(%s) (r) file runpdfbegin pdfdict /Info known { pdfdict /Info get { exch ==only (:) print == } forall } { (No info dictionary found) == } ifelse quit',
    addcslashes($pdf_path, '()\\')
);
$command = ['gs', '-q', '-dNOSAFER', '-dNODISPLAY', '-c', $postscript];
$errorFile = tempnam(sys_get_temp_dir(), 'pdf_metadata_err_');
if ($errorFile === false) {
    fwrite(STDERR, "Unable to create Ghostscript error log.\n");
    exit(1);
}
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['file', $errorFile, 'w']
];
$process = proc_open($command, $descriptors, $pipes, null, null, ['bypass_shell' => true]);
if (!is_resource($process)) {
    unlink($errorFile);
    fwrite(STDERR, "Unable to start Ghostscript.\n");
    exit(1);
}

fclose($pipes[0]);
$commandOutput = stream_get_contents($pipes[1]);
fclose($pipes[1]);
$status = proc_close($process);
$commandError = file_get_contents($errorFile);
unlink($errorFile);
if ($commandError === false) {
    $commandError = '';
}

if ($status !== 0) {
    fwrite(STDERR, trim($commandError) !== '' ? $commandError : "Ghostscript error or no metadata found.\n");
    exit($status);
}

$output = preg_split('/\R/', trim($commandOutput), -1, PREG_SPLIT_NO_EMPTY);
foreach ($output as $line) {
    echo $line . PHP_EOL;
}