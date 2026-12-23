<?php
namespace App\Core;

/**
 * Gửi email qua SMTP (AUTH LOGIN, STARTTLS/SSL). Nếu chưa cấu hình MAIL_HOST,
 * email được ghi vào storage/logs/mail.log để kiểm thử trong môi trường phát triển.
 */
class Mailer
{
    /** @return bool true nếu đã gửi qua SMTP; false nếu chỉ ghi log hoặc gửi thất bại. */
    public static function send(string $to, string $subject, string $body): bool
    {
        $c = Config::get('app.mail');
        if (($c['host'] ?? '') === '') {
            self::log("[LOG-ONLY] To: $to | Subject: $subject\n$body\n");
            return false;
        }
        try {
            self::smtp($c, $to, $subject, $body);
            return true;
        } catch (\Throwable $e) {
            error_log('Mailer error: ' . $e->getMessage());
            self::log("[FAILED] To: $to | Subject: $subject | " . $e->getMessage() . "\n");
            return false;
        }
    }

    private static function log(string $text): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/mail.log', '[' . date('Y-m-d H:i:s') . '] ' . $text . "\n", FILE_APPEND | LOCK_EX);
    }

    private static function smtp(array $c, string $to, string $subject, string $body): void
    {
        $host = ($c['encryption'] === 'ssl' ? 'ssl://' : '') . $c['host'];
        $fp = @stream_socket_client($host . ':' . $c['port'], $errno, $errstr, 10);
        if (!$fp) {
            throw new \RuntimeException("SMTP connect failed: $errstr");
        }
        stream_set_timeout($fp, 10);
        $read = function () use ($fp): string {
            $out = '';
            while (($line = fgets($fp, 515)) !== false) {
                $out .= $line;
                if (strlen($line) < 4 || $line[3] === ' ') break;
            }
            return $out;
        };
        $cmd = function (string $line, string $expect) use ($fp, $read): string {
            fwrite($fp, $line . "\r\n");
            $resp = $read();
            if (strpos($resp, $expect) !== 0) {
                throw new \RuntimeException("SMTP unexpected response to command: " . trim($resp));
            }
            return $resp;
        };
        $greet = $read();
        if (strpos($greet, '220') !== 0) throw new \RuntimeException('SMTP greeting failed');
        $cmd('EHLO localhost', '250');
        if ($c['encryption'] === 'tls') {
            $cmd('STARTTLS', '220');
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('STARTTLS failed');
            }
            $cmd('EHLO localhost', '250');
        }
        if ($c['username'] !== '') {
            $cmd('AUTH LOGIN', '334');
            $cmd(base64_encode($c['username']), '334');
            $cmd(base64_encode($c['password']), '235');
        }
        $from = preg_replace('/[\r\n]/', '', $c['from']);
        $cmd("MAIL FROM:<$from>", '250');
        $cmd('RCPT TO:<' . preg_replace('/[\r\n<>]/', '', $to) . '>', '250');
        $cmd('DATA', '354');
        $headers = [
            'From: =?UTF-8?B?' . base64_encode($c['from_name']) . "?= <$from>",
            'To: <' . preg_replace('/[\r\n<>]/', '', $to) . '>',
            'Subject: =?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], ' ', $subject)) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            'Date: ' . date('r'),
        ];
        $data = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body));
        fwrite($fp, $data . "\r\n.\r\n");
        $resp = $read();
        if (strpos($resp, '250') !== 0) throw new \RuntimeException('SMTP DATA rejected: ' . trim($resp));
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
    }
}
