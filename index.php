<?php
/**
 * INDEX - PENOMATO MVP
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/banco_de_dados.php';
require_once __DIR__ . '/src/Controllers/auth/verificar_acesso.php';

$logado      = sessaoValida();
$tipo        = getTipoUsuario();      // 'visitante' se não logado
$nome        = getNomeUsuario();      // 'Visitante' se não logado

// Estatísticas para exibir no cabeçalho
try {
    // --- Espécies ---
    $esp_rows = $pdo->query(
        "SELECT status, COUNT(*) as total FROM especies_administrativo GROUP BY status"
    )->fetchAll(PDO::FETCH_ASSOC);
    $stat_esp = [];
    foreach ($esp_rows as $r) $stat_esp[$r['status']] = (int)$r['total'];
    $stat_esp_total       = array_sum($stat_esp);
    $stat_esp_sem_dados   = $stat_esp['sem_dados']      ?? 0;
    $stat_esp_internet    = $stat_esp['dados_internet'] ?? 0;
    $stat_esp_confirmada  = $stat_esp['descrita']       ?? 0;
    $stat_esp_registrada  = $stat_esp['registrada']     ?? 0;
    $stat_esp_publicada   = $stat_esp['publicado']      ?? 0;

    // --- Imagens ---
    $img_rows = $pdo->query(
        "SELECT origem, COUNT(*) as total FROM especies_imagens GROUP BY origem"
    )->fetchAll(PDO::FETCH_ASSOC);
    $stat_img = [];
    foreach ($img_rows as $r) $stat_img[$r['origem']] = (int)$r['total'];
    $stat_img_internet  = $stat_img['internet'] ?? 0;
    $stat_img_campo     = $stat_img['campo']    ?? 0;

    // --- Artigos ---
    $art_rows = $pdo->query(
        "SELECT status, COUNT(*) as total FROM artigos GROUP BY status"
    )->fetchAll(PDO::FETCH_ASSOC);
    $stat_art = [];
    foreach ($art_rows as $r) $stat_art[$r['status']] = (int)$r['total'];
    $stat_art_rascunho  = $stat_art['rascunho']  ?? 0;
    $stat_art_revisado  = $stat_art['revisado']  ?? 0;
    $stat_art_publicado = $stat_art['publicado'] ?? 0;

    // --- Colaboradores ---
    $col_rows = $pdo->query(
        "SELECT COALESCE(NULLIF(subtipo_colaborador,''), categoria) as tipo, COUNT(*) as total
         FROM usuarios WHERE categoria != 'visitante' AND ativo = 1
         GROUP BY tipo"
    )->fetchAll(PDO::FETCH_ASSOC);
    $stat_col = [];
    foreach ($col_rows as $r) $stat_col[$r['tipo']] = (int)$r['total'];

} catch (Exception $e) {
    $stat_esp_total = $stat_esp_sem_dados = $stat_esp_internet = 0;
    $stat_esp_confirmada = $stat_esp_registrada = $stat_esp_publicada = 0;
    $stat_img_internet = $stat_img_campo = 0;
    $stat_art_rascunho = $stat_art_revisado = $stat_art_publicado = 0;
    $stat_col = [];
}

// Painel destino baseado no tipo
$url_painel = ($tipo === 'gestor')
    ? APP_BASE . '/src/Controllers/controlador_gestor.php'
    : APP_BASE . '/src/Views/entrar_colaborador.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penomato — Plataforma Colaborativa de Espécies Florestais</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha384-blOohCVdhjmtROpu8+CfTnUWham9nkX7P7OZQMst+RUnhtoY/9qemFAkIKOYxDI3" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/estilo.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,400;1,700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; font-family: 'DM Sans', sans-serif;
            background: #f5f0ea; color: #1a1a1a;
            min-height: 100vh;
        }

        /* ── HERO ── */
        .hero {
            background: linear-gradient(160deg, #0b4d35 0%, #0b5e42 45%, #1a7a5a 100%);
            padding: 56px 24px 48px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        /* Padrão sutil de folhas no fundo */
        .hero::before {
            content: '';
            position: absolute; inset: 0;
            background-image: radial-gradient(circle at 20% 80%, rgba(255,255,255,.04) 0%, transparent 50%),
                              radial-gradient(circle at 80% 20%, rgba(255,255,255,.04) 0%, transparent 50%);
            pointer-events: none;
        }
        .hero-icon {
            width: 96px; height: 96px; border-radius: 50%;
            background: rgba(255,255,255,.15); border: 3px solid rgba(255,255,255,.35);
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px; font-size: 2.8rem; color: white;
        }
        .hero-titulo {
            font-family: 'Playfair Display', serif;
            font-size: 3.2rem; font-weight: 800;
            color: white; margin: 0 0 10px; line-height: 1.1;
        }
        .hero-subtitulo {
            font-size: 1.05rem; color: rgba(255,255,255,.8);
            max-width: 540px; margin: 0 auto 16px; line-height: 1.6;
        }
        .hero-badge {
            display: inline-block;
            background: rgba(255,255,255,.15); color: rgba(255,255,255,.9);
            border: 1px solid rgba(255,255,255,.25);
            padding: 5px 20px; border-radius: 40px;
            font-size: .82rem; font-weight: 600; letter-spacing: .04em;
        }

        /* ── STATS STRIP ── */
        .stats-strip {
            background: rgba(0,0,0,.18);
            border-top: 1px solid rgba(255,255,255,.1);
            margin-top: 36px; padding: 20px 24px 0;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0;
            text-align: left;
        }
        .stat-col {
            padding: 0 16px 20px;
            border-right: 1px solid rgba(255,255,255,.12);
        }
        .stat-col:first-child { padding-left: 0; }
        .stat-col:last-child  { border-right: none; padding-right: 0; }
        .stat-col-title {
            font-size: .64rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .14em; color: rgba(255,255,255,.5); margin-bottom: 8px;
        }
        .stat-row {
            display: flex; justify-content: space-between; align-items: baseline; gap: 6px;
            padding: 3px 0; border-bottom: 1px solid rgba(255,255,255,.06);
            font-size: .8rem;
        }
        .stat-row:last-child { border-bottom: none; }
        .stat-row-label { color: rgba(255,255,255,.72); }
        .stat-row-num   { font-weight: 700; color: white; white-space: nowrap; }
        .stat-row.destaque .stat-row-num { font-size: 1rem; }

        @media (max-width: 680px) {
            .stats-strip { grid-template-columns: repeat(2, 1fr); }
            .stat-col { border-right: none; }
            .stat-col:nth-child(odd) { border-right: 1px solid rgba(255,255,255,.12); }
        }
        @media (max-width: 400px) {
            .stats-strip { grid-template-columns: 1fr; }
            .stat-col:nth-child(odd) { border-right: none; }
        }

        /* ── WRAPPER ── */
        .wrapper {
            max-width: 760px; margin: 0 auto;
            padding: 40px 16px 64px;
            display: flex; flex-direction: column; gap: 12px;
        }

        /* ── SECTION LABEL ── */
        .section-label {
            font-size: .68rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: .16em; color: #a0876a;
            margin-bottom: 4px; display: flex; align-items: center; gap: 8px;
        }
        .section-label::after {
            content: ''; flex: 1; height: 1px; background: #d9d0c4;
        }

        /* ── ACTION CARDS ── */
        .cards-acoes { display: flex; flex-direction: column; gap: 14px; margin-bottom: 8px; }
        .card-acao {
            background: white; border-radius: 20px;
            border: 2px solid transparent;
            box-shadow: 0 2px 16px rgba(0,0,0,.09);
            padding: 40px 32px;
            display: flex; flex-direction: column; align-items: center;
            text-align: center; gap: 0;
            text-decoration: none; color: inherit;
            transition: border-color .2s, box-shadow .25s, transform .25s;
            -webkit-tap-highlight-color: transparent;
        }
        .card-acao:hover {
            border-color: var(--cor-primaria);
            box-shadow: 0 10px 32px rgba(11,94,66,.15);
            transform: translateY(-4px);
            color: inherit;
        }
        .card-acao-icon {
            width: 72px; height: 72px; border-radius: 50%; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; margin-bottom: 18px;
        }
        .card-acao-icon.verde     { background: #dcfce7; color: #15803d; }
        .card-acao-icon.teal      { background: #ccfbf1; color: #0f766e; }
        .card-acao-icon.esmeralda { background: #d1fae5; color: #065f46; }
        .card-acao-titulo {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem; font-weight: 800; color: #1a2634; margin-bottom: 10px;
        }
        .card-acao-desc {
            font-size: .95rem; color: #4b5563; line-height: 1.6;
            max-width: 460px; margin-bottom: 24px;
        }
        .card-acao-btn {
            display: inline-flex; align-items: center; gap: 8px;
            background: var(--cor-primaria); color: white;
            padding: 12px 36px; border-radius: 50px;
            font-weight: 700; font-size: .95rem;
            transition: background .2s, box-shadow .2s;
        }
        .card-acao:hover .card-acao-btn {
            background: var(--cor-primaria-hover);
            box-shadow: 0 8px 20px rgba(11,94,66,.3);
        }
        .card-acao-btn.teal     { background: #0f766e; }
        .card-acao:hover .card-acao-btn.teal { background: #0d6460; box-shadow: 0 8px 20px rgba(15,118,110,.3); }
        .card-acao-btn.esmeralda { background: #065f46; }
        .card-acao:hover .card-acao-btn.esmeralda { background: #064e3b; box-shadow: 0 8px 20px rgba(6,95,70,.3); }

        /* ── AUTH ── */
        .auth-box {
            background: white; border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,.08);
            padding: 28px 28px;
            margin-top: 8px;
        }
        .auth-saudacao {
            display: flex; align-items: center; gap: 10px;
            background: #f0fdf4; border: 1px solid #bbf7d0;
            border-radius: 10px; padding: 12px 16px;
            margin-bottom: 20px;
        }
        .auth-saudacao-nome { font-weight: 700; color: #15803d; font-size: .95rem; }
        .auth-saudacao-tipo {
            font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
            background: #15803d; color: white; padding: 2px 10px; border-radius: 20px;
        }
        .auth-btns {
            display: flex; gap: 10px; flex-wrap: wrap;
        }
        .btn-auth {
            flex: 1; min-width: 140px;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 12px 20px; border-radius: 10px;
            font-weight: 700; font-size: .9rem; text-decoration: none;
            border: 2px solid transparent; transition: all .2s; cursor: pointer;
        }
        .btn-auth-outline {
            background: white; color: var(--cor-primaria);
            border-color: var(--cor-primaria);
        }
        .btn-auth-outline:hover {
            background: var(--cor-primaria); color: white;
        }
        .btn-auth-filled {
            background: var(--cor-primaria); color: white;
            border-color: var(--cor-primaria);
        }
        .btn-auth-filled:hover { background: var(--cor-primaria-hover); border-color: var(--cor-primaria-hover); }
        .btn-auth-danger {
            background: white; color: #dc2626; border-color: #dc2626;
        }
        .btn-auth-danger:hover { background: #dc2626; color: white; }
        .auth-info {
            margin-top: 14px; text-align: center;
            font-size: .82rem; color: #94a3b8;
        }

        /* ── QUICK LINKS ── */
        .quick-links {
            display: flex; flex-wrap: wrap; gap: 6px;
            background: #f0fdf4; border-radius: 10px;
            padding: 12px 14px; margin-top: 14px;
        }
        .quick-links a {
            display: inline-flex; align-items: center; gap: 6px;
            color: var(--cor-primaria); font-weight: 600; font-size: .85rem;
            text-decoration: none; padding: 5px 12px; border-radius: 20px;
            transition: background .15s, color .15s;
        }
        .quick-links a:hover { background: var(--cor-primaria); color: white; }

        /* ── FOOTER ── */
        .footer {
            text-align: center; margin-top: 20px;
            font-size: .78rem; color: #94a3b8; line-height: 1.7;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 600px) {
            .hero { padding: 40px 16px 36px; }
            .hero-titulo { font-size: 2.2rem; }
            .hero-subtitulo { font-size: .95rem; }
            .hero-icon { width: 76px; height: 76px; font-size: 2.2rem; }
            .card-acao { padding: 28px 20px 24px; }
            .card-acao-icon { width: 56px; height: 56px; font-size: 1.5rem; margin-bottom: 12px; }
            .card-acao-titulo { font-size: 1.25rem; }
            .card-acao-desc { font-size: .88rem; margin-bottom: 18px; }
            .card-acao-btn { padding: 10px 28px; font-size: .88rem; }
            .auth-box { padding: 20px 16px; }
            .btn-auth { min-width: 120px; font-size: .85rem; padding: 10px 14px; }
        }
    </style>
</head>
<body>

<!-- HERO -->
<div class="hero">
    <div class="hero-icon"><i class="fas fa-leaf"></i></div>
    <h1 class="hero-titulo">Penomato</h1>
    <p class="hero-subtitulo">Plataforma colaborativa para documentação botânica com validação científica</p>
    <span class="hero-badge">Bioma: Cerrado (MVP)</span>

    <!-- Estatísticas -->
    <div class="stats-strip">

        <div class="stat-col">
            <div class="stat-col-title">Espécies</div>
            <div class="stat-row destaque">
                <span class="stat-row-label">Cadastradas</span>
                <span class="stat-row-num"><?= number_format($stat_esp_total, 0, ',', '.') ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Sem dados</span>
                <span class="stat-row-num"><?= number_format($stat_esp_sem_dados, 0, ',', '.') ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Da internet</span>
                <span class="stat-row-num"><?= number_format($stat_esp_internet, 0, ',', '.') ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Confirmadas</span>
                <span class="stat-row-num"><?= number_format($stat_esp_confirmada, 0, ',', '.') ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Registradas</span>
                <span class="stat-row-num"><?= number_format($stat_esp_registrada, 0, ',', '.') ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Publicadas</span>
                <span class="stat-row-num"><?= number_format($stat_esp_publicada, 0, ',', '.') ?></span>
            </div>
        </div>

        <div class="stat-col">
            <div class="stat-col-title">Imagens</div>
            <div class="stat-row">
                <span class="stat-row-label">Da internet</span>
                <span class="stat-row-num"><?= number_format($stat_img_internet, 0, ',', '.') ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Exsicatas</span>
                <span class="stat-row-num"><?= number_format($stat_img_campo, 0, ',', '.') ?></span>
            </div>
        </div>

        <div class="stat-col">
            <div class="stat-col-title">Artigos</div>
            <div class="stat-row">
                <span class="stat-row-label">Rascunho</span>
                <span class="stat-row-num"><?= number_format($stat_art_rascunho, 0, ',', '.') ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Revisado</span>
                <span class="stat-row-num"><?= number_format($stat_art_revisado, 0, ',', '.') ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Publicado</span>
                <span class="stat-row-num"><?= number_format($stat_art_publicado, 0, ',', '.') ?></span>
            </div>
        </div>

        <div class="stat-col">
            <div class="stat-col-title">Colaboradores</div>
            <?php
            $labels_col = [
                'identificador' => 'Identificador',
                'especialista'  => 'Especialista',
                'gestor'        => 'Gestor',
                'dev'           => 'Dev',
            ];
            foreach ($labels_col as $key => $label):
                $n = $stat_col[$key] ?? 0;
            ?>
            <div class="stat-row">
                <span class="stat-row-label"><?= $label ?></span>
                <span class="stat-row-num"><?= number_format($n, 0, ',', '.') ?></span>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<!-- CONTEÚDO PRINCIPAL -->
<div class="wrapper">

    <!-- Cards de acesso -->
    <div class="section-label"><i class="fas fa-compass"></i> Explorar o acervo</div>

    <div class="cards-acoes">

        <a href="<?= APP_BASE ?>/src/Views/publico/busca_caracteristicas.php" class="card-acao">
            <div class="card-acao-icon verde"><i class="fas fa-search"></i></div>
            <div class="card-acao-titulo">Pesquisar espécies</div>
            <div class="card-acao-desc">Busque por características morfológicas, nome científico ou nome popular</div>
            <span class="card-acao-btn"><i class="fas fa-search"></i> Acessar busca</span>
        </a>

        <a href="<?= APP_BASE ?>/src/Views/matrizes/index.php" class="card-acao">
            <div class="card-acao-icon teal"><i class="fas fa-tree"></i></div>
            <div class="card-acao-titulo">Banco de matrizes</div>
            <div class="card-acao-desc">Mapeie e encontre árvores nativas do Cerrado para coleta de sementes e material propagativo</div>
            <span class="card-acao-btn teal"><i class="fas fa-map-marked-alt"></i> Acessar mapa</span>
        </a>

        <a href="<?= APP_BASE ?>/src/Views/publico/flora_cerrado.php" class="card-acao">
            <div class="card-acao-icon esmeralda"><i class="fas fa-database"></i></div>
            <div class="card-acao-titulo">Flora do Cerrado</div>
            <div class="card-acao-desc">+14.000 espécies nativas com dados taxonômicos oficiais da base REFLORA — Jardim Botânico do Rio de Janeiro</div>
            <span class="card-acao-btn esmeralda"><i class="fas fa-leaf"></i> Explorar flora</span>
        </a>

    </div>

    <!-- Auth -->
    <div class="section-label" style="margin-top:16px;"><i class="fas fa-lock"></i> Acesso ao sistema</div>

    <div class="auth-box">

        <?php if (!$logado): ?>

            <p style="text-align:center;color:#64748b;font-size:.9rem;margin:0 0 18px;">
                Faça login para contribuir com dados, imagens e revisões
            </p>
            <div class="auth-btns">
                <a href="<?= APP_BASE ?>/src/Views/auth/login.php" class="btn-auth btn-auth-outline">
                    <i class="fas fa-sign-in-alt"></i> Entrar
                </a>
                <a href="<?= APP_BASE ?>/src/Views/auth/cadastro.php" class="btn-auth btn-auth-filled">
                    <i class="fas fa-user-plus"></i> Cadastrar-se
                </a>
            </div>

        <?php else: ?>

            <div class="auth-saudacao">
                <i class="fas fa-user-circle" style="font-size:1.5rem;color:#15803d;flex-shrink:0;"></i>
                <div>
                    <div class="auth-saudacao-nome">Olá, <?= htmlspecialchars($nome) ?>!</div>
                </div>
                <span class="auth-saudacao-tipo" style="margin-left:auto;"><?= htmlspecialchars(ucfirst($tipo)) ?></span>
            </div>

            <div class="auth-btns">
                <a href="<?= $url_painel ?>" class="btn-auth btn-auth-outline">
                    <i class="fas fa-tachometer-alt"></i>
                    <?= $tipo === 'gestor' ? 'Painel do Gestor' : 'Meu Painel' ?>
                </a>
                <a href="<?= APP_BASE ?>/src/Views/usuario/meu_perfil.php" class="btn-auth btn-auth-outline">
                    <i class="fas fa-user"></i> Meu Perfil
                </a>
                <a href="<?= APP_BASE ?>/src/Controllers/auth/logout_controlador.php" class="btn-auth btn-auth-danger">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>

            <?php if (in_array($tipo, ['colaborador', 'gestor'])): ?>
            <div class="quick-links">
                <a href="<?= APP_BASE ?>/src/Views/colaborador/upload_imagem.php">
                    <i class="fas fa-camera"></i> Upload de Imagens
                </a>
                <a href="<?= APP_BASE ?>/src/Views/colaborador/cadastrar_caracteristicas.php">
                    <i class="fas fa-pen-fancy"></i> Descrever Espécie
                </a>
            </div>
            <?php elseif ($tipo === 'revisor'): ?>
            <div class="quick-links">
                <a href="<?= APP_BASE ?>/src/Views/revisor/painel_revisor.php">
                    <i class="fas fa-clipboard-check"></i> Fila de Revisão
                </a>
            </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>

    <!-- Footer -->
    <div class="footer">
        © <?= date('Y') ?> Penomato<br>
        Desenvolvido como Projeto Integrador do Curso de Tecnologia da Informação da UFMS,<br>
        em parceria com o Grupo de Estudos em Botânica e Recursos Florestais da UEMS.
    </div>

</div>

</body>
</html>
