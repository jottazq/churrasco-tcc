<?php
declare(strict_types=1);

require __DIR__ . '/_layout.php';
$eu = exigir_login();

if (empty($eu['dono'])) {
    aviso('erro', 'Só o dono do site vê o histórico.');
    redirecionar('index.php');
}

historico_garantir();

$aba  = ($_GET['aba'] ?? '') === 'site' ? 'site' : 'painel';
$tipo = (string) ($_GET['tipo'] ?? '');
if (!isset(HISTORICO_TIPOS[$tipo])) {
    $tipo = '';
}
$pagina = max(1, get_int('p'));
$porPag = 40;

$total = 0;
$linhas = [];
$versoes = null;

if ($aba === 'painel') {
    $onde = $tipo !== '' ? ' WHERE tipo = ?' : '';
    $par  = $tipo !== '' ? [$tipo] : [];
    $total = (int) db_val('SELECT COUNT(*) FROM historico' . $onde, $par);
    $linhas = db_all(
        'SELECT quando, usuario, tipo, texto FROM historico' . $onde . ' ORDER BY id DESC LIMIT ' . $porPag . ' OFFSET ' . (($pagina - 1) * $porPag),
        $par
    );
} else {
    $versoes = historico_versoes_site(30);
}

function hist_link(array $extra): string
{
    $q = array_filter(array_merge(['aba' => $_GET['aba'] ?? '', 'tipo' => $_GET['tipo'] ?? ''], $extra), fn($v) => $v !== '' && $v !== null);
    return 'historico.php' . ($q ? '?' . http_build_query($q) : '');
}

painel_abrir('Histórico', 'historico');
?>

<div class="hist-abas">
    <a href="historico.php"<?= $aba === 'painel' ? ' class="ativo"' : '' ?>><i class="fas fa-user-pen"></i> Alterações no painel</a>
    <a href="historico.php?aba=site"<?= $aba === 'site' ? ' class="ativo"' : '' ?>><i class="fab fa-github"></i> Versões do site</a>
</div>

<?php if ($aba === 'painel'): ?>

<div class="cartao">
    <h2><i class="fas fa-clock-rotate-left"></i> O que foi feito no painel</h2>
    <p class="ajuda">Preços, fotos, textos, usuários, senhas e acessos. Os mais recentes aparecem primeiro. Senhas nunca são guardadas aqui.</p>

    <div class="hist-filtros">
        <a href="<?= e(hist_link(['tipo' => '', 'p' => ''])) ?>"<?= $tipo === '' ? ' class="ativo"' : '' ?>>Tudo</a>
<?php foreach (HISTORICO_TIPOS as $chave => [$rot, $ico]): ?>
        <a href="<?= e(hist_link(['tipo' => $chave, 'p' => ''])) ?>"<?= $tipo === $chave ? ' class="ativo"' : '' ?>><?= e($rot) ?></a>
<?php endforeach; ?>
    </div>

<?php if (!$linhas): ?>
    <p class="ajuda">Nada registrado ainda. As próximas alterações aparecem aqui.</p>
<?php endif; ?>

<?php foreach ($linhas as $l): $t = HISTORICO_TIPOS[$l['tipo']] ?? ['Outro', 'fa-circle-info']; ?>
    <div class="hist-item <?= e($l['tipo']) ?>">
        <span class="ico"><i class="fas <?= e($t[1]) ?>"></i></span>
        <div class="corpo">
            <strong><?= e($l['texto']) ?></strong>
            <small><?= e(data_br($l['quando'])) ?> · <?= $l['usuario'] ? '@' . e($l['usuario']) : 'visitante' ?> · <?= e($t[0]) ?></small>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($total > $porPag): $ultima = (int) ceil($total / $porPag); ?>
    <div class="hist-pag">
<?php if ($pagina > 1): ?>
        <a class="btn btn-pequeno" href="<?= e(hist_link(['p' => $pagina - 1])) ?>"><i class="fas fa-arrow-left"></i> Mais recentes</a>
<?php else: ?><span></span><?php endif; ?>
<?php if ($pagina < $ultima): ?>
        <a class="btn btn-pequeno" href="<?= e(hist_link(['p' => $pagina + 1])) ?>">Mais antigas <i class="fas fa-arrow-right"></i></a>
<?php endif; ?>
    </div>
<?php endif; ?>
</div>

<?php else: ?>

<div class="cartao">
    <h2><i class="fab fa-github"></i> Versões do site</h2>
    <p class="ajuda">Mudanças no código do site, vindas do GitHub. Quando uma versão entra na <strong>main</strong>, a Hostinger publica sozinha.</p>

<?php if ($versoes === null): ?>
    <p class="ajuda">Não consegui buscar agora. Veja direto em
        <a href="https://github.com/<?= e(HISTORICO_REPO) ?>/commits/main" target="_blank" rel="noopener">github.com/<?= e(HISTORICO_REPO) ?></a>.</p>
<?php endif; ?>

<?php foreach ($versoes ?? [] as $i => $c): ?>
    <div class="hist-item">
        <span class="ico"><i class="fas fa-code-commit"></i></span>
        <div class="corpo">
            <strong><?= e($c['titulo']) ?><?= $i === 0 ? ' <span class="chip destaque">Mais recente</span>' : '' ?></strong>
            <small><?= e(data_br(date('Y-m-d H:i:s', (int) strtotime($c['data'])))) ?> · <?= e($c['autor']) ?> ·
                <a href="<?= e($c['url']) ?>" target="_blank" rel="noopener"><?= e($c['sha']) ?></a></small>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php endif; ?>

<?php painel_fechar();
