<?php
declare(strict_types=1);

namespace App\User\Services\B2B;

/**
 * The official record of a Belgian company (API BCE, https://api-bce.be/en/docs/).
 *
 * It gives the name and the address; it does not confirm the VAT number, VIES does. The two keys stay on the server
 * (BCE_API_KEY, BCE_API_SECRET). Without them, or without an answer, find() returns null and the callers go on with VIES.
 */
final class BelgianCompanyRegister
{
    private const URL = 'https://companybelgium.be/api/v2/enterprise/';

    private string $key;
    private string $secret;
    /** @var \Closure(string, string[]): array{0: int, 1: mixed} */
    private \Closure $send;

    public function __construct(?string $key = null, ?string $secret = null, ?\Closure $send = null)
    {
        $this->key = $key ?? self::env('BCE_API_KEY');
        $this->secret = $secret ?? self::env('BCE_API_SECRET');
        $this->send = $send ?? self::get(...);
    }

    /** The ten digits of a Belgian company number, with or without BE; null when it is not one. */
    public static function number(string $value): ?string
    {
        if (!preg_match('/^(?:BE)?([01]\d{9})$/', self::clean($value), $m)) return null;
        return 97 - (int) substr($m[1], 0, 8) % 97 === (int) substr($m[1], 8) ? $m[1] : null;
    }

    /** The VAT number as TF Buddy expects it: no separators, and BE before a bare Belgian number. */
    public static function vat(string $value): string
    {
        $number = self::number($value);
        return $number !== null ? 'BE' . $number : self::clean($value);
    }

    /** @return array{company_name: string, tax_number: string, street: string, street_number: string, zip: string, city: string, phone: string, email: string, active: bool}|null */
    public function find(string $value): ?array
    {
        $number = self::number($value);
        if ($number === null || $this->key === '' || $this->secret === '') return null;
        [$code, $body] = ($this->send)(self::URL . $number, ['X-API-Key: ' . $this->key, 'X-API-Secret: ' . $this->secret, 'Accept: application/json']);
        if ($code !== 200 && $code !== 404) error_log('[Company register] HTTP ' . $code);
        $record = $code === 200 && is_array($body) && is_array($body['data'] ?? null) ? $body['data'] : [];
        $name = self::text($record, 'name');
        if ($name === '') return null;

        $address = is_array($record['addressDetail'] ?? null) ? $record['addressDetail'] : [];
        $box = self::text($address, 'box');
        $email = self::official($record, 'email');
        return [
            'company_name' => $name,
            'tax_number' => 'BE' . $number,
            'street' => self::text($address, 'street'),
            'street_number' => trim(self::text($address, 'houseNumber') . ($box !== '' ? ' bte ' . $box : '')),
            'zip' => self::text($address, 'zipcode'),
            'city' => self::text($address, 'city'),
            'phone' => (string) preg_replace('/[^\d+]/', '', self::official($record, 'phone') ?: self::official($record, 'mobile')),
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : '',
            'active' => in_array(self::text($record, 'statusCode'), ['', 'AC'], true),
        ];
    }

    /** A contact detail, only when the register itself holds it: the "ENRICHED" ones are guessed and sometimes wrong. */
    private static function official(array $record, string $field): string
    {
        return ($record['contactSources'][$field] ?? null) === 'BCE' ? self::text($record, $field) : '';
    }

    private static function text(array $from, string $key): string
    {
        return is_scalar($from[$key] ?? null) ? trim((string) $from[$key]) : '';
    }

    private static function clean(string $value): string
    {
        return strtoupper((string) preg_replace('/[\s.\-]+/', '', $value));
    }

    private static function env(string $name): string
    {
        return trim((string) (getenv($name) ?: ($_ENV[$name] ?? '')));
    }

    private static function get(string $url, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6]);
        $raw = curl_exec($ch);
        $code = is_string($raw) ? (int) curl_getinfo($ch, CURLINFO_HTTP_CODE) : 0;
        curl_close($ch);
        return [$code, is_string($raw) ? json_decode($raw, true) : null];
    }
}
