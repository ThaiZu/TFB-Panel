<?php
/**
 * A small IMAP server for the protocol tests: php imap-server.php <port> <log file>
 *
 * One folder « INBOX » with one e-mail (uid 7), « INBOX.Envoy&AOk-s » and « INBOX.Trash ». It knows neither MOVE nor
 * UIDPLUS, sends the e-mail as a literal, and writes every command it receives to the log file.
 * A third argument changes it: « roles », folders of which one announces what it is for; « reset », the line is cut after the password.
 * The password « wrong » is refused; « down » answers that the service is not available.
 */
[, $port, $log] = $argv; $mode = $argv[3] ?? '';
$server = stream_socket_server('tcp://127.0.0.1:' . (int) $port, $errno, $error);
if (!$server) { fwrite(STDERR, $error); exit(1); }
echo substr(strrchr(stream_socket_get_name($server, false), ':'), 1), "\n";
$mail = "Subject: Tarte (30 parts)\r\nFrom: a@b.be\r\n\r\nA line with \"quotes\", (brackets) and {12}\r\nA7 OK not the end\r\n";
while ($line = @stream_socket_accept($server, -1)) {
    $say = static fn (string $text) => @fwrite($line, $text . "\r\n");
    $say('* OK test');
    while (($command = fgets($line)) !== false) {
        while (preg_match('/\{(\d+)(\+?)\}\r\n$/', $command, $m)) {
            if ($m[2] === '') { $say('+ go'); }
            $literal = '';
            while (strlen($literal) < (int) $m[1]) { $literal .= fread($line, (int) $m[1] - strlen($literal)); }
            $command .= $literal . fgets($line);
        }
        file_put_contents($log, json_encode($command) . "\n", FILE_APPEND);
        [$tag, $rest] = explode(' ', rtrim($command, "\r\n"), 2) + [1 => ''];
        if (str_starts_with($rest, 'LOGIN')) {
            if (str_ends_with($rest, 'wrong')) { $say("$tag NO [AUTHENTICATIONFAILED] no wrong"); continue; }
            if (str_ends_with($rest, 'down')) { $say("$tag NO [UNAVAILABLE] later"); continue; }
            $say("$tag OK [CAPABILITY IMAP4rev1" . (['uidplus' => ' UIDPLUS', 'move' => ' UIDPLUS MOVE', 'sort' => ' SORT'][$mode] ?? '') . "] in");
            // Closed with a command still unread: the other side sees a reset.
            if ($mode === 'reset') { $read = [$line]; $none = null; stream_select($read, $none, $none, 5); break; }
        } elseif (str_starts_with($rest, 'LIST') && $mode === 'roles') {
            $say("* LIST () \".\" \"Sent 2019\"\r\n* LIST () \".\" \"Archives 2020\"\r\n* LIST () \".\" Archives\r\n* LIST () \".\" Sent\r\n* LIST (\\Sent) \".\" Verzonden\r\n$tag OK");
        } elseif (str_starts_with($rest, 'LIST')) {
            $say("* LIST (\\HasNoChildren) \".\" INBOX\r\n* LIST () \".\" \"INBOX.Envoy&AOk-s\"\r\n* LIST () \".\" INBOX.Trash\r\n* LIST (\\Noselect) \".\" INBOX.x\r\n$tag OK");
        } elseif (str_starts_with($rest, 'SELECT')) {
            $say("* 1 EXISTS\r\n* OK [UIDVALIDITY 5] ok\r\n$tag OK [READ-WRITE] ok");
        } elseif (str_starts_with($rest, 'UID SORT')) {
            $say("* SORT 9 12 7\r\n$tag OK");
        } elseif (str_starts_with($rest, 'UID COPY') && $mode === 'uidplus') {
            $say("$tag OK [COPYUID 5 7,9:10 41:42,45] done");
        } elseif (str_starts_with($rest, 'UID MOVE')) {
            $say("* OK [COPYUID 5 7,9:10 41:42,45] moved\r\n* 1 EXPUNGE\r\n$tag OK done");
        } elseif (str_starts_with($rest, 'UID SEARCH')) {
            $say("* SEARCH 7\r\n$tag OK");
        } elseif (str_starts_with($rest, 'UID FETCH')) {
            $say('* 1 FETCH (UID 7 FLAGS (\Seen) BODY[] {' . strlen($mail) . "}\r\n" . $mail . ")\r\n" . ($mode === 'aside' ? "* 1 FETCH (UID 7 FLAGS ())\r\n" : '') . "$tag OK");
        } else {
            $say("$tag OK");
        }
        if ($rest === 'LOGOUT') { break; }
    }
    fclose($line);
}
