<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use RuntimeException;

/**
 * Dependency-free mailer for shared hosting.
 * Drivers: 'smtp' (implicit TLS on 465 or STARTTLS on 587, AUTH LOGIN), 'mail' (PHP mail()), 'log' (file).
 * Credentials come only from config/config.php.
 */
final class Mailer
{
    /** @return string driver used ('smtp'|'mail'|'log') */
    public function send(string $to, string $subject, string $html, string $text, ?string $replyTo = null): string
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid recipient address.');
        }
        $driver = (string) Config::get('mail.driver', 'log');
        $fromEmail = (string) Config::get('mail.from_email');
        $fromName = (string) (Config::get('mail.from_name') ?: Settings::get('business_name'));
        $fromName = trim(str_replace('[Placeholder]', '', $fromName));

        $boundary = 'b' . bin2hex(random_bytes(12));
        $headers = [
            'Date' => date('r'),
            'From' => $this->encodeName($fromName) . " <{$fromEmail}>",
            'To' => $to,
            'Subject' => $this->encodeHeader($subject),
            'Message-ID' => '<' . bin2hex(random_bytes(16)) . '@' . (parse_url((string) Config::get('app.url'), PHP_URL_HOST) ?: 'localhost') . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => "multipart/alternative; boundary=\"{$boundary}\"",
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers['Reply-To'] = $replyTo;
        }

        $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
            . quoted_printable_encode($text) . "\r\n"
            . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
            . quoted_printable_encode($html) . "\r\n--{$boundary}--\r\n";

        switch ($driver) {
            case 'smtp':
                $this->sendSmtp($fromEmail, $to, $headers, $body);
                return 'smtp';
            case 'mail':
                $h = $headers;
                unset($h['To'], $h['Subject']);
                $headerStr = implode("\r\n", array_map(static fn ($k, $v) => "$k: $v", array_keys($h), $h));
                if (!mail($to, $headers['Subject'], $body, $headerStr, '-f' . $fromEmail)) {
                    throw new RuntimeException('PHP mail() reported a failure.');
                }
                return 'mail';
            default:
                $dir = APP_ROOT . '/storage/logs';
                @file_put_contents(
                    $dir . '/mail.log',
                    str_repeat('=', 70) . "\nTo: $to\nSubject: $subject\nDate: " . date('c') . "\n\n$text\n\n",
                    FILE_APPEND | LOCK_EX
                );
                return 'log';
        }
    }

    private function sendSmtp(string $from, string $to, array $headers, string $body): void
    {
        $host = (string) Config::get('mail.host');
        $port = (int) Config::get('mail.port', 465);
        $enc = (string) Config::get('mail.encryption', 'ssl');
        $timeout = (int) Config::get('mail.timeout', 15);

        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new RuntimeException("Could not connect to the mail server ($errstr).");
        }
        stream_set_timeout($socket, $timeout);

        try {
            $this->expect($socket, 220);
            $ehloHost = parse_url((string) Config::get('app.url'), PHP_URL_HOST) ?: 'localhost';
            $this->cmd($socket, "EHLO {$ehloHost}", 250);
            if ($enc === 'tls') {
                $this->cmd($socket, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new RuntimeException('Could not start TLS with the mail server.');
                }
                $this->cmd($socket, "EHLO {$ehloHost}", 250);
            }
            $user = (string) Config::get('mail.username');
            if ($user !== '') {
                $this->cmd($socket, 'AUTH LOGIN', 334);
                $this->cmd($socket, base64_encode($user), 334);
                $this->cmd($socket, base64_encode((string) Config::get('mail.password')), 235, true);
            }
            $this->cmd($socket, "MAIL FROM:<{$from}>", 250);
            $this->cmd($socket, "RCPT TO:<{$to}>", [250, 251]);
            $this->cmd($socket, 'DATA', 354);

            $head = '';
            foreach ($headers as $k => $v) {
                $head .= "$k: $v\r\n";
            }
            // Dot-stuffing per RFC 5321.
            $data = preg_replace('/^\./m', '..', $head . "\r\n" . $body);
            fwrite($socket, $data . "\r\n.\r\n");
            $this->expect($socket, 250);
            $this->cmd($socket, 'QUIT', 221);
        } finally {
            fclose($socket);
        }
    }

    /** @param int|int[] $codes */
    private function cmd($socket, string $command, int|array $codes, bool $secret = false): string
    {
        fwrite($socket, $command . "\r\n");
        try {
            return $this->expect($socket, $codes);
        } catch (RuntimeException $e) {
            throw new RuntimeException(($secret ? 'AUTH' : strtok($command, ' ')) . ' failed: ' . $e->getMessage());
        }
    }

    private function expect($socket, int|array $codes): string
    {
        $codes = (array) $codes;
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new RuntimeException('SMTP error ' . trim(mb_substr($response, 0, 200)));
        }
        return $response;
    }

    private function encodeHeader(string $value): string
    {
        return preg_match('/[^\x20-\x7e]/', $value) ? '=?UTF-8?B?' . base64_encode($value) . '?=' : $value;
    }

    private function encodeName(string $name): string
    {
        $name = str_replace(["\r", "\n", '"'], '', $name);
        return preg_match('/[^\x20-\x7e]/', $name) ? $this->encodeHeader($name) : '"' . $name . '"';
    }
}
