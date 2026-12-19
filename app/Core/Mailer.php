<?php
declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Envio de e-mail (config/mail.php). Sem dependências externas.
 *  driver 'log'  → grava em storage/logs/mail.log (desenvolvimento; o ficheiro contém as ligações!)
 *  driver 'smtp' → SMTP com STARTTLS ('tls'), SSL implícito ('ssl') ou sem cifra (só testes locais).
 * Nunca lança excepções: devolve false e regista o erro (sem credenciais) no log de erros do PHP.
 */
final class Mailer
{
    public static function send(string $toEmail, string $toName, string $subject, string $html, string $text): bool
    {
        try {
            $message = self::buildMessage($toEmail, $toName, $subject, $html, $text);
            $driver  = (string) config('mail.driver', 'log');

            match ($driver) {
                'smtp'  => self::sendSmtp($toEmail, $message),
                'log'   => self::writeLog($toEmail, $subject, $text),
                default => throw new RuntimeException("Driver de e-mail desconhecido: {$driver}"),
            };
            return true;
        } catch (Throwable $e) {
            error_log('Mailer: ' . $e->getMessage());
            return false;
        }
    }

    /** Mensagem MIME completa (texto + HTML, UTF-8). Pública para poder ser testada. */
    public static function buildMessage(string $toEmail, string $toName, string $subject, string $html, string $text): string
    {
        $fromEmail = (string) config('mail.from_address', '');
        $fromName  = (string) config('mail.from_name', '');

        foreach ([$toEmail, $fromEmail] as $address) {
            if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Endereço de e-mail inválido.');
            }
        }

        $boundary = 'b_' . bin2hex(random_bytes(12));
        $domain   = substr(strrchr($fromEmail, '@'), 1);

        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::address($fromEmail, $fromName),
            'To: ' . self::address($toEmail, $toName),
            'Subject: ' . self::encodeHeader($subject),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
        ];

        $part = static fn (string $type, string $body): string =>
            "--{$boundary}\r\nContent-Type: {$type}; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode(str_replace(["\r\n", "\r"], "\n", $body)), 76, "\r\n");

        return implode("\r\n", $headers) . "\r\n\r\n"
            . $part('text/plain', $text)
            . $part('text/html', $html)
            . "--{$boundary}--\r\n";
    }

    // ------------------------------------------------------------------ Cabeçalhos

    /** Remove quebras de linha (impede injecção de cabeçalhos) e codifica se tiver acentos. */
    private static function encodeHeader(string $value): string
    {
        $value = trim(preg_replace('/[\r\n\0]+/', ' ', $value));
        if (preg_match('/^[\x20-\x7E]*$/', $value)) {
            return $value;
        }
        $words = [];
        foreach (mb_str_split($value, 18) as $chunk) {
            $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
        }
        return implode("\r\n ", $words);
    }

    private static function address(string $email, string $name): string
    {
        $name = trim(preg_replace('/[\r\n\0]+/', ' ', $name));
        if ($name === '') {
            return "<{$email}>";
        }
        $encoded = self::encodeHeader($name);
        if ($encoded === $name) {
            $encoded = '"' . addcslashes($name, "\"\\") . '"';
        }
        return "{$encoded} <{$email}>";
    }

    // ------------------------------------------------------------------ Drivers

    private static function writeLog(string $to, string $subject, string $text): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $entry = '=== ' . date('Y-m-d H:i:s') . " ===\nPara: {$to}\nAssunto: {$subject}\n\n{$text}\n\n";
        if (file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Não foi possível escrever em storage/logs/mail.log.');
        }
    }

    private static function sendSmtp(string $to, string $message): void
    {
        $cfg     = (array) config('mail.smtp', []);
        $host    = (string) ($cfg['host'] ?? '');
        $port    = (int) ($cfg['port'] ?? 587);
        $enc     = (string) ($cfg['encryption'] ?? 'tls');
        $timeout = max(3, (int) ($cfg['timeout'] ?? 15));
        $verify  = (bool) ($cfg['verify_peer'] ?? true);
        $from    = (string) config('mail.from_address');

        if ($host === '') {
            throw new RuntimeException('SMTP: servidor não configurado (mail.smtp.host).');
        }

        $context = stream_context_create(['ssl' => [
            'verify_peer' => $verify, 'verify_peer_name' => $verify, 'allow_self_signed' => !$verify, 'peer_name' => $host,
        ]]);
        $fp = @stream_socket_client(($enc === 'ssl' ? 'ssl://' : 'tcp://') . "{$host}:{$port}", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$fp) {
            throw new RuntimeException("SMTP: não foi possível ligar a {$host}:{$port} ({$errno}) {$errstr}");
        }
        stream_set_timeout($fp, $timeout);

        try {
            self::expect($fp, [220], 'ligação');
            self::command($fp, 'EHLO localhost', [250], 'EHLO');

            if ($enc === 'tls') {
                self::command($fp, 'STARTTLS', [220], 'STARTTLS');
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('SMTP: falha ao activar TLS (certificado inválido ou servidor sem suporte).');
                }
                self::command($fp, 'EHLO localhost', [250], 'EHLO');
            }

            if (($cfg['username'] ?? '') !== '') {
                self::command($fp, 'AUTH LOGIN', [334], 'AUTH');
                self::command($fp, base64_encode((string) $cfg['username']), [334], 'AUTH');
                self::command($fp, base64_encode((string) ($cfg['password'] ?? '')), [235], 'AUTH'); // nunca vai para mensagens de erro
            }

            self::command($fp, "MAIL FROM:<{$from}>", [250], 'MAIL FROM');
            self::command($fp, "RCPT TO:<{$to}>", [250, 251], 'RCPT TO');
            self::command($fp, 'DATA', [354], 'DATA');

            $body = preg_replace('/^\./m', '..', $message);       // dot-stuffing
            fwrite($fp, rtrim($body, "\r\n") . "\r\n.\r\n");
            self::expect($fp, [250], 'envio da mensagem');
            @fwrite($fp, "QUIT\r\n");
        } finally {
            fclose($fp);
        }
    }

    private static function command($fp, string $line, array $codes, string $what): void
    {
        if (@fwrite($fp, $line . "\r\n") === false) {
            throw new RuntimeException("SMTP: ligação perdida em {$what}.");
        }
        self::expect($fp, $codes, $what);
    }

    private static function expect($fp, array $codes, string $what): void
    {
        $first = null;
        do {
            $line = fgets($fp, 515);
            if ($line === false) {
                throw new RuntimeException("SMTP: sem resposta do servidor em {$what}.");
            }
            $first ??= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int) substr($first, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new RuntimeException("SMTP: resposta inesperada ({$code}) em {$what}.");
        }
    }
}
