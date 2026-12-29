<?php
/** A mailbox in memory for the tests of the mailbox screen: same methods as BmImap, every call recorded. */
final class FakeMailbox
{
    public string $separateur = '.';
    public int $validite = 1;
    public array $calls = [];
    public ?Throwable $fails = null;
    /** Name of a method that fails with $fails; empty: all of them. */
    public string $failsOn = '';
    private ?string $open = null;

    /** @param array<string, array{role: ?string, mails: array<int, array{raw: string, flags: string[]}>}> $folders */
    public function __construct(public array $folders) {}

    private function called(string $method, mixed ...$arguments): void
    {
        $this->calls[] = [$method, ...$arguments];
        if ($this->fails && ($this->failsOn === '' || $this->failsOn === $method)) throw $this->fails;
    }
    public function count(string $method): int { return count(array_filter($this->calls, static fn ($c) => $c[0] === $method)); }

    public function dossiers(): array
    {
        $this->called('dossiers');
        return array_map(static fn ($raw, $f) => ['nom' => $raw, 'brut' => $raw, 'role' => $f['role']], array_keys($this->folders), $this->folders);
    }
    public function etat(string $raw): array
    {
        $this->called('etat', $raw);
        $mails = $this->folders[$raw]['mails'];
        return ['total' => count($mails), 'nonLus' => count(array_filter($mails, static fn ($m) => !in_array('\Seen', $m['flags'], true)))];
    }
    public function ouvrirDossier(string $raw): void { $this->called('ouvrirDossier', $raw); $this->open = $raw; }
    public function chercher(array $criteria): array 
    {
        $this->called('chercher', $criteria);
        $mails = $this->folders[$this->open]['mails'];
        return array_keys(str_contains($criteria[0], 'UNSEEN') ? array_filter($mails, static fn ($m) => !in_array('\Seen', $m['flags'], true)) : $mails);
    }
    public function lire(array $uids, string $items): array
    {
        $this->called('lire', $uids, $items);
        $out = [];
        foreach ($uids as $uid) {
            $m = $this->folders[$this->open]['mails'][$uid] ?? null;
            if (!$m) continue;
            $out[$uid] = ['UID' => (string) $uid, 'FLAGS' => $m['flags'], 'RFC822.SIZE' => (string) ($m['size'] ?? strlen($m['raw'])), 'INTERNALDATE' => '29-Dec-2026 07:42:00 +0100',
                'BODYSTRUCTURE' => $m['structure'] ?? ['TEXT', 'PLAIN'], 'BODY[HEADER]' => explode("\r\n\r\n", $m['raw'], 2)[0] . "\r\n\r\n"];
            if (str_contains($items, 'BODY.PEEK[]')) $out[$uid]['BODY[]'] = $m['raw'];
        }
        return $out;
    }
    public function drapeaux(array $uids, string $op, string $flags): void
    {
        $this->called('drapeaux', $uids, $op, $flags);
        foreach ($uids as $uid) {
            if (!isset($this->folders[$this->open]['mails'][$uid])) continue;
            $kept = &$this->folders[$this->open]['mails'][$uid]['flags'];
            $kept = $op === '+' ? array_values(array_unique([...$kept, $flags])) : array_values(array_diff($kept, [$flags]));
            unset($kept);
        }
    }
    public function deplacer(array $uids, string $to): void
    {
        $this->called('deplacer', $uids, $to);
        foreach ($uids as $uid) { $this->folders[$to]['mails'][] = $this->folders[$this->open]['mails'][$uid]; unset($this->folders[$this->open]['mails'][$uid]); }
    }
    public function creerDossier(string $name, ?string $use = null, ?string $parent = null): string
    {
        $this->called('creerDossier', $name, $use, $parent);
        $raw = (string) $parent . $name;
        $this->folders[$raw] = ['role' => strtolower(ltrim((string) $use, '\\')), 'mails' => []];
        return $raw;
    }
    public function deposer(string $raw, string $message, string $flags = '\Seen'): bool
    {
        $this->called('deposer', $raw, $message, $flags);
        $this->folders[$raw]['mails'][] = ['raw' => $message, 'flags' => [$flags]];
        return true;
    }
}
