<?php
declare(strict_types=1);

namespace Cms;

use RuntimeException;

final class Ai
{
    public static function enabled(): bool
    {
        return Config::get('OPENAI_API_KEY') !== '';
    }

    public function draft(string $brief): string
    {
        if (!self::enabled()) {
            throw new RuntimeException('AI is unavailable.');
        }
        $client = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($client, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . Config::get('OPENAI_API_KEY'),
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => Config::get('OPENAI_MODEL', 'gpt-4.1-mini'),
                'messages' => [
                    ['role' => 'system', 'content' => 'Write a plain-text first draft for an editor. Avoid fabricated sources.'],
                    ['role' => 'user', 'content' => $brief],
                ],
                'max_completion_tokens' => 1000,
            ], JSON_THROW_ON_ERROR),
        ]);
        $response = curl_exec($client);
        if (!is_string($response) || curl_getinfo($client, CURLINFO_RESPONSE_CODE) !== 200) {
            throw new RuntimeException('The AI service did not return a draft.');
        }
        $draft = json_decode($response, true)['choices'][0]['message']['content'] ?? null;
        if (!is_string($draft) || trim($draft) === '' || strlen($draft) > 60000) {
            throw new RuntimeException('The AI service returned an invalid draft.');
        }
        return $draft;
    }
}
