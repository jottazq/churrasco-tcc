<?php
declare(strict_types=1);

/**
 * Histórico de alterações do painel.
 * Cada ação importante (preço, foto, usuário, senha, configuração...) vira uma
 * linha na tabela "historico". A tabela se cria sozinha na primeira vez.
 * Nunca guardamos senhas, nem hashes, nem o conteúdo de textos longos.
 */

const HISTORICO_REPO = 'jottazq/churrasco-tcc';

/** tipo => [rótulo, ícone] */
const HISTORICO_TIPOS = [
    'entrada'    => ['Acessos',        'fa-right-to-bracket'],
    'seguranca'  => ['Segurança',      'fa-shield-halved'],
    'usuarios'   => ['Usuários',       'fa-users'],
    'cardapio'   => ['Cardápio',       'fa-utensils'],
    'categorias' => ['Categorias',     'fa-layer-group'],
    'fotos'      => ['Fotos',          'fa-camera'],
    'config'     => ['Configurações',  'fa-gear'],
];

function historico_garantir(): void
{
    static $feito = false;
    if ($feito) {
        return;
    }
    $feito = true;
    try {
        db_val('SELECT 1 FROM historico LIMIT 1');
        return;
    } catch (Throwable $e) {
        // não existe ainda: cria abaixo
    }
    $sqlite = db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $fim = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db_exec("CREATE TABLE IF NOT EXISTS historico (
        id      $id,
        quando  DATETIME     NOT NULL,
        admin_id INT         NULL,
        usuario VARCHAR(40)  NULL,
        tipo    VARCHAR(20)  NOT NULL,
        texto   VARCHAR(500) NOT NULL,
        ip      VARCHAR(45)  NULL
    )$fim");
    try {
        db_exec('CREATE INDEX idx_historico_quando ON historico (quando)');
    } catch (Throwable $e) {
        // índice é só um extra
    }
}

/**
 * Anota uma ação. Quem fez é o admin logado, a não ser que seja informado
 * ($usuario/$adminId, usado no login). Nunca derruba a página se falhar.
 */
function historico_registrar(string $tipo, string $texto, ?string $usuario = null, ?int $adminId = null): void
{
    try {
        historico_garantir();
        if ($usuario === null && $adminId === null) {
            $a = admin_atual();
            $usuario = $a['usuario'] ?? null;
            $adminId = isset($a['id']) ? (int) $a['id'] : null;
        }
        db_exec(
            'INSERT INTO historico (quando, admin_id, usuario, tipo, texto, ip) VALUES (?, ?, ?, ?, ?, ?)',
            [
                date('Y-m-d H:i:s'),
                $adminId,
                $usuario !== null ? mb_substr($usuario, 0, 40) : null,
                $tipo,
                mb_substr($texto, 0, 500),
                ip_cliente(),
            ]
        );
    } catch (Throwable $e) {
        error_log('historico: ' . $e->getMessage());
    }
}

/** Texto curto de preço para o histórico. */
function historico_preco($valor): string
{
    return $valor === null || $valor === '' ? '—' : preco_br((float) $valor);
}

/**
 * Últimas mudanças do código do site, direto do GitHub (repositório público).
 * Guarda em cache por 10 minutos. Retorna null se não conseguir buscar.
 */
function historico_versoes_site(int $max = 30): ?array
{
    $cache = sys_get_temp_dir() . '/churrasco-commits-' . md5(HISTORICO_REPO) . '.json';
    if (is_file($cache) && (time() - (int) filemtime($cache)) < 600) {
        $dados = json_decode((string) file_get_contents($cache), true);
        if (is_array($dados)) {
            return array_slice($dados, 0, $max);
        }
    }

    $url = 'https://api.github.com/repos/' . HISTORICO_REPO . '/commits?per_page=' . $max;
    $cab = ['User-Agent: churrasco-painel', 'Accept: application/vnd.github+json'];
    $corpo = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_HTTPHEADER => $cab, CURLOPT_FOLLOWLOCATION => true]);
        $r = curl_exec($ch);
        $corpo = ($r !== false && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200) ? (string) $r : null;
        curl_close($ch);
    } elseif (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create(['http' => ['timeout' => 5, 'header' => implode("\r\n", $cab)]]);
        $r = @file_get_contents($url, false, $ctx);
        $corpo = $r === false ? null : $r;
    }
    $lista = $corpo !== null ? json_decode($corpo, true) : null;
    if (!is_array($lista)) {
        return null;
    }

    $saida = [];
    foreach ($lista as $c) {
        $msg = (string) ($c['commit']['message'] ?? '');
        $saida[] = [
            'sha'    => substr((string) ($c['sha'] ?? ''), 0, 7),
            'titulo' => trim(strtok($msg, "\n") ?: ''),
            'autor'  => (string) ($c['commit']['author']['name'] ?? ''),
            'data'   => (string) ($c['commit']['author']['date'] ?? ''),
            'url'    => (string) ($c['html_url'] ?? ''),
        ];
    }
    @file_put_contents($cache, json_encode($saida));
    return $saida;
}
