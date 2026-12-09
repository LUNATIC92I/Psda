<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Mailer with two drivers:
 *  - "log": writes the message to storage/mail (development, demo)
 *  - "smtp": native SMTP client (STARTTLS / SSL, AUTH LOGIN)
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool
    {
        $from = (string) Env::get('MAIL_FROM_ADDRESS', 'no-reply@psda.local');
        $fromName = (string) Env::get('MAIL_FROM_NAME', 'PSDA Secrétariat académique');
        $html = View::partial('documents/email', ['subject' => $subject, 'body' => $htmlBody]);
        $text = $textBody ?? trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], "\n", $htmlBody)), ENT_QUOTES, 'UTF-8'));
        $boundary = 'psda_' . bin2hex(random_bytes(8));
        $headers = [
            'From' => self::encode($fromName) . " <$from>",
            'To' => $to,
            'Subject' => self::encode($subject),
            'Date' => date('r'),
            'Message-ID' => '<' . bin2hex(random_bytes(12)) . '@' . (parse_url((string) Env::get('APP_URL', 'http://psda.local'), PHP_URL_HOST) ?: 'psda.local') . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => "multipart/alternative; boundary=\"$boundary\"",
        ];
        $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text))
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html))
            . "--$boundary--\r\n";
        $raw = '';
        foreach ($headers as $k => $v) {
            $raw .= "$k: $v\r\n";
        }
        $raw .= "\r\n" . $body;

        $driver = (string) Env::get('MAIL_DRIVER', 'log');
        try {
            if ($driver === 'smtp') {
                self::smtp($from, $to, $raw);
            } else {
                $file = APP_ROOT . '/storage/mail/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.eml';
                file_put_contents($file, $raw);
            }
            Logger::info('mail sent', ['to' => self::mask($to), 'subject' => $subject, 'driver' => $driver]);
            return true;
        } catch (\Throwable $e) {
            Logger::error('mail failure: ' . $e->getMessage(), ['to' => self::mask($to)]);
            return false;
        }
    }

    private static function encode(string $s): string
    {
        return '=?UTF-8?B?' . base64_encode($s) . '?=';
    }

    private static function mask(string $email): string
    {
        return preg_replace('/^(.).*(@.*)$/', '$1***$2', $email) ?? '***';
    }

    private static function smtp(string $from, string $to, string $raw): void
    {
        $host = (string) Env::get('MAIL_HOST');
        $port = (int) Env::get('MAIL_PORT', 587);
        $enc = (string) Env::get('MAIL_ENCRYPTION', 'tls');
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $fp = stream_socket_client($remote, $errno, $errstr, 15);
        if (!$fp) {
            throw new \RuntimeException("SMTP connect failed: $errstr");
        }
        stream_set_timeout($fp, 15);
        $read = function () use ($fp): string {
            $data = '';
            while (($line = fgets($fp, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $cmd = function (string $c, array $expect) use ($fp, $read): string {
            fwrite($fp, $c . "\r\n");
            $r = $read();
            if (!in_array((int) substr($r, 0, 3), $expect, true)) {
                throw new \RuntimeException('SMTP error: ' . trim($r));
            }
            return $r;
        };
        $read();
        $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
        $cmd($ehlo, [250]);
        if ($enc === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new \RuntimeException('STARTTLS failed');
            }
            $cmd($ehlo, [250]);
        }
        if ($user = Env::get('MAIL_USERNAME')) {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode((string) $user), [334]);
            $cmd(base64_encode((string) Env::get('MAIL_PASSWORD', '')), [235]);
        }
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $cmd(preg_replace('/^\./m', '..', $raw) . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($fp);
    }
}
