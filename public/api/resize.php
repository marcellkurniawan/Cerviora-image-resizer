<?php
declare(strict_types=1);

function send_error(string $message, int $status = 400): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_error('Method tidak didukung.', 405);
}

if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
    send_error('File image wajib diisi.');
}

if (!function_exists('imagecreatetruecolor')) {
    send_error('Ekstensi GD tidak tersedia di server.', 500);
}

$allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
$allowedOutput = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
$uploaded = $_FILES['image'];

if (($uploaded['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    send_error('Upload file gagal.');
}

$originalName = (string)($uploaded['name'] ?? '');
$tmpName = (string)($uploaded['tmp_name'] ?? '');
$extension = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));

if (!in_array($extension, $allowedExtensions, true)) {
    send_error('Ekstensi file tidak didukung.');
}

if ($tmpName === '' || !is_file($tmpName)) {
    send_error('File sementara tidak ditemukan.');
}

$outputFormat = strtolower((string)($_POST['outputFormat'] ?? 'jpg'));
if (!in_array($outputFormat, $allowedOutput, true)) {
    send_error('Format output tidak valid.');
}

$maxWidth = (int)($_POST['maxWidth'] ?? 1920);
$maxHeight = (int)($_POST['maxHeight'] ?? 1080);
$quality = (int)($_POST['quality'] ?? 85);

if ($maxWidth < 1 || $maxHeight < 1) {
    send_error('Ukuran maksimal harus lebih dari 0.');
}

if ($quality < 1 || $quality > 100) {
    send_error('Quality harus di antara 1 sampai 100.');
}

$imageInfo = @getimagesize($tmpName);
if (!is_array($imageInfo) || !isset($imageInfo[0], $imageInfo[1], $imageInfo['mime'])) {
    send_error('File bukan gambar valid atau rusak.');
}

$originalWidth = (int)$imageInfo[0];
$originalHeight = (int)$imageInfo[1];

if ($originalWidth < 1 || $originalHeight < 1) {
    send_error('Dimensi gambar tidak valid.');
}

$raw = file_get_contents($tmpName);
if ($raw === false) {
    send_error('Gagal membaca file upload.');
}

$sourceImage = @imagecreatefromstring($raw);
if ($sourceImage === false) {
    send_error('Gagal memproses file gambar.');
}

$ratio = min($maxWidth / $originalWidth, $maxHeight / $originalHeight, 1);
$targetWidth = max((int)round($originalWidth * $ratio), 1);
$targetHeight = max((int)round($originalHeight * $ratio), 1);

$targetImage = imagecreatetruecolor($targetWidth, $targetHeight);
if ($targetImage === false) {
    imagedestroy($sourceImage);
    send_error('Gagal membuat canvas gambar.');
}

imagealphablending($targetImage, false);
imagesavealpha($targetImage, true);
$transparent = imagecolorallocatealpha($targetImage, 0, 0, 0, 127);
imagefill($targetImage, 0, 0, $transparent);

if (!imagecopyresampled($targetImage, $sourceImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $originalWidth, $originalHeight)) {
    imagedestroy($sourceImage);
    imagedestroy($targetImage);
    send_error('Gagal melakukan resize gambar.');
}

$contentType = 'image/jpeg';
$success = false;

ob_start();
if ($outputFormat === 'jpg' || $outputFormat === 'jpeg') {
    $contentType = 'image/jpeg';
    $success = imagejpeg($targetImage, null, $quality);
} elseif ($outputFormat === 'png') {
    $contentType = 'image/png';
    $compressionLevel = (int)round((100 - $quality) * 9 / 100);
    $success = imagepng($targetImage, null, $compressionLevel);
} elseif ($outputFormat === 'webp') {
    if (!function_exists('imagewebp')) {
        ob_end_clean();
        imagedestroy($sourceImage);
        imagedestroy($targetImage);
        send_error('Server tidak mendukung output WEBP.', 500);
    }
    $contentType = 'image/webp';
    $success = imagewebp($targetImage, null, $quality);
} elseif ($outputFormat === 'avif') {
    if (!function_exists('imageavif')) {
        ob_end_clean();
        imagedestroy($sourceImage);
        imagedestroy($targetImage);
        send_error('Server tidak mendukung output AVIF.', 500);
    }
    $contentType = 'image/avif';
    $success = imageavif($targetImage, null, $quality);
}
$binary = ob_get_clean();

imagedestroy($sourceImage);
imagedestroy($targetImage);

if (!$success || !is_string($binary) || $binary === '') {
    send_error('Gagal mengekspor file hasil resize.', 500);
}

$baseName = (string)pathinfo($originalName, PATHINFO_FILENAME);
$safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '-', $baseName);
if (!is_string($safeBaseName) || $safeBaseName === '') {
    $safeBaseName = 'image';
}

$downloadName = $safeBaseName . '-resized.' . $outputFormat;

header('Content-Type: ' . $contentType);
header('Content-Length: ' . strlen($binary));
header('X-Output-Filename: ' . rawurlencode($downloadName));
echo $binary;
