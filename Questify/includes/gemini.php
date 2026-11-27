<?php
declare(strict_types=1);
require_once __DIR__.'/../config/gemini.php';

function gemini_json(string $prompt, array $schema): array {
    global $geminiApiKey, $geminiModel, $geminiModelUsed;
    $geminiModelUsed = $geminiModel;
    if ($geminiApiKey === '') throw new RuntimeException('Gemini is not configured yet. Add your key in config/gemini-local.php.');
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is disabled. Enable the curl extension in XAMPP PHP settings.');
    $payload = [
        'model' => $geminiModel,
        'input' => $prompt,
        'response_format' => ['type'=>'text','mime_type'=>'application/json','schema'=>$schema],
    ];
    $raw = false;
    $status = 0;
    $curlError = '';
    $fallbackModel = getenv('GEMINI_FALLBACK_MODEL') ?: 'gemini-3.5-flash-lite';
    $modelsToTry = [$geminiModel];
    if ($fallbackModel !== '' && $fallbackModel !== $geminiModel) $modelsToTry[] = $fallbackModel;
    // Retry a temporarily overloaded primary model once, then try the configured
    // lighter fallback. This keeps the normal model as the first choice.
    foreach ($modelsToTry as $modelIndex => $requestModel) {
        $payload['model'] = $requestModel;
        $maxAttempts = $modelIndex === 0 ? 2 : 1;
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            if ($attempt > 0) usleep(random_int(450000, 900000));
            $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/interactions');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 45,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: '.$geminiApiKey],
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            $raw = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            if ($raw !== false && !in_array($status, [500, 502, 503, 504], true)) break;
        }
        if ($raw !== false && $status >= 200 && $status < 300) {
            $geminiModelUsed = $requestModel;
            break;
        }
        if (!in_array($status, [500, 502, 503, 504], true) || $modelIndex === count($modelsToTry) - 1) break;
    }
    if ($raw === false) throw new RuntimeException('Gemini could not be reached. Check your internet connection.'.($curlError ? ' (network request failed)' : ''));
    $response = json_decode($raw, true);
    if ($status < 200 || $status >= 300) {
        if ($status === 401 || $status === 403) throw new RuntimeException('Gemini rejected the API key. Check the key and API access in Google AI Studio.');
        if ($status === 429) throw new RuntimeException('Gemini rate limit reached. Wait a little and try again.');
        if (in_array($status, [500, 502, 503, 504], true)) {
            throw new RuntimeException('Google’s Gemini service is overloaded for both the primary and backup model (HTTP '.$status.'). This is on Google’s side; try again later.');
        }
        throw new RuntimeException('Gemini request failed (HTTP '.$status.'). Check the model and API access, then try again.');
    }
    $text = (string)($response['output_text'] ?? '');
    if ($text === '' && isset($response['steps'])) foreach ($response['steps'] as $step) if (($step['type'] ?? '') === 'model_output') foreach (($step['content'] ?? []) as $part) if (($part['type'] ?? '') === 'text') $text .= (string)($part['text'] ?? '');
    $data = json_decode(trim($text), true);
    if (!is_array($data)) throw new RuntimeException('Gemini returned an unreadable draft. Try generating it again.');
    return $data;
}

function gemini_json_response(array $data, int $status=200): never {
    http_response_code($status); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}

function gemini_read_request(): array {
    $data = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($data)) gemini_json_response(['error'=>'Invalid request.'],400);
    if (!hash_equals(csrf(), (string)($data['csrf'] ?? ''))) gemini_json_response(['error'=>'Your session expired. Reload the page and try again.'],419);
    $last = (int)($_SESSION['gemini_last_request'] ?? 0);
    if (time() - $last < 3) gemini_json_response(['error'=>'Please wait a moment before generating again.'],429);
    $_SESSION['gemini_last_request'] = time();
    return $data;
}
