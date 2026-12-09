<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once dirname(__DIR__, 2) . '/config/config.php';

function respond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['success' => false, 'message' => 'Only POST requests are allowed.']);
}

if (!extension_loaded('curl')) {
    respond(500, ['success' => false, 'message' => 'PHP cURL extension is not enabled.']);
}

$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput ?: '', true);

if (!is_array($input)) {
    respond(400, ['success' => false, 'message' => 'Request body must be valid JSON.']);
}

$prompt = trim((string)($input['prompt'] ?? ''));
$width = filter_var($input['width'] ?? null, FILTER_VALIDATE_INT);
$height = filter_var($input['height'] ?? null, FILTER_VALIDATE_INT);

if ($prompt === '') {
    respond(422, ['success' => false, 'message' => 'Please enter an image description.']);
}

if (strlen($prompt) > MAX_PROMPT_LENGTH) {
    respond(422, ['success' => false, 'message' => 'Prompt is too long. Maximum is 8000 bytes.']);
}

$allowedDimensions = [512, 768, 1024];

if (
    $width === false || $height === false ||
    !in_array($width, $allowedDimensions, true) ||
    !in_array($height, $allowedDimensions, true) ||
    ($width * $height) > MAX_IMAGE_PIXELS
) {
    respond(422, [
        'success' => false,
        'message' => 'Choose supported dimensions (512, 768 or 1024) within the model pixel limit.'
    ]);
}

if (NVIDIA_API_KEY === '') {
    respond(500, ['success' => false, 'message' => 'NVIDIA API key is not configured. Set it in .env.']);
}

if (NVIDIA_API_URL === '') {
    respond(500, ['success' => false, 'message' => 'NVIDIA API URL is not configured.']);
}

/*
 * NVIDIA model endpoints can differ in their accepted parameters and response
 * shape. This payload follows the endpoint configuration used by this sample.
 * Check the current model page in NVIDIA Build if the endpoint changes.
 */
$payload = [
    'prompt' => $prompt,
    'width' => $width,
    'height' => $height,
    // 'seed' => 0,
    'steps' => 16
];
// echo  NVIDIA_API_KEY;
$ch = curl_init(NVIDIA_API_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . NVIDIA_API_KEY,
        'Content-Type: application/json',
        'Accept: application/json'
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_CONNECTTIMEOUT => 20,
    CURLOPT_TIMEOUT => 300
]);

$apiResponse = curl_exec($ch);
$curlError = curl_error($ch);
$httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($apiResponse === false) {
    respond(502, ['success' => false, 'message' => 'Could not connect to NVIDIA.', 'error' => $curlError]);
}

$decoded = json_decode($apiResponse, true);

if ($httpStatus < 200 || $httpStatus >= 300) {
    $message = is_array($decoded)
        ? ($decoded['detail'] ?? $decoded['message'] ?? $decoded['error'] ?? 'NVIDIA request failed.')
        : 'NVIDIA request failed. Check API endpoint, key and model access.';

    respond(502, [
        'success' => false,
        'message' => 'NVIDIA image generation failed.',
        'error' => is_string($message) ? $message : json_encode($message),
        'http_status' => $httpStatus
    ]);
}

if (!is_array($decoded)) {
    respond(502, ['success' => false, 'message' => 'NVIDIA returned an unexpected response format.']);
}

// Support common NVIDIA image response shapes.
$base64 = $decoded['artifacts'][0]['base64']
    ?? $decoded['data'][0]['b64_json']
    ?? $decoded['image']
    ?? null;

if (!is_string($base64) || $base64 === '') {
    respond(502, [
        'success' => false,
        'message' => 'No Base64 image was found in the NVIDIA response. Check the model response schema.',
        'response_keys' => array_keys($decoded)
    ]);
}

// Handle a data URI if the endpoint returns one.
if (str_starts_with($base64, 'data:') && str_contains($base64, ',')) {
    $base64 = substr($base64, strpos($base64, ',') + 1);
}

$imageBytes = base64_decode($base64, true);

if ($imageBytes === false || $imageBytes === '') {
    respond(502, ['success' => false, 'message' => 'The generated image could not be decoded.']);
}

// Verify the response is actually an image and determine its extension.
$imageInfo = @getimagesizefromstring($imageBytes);
if ($imageInfo === false) {
    respond(502, ['success' => false, 'message' => 'NVIDIA response did not contain a valid image.']);
}

$mimeToExtension = [
    'image/png' => 'png',
    'image/jpeg' => 'jpg',
    'image/webp' => 'webp'
];
$mime = $imageInfo['mime'] ?? '';
$extension = $mimeToExtension[$mime] ?? null;

if ($extension === null) {
    respond(502, ['success' => false, 'message' => 'Unsupported generated image format.']);
}

if (!is_dir(GENERATED_DIR) && !mkdir(GENERATED_DIR, 0755, true) && !is_dir(GENERATED_DIR)) {
    respond(500, ['success' => false, 'message' => 'Could not create generated image directory.']);
}

$fileName = bin2hex(random_bytes(16)) . '.' . $extension;
$filePath = GENERATED_DIR . DIRECTORY_SEPARATOR . $fileName;

if (file_put_contents($filePath, $imageBytes, LOCK_EX) === false) {
    respond(500, ['success' => false, 'message' => 'Could not save generated image.']);
}

respond(200, [
    'success' => true,
    'message' => 'Image generated successfully.',
    'image' => '/public/generated/' . $fileName,
    'width' => $width,
    'height' => $height,
    'format' => $extension
]);
