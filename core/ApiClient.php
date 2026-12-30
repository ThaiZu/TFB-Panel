<?php
namespace App\User\Core;


use CURLFile;
use GlobalRegistry;

class ApiClient
{
    private $baseUrl;
    private $cookieManager;
    private $userHeaderProvider;

    public function __construct($baseUrl, CookieManager $cookieManager, UserHeaderProvider $userHeaderProvider)
    {
        $this->baseUrl = $baseUrl;
        $this->cookieManager = $cookieManager;
        $this->userHeaderProvider = $userHeaderProvider;
    }

    /** A switch can complete between the Panel session check and a downstream API call. */
    private function execute($ch)
    {
        $raw = curl_exec($ch);
        if (is_string($raw) && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 409) {
            $body = str_starts_with($raw, 'HTTP/') ? substr($raw, curl_getinfo($ch, CURLINFO_HEADER_SIZE)) : $raw;
            $error = json_decode($body, true);
            if (($error['code'] ?? null) === 'PANEL_CONTEXT_CHANGED') {
                require_once __DIR__.'/PanelShopContext.php';
                PanelShopContext::rejectStaleRequest();
            }
        }
        return $raw;
    }

    private function getHeaders() {
        $headers = [];
        // The access token can be refreshed by AuthMiddleware after this
        // client has been constructed. Read it when the request is sent,
        // rather than retaining an expired snapshot for the whole request.
        $jwtToken = $this->cookieManager->getAccessToken();
        if ($jwtToken) {
            $headers[] = 'Authorization: Bearer ' . $jwtToken;
        }

        $language = $this->userHeaderProvider->getLanguage();

        if ($language) {
            $headers[] = 'Accept-Language: ' . $language;
        }

        return $headers;
    }

    private function appendShopIdQueryParam(string $endpoint): string
    {
        $user = GlobalRegistry::get('user');
        $shopId = is_object($user) && method_exists($user, 'getIdShop') ? (int)$user->getIdShop() : 0;

        if ($shopId <= 0 || str_contains($endpoint, 'shop_id=')) {
            return $endpoint;
        }

        $separator = str_contains($endpoint, '?') ? '&' : '?';
        return $endpoint . $separator . http_build_query(['shop_id' => $shopId]);
    }

    public function where($endpoint, $params, $decode_json = true) {
        $queryString = http_build_query($params);
        $endpoint = $endpoint . "?" . $queryString;

        return $this->get($endpoint, $decode_json);
    }

    public function get($endpoint, $decode_json = true) {
        return $this->getWithTimeout($endpoint, $decode_json, null);
    }

    /**
     * Several reads at once, at most $parallel at a time. Same keys as $endpoints; each response has success, data and code.
     */
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        $headers = $this->getHeaders();
        $responses = array_fill_keys(array_keys($endpoints), ['success' => false, 'data' => null, 'code' => 0]);
        $waiting = $endpoints;
        $active = [];
        $contextChanged = false;
        $multi = curl_multi_init();
        while ($waiting || $active) {
            while ($waiting && count($active) < max(1, $parallel)) {
                $key = array_key_first($waiting);
                $handle = curl_init($this->baseUrl . $this->appendShopIdQueryParam($waiting[$key]));
                unset($waiting[$key]);
                curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => $timeoutSeconds]);
                curl_multi_add_handle($multi, $handle);
                $active[spl_object_id($handle)] = [$key, $handle];
            }
            if (curl_multi_exec($multi, $running) !== CURLM_OK) break;
            $finished = false;
            while ($info = curl_multi_info_read($multi)) {
                $finished = true;
                $handle = $info['handle'];
                [$key] = $active[spl_object_id($handle)];
                unset($active[spl_object_id($handle)]);
                $code = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
                $data = json_decode((string)curl_multi_getcontent($handle), true);
                $complete = $info['result'] === CURLE_OK;
                curl_multi_remove_handle($multi, $handle);
                $contextChanged = $contextChanged || ($code === 409 && ($data['code'] ?? null) === 'PANEL_CONTEXT_CHANGED');
                $responses[$key] = ['success' => $complete && $code === 200 && is_array($data), 'data' => $data, 'code' => $code];
            }
            if ($contextChanged) break;
            if (!$finished && $active && curl_multi_select($multi, 1.0) === -1) usleep(1000);
        }
        foreach ($active as [, $handle]) curl_multi_remove_handle($multi, $handle);
        curl_multi_close($multi);
        if ($contextChanged) {
            require_once __DIR__.'/PanelShopContext.php';
            PanelShopContext::rejectStaleRequest();
        }
        return $responses;
    }

    /**
     * One bounded call that keeps what TF Buddy answered: the HTTP code (0 = no answer) and the decoded body,
     * errors included. With $decode = false the body stays as received (PDF, CSV). Nothing is ever sent twice.
     */
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        return $this->exchangePayload($method, $endpoint, $body, $timeoutSeconds, $decode, $language);
    }

    /** Raw bytes, with the same session, shop and stale-context protection as JSON writes. */
    public function putImage(string $endpoint, string $bytes, string $mime): array
    {
        if (!in_array($mime, ['image/jpeg', 'image/png'], true)) throw new \InvalidArgumentException('Invalid image type');
        return $this->exchangePayload('PUT', $endpoint, $bytes, 15, true, null, $mime);
    }

    private function exchangePayload(string $method, string $endpoint, array|string|null $body, int $timeoutSeconds,
        bool $decode, ?string $language, string $contentType = 'application/json'): array
    {
        if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) throw new \InvalidArgumentException('Unknown method');
        $headers = $this->getHeaders();
        if ($language !== null) {
            $headers = array_values(array_filter($headers, static fn(string $line): bool => stripos($line, 'Accept-Language:') !== 0));
            $headers[] = 'Accept-Language: ' . $language;
        }
        $ch = curl_init($this->baseUrl . $this->appendShopIdQueryParam($endpoint));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => max(1, $timeoutSeconds)]);
        if ($method !== 'GET' && $body !== null) {
            $headers[] = 'Content-Type: ' . $contentType;
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body === [] ? new \stdClass() : $body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $raw = $this->execute($ch);
        // An answer cut on the way counts as no answer, even when its headers arrived.
        $code = is_string($raw) ? (int)curl_getinfo($ch, CURLINFO_HTTP_CODE) : 0;
        $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        return ['code' => $code, 'type' => $type, 'data' => !is_string($raw) ? null : ($decode ? json_decode($raw, true) : $raw)];
    }

    /** Bounded reminder lookup; existing API calls retain their original behaviour. */
    public function taskReminders(int $shop): array {
        if ($shop < 1) throw new \InvalidArgumentException('Invalid shop');
        return $this->getWithTimeout('/shops/'.$shop.'/task-reminders', true, 5);
    }

    public function invoiceDeliveryChannel(int $invoice): array
    {
        return $this->getWithTimeout("/invoices/$invoice/delivery-channel", true, 35, 'application/json');
    }

    public function peppolArchive(int $invoice, ?int $attempt = null): array
    {
        $path = "/invoices/$invoice/peppol-history";
        return $attempt === null
            ? $this->getWithTimeout($path, true, 15, 'application/json')
            : $this->getWithTimeout("$path/$attempt/xml", false, 30, 'application/xml');
    }

    private function getWithTimeout($endpoint, $decode_json, ?int $timeoutSeconds, ?string $expectedType = null) {
        $endpoint = $this->appendShopIdQueryParam($endpoint);

        $url = $this->baseUrl . $endpoint;

        $headers = $this->getHeaders();
        $ch = curl_init($url);
        $verifyPeppol = str_contains($endpoint, '/peppol') || str_contains($endpoint, 'peppol_identifiers')
            || str_contains($endpoint, '/delivery-channel');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verifyPeppol);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verifyPeppol ? 2 : 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_HEADER, true); // Pobierz nagłówki
        if ($timeoutSeconds !== null) {
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(3, max(1, $timeoutSeconds)));
            curl_setopt($ch, CURLOPT_TIMEOUT, max(1, $timeoutSeconds));
        }

        $result = $this->execute($ch);

        $response_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($expectedType !== null && $response_code >= 200 && $response_code < 300) {
            $type = strtolower(trim(explode(';', (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE))[0]));
            if ($response_code !== 200 || $type !== $expectedType || !is_string($result)) {
                curl_close($ch);
                return ['success'=>false, 'data'=>null, 'code'=>503];
            }
        }
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $header = substr($result, 0, $header_size);
        $body = substr($result, $header_size);
        curl_close($ch);

        $response['data'] = [];
        $response['success'] = false;
        $response['error'] = [];
        $response['filename'] = '';
        $response['code'] = $response_code;

        if($response_code == 200 || $response_code == 201 || $response_code == 204)
        {
            if($decode_json){
                $response['data'] = json_decode($body, true);
            } else {
                $response['data'] = $body;
            }
            $response['success'] = true;

            if (preg_match('/content-disposition\s*:\s*attachment;\s*filename="?([^"]+)"?/i', $header, $matches)) {
                $response['filename'] = $matches[1];
            }

        } else {
            $decoded_data = json_decode($body, true);
            $response['description'] = $decoded_data['description'] ?? null;
            $response['errors'] = is_array($decoded_data['errors'] ?? null) ? $decoded_data['errors'] : [];
        }

        return $response;
    }


    public function postToGetMultiplePDF($endpoint, $data) {
        $url = $this->baseUrl . $endpoint;
        $headers = $this->getHeaders();
        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ['Content-Type: application/json']));
        curl_setopt($ch, CURLOPT_HEADER, true); // Pobierz nagłówki

        $result = $this->execute($ch);


        $response_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $header = substr($result, 0, $header_size);
        $body = substr($result, $header_size);

        curl_close($ch);

        $response['data'] = [];
        $response['success'] = false;
        $response['error'] = [];
        $response['filename'] = '';
        if($response_code == 200 || $response_code == 201 || $response_code == 204)
        {
            $response['data'] = $body;
            $response['success'] = true;

            if (preg_match('/Content-Disposition:.*filename="([^"]+)"/', $header, $matches)) {
                $response['filename'] = $matches[1];
            }

        } else {
            $response['error'] = $response_code;
        }
        return $response;
    }


    /** Dedicated MFA transport; does not change shared endpoint or token handling. */
    public function panelAuth(string $operation, array $data): array
    {
        if (!in_array($operation, ['login','confirm','resend','session','refresh','logout','change-pin','switch-shop'], true)) throw new \InvalidArgumentException('Unknown authentication operation');
        $ch = curl_init($this->baseUrl . '/panel/auth/' . $operation);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>json_encode($data), CURLOPT_HTTPHEADER=>['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2, CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>15]);
        $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        $result=is_string($raw) ? json_decode($raw,true) : null;
        if (!$status || !is_array($result)) return ['status'=>503,'error'=>'PANEL_AUTH_UNAVAILABLE'];
        $result['status']=$status;
        return $result;
    }

    public function login($endpoint, $data) {
        $url = $this->baseUrl . $endpoint;
        $headers = $this->getHeaders();
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ['Content-Type: application/json']));

        $response = $this->execute($ch);

        curl_close($ch);

        return json_decode($response, true);
    }

    public function post($endpoint, $data, ?int $timeoutMs = null) {
        $url = $this->baseUrl . $endpoint;
        $headers = $this->getHeaders();
        $ch = curl_init($url);
        $verifyPeppol = str_contains($endpoint, '/peppol');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verifyPeppol);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verifyPeppol ? 2 : 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ['Content-Type: application/json']));

        // Callers can opt into a bounded timeout; existing requests are unchanged.
        if ($timeoutMs !== null) {
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, $timeoutMs);
            curl_setopt($ch, CURLOPT_TIMEOUT_MS, $timeoutMs);
        }

        $result = $this->execute($ch);

        $response_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $response['message'] = "";
        $response['inserted_id'] = -1;
        $response['success'] = false;
        $response['error'] = [];
        $response['code'] = $response_code;

        if($response_code == 200 || $response_code == 201 || $response_code == 204)
        {
            $decoded_data = json_decode($result, true);
            $response['message'] = $decoded_data['message'] ?? null;
            $response['inserted_id'] = $decoded_data['inserted_id'] ?? null;
            $response['success'] = true;

            // Legacy endpoints wrap payloads in `data`, while the newer API
            // controllers return the aggregate directly. Preserve both shapes.
            $response['data'] = is_array($decoded_data) ? ($decoded_data['data'] ?? $decoded_data) : [];
        } else {
            $decoded_data = json_decode($result, true);
            $response['description'] = $decoded_data['description'] ?? null;
            $response['errors'] = is_array($decoded_data['errors'] ?? null) ? $decoded_data['errors'] : [];
        }

        return $response;
    }

    public function delete($endpoint) {

        $url = $this->baseUrl . $endpoint;
        $headers = $this->getHeaders();


        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");

        $response = $this->execute($ch);

        $response_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded_data = json_decode($response, true);

        if($response_code == 200 || $response_code == 201 || $response_code == 204)
            return ['success' => true, 'message' => "", 'data' => is_array($decoded_data) ? ($decoded_data['data'] ?? $decoded_data) : [], 'code' => $response_code];


        return ['success' => false, 'description' => $decoded_data['description'] ?? null, 'errors' => is_array($decoded_data['errors'] ?? null) ? $decoded_data['errors'] : [], 'code' => $response_code];
    }

    public function put($endpoint, $data) {

        $url = $this->baseUrl . $endpoint;
        $headers = $this->getHeaders();

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ['Content-Type: application/json']));

        $result = $this->execute($ch);

        $response_code = curl_getinfo($ch)['http_code'];
        $transportError = $result === false ? curl_error($ch) : '';
        curl_close($ch);
        $response['message'] = "";
        $response['inserted_id'] = -1;
        $response['success'] = false;
        $response['error'] = [];
        $response['code'] = $response_code;

        if ($response_code == 200 || $response_code == 201 || $response_code == 204) {
            $decoded_data = json_decode($result, true);
            $response['message'] = $decoded_data['message'] ?? null;
            $response['inserted_id'] = $decoded_data['inserted_id'] ?? null;
            $response['success'] = true;
            // See post(): office endpoints return their aggregate directly.
            $response['data'] = is_array($decoded_data) ? ($decoded_data['data'] ?? $decoded_data) : [];
        } else {
            $decoded_data = json_decode($result, true);
            $response['description'] = $decoded_data['description'] ?? ($transportError !== '' ? $transportError : null);
            $response['errors'] = is_array($decoded_data['errors'] ?? null) ? $decoded_data['errors'] : [];
        }

        return $response;
    }

    public function patch($endpoint, $data) {

        $url = $this->baseUrl . $endpoint;
        $headers = $this->getHeaders();

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PATCH");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ['Content-Type: application/json']));

        $result = $this->execute($ch);
        $response_code = curl_getinfo($ch)['http_code'];
        $response['message'] = "";
        $response['inserted_id'] = -1;
        $response['success'] = false;
        $response['error'] = [];
        $response['code'] = $response_code;

        if($response_code == 200 || $response_code == 201 || $response_code == 204)
        {
            $decoded_data = json_decode($result, true);
            $response['message'] = $decoded_data['message'] ?? null;
            $response['inserted_id'] = $decoded_data['inserted_id'] ?? null;
            $response['success'] = true;
            // See post(): office endpoints return their aggregate directly.
            $response['data'] = is_array($decoded_data) ? ($decoded_data['data'] ?? $decoded_data) : [];

        } else {
            $decoded_data = json_decode($result, true);
            $response['description'] = $decoded_data['description'] ?? null;
            $response['message'] = $decoded_data['message'] ?? $decoded_data['description']
                ?? (is_string($decoded_data['error'] ?? null) ? $decoded_data['error'] : null)
                ?? ($decoded_data['error']['message'] ?? '');
            $response['errors'] = is_array($decoded_data['errors'] ?? null) ? $decoded_data['errors'] : [];
        }


        return $response;
    }

    public function postMultipart(string $endpoint, array $fields, array $files = [])
    {
        $url = $this->baseUrl . $endpoint;
        $headers = $this->getHeaders();

        // WAŻNE: nie ustawiaj Content-Type ręcznie na multipart.
        // cURL sam doda boundary.
        $headers = array_filter($headers, fn($h) => stripos($h, 'Content-Type:') !== 0);

        $payload = $fields;

        // Jeśli ktoś podał "goły" $_FILES['attachments'] zamiast ['attachments' => ...], to opakuj
        if (isset($files['name'], $files['tmp_name']) && !isset($files['attachments'])) {
            $files = ['attachments' => $files];
        }

        // pliki: może być single albo multi
        foreach ($files as $fieldName => $fileArr) {
            if (!$fileArr) continue;

            $isMulti = is_array($fileArr['name'] ?? null);

            if (!$isMulti) {
                // SINGLE
                $err = $fileArr['error'] ?? UPLOAD_ERR_NO_FILE;
                if ($err !== UPLOAD_ERR_OK) continue;

                $tmp = $fileArr['tmp_name'] ?? '';
                if (!$tmp || !is_file($tmp)) continue;

                $mime = $fileArr['type'] ?? 'application/octet-stream';
                $name = $fileArr['name'] ?? ('upload_' . time());

                $payload[$fieldName] = new \CURLFile($tmp, $mime, $name);
                continue;
            }

            // MULTI
            $count = count($fileArr['name']);
            for ($i = 0; $i < $count; $i++) {
                $err = $fileArr['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                if ($err !== UPLOAD_ERR_OK) continue;

                $tmp = $fileArr['tmp_name'][$i] ?? '';
                if (!$tmp || !is_file($tmp)) continue;

                $mime = $fileArr['type'][$i] ?? 'application/octet-stream';
                $name = $fileArr['name'][$i] ?? ('upload_' . time() . '_' . $i);

                // ważne: nazwa pola jako tablica: attachments[0], attachments[1]...
                $payload["{$fieldName}[{$i}]"] = new \CURLFile($tmp, $mime, $name);
            }
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $result = $this->execute($ch);

        $response_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $response = [
            'message' => null,
            'inserted_id' => null,
            'success' => false,
            'error' => [],
            'code' => $response_code,
            'description' => null,
        ];

        if ($result === false) {
            $response['description'] = 'cURL error: ' . curl_error($ch);
            curl_close($ch);
            return $response;
        }

        if ($response_code === 200 || $response_code === 201 || $response_code === 204) {
            $decoded_data = json_decode($result, true);
            $response['message'] = $decoded_data['message'] ?? null;
            $response['inserted_id'] = $decoded_data['inserted_id'] ?? null;
            $response['success'] = true;
        } else {
            $decoded_data = json_decode($result, true);
            $response['description'] = $decoded_data['description'] ?? $result;
        }

        curl_close($ch);
        return $response;
    }
}
