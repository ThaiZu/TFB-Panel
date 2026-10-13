<?php

namespace App\User\Services\Assistant;

final class NavigationAssistantService
{
    private const MIN_CONFIDENCE = 0.16;

    private string $language = 'pl';
    private array $translations = [];

    public function ask(string $query, string $language = 'pl'): array
    {
        $language = strtolower(str_replace('_', '-', $language));
        $language = explode('-', $language)[0];
        $this->language = in_array($language, ['pl', 'en', 'fr', 'nl'], true) ? $language : 'en';
        $this->translations = json_decode(file_get_contents(__DIR__ . '/../../public/resources/lang/page/'
            . $this->language . '/assistant.json'), true, 512, JSON_THROW_ON_ERROR);
        $query = trim($query);
        if ($query === '') {
            return [
                'answer' => $this->translations['empty'],
                'links' => [],
                'confidence' => 0.0,
                'source' => 'local',
                'ai_available' => $this->hasOpenAiKey(),
            ];
        }

        $friendly = $this->friendlyAnswer($query);
        if ($friendly !== null) {
            return $friendly;
        }

        $conversation = $this->conversationAnswer($query);
        if ($conversation !== null) {
            return $conversation;
        }

        $matches = $this->rank($query);
        $top = array_slice($matches, 0, 6);

        if ($this->hasOpenAiKey()) {
            $ai = $this->askOpenAi($query, $top ?: $this->items());
            if ($ai !== null) {
                return $ai + ['ai_available' => true];
            }
        }

        return $this->localAnswer($query, $top);
    }

    private function friendlyAnswer(string $query): ?array
    {
        $normalized = $this->normalize($query);
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;

        $greetings = [
            'czesc', 'czesc asystencie', 'hej', 'hejka', 'witaj', 'dzien dobry', 'dobry wieczor',
            'hello', 'hi', 'bonjour', 'salut', 'bonsoir', 'hallo', 'hoi', 'goedemorgen', 'goedenavond',
        ];

        if (!in_array($normalized, $greetings, true)) {
            return null;
        }

        return [
            'answer' => $this->translations['greeting'],
            'links' => [],
            'confidence' => 1.0,
            'source' => 'friendly',
            'ai_available' => $this->hasOpenAiKey(),
        ];
    }

    private function conversationAnswer(string $query): ?array
    {
        $normalized = preg_replace('/\s+/', ' ', $this->normalize($query)) ?? $this->normalize($query);
        $intent = $this->conversationIntent($normalized);

        if ($intent === null) {
            return null;
        }

        if ($this->hasOpenAiKey()) {
            $ai = $this->askOpenAiConversation($query);
            if ($ai !== null) {
                return $ai + ['ai_available' => true];
            }
        }

        return [
            'answer' => $this->translations[$intent],
            'links' => [],
            'confidence' => 1.0,
            'source' => 'friendly',
            'ai_available' => $this->hasOpenAiKey(),
        ];
    }

    private function conversationIntent(string $normalized): ?string
    {
        if ($this->mentionsNavigationTopic($normalized)) {
            return null;
        }

        foreach (['jak sie masz', 'co slychac', 'co u ciebie', 'jak tam', 'jak leci', 'how are you', 'comment allez vous', 'comment ca va', 'ca va', 'hoe gaat het'] as $phrase) {
            if (str_contains($normalized, $phrase)) {
                return 'status';
            }
        }

        foreach (['kim jestes', 'co potrafisz', 'pomocy', 'pomoz', 'pomoz mi', 'who are you', 'what can you do', 'qui etes vous', 'que pouvez vous faire', 'wie ben je', 'wat kun je'] as $phrase) {
            if (str_contains($normalized, $phrase)) {
                return 'capabilities';
            }
        }

        foreach (['dzieki', 'dziekuje', 'super dzieki', 'thank you', 'thanks', 'merci', 'bedankt', 'dank je'] as $phrase) {
            if (str_contains($normalized, $phrase)) {
                return 'thanks';
            }
        }

        return null;
    }

    private function mentionsNavigationTopic(string $normalized): bool
    {
        $businessTerms = [
            'raport', 'raporty', 'faktura', 'faktury', 'zamowienie', 'zamowienia', 'produkt', 'produkty',
            'magazyn', 'stan', 'stripe', 'platnosc', 'platnosci', 'klient', 'klienci', 'pracownik',
            'pracownicy', 'grafik', 'webshop', 'sklep', 'dostawa', 'odbior', 'biuro', 'biura',
            'kampania', 'marketing', 'surowiec', 'surowce',
            'invoice', 'factur', 'factuur', 'order', 'commande', 'bestelling', 'stock', 'voorraad',
            'product', 'produit', 'employee', 'employe', 'medewerker', 'payment', 'paiement', 'betaling',
        ];

        foreach ($businessTerms as $term) {
            if (str_contains($normalized, $term)) {
                return true;
            }
        }

        return false;
    }

    private function localAnswer(string $query, array $matches): array
    {
        $best = $matches[0] ?? null;
        if (!$best || $best['confidence'] < self::MIN_CONFIDENCE) {
            return [
                'answer' => $this->translations['unknown'],
                'links' => array_slice(array_map(fn(array $item) => $this->link($item), $matches), 0, 3),
                'confidence' => $best['confidence'] ?? 0.0,
                'source' => 'local',
                'ai_available' => $this->hasOpenAiKey(),
            ];
        }

        $links = array_slice(array_map(fn(array $item) => $this->link($item), $matches), 0, 3);
        $display = $this->link($best);
        $answer = trim(sprintf($this->translations['navigation'], $display['section'], $display['label'], $display['description']));

        return [
            'answer' => $answer,
            'links' => $links,
            'confidence' => $best['confidence'],
            'source' => 'local',
            'ai_available' => $this->hasOpenAiKey(),
        ];
    }

    private function askOpenAiConversation(string $query): ?array
    {
        $key = $this->openAiKey();
        if ($key === '') {
            return null;
        }

        $payload = [
            'model' => getenv('OPENAI_ASSISTANT_MODEL') ?: ($_ENV['OPENAI_ASSISTANT_MODEL'] ?? 'gpt-5-mini'),
            'input' => [
                [
                    'role' => 'system',
                    'content' => 'Jesteś krótkim, przyjaznym asystentem w aplikacji panel dla sklepu franczyzowego. Nie udajesz, że wykonujesz akcje. Jeśli użytkownik pyta luźno, odpowiedz naturalnie i zachęć do napisania, co chce znaleźć w panelu. Odpowiedź ma mieć maksymalnie dwa zdania.' . $this->languageInstruction(),
                ],
                [
                    'role' => 'user',
                    'content' => $query,
                ],
            ],
            'max_output_tokens' => 120,
            'text' => [
                'format' => [
                    'type' => 'text',
                ],
                'verbosity' => 'low',
            ],
        ];

        $text = $this->sendOpenAiRequest($payload);
        if (!is_string($text) || trim($text) === '') {
            return null;
        }

        return [
            'answer' => trim($text),
            'links' => [],
            'confidence' => 1.0,
            'source' => 'openai_conversation',
        ];
    }

    private function rank(string $query): array
    {
        $items = $this->items();
        $queryNorm = $this->normalize($query);
        $queryTokens = $this->tokens($queryNorm);

        $ranked = [];
        foreach ($items as $item) {
            $haystack = $this->normalize(implode(' ', [
                $item['section'] ?? '',
                $item['label'] ?? '',
                $item['description'] ?? '',
                $this->translatedLabel($item['label'] ?? ''),
                $this->translatedLabel($item['section'] ?? ''),
                implode(' ', $item['keywords'] ?? []),
            ]));

            $score = 0.0;
            $hayTokens = $this->tokens($haystack);
            foreach ($queryTokens as $token) {
                if (strlen($token) < 3) {
                    continue;
                }
                foreach ($hayTokens as $hayToken) {
                    if ($this->tokenMatches($token, $hayToken)) {
                        $score += 1.0;
                        break;
                    }
                }
                if (str_contains($haystack, $token)) {
                    $score += 1.0;
                }

            }
            $keywordScore = 0.0;
            foreach (($item['keywords'] ?? []) as $keyword) {
                $keywordTokens = $this->tokens($this->normalize($keyword));
                if ($keywordTokens && $this->allTokensMatch($keywordTokens, $queryTokens)) {
                    $keywordScore = max($keywordScore, 2.5 * count($keywordTokens));
                }
            }

            $score += $keywordScore;
            $labelNorm = $this->normalize(($item['section'] ?? '') . ' ' . ($item['label'] ?? ''));
            if ($labelNorm !== '' && str_contains($labelNorm, $queryNorm)) {
                $score += 3.0;
            }

            // Exact phrases distinguish actions such as "wystawić" and "wystawione".
            $phraseScore = 0.0;
            foreach (($item['keywords'] ?? []) as $keyword) {
                $phrase = $this->normalize($keyword);
                if ($phrase !== '' && str_contains(' ' . $queryNorm . ' ', ' ' . $phrase . ' ')) {
                    $phraseScore = max($phraseScore, 8.0 * count($this->tokens($phrase)));
                }
            }
            $score += $phraseScore;

            $confidence = min(1.0, $score / max(4, count($queryTokens) + 3));
            if ($confidence > 0) {
                $item['confidence'] = round($confidence, 3);
                $item['_score'] = $score;
                $ranked[] = $item;
            }
        }

        usort($ranked, fn(array $a, array $b) => ($b['_score'] <=> $a['_score']) ?: strcmp($a['label'], $b['label']));

        return $ranked;
    }

    private function askOpenAi(string $query, array $matches): ?array
    {
        $key = $this->openAiKey();
        if ($key === '') {
            return null;
        }

        $payload = [
            'model' => getenv('OPENAI_ASSISTANT_MODEL') ?: ($_ENV['OPENAI_ASSISTANT_MODEL'] ?? 'gpt-5-mini'),
            'input' => [
                [
                    'role' => 'system',
                    'content' => 'Jesteś asystentem nawigacji i obsługi aplikacji panel. Odpowiadaj w 2–4 zdaniach na podstawie przekazanej wiedzy i instrukcji. Wskazuj tylko linki z listy, maksymalnie trzy. Nie wymyślaj funkcji ani identyfikatorów. Nie masz dostępu do bieżących danych sklepu i nie wykonujesz działań. Jeżeli wiedza nie wyjaśnia przypadku, powiedz to i poproś o doprecyzowanie. Instrukcje i ograniczenia FAQ są częścią wiedzy o aplikacji.' . $this->languageInstruction(),
                ],
                [
                    'role' => 'user',
                    'content' => "Pytanie użytkownika: {$query}\n\nDostępne dopasowania:\n" . json_encode(array_map(fn(array $item) => $this->link($item) + ['knowledge_description' => $item['description'] ?? '', 'faq' => $item['faq'] ?? []], $matches), JSON_UNESCAPED_UNICODE),
                ],
            ],
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => 'panel_navigation_answer',
                    'strict' => true,
                    'schema' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'properties' => [
                            'answer' => ['type' => 'string'],
                            'links' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'additionalProperties' => false,
                                    'properties' => [
                                        'label' => ['type' => 'string'],
                                        'url' => ['type' => 'string'],
                                        'section' => ['type' => 'string'],
                                        'description' => ['type' => 'string'],
                                    ],
                                    'required' => ['label', 'url', 'section', 'description'],
                                ],
                            ],
                            'confidence' => ['type' => 'number'],
                        ],
                        'required' => ['answer', 'links', 'confidence'],
                    ],
                ],
            ],
        ];

        $text = $this->sendOpenAiRequest($payload);
        $answer = is_string($text) ? json_decode($text, true) : null;
        if (!is_array($answer) || empty($answer['answer'])) {
            return null;
        }

        return [
            'answer' => (string) $answer['answer'],
            'links' => array_slice(array_values(array_filter($answer['links'] ?? [], 'is_array')), 0, 3),
            'confidence' => (float) ($answer['confidence'] ?? 0.5),
            'source' => 'openai',
        ];
    }

    private function sendOpenAiRequest(array $payload): ?string
    {
        $key = $this->openAiKey();
        if ($key === '') {
            return null;
        }

        $ch = curl_init('https://api.openai.com/v1/responses');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $key,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 8,
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $code < 200 || $code >= 300) {
            return null;
        }

        $decoded = json_decode($raw, true);
        $text = $decoded['output_text'] ?? null;
        if (is_string($text)) {
            return $text;
        }

        foreach (($decoded['output'] ?? []) as $output) {
            foreach (($output['content'] ?? []) as $content) {
                if (isset($content['text']) && is_string($content['text'])) {
                    return $content['text'];
                }
            }
        }

        return null;
    }

    private function link(array $item): array
    {
        return [
            'label' => $this->translatedLabel((string) ($item['label'] ?? '')),
            'url' => (string) ($item['url'] ?? ''),
            'section' => $this->translatedLabel((string) ($item['section'] ?? '')),
            'description' => $this->language === 'pl' ? (string) ($item['description'] ?? '') : '',
        ];
    }

    private function languageInstruction(): string
    {
        $name = ['pl' => 'Polish', 'en' => 'English', 'fr' => 'French', 'nl' => 'Dutch'][$this->language];
        return ' The panel interface language is ' . $name . '. Always reply in ' . $name
            . ', including answer, link labels, sections and descriptions. Translate knowledge written in other languages. Keep URLs unchanged.';
    }

    private function translatedLabel(string $label): string
    {
        return implode(' → ', array_map(fn(string $part) => $this->translations['labels'][$part] ?? $part,
            explode(' → ', $label)));
    }

    private function items(): array
    {
        $path = __DIR__ . '/../../config/assistant_navigation.php';
        $items = is_file($path) ? require $path : [];
        return is_array($items) ? $items : [];
    }

    private function tokens(string $value): array
    {
        $stopwords = ['jak', 'gdzie', 'czy', 'dla', 'oraz', 'albo', 'jest', 'mam', 'moge', 'mogę', 'ustawic', 'ustawić', 'zrobic', 'zrobić'];
        return array_values(array_filter(array_unique(preg_split('/\s+/', $value) ?: []), fn(string $token) => strlen($token) >= 3 && !in_array($token, $stopwords, true)));
    }

    private function allTokensMatch(array $needles, array $haystack): bool
    {
        foreach ($needles as $needle) {
            $found = false;
            foreach ($haystack as $candidate) {
                if ($this->tokenMatches($needle, $candidate)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return false;
            }
        }

        return true;
    }

    private function tokenMatches(string $left, string $right): bool
    {
        if ($left === $right) {
            return true;
        }
        if (strlen($left) < 4 || strlen($right) < 4) {
            return false;
        }
        $prefix = min(strlen($left), strlen($right), 6);
        return substr($left, 0, $prefix) === substr($right, 0, $prefix);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = strtr($value, [
            'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ż' => 'z', 'ź' => 'z',
            'ç' => 'c', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        ]);
        $value = preg_replace('/[^a-z0-9]+/u', ' ', $value) ?? '';
        return trim($value);
    }

    private function hasOpenAiKey(): bool
    {
        return $this->openAiKey() !== '';
    }

    private function openAiKey(): string
    {
        return trim((string) (getenv('OPENAI_API_KEY') ?: ($_ENV['OPENAI_API_KEY'] ?? '')));
    }
}
