<?php

declare(strict_types=1);

function loadEnvFile(string $file): void
{
    if (!is_file($file) || !is_readable($file)) {
        throw new RuntimeException('.env file not found. Copy .env.example to .env.');
    }

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        if ($key !== '') {
            $_ENV[$key] = $value;//trim($value, " \\t\\n\\r\\0\\x0B\\\"'");
        }
    }
}

loadEnvFile(dirname(__DIR__) . '/.env');

//define('NVIDIA_API_KEY', $_ENV['NVIDIA_API_KEY'] ?? '');

define('NVIDIA_API_KEY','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');
define(
    'NVIDIA_API_URL',
    $_ENV['NVIDIA_API_URL'] ?? 'https://ai.api.nvidia.com/v1/genai/black-forest-labs/flux-3-image-klein'
);
define('GENERATED_DIR', dirname(__DIR__) . '/public/generated');
define('MAX_PROMPT_LENGTH', 8000);
define('MAX_IMAGE_PIXELS', 1062400);
