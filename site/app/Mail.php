<?php
/**
 * Envio de e-mail de texto simples pelo próprio servidor do site (mail() do PHP),
 * igual ao painel de atualização dos sites: remetente painel@<domínio do site>,
 * sem conta de e-mail para configurar (a Hostinger só exige remetente do próprio
 * domínio; a conta não precisa existir).
 *
 * Anexos (opcional): [['path' => arquivo no servidor, 'name' => nome no e-mail, 'type' => tipo MIME], ...].
 * Responder para (opcional): e-mail de quem preencheu um formulário; o remetente continua sendo o do site.
 *
 * No computador de teste (servidor embutido do PHP) nada sai: o e-mail é gravado
 * em data/logs/emails-teste.txt (fora do Git), com o nome e o tamanho dos anexos.
 */
final class Mail
{
    /** Manda o e-mail. $to aceita vários endereços separados por vírgula. Devolve a mensagem de erro ou null. */
    public static function send(string $to, string $subject, string $text, array $files = [], string $replyTo = ''): ?string
    {
        $replyTo = filter_var(trim($replyTo), FILTER_VALIDATE_EMAIL) ? trim($replyTo) : '';
        $files = array_values(array_filter($files, fn($f) => is_array($f) && is_file((string) ($f['path'] ?? ''))));
        if (self::testMode()) {
            $file = self::testFile();
            @mkdir(dirname($file), 0775, true);
            $entry = '==== ' . date('d/m/Y H:i:s') . "\nPara: $to\n" . ($replyTo !== '' ? "Responder para: $replyTo\n" : '')
                . "Assunto: $subject\n";
            foreach ($files as $f) {
                $entry .= 'Anexo: ' . self::fileName($f) . ' (' . ceil(filesize($f['path']) / 1024) . " KB)\n";
            }
            $entry .= "\n$text\n";
            return @file_put_contents($file, $entry, FILE_APPEND | LOCK_EX) ? null : 'não consegui gravar o e-mail de teste';
        }
        $from = self::from();
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::header((string) setting('title') ?: 'Painel') . ' <' . $from . '>',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr((string) strrchr($from, '@'), 1) . '>',
            'MIME-Version: 1.0',
        ];
        if ($replyTo !== '') {
            $headers[] = 'Reply-To: ' . $replyTo;
        }
        // Texto comum em base64 conta ponto para spam: vai em quoted-printable.
        $textPart = quoted_printable_encode(str_replace("\n", "\r\n", $text));
        if (!$files) {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: quoted-printable';
            $body = $textPart;
        } else {
            $boundary = '=_' . bin2hex(random_bytes(12));
            $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';
            $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n$textPart\r\n";
            foreach ($files as $f) {
                // Nome com acento em "=?UTF-8?B?...?=", que Outlook e Gmail mostram certo.
                $name = self::fileName($f);
                $name = preg_match('/[^\x20-\x7E]/', $name) ? '=?UTF-8?B?' . base64_encode($name) . '?=' : $name;
                $type = preg_match('~^[a-z0-9.+-]+/[a-z0-9.+-]+$~i', (string) ($f['type'] ?? '')) ? $f['type'] : 'application/octet-stream';
                $body .= "--$boundary\r\nContent-Type: $type; name=\"$name\"\r\nContent-Transfer-Encoding: base64\r\n"
                    . "Content-Disposition: attachment; filename=\"$name\"\r\n\r\n"
                    . chunk_split(base64_encode((string) file_get_contents($f['path']))) . "\r\n";
            }
            $body .= "--$boundary--\r\n";
        }
        $headers[] = 'Auto-Submitted: auto-generated';
        $headers[] = 'X-Auto-Response-Suppress: All';
        if (!function_exists('mail') || !@mail($to, self::header($subject, ' '), $body, implode("\r\n", $headers), '-f' . $from)) {
            return 'o servidor do site não conseguiu enviar o e-mail';
        }
        return null;
    }

    /** Servidor embutido do PHP (php -S): o e-mail vai para testFile(). */
    public static function testMode(): bool
    {
        return PHP_SAPI === 'cli-server';
    }

    public static function testFile(): string
    {
        return DATA_DIR . '/logs/emails-teste.txt';
    }

    /** painel@<domínio do site>, sem www. */
    public static function from(): string
    {
        $host = strtolower((string) parse_url(site_url(), PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host);
        return 'painel@' . ($host !== '' ? $host : 'localhost');
    }

    /** Nome do anexo no e-mail: o informado ou o do arquivo, sem quebras de linha nem aspas. */
    private static function fileName(array $file): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F"\\\\\/]+/', '', (string) ($file['name'] ?? '')));
        return $name !== '' ? $name : basename((string) $file['path']);
    }

    /** Texto com acento em cabeçalho (assunto, nome de quem envia). */
    private static function header(string $text, string $glue = "\r\n "): string
    {
        if (!preg_match('/[^\x20-\x7E]/', $text)) {
            return $text;
        }
        $parts = [''];
        foreach (preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $char) {
            if (strlen(end($parts) . $char) > 45) {
                $parts[] = '';
            }
            $parts[count($parts) - 1] .= $char;
        }
        return implode($glue, array_map(fn($p) => '=?UTF-8?B?' . base64_encode($p) . '?=', $parts));
    }
}
