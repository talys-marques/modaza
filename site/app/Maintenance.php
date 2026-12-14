<?php
/**
 * [Modaza] Ambiente em atualização (Ferramentas → Ambiente em atualização).
 *
 * Enquanto a infra publica uma versão nova no servidor, o painel avisa em todas as telas e não
 * grava nada: o que alguém salvasse entre a cópia dos dados (tools/trazer-do-servidor.php) e a
 * subida do .zip se perderia. Ligado = data/atualizacao.json existe ({ since, by, name, note }).
 *
 * O .zip de tools/montar-zip.php não leva esse arquivo e tools/trazer-do-servidor.php não traz:
 * se a subida troca a pasta data/ inteira, o painel destrava sozinho quando a versão nova entra.
 * Sem acesso ao painel, dá para destravar apagando data/atualizacao.json pelo gerenciador de arquivos.
 */
final class Maintenance
{
    public const FILE = 'atualizacao.json';

    /**
     * POSTs do painel que continuam valendo: entrar e sair, backup e exportação (só leem os dados),
     * prévias (não gravam) e o próprio botão que encerra a atualização.
     */
    private const ALLOWED = '#^/admin/(setup|login|login/code|logout|tools/backup|tools/export|settings/preview|themes/[a-z0-9-]+/frame|atualizacao)$#';

    /** Dados da atualização em andamento, ou null quando o painel está liberado. */
    public static function status(): ?array
    {
        static $status = false;
        if ($status === false) {
            $data = Storage::read(self::FILE);
            $status = is_array($data) ? array_map('strval', $data) + ['since' => '', 'by' => '', 'name' => '', 'note' => ''] : null;
        }
        return $status;
    }

    /** Trava o painel. $note: recado para o time (ex.: previsão de término). */
    public static function start(string $note): void
    {
        $user = Auth::user() ?? [];
        Storage::write(self::FILE, [
            'since' => date('c'),
            'by' => (string) ($_SESSION['user'] ?? ''),
            'name' => (string) ($user['name'] ?? ''),
            'note' => mb_substr($note, 0, 300),
        ]);
    }

    public static function stop(): void
    {
        Storage::delete(self::FILE);
    }

    /**
     * Chamado em app/routes/admin.php antes das rotas: com a atualização ligada, recusa todo POST
     * do painel (núcleo e extensões) que não esteja em ALLOWED. Responde 423 com a explicação; o
     * "Voltar" da mensagem usa o histórico, então o navegador costuma devolver o que foi digitado.
     */
    public static function guard(string $method, string $path): void
    {
        if ($method !== 'POST' || !str_starts_with($path . '/', '/admin/') || preg_match(self::ALLOWED, $path) || !self::status() || !Auth::user()) {
            return; // sem login, o próprio handler leva para a tela de entrar
        }
        $message = 'Nada foi salvo: o ambiente está em atualização e o painel não grava alterações até a infra terminar. '
            . 'Volte para a tela anterior e, se escreveu algo, copie o texto para não perder. Tente de novo quando o aviso sumir.';
        if (wants_json()) {
            json_response(['error' => $message], 423);
        }
        http_response_code(423);
        admin_view('message', ['title' => 'Ambiente em atualização', 'message' => $message]);
        exit;
    }

    /** POST /admin/atualizacao: liga (action=start) ou desliga a atualização. Só administradores. */
    public static function toggle(): void
    {
        Auth::requireAdmin();
        verify_csrf();
        if (input('action') === 'start') {
            self::start(input('note'));
            flash('success', 'Ambiente em atualização: o painel parou de salvar alterações e todos veem o aviso. Encerre quando a subida terminar.');
        } else {
            self::stop();
            flash('success', 'Atualização encerrada. O painel voltou a salvar alterações.');
        }
        $back = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
        redirect(str_starts_with(strip_base($back) . '/', '/admin/') ? strip_base($back) : '/admin/tools');
    }
}
