<?php
declare(strict_types=1);
$geminiApiKey = getenv('GEMINI_API_KEY') ?: '';
if ($geminiApiKey === '' && is_file(__DIR__.'/gemini-local.php')) {
    $localKey = require __DIR__.'/gemini-local.php';
    if (is_string($localKey)) $geminiApiKey = trim($localKey);
}
$geminiModel = getenv('GEMINI_MODEL') ?: 'gemini-3.8-flash';
