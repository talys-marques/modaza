<?php
/**
 * Verificação em duas etapas por e-mail, igual à do painel de atualização dos
 * sites: depois da senha, o painel manda um código de 6 dígitos para o e-mail da
 * pessoa. O código vale por 10 minutos e só no navegador que pediu (fica na
 * sessão, embaralhado com password_hash). Nada de aplicativo, SMS ou serviço externo.
 *
 * Ligada em Configurações → Segurança (setting('two_factor'), uma das MODES).
 * O e-mail sai por Mail::send(). Envios de cada pessoa em data/cache/login-codes.json:
 * no máximo um por minuto e cinco a cada meia hora.
 */
final class TwoFactor
{
    public const MODES = [
        '' => 'Desligada',
        'admins' => 'Ligada só para administradores',
        'all' => 'Ligada para todos os usuários',
    ];
    public const CODE_MINUTES = 10;

    private const MAX_ERRORS = 5; // erros com o mesmo código até ele deixar de valer
    private const FILE = 'cache/login-codes.json';

    public static function mode(): string
    {
        $mode = (string) setting('two_factor');
        return isset(self::MODES[$mode]) ? $mode : '';
    }

    public static function enabled(): bool
    {
        return self::mode() !== '';
    }

    /** O login dessa pessoa pede o código por e-mail. */
    public static function required(array $user): bool
    {
        $mode = self::mode();
        return $mode === 'all' || ($mode === 'admins' && ($user['role'] ?? '') === 'admin');
    }

    /** Já há um código válido desta pessoa neste navegador (não precisa mandar outro). */
    public static function hasCode(string $username): bool
    {
        $saved = $_SESSION['login_code'] ?? null;
        return is_array($saved) && ($saved['user'] ?? '') === $username
            && time() <= (int) ($saved['until'] ?? 0) && (int) ($saved['errors'] ?? 0) < self::MAX_ERRORS;
    }

    /** Gera um código, manda para o e-mail da pessoa e guarda na sessão. Devolve o erro ou null. */
    public static function send(array $user): ?string
    {
        $email = (string) ($user['email'] ?? '');
        if ($email === '') {
            return 'Sua conta está sem e-mail, e o login pede um código enviado por e-mail. '
                . 'Peça a um administrador para cadastrar o seu e-mail em Usuários.';
        }
        $wait = self::wait($user['username']);
        if ($wait > 0) {
            return 'Um código foi enviado há pouco. Espere ' . ($wait < 90 ? $wait . ' segundos' : ceil($wait / 60) . ' minutos')
                . ' para pedir outro.';
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $site = (string) setting('title');
        $text = 'Olá, ' . $user['name'] . "!\n\n"
            . "Seu código para entrar no painel de $site é:\n\n"
            . "    $code\n\n"
            . 'Ele vale por ' . self::CODE_MINUTES . " minutos.\n\n"
            . 'Pedido em ' . date('d/m/Y') . ' às ' . date('H:i') . ', do IP ' . ($_SERVER['REMOTE_ADDR'] ?? '?') . ".\n"
            . "Não foi você? Ignore este e-mail e troque sua senha: alguém sabe a senha da sua conta.\n";
        $error = Mail::send($email, "$code é o seu código para o painel de $site", $text);
        if ($error) {
            return 'Não consegui enviar o e-mail com o código: ' . $error . '.';
        }
        Storage::lock(function () use ($user) {
            $log = self::log();
            $log[$user['username']][] = time();
            Storage::write(self::FILE, $log);
        });
        $_SESSION['login_code'] = [
            'user' => $user['username'],
            'hash' => password_hash($code, PASSWORD_DEFAULT),
            'until' => time() + self::CODE_MINUTES * 60,
            'errors' => 0,
        ];
        return null;
    }

    /** Confere o código digitado. Certo, ele é gasto. Devolve o erro ou null. */
    public static function verify(string $username, string $code): ?string
    {
        if (!self::hasCode($username)) {
            return 'Esse código não vale mais. Clique em "Enviar outro código".';
        }
        $code = (string) preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6 || !password_verify($code, (string) $_SESSION['login_code']['hash'])) {
            $errors = ++$_SESSION['login_code']['errors'];
            return $errors >= self::MAX_ERRORS
                ? 'Código errado muitas vezes. Clique em "Enviar outro código".'
                : 'Código incorreto. Confira o e-mail mais recente.';
        }
        unset($_SESSION['login_code']);
        return null;
    }

    /** E-mail com parte escondida, para a tela do código: fa•••@herval.com.br. */
    public static function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        return mb_substr($name, 0, 2) . '•••@' . $domain;
    }

    /** Segundos até poder mandar outro código para essa pessoa (0 = já pode). */
    private static function wait(string $username): int
    {
        $now = time();
        $sent = array_values(array_filter(self::log()[$username] ?? [], fn($t) => $t > $now - 1800));
        if (!$sent) {
            return 0;
        }
        $wait = max(0, max($sent) + 60 - $now);
        if (count($sent) >= 5) {
            $wait = max($wait, min($sent) + 1800 - $now);
        }
        return $wait;
    }

    /** Envios da última meia hora, por pessoa. */
    private static function log(): array
    {
        $log = Storage::read(self::FILE, []);
        $now = time();
        $clean = [];
        foreach (is_array($log) ? $log : [] as $user => $times) {
            $recent = array_values(array_filter((array) $times, fn($t) => (int) $t > $now - 1800));
            if ($recent) {
                $clean[$user] = $recent;
            }
        }
        return $clean;
    }
}
