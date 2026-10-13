<?php

namespace App\User\Controllers\Assistant;

use App\User\Controllers\Controller;
use App\User\Services\Assistant\NavigationAssistantService;

final class AssistantController extends Controller
{
    public function __construct(private NavigationAssistantService $assistant, private \App\User\Services\Assistant\AssistantConversationLogger $logger)
    {
    }

    public function ask(): mixed
    {
        $payload = json_decode(file_get_contents('php://input'), true) ?: [];
        $question = is_string($payload['question'] ?? null) ? mb_substr(trim($payload['question']), 0, 500) : '';

        $language = (string)(\GlobalRegistry::get('lang_code') ?? 'en');
        if ($question === '') {
            return $this->json([
                'success' => false,
                'reason' => 'empty_question',
                'message' => $this->assistant->ask('', $language)['answer'],
            ], 422);
        }

        $answer = $this->assistant->ask($question, $language);
        $this->logger->record($question, $answer);

        return $this->json([
            'success' => true,
            'data' => $answer,
        ]);
    }
}
