<?php
/** The key of the mailbox made on the server by the deployment: scripts/mailbox-key.sh against a local mail server (TLS), then read by the Panel. */
declare(strict_types=1);
$root = dirname(__DIR__, 2);
require_once $root . '/core/MailboxCookie.php';
use App\User\Core\MailboxCookie;
$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { if (!$ok) throw new RuntimeException('FAIL: ' . $what); $checks++; };

$panel = sys_get_temp_dir() . '/mailbox-key-' . bin2hex(random_bytes(4));
mkdir($panel . '/config', 0755, true);
file_put_contents($panel . '/config/assistant_knowledge.json', '{}'); chmod($panel . '/config/assistant_knowledge.json', 0640);
$file = $panel . '/config/mailbox-key.php';
$servers = [];
try {
    exec('openssl req -x509 -newkey rsa:2048 -nodes -days 2 -subj /CN=localhost -addext subjectAltName=DNS:localhost -keyout ' . "$panel/k.pem -out $panel/c.pem 2>/dev/null");
    $ports = [];
    foreach ([0, 1] as $i) {
        $s = stream_socket_server('tcp://127.0.0.1:0'); $ports[$i] = (int) substr(strrchr(stream_socket_get_name($s, false), ':'), 1); fclose($s);
        $servers[] = proc_open(['openssl', 's_server', '-quiet', '-accept', '127.0.0.1:' . $ports[$i], '-cert', "$panel/c.pem", '-key', "$panel/k.pem"], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pipes[$i]);
    }
    foreach ($ports as $port) { for ($i = 0; $i < 100 && !($c = @fsockopen('127.0.0.1', $port)); $i++) usleep(30000); fclose($c); }
    $run = static function (array $ports, string $ca) use ($panel, $root): string {
        exec("SSL_CERT_FILE=$ca bash -s -- $panel localhost " . implode(' ', $ports) . " < $root/scripts/mailbox-key.sh 2>&1", $lines, $code);
        if ($code !== 0) throw new RuntimeException("FAIL: the deployment goes on ($code): " . implode("\n", $lines));
        return implode("\n", $lines);
    };

    $said = $run([$ports[0], 1], "$panel/c.pem");
    $check(!file_exists($file) && str_contains($said, '::warning::') && str_contains($said, 'localhost:1'), 'One port closed: no key, and it says which: ' . $said);
    $said = $run($ports, '/dev/null');
    $check(!file_exists($file) && str_contains($said, '::warning::'), 'A mail server that cannot prove its name: no key');
    MailboxCookie::$file = $file; putenv('PANEL_MAILBOX_KEY'); unset($_ENV['PANEL_MAILBOX_KEY']);
    $check(!MailboxCookie::available(), 'Without the file the mailbox stays closed');

    $said = $run($ports, "$panel/c.pem");
    $check(is_file($file) && MailboxCookie::available(), 'Reachable: the key is made and the Panel reads it: ' . $said);
    $made = file_get_contents($file); $key = include $file;
    $check(strlen(base64_decode($key, true)) === 32 && !str_contains($said, $key), 'Thirty-two bytes, never printed');
    $check((fileperms($file) & 0777) === 0640, 'With the rights of its neighbours');
    $check(trim((string) shell_exec('php ' . escapeshellarg($file))) === '', 'Asked by its address it would show nothing');
    $check(count(glob($panel . '/config/{,.}mailbox-key*', GLOB_BRACE)) === 1, 'Nothing else is left behind');

    $run($ports, "$panel/c.pem"); $check(file_get_contents($file) === $made, 'The next deployments keep it');
    $said = $run([$ports[0], 1], "$panel/c.pem"); $check(file_get_contents($file) === $made && str_contains($said, '::warning::'), 'So does a mail server that is away');

    putenv('PANEL_MAILBOX_KEY=broken'); ini_set('error_log', '/dev/null');
    $check(!MailboxCookie::available(), 'The key of the server settings comes first, even badly written'); putenv('PANEL_MAILBOX_KEY');
    chmod($file, 0); if (function_exists('posix_geteuid') && posix_geteuid() !== 0) $check(!MailboxCookie::available(), 'A file that cannot be read keeps it closed');
    chmod($file, 0640); file_put_contents($file, '<?php return [];'); $check(!MailboxCookie::available(), 'So does anything else than a key');
} finally {
    foreach ($servers as $p) { proc_terminate($p); proc_close($p); }
    exec('rm -rf ' . escapeshellarg($panel));
}
foreach (['deploy-test' => 'test-tfbuddy', 'deploy-production' => 'tfbuddy'] as $name => $app) {
    $yml = file_get_contents("$root/.github/workflows/$name.yml");
    $check(str_contains($yml, "bash -s -- /opt/tfbuddy/apps/$app/panel' < scripts/mailbox-key.sh"), "$name makes the key of its own server");
}
exec('cd ' . escapeshellarg($root) . ' && git check-ignore -q config/mailbox-key.php', $none, $ignored); $check($ignored === 0, 'Never in the repository');
$check(str_contains(file_get_contents($root . '/public/health.php'), 'X-Panel-Mailbox'), 'The health page says whether the mailbox is on');
echo "MailboxKey: OK ($checks checks)\n";
