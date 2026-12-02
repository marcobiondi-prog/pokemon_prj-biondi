<?php

namespace App;

/**
 * Lightweight, zero-dependency pure-PHP SMTP client supporting:
 * - Implicit SSL/TLS (e.g. smtp.gmail.com:465)
 * - Explicit STARTTLS (e.g. smtp.gmail.com:587)
 * - AUTH LOGIN with UTF-8 Base64 headers and multipart HTML + plain text body
 */
class SmtpMailer
{
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (require __DIR__ . '/../config/mail.php');
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function isConfigured(): bool
    {
        return !empty($this->config['enabled'])
            && trim((string) ($this->config['host'] ?? '')) !== ''
            && trim((string) ($this->config['username'] ?? '')) !== ''
            && trim((string) ($this->config['password'] ?? '')) !== '';
    }

    /**
     * Send a real email via SMTP.
     *
     * @return array{ok: bool, status: string, error: string}
     */
    public function send(
        string $toEmail,
        string $subject,
        string $plainBody,
        ?string $htmlBody = null,
        ?string $replyToEmail = null,
        ?string $replyToName = null
    ): array {
        if (!$this->isConfigured()) {
            return [
                'ok'     => false,
                'status' => 'not_configured',
                'error'  => 'SMTP non ancora configurato (inserisci email e Password per le app in PokéMail → ⚙️ SMTP).',
            ];
        }

        $toEmail = trim($toEmail);
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'status' => 'failed', 'error' => 'Indirizzo destinatario non valido.'];
        }

        $host = trim((string) $this->config['host']);
        $port = (int) ($this->config['port'] ?: 465);
        $encryption = strtolower(trim((string) ($this->config['encryption'] ?? 'ssl')));
        $username = trim((string) $this->config['username']);
        // Strip all whitespace (including Google's non-breaking spaces) from App Passwords
        $password = preg_replace('/\s+/u', '', trim((string) $this->config['password'])) ?? '';
        $fromEmail = trim((string) ($this->config['from_email'] ?: $username));
        $fromName = trim((string) ($this->config['from_name'] ?: 'PokéChallenge Arena'));
        $timeout = max(5, (int) ($this->config['timeout'] ?? 12));

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            return [
                'ok'     => false,
                'status' => 'failed',
                'error'  => "Connessione SMTP fallita ({$host}:{$port}): {$errstr} [{$errno}]",
            ];
        }

        stream_set_timeout($socket, $timeout);

        try {
            $this->expectCode($socket, [220]);

            $ehloHost = preg_replace('/[^a-zA-Z0-9.-]/', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
            $this->writeCmd($socket, "EHLO {$ehloHost}");
            $this->expectCode($socket, [250]);

            if ($encryption === 'tls') {
                $this->writeCmd($socket, 'STARTTLS');
                $this->expectCode($socket, [220]);
                $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if (!$cryptoOk) {
                    throw new \RuntimeException('Negoziazione STARTTLS fallita.');
                }
                $this->writeCmd($socket, "EHLO {$ehloHost}");
                $this->expectCode($socket, [250]);
            }

            // AUTH LOGIN
            $this->writeCmd($socket, 'AUTH LOGIN');
            $this->expectCode($socket, [334]);
            $this->writeCmd($socket, base64_encode($username));
            $this->expectCode($socket, [334]);
            $this->writeCmd($socket, base64_encode($password));
            $this->expectCode($socket, [235]);

            // Envelope
            $this->writeCmd($socket, "MAIL FROM:<{$fromEmail}>");
            $this->expectCode($socket, [250]);
            $this->writeCmd($socket, "RCPT TO:<{$toEmail}>");
            $this->expectCode($socket, [250, 251]);

            $this->writeCmd($socket, 'DATA');
            $this->expectCode($socket, [354]);

            $rawMessage = $this->buildMimeMessage(
                $fromEmail,
                $fromName,
                $toEmail,
                $subject,
                $plainBody,
                $htmlBody,
                $replyToEmail,
                $replyToName
            );

            // Dot-stuff lines starting with "." per RFC 5321
            $escapedData = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $rawMessage));
            $escapedData = str_replace("\n", "\r\n", $escapedData);

            fwrite($socket, $escapedData . "\r\n.\r\n");
            $this->expectCode($socket, [250]);

            $this->writeCmd($socket, 'QUIT');
            @fclose($socket);

            return ['ok' => true, 'status' => 'sent', 'error' => ''];
        } catch (\Throwable $e) {
            @fwrite($socket, "QUIT\r\n");
            @fclose($socket);
            error_log('SmtpMailer error: ' . $e->getMessage());
            return [
                'ok'     => false,
                'status' => 'failed',
                'error'  => $e->getMessage(),
            ];
        }
    }

    /**
     * Build a clean styled HTML email template with interactive Accept, Reply, and Decline buttons
     * that work from any device (smartphone, tablet, desktop).
     */
    public static function buildBattleHtml(
        string $subject,
        string $plainBody,
        string $senderName,
        ?string $ctaUrl = null,
        ?string $ctaLabel = null,
        ?int $pokemonId = null,
        ?string $pokemonName = null,
        ?string $replyUrl = null,
        ?string $declineUrl = null
    ): string {
        $safeSubj = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
        $safeSender = htmlspecialchars($senderName, ENT_QUOTES, 'UTF-8');
        $safeBody = nl2br(htmlspecialchars($plainBody, ENT_QUOTES, 'UTF-8'));
        $pokeHtml = '';
        if ($pokemonId && $pokemonId > 0) {
            $artUrl = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$pokemonId}.png";
            $safePoke = htmlspecialchars($pokemonName ?: ('Pokémon #' . $pokemonId), ENT_QUOTES, 'UTF-8');
            $pokeHtml = "
                <div style=\"margin:16px 0;padding:14px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:12px;text-align:center;\">
                    <img src=\"{$artUrl}\" alt=\"{$safePoke}\" style=\"width:96px;height:96px;object-fit:contain;\"><br>
                    <strong style=\"font-size:15px;color:#0f172a;\">Pokémon dello Sfidante: {$safePoke}</strong>
                </div>";
        }

        $buttons = [];
        if ($ctaUrl) {
            $safeUrl = htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8');
            $safeLabel = htmlspecialchars($ctaLabel ?: '⚔️ Accetta Invito e Partecipa', ENT_QUOTES, 'UTF-8');
            $buttons[] = "<a href=\"{$safeUrl}\" style=\"display:inline-block;margin:4px;padding:12px 22px;background:#dc2626;color:#ffffff;text-decoration:none;font-weight:700;border-radius:999px;font-size:14px;\">{$safeLabel}</a>";
        }
        if ($replyUrl) {
            $safeReply = htmlspecialchars($replyUrl, ENT_QUOTES, 'UTF-8');
            $buttons[] = "<a href=\"{$safeReply}\" style=\"display:inline-block;margin:4px;padding:11px 20px;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:700;border-radius:999px;font-size:13.5px;\">💬 Rispondi all'Invito</a>";
        }
        if ($declineUrl) {
            $safeDec = htmlspecialchars($declineUrl, ENT_QUOTES, 'UTF-8');
            $buttons[] = "<a href=\"{$safeDec}\" style=\"display:inline-block;margin:4px;padding:10px 18px;background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;text-decoration:none;font-weight:700;border-radius:999px;font-size:13px;\">❌ Rifiuta</a>";
        }

        $btnHtml = '';
        if (!empty($buttons)) {
            $btnHtml = '<div style="text-align:center;margin:22px 0 10px;">' . implode(' ', $buttons) . '</div>';
            if ($ctaUrl) {
                $safeUrl = htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8');
                $btnHtml .= "<p style=\"font-size:11.5px;color:#64748b;text-align:center;word-break:break-all;margin:6px 0 0;\">Link diretto (apribile da qualsiasi dispositivo): <a href=\"{$safeUrl}\" style=\"color:#2563eb;\">{$safeUrl}</a></p>";
            }
        }

        return "<!DOCTYPE html>
<html lang=\"it\"><body style=\"margin:0;padding:20px;background:#0f172a;font-family:Segoe UI,Arial,sans-serif;\">
  <div style=\"max-width:560px;margin:0 auto;background:#ffffff;border-radius:18px;overflow:hidden;border:3px solid #991b1b;\">
    <div style=\"background:linear-gradient(135deg,#b91c1c,#7f1d1d);color:#ffffff;padding:16px 20px;\">
      <div style=\"font-size:11px;letter-spacing:0.14em;opacity:0.85;text-transform:uppercase;\">POKÉDEX ARENA SYSTEM · POKÉMAIL</div>
      <h2 style=\"margin:4px 0 0;font-size:18px;\">{$safeSubj}</h2>
    </div>
    <div style=\"padding:20px;color:#1e293b;font-size:14px;line-height:1.6;\">
      <p style=\"margin-top:0;\">Messaggio inviato da <strong>{$safeSender}</strong> tramite <strong>PokéChallenge Arena</strong>:</p>
      {$pokeHtml}
      <div style=\"background:#f8fafc;border-left:4px solid #ef4444;padding:12px 14px;border-radius:8px;\">{$safeBody}</div>
      {$btnHtml}
    </div>
    <div style=\"background:#f1f5f9;padding:10px 20px;font-size:11.5px;color:#64748b;text-align:center;\">
      Puoi accettare o rispondere direttamente dai pulsanti sopra da smartphone, tablet o PC.
    </div>
  </div>
</body></html>";
    }

    /**
     * Save personal SMTP settings safely into gitignored `config/mail.local.php`.
     */
    public static function saveLocalConfig(array $settings): bool
    {
        $clean = [
            'enabled'    => !empty($settings['enabled']),
            'host'       => trim((string) ($settings['host'] ?? 'smtp.gmail.com')),
            'port'       => max(1, (int) ($settings['port'] ?? 465)),
            'encryption' => in_array(($settings['encryption'] ?? 'ssl'), ['ssl', 'tls', 'none'], true) ? $settings['encryption'] : 'ssl',
            'username'   => trim((string) ($settings['username'] ?? '')),
            'password'   => preg_replace('/\s+/u', '', trim((string) ($settings['password'] ?? ''))) ?? '',
            'from_email' => trim((string) ($settings['from_email'] ?? '')),
            'from_name'  => trim((string) ($settings['from_name'] ?? 'PokéChallenge Arena')),
            'public_url' => rtrim(trim((string) ($settings['public_url'] ?? '')), '/'),
        ];

        $export = "<?php\n\nreturn " . var_export($clean, true) . ";\n";
        $target = __DIR__ . '/../config/mail.local.php';

        return file_put_contents($target, $export) !== false;
    }

    private function buildMimeMessage(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $subject,
        string $plainBody,
        ?string $htmlBody,
        ?string $replyToEmail,
        ?string $replyToName
    ): string {
        $boundary = 'poke_' . bin2hex(random_bytes(10));
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $this->encodeHeader($fromName) . " <{$fromEmail}>",
            "To: <{$toEmail}>",
            'Subject: ' . $this->encodeHeader($subject),
            'MIME-Version: 1.0',
            'X-Mailer: PokeChallenge-SMTP/1.0',
        ];
        if ($replyToEmail && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
            $rName = $replyToName ? ($this->encodeHeader($replyToName) . ' ') : '';
            $headers[] = "Reply-To: {$rName}<{$replyToEmail}>";
        }

        if ($htmlBody !== null && $htmlBody !== '') {
            $headers[] = "Content-Type: multipart/alternative; boundary=\"{$boundary}\"";
            $body = "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($plainBody))
                . "\r\n--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody))
                . "\r\n--{$boundary}--";
        } else {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            $body = chunk_split(base64_encode($plainBody));
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private function writeCmd($socket, string $cmd): void
    {
        fwrite($socket, $cmd . "\r\n");
    }

    private function expectCode($socket, array $allowedCodes): string
    {
        $response = '';
        while (($line = fgets($socket, 1024)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        $code = (int) substr(trim($response), 0, 3);
        if (!in_array($code, $allowedCodes, true)) {
            throw new \RuntimeException('SMTP ha risposto: ' . trim($response));
        }
        return $response;
    }
}
