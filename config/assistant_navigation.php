<?php

// Human-reviewed knowledge shared by local matching and AI navigation context.
$knowledge = json_decode(file_get_contents(__DIR__ . '/assistant_knowledge.json'), true, 512, JSON_THROW_ON_ERROR);
return array_map(static function (array $entry): array {
    foreach ($entry['faq'] ?? [] as $faq) {
        $entry['keywords'][] = $faq['question'];
    }
    return $entry;
}, $knowledge['entries']);
