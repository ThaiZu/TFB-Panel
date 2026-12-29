<?php
/**
 * A small SMTP server for the mailbox tests: php smtp-server.php <port> <mode> [directory of the stored messages]
 *
 * ok       accepts the message
 * drop     closes the line after the final dot, without an answer
 * cut      closes the line in the middle of the answer after the final dot
 * early    closes the line while the message is still being written
 * leave    closes the line before the recipients
 * refuse   answers 550 to the final dot
 * partial  refuses the second recipient
 * busy     answers 454 to the password (nothing wrong with the password itself)
 * The password « wrong » is always refused. With port 0 the free port chosen is printed on the first line.
 */
[, $port, $mode] = $argv + [1 => '0', 2 => 'ok'];
$directory = $argv[3] ?? null;
$server = stream_socket_server('tcp://127.0.0.1:' . (int) $port, $errno, $error);
if (!$server) { fwrite(STDERR, $error); exit(1); }
echo substr(strrchr(stream_socket_get_name($server, false), ':'), 1), "\n";
$number = 0;
while ($line = @stream_socket_accept($server, -1)) {
    $say = static fn (string $text) => @fwrite($line, $text . "\r\n");
    $recipients = 0;
    $say('220 test');
    while (($command = fgets($line)) !== false) {
        $verb = strtoupper(substr($command, 0, 4));
        if ($verb === 'EHLO') { $say("250-test\r\n250 AUTH LOGIN"); }
        elseif ($verb === 'AUTH') {
            $say('334 VXNlcm5hbWU6'); fgets($line);
            $say('334 UGFzc3dvcmQ6'); $password = base64_decode(trim((string) fgets($line)));
            // A careless server that repeats what it received: it must not reach a message of the Panel.
            $say($mode === 'busy' ? '454 later ' . $password : ($password === 'wrong' ? '535 refused ' . $password : '235 ok'));
        }
        elseif ($verb === 'MAIL') { $say('250 ok'); if ($mode === 'leave') { break; } }
        elseif ($verb === 'RCPT') { $say(++$recipients === 2 && $mode === 'partial' ? '550 unknown' : '250 ok'); }
        elseif ($verb === 'DATA') {
            $say('354 go');
            if ($mode === 'early') { fread($line, 1000); break; }
            $message = '';
            while (($text = fgets($line)) !== false && $text !== ".\r\n") { $message .= $text; }
            if ($mode === 'drop') { break; }
            if ($mode === 'cut') { fwrite($line, '25'); break; }
            if ($mode === 'refuse') { $say('550 no'); continue; }
            $number++;
            if ($directory !== null) { file_put_contents($directory . '/' . $number . '.eml', $message); }
            $say('250 stored');
        }
        elseif ($verb === 'QUIT') { $say('221 bye'); break; }
        else { $say('250 ok'); }
    }
    fclose($line);
}
