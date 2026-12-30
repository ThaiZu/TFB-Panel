<?php
declare(strict_types=1);

/** Stand-in for the private API in the isolated Panel browser and contract fixtures. */
trait FakeFooterApi
{
    public array $footerCalls = [];
    public int $footerError = 0;
    public bool $failSettingsWrite = false;
    public int $imageError = 0;

    private function footerRequest(string $method, string $path, ?array $body = null, ?string $bytes = null): array
    {
        $this->footerCalls[] = [$method, $path, $body];
        if (!preg_match('~^/shops/([1-9]\d*)/email-footer(?:/images/(logo|ruby|apricot))?$~D', $path, $m)) {
            throw new \LogicException('Unexpected endpoint');
        }
        $folder = getenv('PANEL_FOOTER_FOLDER');
        if (!$folder || !is_dir($folder) || $this->footerError) {
            return ['code' => $this->footerError ?: 503, 'data' => null, 'type' => 'application/json'];
        }
        $base = "$folder/api-$m[1]";
        $state = json_decode((string) @file_get_contents("$base.json"), true) ?? [
            'enabled' => array_fill_keys(['confirmations','offers','invoices','reminders'], false),
            'reglages' => [], 'configured' => false,
        ];
        $state['images'] = [];
        foreach (['logo','ruby','apricot'] as $slot) {
            $size = @getimagesize("$base-$slot");
            $state['images'][$slot] = $size ? ['mime'=>$size['mime'], 'width'=>$size[0], 'height'=>$size[1], 'version'=>hash_file('sha256', "$base-$slot")] : null;
        }
        if (isset($m[2])) {
            $file = "$base-$m[2]";
            if ($this->imageError) { return ['code'=>$this->imageError, 'data'=>null, 'type'=>'application/json']; }
            if ($method === 'DELETE') {
                @unlink($file);
                return ['code'=>204, 'data'=>null];
            }
            if ($method === 'PUT') {
                file_put_contents($file, $bytes);
                $size = getimagesizefromstring($bytes);
                return ['code'=>200, 'data'=>['mime'=>$size['mime'], 'width'=>$size[0], 'height'=>$size[1]]];
            }
            $type = $state['images'][$m[2]]['mime'] ?? '';
            return ['code'=>$type ? 200 : 404, 'type'=>$type, 'data'=>$type ? file_get_contents($file) : null];
        }
        if ($method === 'PUT') {
            if ($this->failSettingsWrite) { return ['code'=>0, 'data'=>null]; }
            if (array_keys($body) !== ['enabled', 'reglages']) { throw new \LogicException('Unexpected settings'); }
            $state = $body + ['configured'=>true] + $state;
            file_put_contents("$base.json", json_encode($state));
        }
        return ['code'=>200, 'data'=>$state];
    }

    public function putImage(string $endpoint, string $bytes, string $mime): array
    {
        if (getimagesizefromstring($bytes)['mime'] !== $mime) { throw new \LogicException('Wrong MIME type'); }
        return $this->footerRequest('PUT', $endpoint, null, $bytes);
    }
}
