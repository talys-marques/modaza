<?php
/**
 * Aviso de cookies e ferramentas de terceiros (analytics e anúncios) que só carregam com o
 * consentimento do visitante (LGPD). Painel → Scripts e cookies, o único lugar onde entram scripts
 * de terceiros (inclusive os sem consentimento, head_code e body_code); chaves consent_* e tag_* de
 * Settings::defaults(). O aviso e o carregamento ficam em public/assets/consent.js.
 *
 * - Sem nenhuma ferramenta configurada, nada sai na página: o site não usa cookies e não precisa de aviso.
 * - Antes da escolha, nenhuma requisição vai para terceiros. A escolha fica no localStorage (não é cookie).
 * - Categorias: necessários (sempre), analytics ("Estatísticas") e marketing.
 * - O Google Tag Manager traz ferramentas das duas categorias. Ele carrega com qualquer uma aceita e
 *   recebe o Modo de consentimento v2 do Google; Clarity, Bing (UET), Meta Pixel e Emarsys de dentro do
 *   container também seguem a escolha (consent.js). Outros tags do container precisam de
 *   "consentimento adicional" configurado no próprio GTM.
 * - Em localhost e *.test o aviso aparece, mas as ferramentas não carregam (testes não entram nas estatísticas).
 *
 * Layouts de tema: <?= Consent::head() ?> no <head> e um link href="#cookies" com data-consent-open
 * (reabre as preferências; consent.js mostra o link). Outros scripts: window.siteConsent.has('marketing')
 * e o evento 'site:consent' no document.
 */
final class Consent
{
    /** Service worker do Web Push da Emarsys (os outros endereços das ferramentas ficam em consent.js). */
    public const PUSH_WORKER = 'https://client-version.cf.emarsys.net/web-emarsys-sdk-v4/latest/web-emarsys-service-worker.js';

    /** Dias até perguntar de novo. */
    public const DAYS = 365;

    private static bool $disabled = false;

    /**
     * Ferramentas do painel: chave de Settings => [nome, categoria, exemplo, dica].
     * Categoria 'both' = traz ferramentas das duas (o Tag Manager).
     */
    public static function services(): array
    {
        return [
            'tag_gtm' => ['Google Tag Manager', 'both', 'GTM-XXXXXXX', 'Carrega com qualquer categoria aceita e recebe a escolha do visitante (Modo de consentimento v2). Os tags do Google no container já respeitam; Clarity, Bing, Meta Pixel e Emarsys também. Outros tags personalizados precisam de “Consentimento adicional” no próprio GTM.'],
            'tag_google' => ['Google Analytics 4 e Google Ads (gtag.js)', 'both', 'G-XXXXXXXXXX AW-XXXXXXXXX', 'Um ou mais códigos separados por espaço. G- vale como Estatísticas; AW- e DC-, como Marketing. Deixe vazio o que já está dentro do Tag Manager, senão as visitas contam em dobro.'],
            'tag_clarity' => ['Microsoft Clarity', 'analytics', 'abcde12345', 'Código do projeto (Settings → Overview no Clarity).'],
            'tag_meta' => ['Meta Pixel (Facebook e Instagram)', 'marketing', '1234567890123456', 'Um ou mais pixels separados por espaço.'],
            'tag_bing' => ['Microsoft Advertising (Bing UET)', 'marketing', '123456789', 'Código da tag UET.'],
            'tag_emarsys' => ['Emarsys Web Extend (Scarab)', 'marketing', '1A2B3C4D5E6F7A8B', 'Merchant ID: o código em cdn.scarabresearch.com/js/<código>/scarab-v2.js.'],
        ];
    }

    /** Campos do Web Push da Emarsys: chave => [nome, exemplo]. */
    public static function pushFields(): array
    {
        return [
            'tag_emarsys_push' => ['Código do aplicativo (applicationCode)', 'EMS00-AB123'],
            'tag_emarsys_push_key' => ['Chave pública VAPID (applicationServerPublicKey)', 'BBDD...'],
            'tag_emarsys_push_safari' => ['Safari Website Push ID (opcional)', 'web.br.com.exemplo'],
            'tag_emarsys_push_icon' => ['Ícone das notificações (opcional)', 'https://...'],
        ];
    }

    /** Textos padrão do aviso. Os editáveis (consent_*) usam estes quando ficam vazios. */
    public static function defaults(): array
    {
        return [
            'consent_text' => 'Usamos cookies para medir as visitas e mostrar anúncios mais relevantes. Os opcionais só são ativados se você aceitar.',
            'consent_analytics' => 'Contam as visitas e mostram como o site é usado (páginas mais vistas, de onde vêm os visitantes), para melhorarmos o conteúdo.',
            'consent_marketing' => 'Medem o resultado das campanhas e permitem mostrar anúncios mais relevantes em outros sites e nas redes sociais.',
        ];
    }

    /** Prévias do painel: sem aviso e sem rastreamento. */
    public static function disable(): void
    {
        self::$disabled = true;
    }

    /** Categorias com alguma ferramenta configurada: ['analytics' => bool, 'marketing' => bool]. */
    public static function categories(): array
    {
        $google = self::googleIds();
        $gtm = setting('tag_gtm') !== '';
        return [
            'analytics' => $gtm || array_filter($google, fn($id) => str_starts_with($id, 'G-'))
                || setting('tag_clarity') !== '' || trim((string) setting('tag_analytics_code')) !== '',
            'marketing' => $gtm || array_filter($google, fn($id) => !str_starts_with($id, 'G-'))
                || setting('tag_meta') !== '' || setting('tag_bing') !== '' || setting('tag_emarsys') !== ''
                || self::push() || trim((string) setting('tag_marketing_code')) !== '',
        ];
    }

    /** Há algo que dependa de consentimento (e, portanto, aviso no site)? */
    public static function active(): bool
    {
        return !self::$disabled && in_array(true, self::categories(), true);
    }

    /** Endereço de testes (localhost, 127.0.0.1, *.localhost, *.test): aviso sim, ferramentas não. */
    public static function isLocal(): bool
    {
        $host = strtolower((string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
        return in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true)
            || (bool) preg_match('/\.(localhost|test)$/', $host);
    }

    /** <head>: configuração (JSON) e consent.js. Vazio sem ferramentas configuradas. */
    public static function head(): string
    {
        if (!self::active()) {
            return '';
        }
        $json = json_encode(self::config(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        return '<script id="consent-config" type="application/json">' . $json . "</script>\n"
            . '<script src="' . e(asset('consent.js')) . '" defer></script>' . "\n";
    }

    /** O que consent.js recebe. Textos já com os padrões. */
    public static function config(): array
    {
        $categories = self::categories();
        $text = fn(string $key) => trim((string) setting($key)) ?: self::defaults()[$key];
        return [
            'days' => self::DAYS,
            'local' => self::isLocal(),
            'categories' => array_keys(array_filter($categories)),
            'policy' => (string) setting('consent_policy'),
            'text' => [
                'banner' => $text('consent_text'),
                'analytics' => $text('consent_analytics'),
                'marketing' => $text('consent_marketing'),
            ],
            'gtm' => (string) setting('tag_gtm'),
            'google' => self::googleIds(),
            'clarity' => (string) setting('tag_clarity'),
            'meta' => self::list((string) setting('tag_meta')),
            'bing' => (string) setting('tag_bing'),
            'emarsys' => (string) setting('tag_emarsys'),
            'push' => self::push(),
            'code' => [
                'analytics' => trim((string) setting('tag_analytics_code')),
                'marketing' => trim((string) setting('tag_marketing_code')),
            ],
        ];
    }

    /** Configuração do Web Push da Emarsys (WebEmarsysSdk 'init'), ou null sem código e chave. */
    public static function push(): ?array
    {
        $code = (string) setting('tag_emarsys_push');
        $key = (string) setting('tag_emarsys_push_key');
        if ($code === '' || $key === '') {
            return null;
        }
        $icon = (string) setting('tag_emarsys_push_icon') ?: (string) setting('favicon');
        $config = [
            'applicationCode' => $code,
            'defaultNotificationTitle' => (string) setting('title'),
            'autoSubscribe' => false, // o pedido de notificação vem das campanhas da Emarsys, não ao abrir o site
            'enableMacSafariVapid' => true,
            'serviceWorker' => ['url' => url('/service-worker.js'), 'applicationServerPublicKey' => $key],
        ];
        if ($icon !== '') {
            $config['defaultNotificationIcon'] = full_url($icon);
        }
        if (($safari = (string) setting('tag_emarsys_push_safari')) !== '') {
            $config['safariWebsitePushID'] = $safari;
        }
        return $config;
    }

    /** /service-worker.js do Web Push da Emarsys (endereço padrão dela: quem já assinou continua recebendo). */
    public static function serviceWorker(): bool
    {
        if (!self::push()) {
            return false;
        }
        header('Content-Type: application/javascript; charset=UTF-8');
        header('Cache-Control: no-cache');
        echo 'self.importScripts(' . json_encode(self::PUSH_WORKER, JSON_UNESCAPED_SLASHES) . ");\n";
        return true;
    }

    /**
     * Código de uma ferramenta a partir do que foi colado no painel (só o código ou o script inteiro).
     * Devolve '' para vazio e null quando não reconhece o formato.
     */
    public static function clean(string $key, string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $first = function (array $patterns) use ($value): ?string {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $value, $m)) {
                    return $m[1];
                }
            }
            return null;
        };
        $all = function (string $pattern) use ($value): ?string {
            preg_match_all($pattern, $value, $m);
            return $m[1] ? implode(' ', array_values(array_unique($m[1]))) : null;
        };
        return match ($key) {
            'tag_gtm' => ($id = $first(['/\b(GTM-[A-Z0-9]{4,12})\b/i'])) !== null ? strtoupper($id) : null,
            'tag_google' => ($ids = $all('/\b((?:G|AW|DC)-[A-Z0-9]{4,15})\b/i')) !== null ? strtoupper($ids) : null,
            'tag_clarity' => $first(['#clarity\.ms/tag/([a-z0-9]{5,20})#i', '/"script",\s*"([a-z0-9]{5,20})"/i', '/^([a-z0-9]{5,20})$/i']),
            'tag_meta' => $all('/(?<![\w-])(\d{10,20})(?![\w-])/'),
            'tag_bing' => $first(['/\bti\s*:\s*["\']?(\d{4,15})/', '/^(\d{4,15})$/']),
            'tag_emarsys' => ($id = $first(['#scarabresearch\.com/js/([0-9A-F]{16})/#i', '/^([0-9A-F]{16})$/i'])) !== null ? strtoupper($id) : null,
            'tag_emarsys_push' => $first(['/applicationCode\s*:\s*[\'"]([\w-]{4,30})/', '/^([A-Z0-9]{2,10}-[A-Z0-9]{2,12})$/i']),
            'tag_emarsys_push_key' => $first(['/applicationServerPublicKey\s*:\s*[\'"]([\w-]{40,200})/', '/^([\w-]{40,200})$/']),
            'tag_emarsys_push_safari' => $first(['/safariWebsitePushID\s*:\s*[\'"]([\w.-]{4,120})/', '/^(web\.[\w.-]{2,120})$/']),
            'tag_emarsys_push_icon' => preg_match('#^(https?://|/)[^\s"\'<>]*$#i', $value) ? $value : null,
            default => null,
        };
    }

    /**
     * Ferramentas de rastreamento coladas em "Sempre carregam" (head_code/body_code), que carregam
     * sem consentimento. Devolve os nomes encontrados.
     */
    public static function unguarded(): array
    {
        $code = setting('head_code') . "\n" . setting('body_code');
        $known = [
            'Google Tag Manager' => 'googletagmanager.com/gtm.js', 'Google Analytics / Ads' => 'googletagmanager.com/gtag/',
            'Meta Pixel' => 'fbevents.js', 'Microsoft Clarity' => 'clarity.ms', 'Bing UET' => 'bat.bing.com',
            'Emarsys' => 'scarabresearch.com', 'Emarsys Web Push' => 'web-emarsys-sdk', 'Hotjar' => 'hotjar.com',
            'TikTok Pixel' => 'analytics.tiktok.com', 'LinkedIn Insight' => 'snap.licdn.com', 'RD Station' => 'rdstation',
        ];
        return array_keys(array_filter($known, fn($needle) => stripos($code, $needle) !== false));
    }

    /** Códigos do Google (G-, AW-, DC-) de tag_google. */
    private static function googleIds(): array
    {
        return self::list((string) setting('tag_google'));
    }

    /** "a b, c" → ['a', 'b', 'c'] */
    private static function list(string $value): array
    {
        return array_values(array_filter(preg_split('/[\s,;]+/', $value) ?: []));
    }
}
