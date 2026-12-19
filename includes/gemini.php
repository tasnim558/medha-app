<?php
/**
 * MEDHA — Centralized Google Gemini API Service
 * Never exposes API keys to frontend. Never returns fake AI responses.
 */

require_once __DIR__ . '/../config/config.php';

function gemini_request(string $prompt, string $systemInstruction = '', array $inlineData = null): array {
    $apiKey = GEMINI_API_KEY;
    if (empty($apiKey)) {
        return [
            'ok' => false,
            'error' => 'Gemini API key is not configured. Please add your free Google Gemini API key in config/secrets.php (define("GEMINI_API_KEY", "YOUR_KEY");) or set the GEMINI_API_KEY environment variable.'
        ];
    }

    $models = array_unique([
        GEMINI_MODEL,
        'gemini-2.5-flash-lite',
        'gemini-2.0-flash-lite',
        'gemini-2.0-flash',
        'gemini-1.5-flash'
    ]);

    $parts = [];
    if ($inlineData && !empty($inlineData['mime_type']) && !empty($inlineData['data'])) {
        $parts[] = [
            'inline_data' => [
                'mime_type' => $inlineData['mime_type'],
                'data' => $inlineData['data']
            ]
        ];
    }
    $parts[] = ['text' => $prompt];

    $payload = [
        'contents' => [
            ['role' => 'user', 'parts' => $parts]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 2048,
        ]
    ];

    if (!empty($systemInstruction)) {
        $payload['systemInstruction'] = [
            'parts' => [['text' => $systemInstruction]]
        ];
    }

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'PHP cURL extension is not enabled on this server.'];
    }

    $lastError = 'Gemini API request failed.';
    foreach ($models as $model) {
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 45,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            $lastError = 'Network error connecting to Gemini API: ' . $curlErr;
            continue;
        }

        $data = json_decode($response, true);
        if ($httpCode === 200 && !empty($data['candidates'][0]['content']['parts'][0]['text'])) {
            return [
                'ok' => true,
                'text' => $data['candidates'][0]['content']['parts'][0]['text']
            ];
        }

        $lastError = $data['error']['message'] ?? ('HTTP ' . $httpCode . ' from Gemini API');
    }

    return ['ok' => false, 'error' => 'Gemini API Error: ' . $lastError];
}
