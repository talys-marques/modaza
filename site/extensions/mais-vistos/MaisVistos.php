<?php
/**
 * Visitas por página, um arquivo por dia: data/vistos/{AAAA-MM-DD}.json = { "id": visitas }.
 * Não guarda IP, cookie nem nada do visitante: só que a página foi aberta. Robôs conhecidos
 * ficam de fora, e como o aviso vem do JavaScript da página, a maioria dos outros também.
 */
final class MaisVistos
{
    /** Dias guardados; os arquivos mais antigos são apagados. */
    public const DIAS_GUARDADOS = 120;

    /** Períodos que a página inicial e o painel oferecem: dias => texto. */
    public const PERIODOS = ['30' => 'Últimos 30 dias', '7' => 'Últimos 7 dias', '90' => 'Últimos 90 dias'];

    /** POST /vistos/{id}: conta uma visita da página publicada $id. Responde sempre 204. */
    public static function registrar(int $id): bool
    {
        $item = Posts::item($id);
        if ($item && Posts::isPublic($item) && !self::robo()) {
            $arquivo = 'vistos/' . date('Y-m-d') . '.json';
            // Trava própria e sem esperar: numa rajada, alguns acessos ficam sem contar
            Storage::lockFile('vistos', function () use ($arquivo, $id) {
                $novo = !is_file(Storage::path($arquivo));
                $contagem = Storage::read($arquivo, []);
                $contagem = is_array($contagem) ? $contagem : [];
                $contagem[$id] = (int) ($contagem[$id] ?? 0) + 1;
                Storage::write($arquivo, $contagem, false);
                if ($novo) {
                    self::limpar(); // uma vez por dia, no primeiro acesso
                }
            }, false);
        }
        http_response_code(204);
        header('Cache-Control: no-store');
        return true;
    }

    /**
     * Visitas somadas dos últimos $dias (hoje incluído), das mais vistas para as menos:
     * [id => visitas]. $limite = 0 traz todas.
     */
    public static function top(int $dias, int $limite = 0): array
    {
        static $cache = [];
        if (!isset($cache[$dias])) {
            $soma = [];
            for ($i = 0; $i < max(1, $dias); $i++) {
                $dia = Storage::read('vistos/' . date('Y-m-d', strtotime("-$i days")) . '.json', []);
                foreach (is_array($dia) ? $dia : [] as $id => $n) {
                    $soma[(int) $id] = ($soma[(int) $id] ?? 0) + (int) $n;
                }
            }
            arsort($soma);
            $cache[$dias] = $soma;
        }
        return $limite > 0 ? array_slice($cache[$dias], 0, $limite, true) : $cache[$dias];
    }

    /** Período válido (7, 30 ou 90), com 30 como reserva. */
    public static function periodo($dias): int
    {
        return isset(self::PERIODOS[(string) $dias]) ? (int) $dias : 30;
    }

    /** /admin/mais-vistos: as páginas mais vistas no período. */
    public static function painel(): void
    {
        Auth::requireLogin();
        $dias = self::periodo(get_param('dias', '30'));
        $tipos = ['produtos' => 'Produtos', 'posts' => 'Posts do blog', 'todas' => 'Todas as páginas'];
        $tipo = isset($tipos[get_param('tipo')]) ? get_param('tipo') : 'produtos';
        $linhas = [];
        foreach (self::top($dias) as $id => $visitas) {
            $item = Posts::item($id);
            if (!$item || $item['status'] === 'trash') {
                continue;
            }
            $produto = ($item['template'] ?? '') === 'produto';
            if (($tipo === 'produtos' && !$produto) || ($tipo === 'posts' && $item['type'] !== 'post')) {
                continue;
            }
            $linhas[] = ['item' => $item, 'visitas' => $visitas, 'produto' => $produto];
        }
        admin_view(__DIR__ . '/views/painel.php', [
            'title' => 'Mais vistos',
            'active' => 'mais-vistos',
            'dias' => $dias,
            'tipos' => $tipos,
            'tipo' => $tipo,
            'linhas' => array_slice($linhas, 0, 100),
            'total' => array_sum(array_column($linhas, 'visitas')),
        ]);
    }

    /** Robôs que rodam JavaScript e se identificam (Google, Bing, prévias de link, testes de velocidade). */
    private static function robo(): bool
    {
        $agente = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        return $agente === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|pagespeed|facebookexternalhit/i', $agente) === 1;
    }

    /** Apaga os dias mais antigos que DIAS_GUARDADOS. */
    private static function limpar(): void
    {
        $limite = date('Y-m-d', strtotime('-' . self::DIAS_GUARDADOS . ' days'));
        foreach (glob(Storage::path('vistos') . '/*.json') ?: [] as $arquivo) {
            if (basename($arquivo, '.json') < $limite) {
                @unlink($arquivo);
            }
        }
    }
}
