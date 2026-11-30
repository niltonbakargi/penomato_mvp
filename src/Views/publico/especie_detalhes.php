<?php
// ================================================
// RESULTADO DA BUSCA POR CARACTERÍSTICAS
// ================================================

session_start();
require_once __DIR__ . '/../../../config/banco_de_dados.php';
require_once __DIR__ . '/../../helpers/autores_artigo.php';

// Aceita POST (busca por filtros) ou GET ?id=X (espécie individual)
$modo_id = isset($_GET['id']) && is_numeric($_GET['id']);

if (!$modo_id && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . APP_BASE . '/src/Views/publico/busca_caracteristicas.php');
    exit;
}

// ================================================
// MONTAR WHERE DINAMICAMENTE
// ================================================

if ($modo_id) {
    $where_sql  = 'WHERE e.id = ?';
    $parametros = [(int)$_GET['id']];
} else {
    $campos_like = ['nome_cientifico_completo', 'nome_popular', 'familia'];
    $todos_campos = [
        'nome_cientifico_completo', 'nome_popular', 'familia',
        'forma_folha', 'filotaxia_folha', 'tipo_folha', 'divisao_folha', 'paridade_pinnacao',
        'tamanho_folha', 'textura_folha', 'margem_folha', 'venacao_folha',
        'cor_flores', 'simetria_floral', 'numero_petalas', 'tamanho_flor', 'disposicao_flores', 'aroma',
        'tipo_fruto', 'tamanho_fruto', 'cor_fruto', 'textura_fruto', 'dispersao_fruto', 'aroma_fruto',
        'tipo_semente', 'tamanho_semente', 'cor_semente', 'textura_semente', 'quantidade_sementes',
        'tipo_caule', 'textura_caule', 'cor_caule', 'forma_caule', 'modificacao_caule',
        'ramificacao_caule', 'possui_espinhos', 'possui_latex'
    ];

    $condicoes  = ["e.status != 'sem_dados'"];
    $parametros = [];

    foreach ($todos_campos as $campo) {
        $val = isset($_POST[$campo]) ? trim($_POST[$campo]) : '';
        if ($val === '' || $val === 'todos') continue;
        if (in_array($campo, $campos_like)) {
            $condicoes[] = "c.$campo LIKE ?";
            $parametros[] = '%' . $val . '%';
        } else {
            $condicoes[] = "c.$campo = ?";
            $parametros[] = $val;
        }
    }

    $where_sql = 'WHERE ' . implode(' AND ', $condicoes);
}

// ================================================
// QUERY PRINCIPAL — espécies com características
// ================================================

$sql = "SELECT
            e.id,
            e.nome_cientifico,
            e.status,
            c.nome_cientifico_completo,
            c.nome_popular,
            c.familia,
            c.sinonimos,
            c.referencias,
            c.forma_folha, c.filotaxia_folha, c.tipo_folha, c.divisao_folha, c.paridade_pinnacao,
            c.tamanho_folha, c.textura_folha, c.margem_folha, c.venacao_folha,
            c.cor_flores, c.simetria_floral, c.numero_petalas, c.tamanho_flor, c.disposicao_flores, c.aroma,
            c.tipo_fruto, c.tamanho_fruto, c.cor_fruto, c.textura_fruto, c.dispersao_fruto, c.aroma_fruto,
            c.tipo_semente, c.tamanho_semente, c.cor_semente, c.textura_semente, c.quantidade_sementes,
            c.tipo_caule, c.textura_caule, c.cor_caule, c.forma_caule, c.modificacao_caule,
            c.ramificacao_caule,
            c.possui_espinhos, c.possui_latex, c.possui_seiva, c.possui_resina
        FROM especies_caracteristicas c
        INNER JOIN especies_administrativo e ON c.especie_id = e.id
        $where_sql
        ORDER BY c.nome_cientifico_completo
        LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    header('Location: ' . APP_BASE . '/src/Views/publico/busca_caracteristicas.php?sem_resultado=1');
    exit;
}

// ================================================
// MONTAR ARRAY $especies
// ================================================

$especies = [];
$ids = [];

foreach ($rows as $r) {
    $esp = [
        'id'          => $r['id'],
        'nome'        => !empty($r['nome_cientifico_completo']) ? $r['nome_cientifico_completo'] : $r['nome_cientifico'],
        'nome_popular'=> $r['nome_popular'] ?? '',
        'familia'     => $r['familia'] ?? '',
        'sinonimos'   => $r['sinonimos'] ?? '',
        'referencias' => $r['referencias'] ?? '',
        'status'      => $r['status'],
        'folha' => array_filter([
            'Forma'     => $r['forma_folha'],
            'Filotaxia' => $r['filotaxia_folha'],
            'Tipo'      => $r['tipo_folha'],
            'Divisão'   => $r['divisao_folha'],
            'Paridade'  => $r['paridade_pinnacao'],
            'Tamanho'   => $r['tamanho_folha'],
            'Textura'   => $r['textura_folha'],
            'Margem'    => $r['margem_folha'],
            'Venação'   => $r['venacao_folha'],
        ]),
        'flor' => array_filter([
            'Cor'        => $r['cor_flores'],
            'Simetria'   => $r['simetria_floral'],
            'Pétalas'    => $r['numero_petalas'],
            'Tamanho'    => $r['tamanho_flor'],
            'Disposição' => $r['disposicao_flores'],
            'Aroma'      => $r['aroma'],
        ]),
        'fruto' => array_filter([
            'Tipo'      => $r['tipo_fruto'],
            'Tamanho'   => $r['tamanho_fruto'],
            'Cor'       => $r['cor_fruto'],
            'Textura'   => $r['textura_fruto'],
            'Dispersão' => $r['dispersao_fruto'],
            'Aroma'     => $r['aroma_fruto'],
        ]),
        'semente' => array_filter([
            'Tipo'       => $r['tipo_semente'],
            'Tamanho'    => $r['tamanho_semente'],
            'Cor'        => $r['cor_semente'],
            'Textura'    => $r['textura_semente'],
            'Quantidade' => $r['quantidade_sementes'],
        ]),
        'caule' => array_filter([
            'Tipo'        => $r['tipo_caule'],
            'Textura'     => $r['textura_caule'],
            'Cor'         => $r['cor_caule'],
            'Forma'       => $r['forma_caule'],
            'Ramificação' => $r['ramificacao_caule'],
            'Modificação' => $r['modificacao_caule'],
        ]),
        'outras' => array_filter([
            'Espinhos' => $r['possui_espinhos'],
            'Látex'    => $r['possui_latex'],
            'Seiva'    => $r['possui_seiva'],
            'Resina'   => $r['possui_resina'],
        ]),
    ];
    $especies[] = $esp;
    $ids[] = (int)$r['id'];
}

$total = count($especies);

// ================================================
// QUERY IMAGENS
// ================================================

$imagens = [];
if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt_img = $pdo->prepare("SELECT especie_id, parte_planta, caminho_imagem,
            fonte_nome, fonte_url, autor_imagem, licenca
        FROM especies_imagens
        WHERE especie_id IN ($placeholders)
        ORDER BY especie_id, data_upload DESC");
    $stmt_img->execute($ids);
    $raiz_fisica = __DIR__ . '/../../../';
    foreach ($stmt_img->fetchAll(PDO::FETCH_ASSOC) as $img) {
        if (!file_exists($raiz_fisica . $img['caminho_imagem'])) continue;
        $imagens[$img['especie_id']][$img['parte_planta']][] = [
            'url'       => APP_BASE . '/' . $img['caminho_imagem'],
            'fonte'     => $img['fonte_nome']    ?? '',
            'fonte_url' => $img['fonte_url']     ?? '',
            'autor'     => $img['autor_imagem']  ?? '',
            'licenca'   => $img['licenca']       ?? '',
        ];
    }
}

// ================================================
// QUERY EXEMPLARES
// ================================================

$exemplares = [];
try {
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt_ex = $pdo->prepare("SELECT especie_id, latitude, longitude, cidade, estado, codigo
            FROM exemplares
            WHERE especie_id IN ($placeholders)
              AND latitude IS NOT NULL
              AND longitude IS NOT NULL");
        $stmt_ex->execute($ids);
        foreach ($stmt_ex->fetchAll(PDO::FETCH_ASSOC) as $ex) {
            $exemplares[$ex['especie_id']][] = [
                'lat'    => $ex['latitude'],
                'lng'    => $ex['longitude'],
                'cidade' => $ex['cidade'],
                'estado' => $ex['estado'],
                'codigo' => $ex['codigo'],
            ];
        }
    }
} catch (Exception $e) {
    $exemplares = [];
}

// ================================================
// QUERY ARTIGOS
// ================================================
$artigos_map = [];
if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt_art = $pdo->prepare("SELECT especie_id, texto_html, status FROM artigos WHERE especie_id IN ($placeholders)");
    $stmt_art->execute($ids);
    foreach ($stmt_art->fetchAll(PDO::FETCH_ASSOC) as $art) {
        $artigos_map[$art['especie_id']] = ['html' => $art['texto_html'], 'status' => $art['status']];
    }
}
foreach ($especies as &$esp) {
    $art = $artigos_map[$esp['id']] ?? null;
    $esp['artigo_html']   = $art ? $art['html']   : null;
    $esp['artigo_status'] = $art ? $art['status']  : null;
}
unset($esp);

// ================================================
// QUERY AUTORES (identificadores + orientador)
// ================================================
$autores_map = [];
if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt_aut = $pdo->prepare("
        SELECT
            ea.id AS especie_id,
            u1.nome        AS nome_identificador,
            u1.instituicao AS inst_identificador,
            u2.nome        AS nome_orientador,
            u2.instituicao AS inst_orientador,
            u2.subtipo_colaborador AS subtipo_orientador
        FROM especies_administrativo ea
        LEFT JOIN usuarios u1 ON u1.id = ea.autor_dados_internet_id
        LEFT JOIN usuarios u2 ON u2.id = ea.atribuido_a
        WHERE ea.id IN ($placeholders)
    ");
    $stmt_aut->execute($ids);
    foreach ($stmt_aut->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $autores = [];
        if (!empty($row['nome_identificador'])) {
            $autores[] = [
                'nome'  => $row['nome_identificador'],
                'inst'  => $row['inst_identificador'] ?? '',
                'papel' => 'Identificador',
            ];
        }
        if (!empty($row['nome_orientador'])) {
            $autores[] = [
                'nome'  => $row['nome_orientador'],
                'inst'  => $row['inst_orientador'] ?? '',
                'papel' => 'Especialista',
            ];
        }
        $autores_map[$row['especie_id']] = $autores;
    }
}
foreach ($especies as &$esp) {
    $esp['autores'] = $autores_map[$esp['id']] ?? [];
}
unset($esp);

$j_especies   = json_encode(array_values($especies), JSON_UNESCAPED_UNICODE);
$j_imagens    = json_encode($imagens, JSON_UNESCAPED_UNICODE);
$j_exemplares = json_encode($exemplares, JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espécies — Penomato</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha384-blOohCVdhjmtROpu8+CfTnUWham9nkX7P7OZQMst+RUnhtoY/9qemFAkIKOYxDI3" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/estilo.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,400;1,700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { background: #f5f0ea; color: #1a1a1a; margin: 0; font-family: 'DM Sans', sans-serif; }

        /* ── HEADER ── */
        .header {
            height: 56px; background: var(--cor-primaria);
            position: sticky; top: 0; z-index: 100;
            display: flex; align-items: center; justify-content: space-between; padding: 0 24px;
        }
        .header-logo { font-size: 1.1rem; font-weight: 700; color: white; display: flex; align-items: center; gap: 8px; }
        .header-count { font-size: .85rem; color: rgba(255,255,255,.75); }
        .btn-voltar {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255,255,255,.15); color: white; text-decoration: none;
            padding: 7px 16px; border-radius: 30px; font-size: .875rem; font-weight: 600;
            transition: background .2s; white-space: nowrap;
        }
        .btn-voltar:hover { background: rgba(255,255,255,.28); }

        /* ── WRAPPER ── */
        .paginas {
            max-width: 860px; margin: 0 auto;
            padding: 32px 16px 80px;
            display: flex; flex-direction: column; gap: 48px;
        }

        /* ── FICHA ── */
        .ficha {
            background: white; border-radius: 12px;
            box-shadow: 0 2px 20px rgba(0,0,0,.13), 0 1px 4px rgba(0,0,0,.07);
            overflow: hidden;
        }

        /* ── HERO ── */
        .ficha-hero {
            height: 300px; position: relative;
            background-color: #1a2634;
            background-position: center; background-size: cover; background-repeat: no-repeat;
        }
        .ficha-hero-overlay {
            position: absolute; inset: 0;
            background: linear-gradient(to top, rgba(0,0,0,.88) 0%, rgba(0,0,0,.3) 55%, transparent 100%);
            display: flex; flex-direction: column; justify-content: flex-end;
            padding: 28px 32px;
        }
        .hero-familia {
            font-size: .68rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .18em; color: #c8b48a; margin-bottom: 5px;
        }
        .hero-popular {
            font-family: 'Playfair Display', serif; font-size: 2.4rem; font-weight: 800;
            color: white; line-height: 1.1; margin: 0 0 5px;
        }
        .hero-cientifico {
            font-family: 'Playfair Display', serif; font-size: 1.05rem; font-style: italic;
            color: rgba(255,255,255,.75); display: flex; align-items: center; gap: 8px; margin-bottom: 14px;
        }
        .hero-status {
            display: inline-flex; align-items: center;
            padding: 4px 14px; border-radius: 30px;
            font-size: .73rem; font-weight: 700; align-self: flex-start;
        }
        .st-publicado      { background: #dcfce7; color: #15803d; }
        .st-revisada       { background: #dbeafe; color: #1d4ed8; }
        .st-em_revisao     { background: #ede9fe; color: #6d28d9; }
        .st-registrada     { background: #cffafe; color: #0e7490; }
        .st-descrita       { background: #fef3c7; color: #92400e; }
        .st-dados_internet { background: #f1f5f9; color: #475569; }
        .st-contestado     { background: #fee2e2; color: #991b1b; }
        .btn-falar {
            background: none; border: none; cursor: pointer;
            color: rgba(255,255,255,.6); font-size: .9rem; padding: 2px 4px;
            transition: color .2s; flex-shrink: 0;
        }
        .btn-falar:hover { color: white; }
        .btn-falar.falando { color: #fbbf24; animation: pulsar .6s infinite alternate; }
        @keyframes pulsar { from { opacity: .5; } to { opacity: 1; } }

        /* ── GALERIA ── */
        .ficha-galeria {
            display: grid; grid-template-columns: repeat(4, 1fr);
            gap: 3px; background: #111; padding: 3px;
        }
        @media (max-width: 520px) { .ficha-galeria { grid-template-columns: repeat(2, 1fr); } }
        .gal-item {
            aspect-ratio: 1; overflow: hidden; cursor: pointer;
            position: relative; background: #1a2634;
            -webkit-tap-highlight-color: transparent;
        }
        .gal-item img {
            width: 100%; height: 100%; object-fit: cover;
            display: block; transition: transform .3s;
            pointer-events: none;
        }
        .gal-item:hover img, .gal-item:focus img { transform: scale(1.08); }
        .gal-parte {
            position: absolute; bottom: 0; left: 0; right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,.72));
            color: rgba(255,255,255,.92); font-size: .62rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .07em;
            padding: 18px 6px 5px; text-align: center;
            pointer-events: none;
        }

        /* ── CONTEÚDO ── */
        .ficha-conteudo { padding: 28px 32px; display: flex; flex-direction: column; gap: 24px; }

        /* ── ARTIGO ── */
        .ficha-artigo-texto .art-titulo,
        .ficha-artigo-texto .art-familia,
        .ficha-artigo-texto .art-sinonimos,
        .ficha-artigo-texto .art-nomes,
        .ficha-artigo-texto .art-autores,
        .ficha-artigo-texto style    { display: none; }
        .ficha-artigo-texto .art-galeria { display: none; }
        .ficha-artigo-texto .art-secao {
            font-family: 'Playfair Display', serif; font-size: .95rem;
            font-weight: 700; font-style: italic; color: var(--cor-primaria);
            margin: 22px 0 8px; padding-bottom: 4px;
            border-bottom: 1px solid #e5ddd4;
        }
        .ficha-artigo-texto .art-paragrafo {
            font-family: 'DM Sans', sans-serif; font-size: .92rem;
            line-height: 1.85; color: #2c2c2c;
            text-align: justify; text-indent: 1.2em; margin-bottom: 0;
        }
        .ficha-artigo-texto .art-refs {
            font-size: .8rem; line-height: 1.6; padding-left: 18px; color: #3a3a3a;
        }
        .ficha-artigo-texto .art-refs li { margin-bottom: 4px; }
        .ficha-artigo-texto .art-ref { font-size: .7rem; color: var(--cor-primaria); vertical-align: super; }
        .sup-link {
            color: var(--cor-primaria); text-decoration: none; font-weight: 700;
            font-size: .75em; vertical-align: super; border-bottom: 1px dotted var(--cor-primaria);
        }
        .sup-link:hover { color: var(--cor-primaria-hover); }

        /* ── CARACTERÍSTICAS ── */
        .secao-titulo {
            font-size: .68rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: .14em; color: #a0876a; margin-bottom: 10px;
            display: flex; align-items: center; gap: 7px;
        }
        .caract-grupo {
            border: 1px solid #e5ddd4; border-radius: 8px; overflow: hidden; margin-bottom: 8px;
        }
        .caract-grupo summary {
            display: flex; align-items: center; gap: 8px;
            padding: 11px 16px; cursor: pointer; list-style: none;
            font-size: .88rem; font-weight: 700; color: var(--cor-primaria);
            background: #faf8f5; user-select: none;
        }
        .caract-grupo summary::-webkit-details-marker { display: none; }
        .caract-grupo summary::after {
            content: '\f078'; font-family: 'Font Awesome 6 Free'; font-weight: 900;
            font-size: .68rem; margin-left: auto; color: #a0876a; transition: transform .2s;
        }
        .caract-grupo[open] summary::after { transform: rotate(180deg); }
        .caract-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(165px, 1fr));
        }
        .caract-item { padding: 10px 14px; border-top: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; }
        .caract-label {
            font-size: .67rem; text-transform: uppercase; letter-spacing: .4px;
            color: #94a3b8; font-weight: 700; margin-bottom: 2px;
        }
        .caract-valor { font-size: .9rem; color: #1a2634; font-weight: 500; }

        /* ── CRÉDITOS ── */
        .ficha-creditos { background: #faf8f5; border-top: 1px solid #e5ddd4; padding: 16px 32px; }
        .creditos-titulo {
            font-size: .64rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: .13em; color: #94a3b8; margin-bottom: 10px;
            display: flex; align-items: center; gap: 6px;
        }
        .creditos-pessoas { display: flex; flex-wrap: wrap; gap: 8px 20px; margin-bottom: 10px; }
        .credito-pessoa { display: flex; align-items: center; gap: 6px; }
        .credito-pessoa-nome { font-size: .84rem; font-weight: 600; color: #1e293b; }
        .credito-num {
            display: inline-flex; align-items: center; justify-content: center;
            width: 17px; height: 17px; border-radius: 50%;
            background: var(--cor-primaria); color: white; font-size: .6rem; font-weight: 700;
            cursor: default;
        }
        .creditos-legenda { display: flex; flex-wrap: wrap; gap: 5px 16px; border-top: 1px solid #ede8e0; padding-top: 8px; }
        .legenda-item { display: flex; align-items: center; gap: 4px; font-size: .72rem; color: #64748b; }
        .legenda-num {
            display: inline-flex; align-items: center; justify-content: center;
            width: 15px; height: 15px; border-radius: 50%;
            background: #e2e8f0; color: #475569; font-size: .57rem; font-weight: 700;
        }

        /* ── RODAPÉ DA FICHA ── */
        .ficha-rodape {
            padding: 14px 32px; border-top: 1px solid #e5ddd4; background: #f7f4f0;
            display: flex; align-items: center; justify-content: flex-end; gap: 12px;
        }
        .btn-pdf {
            display: inline-flex; align-items: center; gap: 8px;
            background: var(--cor-primaria); color: white; text-decoration: none;
            padding: 9px 22px; border-radius: 30px; font-weight: 700; font-size: .875rem;
            transition: background .2s;
        }
        .btn-pdf:hover { background: var(--cor-primaria-hover); }
        .btn-sem-artigo { font-size: .8rem; color: #94a3b8; font-style: italic; }

        /* ── LIGHTBOX ── */
        .lb {
            display: none; position: fixed; inset: 0; z-index: 9999;
            background: rgba(0,0,0,.96);
            flex-direction: column; align-items: center; justify-content: center;
            touch-action: none;
        }
        .lb.ativo { display: flex; }
        .lb-fechar {
            position: absolute; top: 14px; right: 16px;
            background: rgba(255,255,255,.12); border: none; color: white;
            width: 40px; height: 40px; border-radius: 50%; font-size: 1.3rem;
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: background .2s; z-index: 2; line-height: 1;
        }
        .lb-fechar:hover { background: rgba(255,255,255,.28); }
        .lb-nav {
            position: absolute; top: 50%; transform: translateY(-50%);
            background: rgba(255,255,255,.12); border: none; color: white;
            width: 48px; height: 48px; border-radius: 50%; font-size: 1rem;
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: background .2s, opacity .2s; z-index: 2;
        }
        .lb-nav:hover { background: rgba(255,255,255,.28); }
        .lb-nav[disabled] { opacity: 0; pointer-events: none; }
        .lb-prev { left: 14px; }
        .lb-next { right: 14px; }
        .lb-frame {
            max-width: 92vw; max-height: 80vh;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden;
        }
        .lb-frame img {
            max-width: 92vw; max-height: 80vh;
            object-fit: contain; border-radius: 4px; display: block;
            user-select: none; -webkit-user-drag: none;
            transform-origin: center center; will-change: transform;
        }
        .lb-caption {
            margin-top: 14px; text-align: center; display: flex; flex-direction: column; gap: 4px;
        }
        .lb-parte { color: rgba(255,255,255,.85); font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .12em; }
        .lb-cred  { color: #94a3b8; font-size: .74rem; }
        .lb-counter { margin-top: 6px; color: rgba(255,255,255,.35); font-size: .72rem; }

        /* ── RESPONSIVE ── */
        @media (max-width: 640px) {
            .ficha-hero { height: 230px; }
            .ficha-hero-overlay { padding: 20px 18px; }
            .hero-popular { font-size: 1.7rem; }
            .hero-cientifico { font-size: .9rem; }
            .ficha-conteudo { padding: 20px 16px; }
            .ficha-creditos, .ficha-rodape { padding-left: 16px; padding-right: 16px; }
            .header-count { display: none; }
            .paginas { padding: 12px 10px 60px; gap: 28px; }
            .lb-prev { left: 6px; }
            .lb-next { right: 6px; }
        }
    </style>
</head>
<body>

<!-- LIGHTBOX -->
<div class="lb" id="lb">
    <button class="lb-fechar" id="lb-fechar" aria-label="Fechar">&times;</button>
    <button class="lb-nav lb-prev" id="lb-prev" aria-label="Anterior"><i class="fas fa-chevron-left"></i></button>
    <button class="lb-nav lb-next" id="lb-next" aria-label="Próxima"><i class="fas fa-chevron-right"></i></button>
    <div class="lb-frame">
        <img id="lb-img" src="" alt="">
    </div>
    <div class="lb-caption">
        <div class="lb-parte"  id="lb-parte"></div>
        <div class="lb-cred"   id="lb-cred"></div>
    </div>
    <div class="lb-counter" id="lb-counter"></div>
</div>

<!-- HEADER -->
<div class="header">
    <div style="display:flex;align-items:center;gap:16px;">
        <span class="header-logo"><i class="fas fa-leaf"></i> Penomato</span>
        <span class="header-count"><?= $total ?> espécie(s) encontrada(s)</span>
    </div>
    <a href="<?= APP_BASE ?>/src/Views/publico/busca_caracteristicas.php" class="btn-voltar">
        <i class="fas fa-arrow-left"></i> Voltar à busca
    </a>
</div>

<div class="paginas">
<?php

$partes_info = [
    'habito'            => 'Hábito',
    'folha'             => 'Folha',
    'flor'              => 'Flor',
    'fruto'             => 'Fruto',
    'caule'             => 'Caule',
    'semente'           => 'Semente',
    'exsicata_completa' => 'Exsicata',
    'detalhe'           => 'Detalhe',
];

$status_label = [
    'sem_dados'      => 'Sem dados',
    'dados_internet' => 'Dados da internet',
    'descrita'       => 'Descrita',
    'registrada'     => 'Registrada',
    'em_revisao'     => 'Em revisão',
    'revisada'       => 'Revisada',
    'contestado'     => 'Contestado',
    'publicado'      => 'Publicado',
];

$legenda_acoes = [
    1 => 'Compilou os dados',
    2 => 'Validou morfologicamente',
    3 => 'Registrou as imagens',
    4 => 'Fez a revisão científica',
    5 => 'Publicou',
];

$papel_para_num = [
    'Compilação de dados'   => 1,
    'Validação morfológica' => 2,
    'Coleta de campo'       => 3,
    'Revisão científica'    => 4,
    'Gestão editorial'      => 5,
];

foreach ($especies as $esp):
    $espId = $esp['id'];

    // Créditos
    $autores_credito = montarAutoresArtigo($pdo, $espId);
    $acoes_usadas = [];
    foreach ($autores_credito as &$ac) {
        $nums = [];
        foreach ($ac['papeis'] as $papel) {
            foreach ($papel_para_num as $chave => $num) {
                if (str_starts_with($papel, $chave)) { $nums[] = $num; break; }
            }
        }
        sort($nums);
        $ac['numeros'] = $nums;
        foreach ($nums as $n) $acoes_usadas[$n] = true;
    }
    unset($ac);
    ksort($acoes_usadas);

    // Montar lista plana de imagens para a galeria
    $imgs_esp   = $imagens[$espId] ?? [];
    $todas_imgs = [];
    foreach ($partes_info as $parte => $parte_label) {
        foreach ($imgs_esp[$parte] ?? [] as $img) {
            $cp = [];
            if ($img['autor'])   $cp[] = $img['autor'];
            if ($img['fonte'])   $cp[] = $img['fonte'];
            if ($img['licenca']) $cp[] = '(' . $img['licenca'] . ')';
            $todas_imgs[] = [
                'url'       => $img['url'],
                'parte'     => $parte_label,
                'cred'      => implode(' · ', $cp),
                'fonte_url' => $img['fonte_url'],
            ];
        }
    }

    $foto_hero = !empty($todas_imgs) ? $todas_imgs[0]['url'] : '';
    $st        = $esp['status'] ?? 'sem_dados';
?>

<article class="ficha" id="esp-<?= $espId ?>">

    <!-- HERO -->
    <div class="ficha-hero"<?= $foto_hero ? ' style="background-image:url(\'' . htmlspecialchars($foto_hero, ENT_QUOTES) . '\')"' : '' ?>>
        <div class="ficha-hero-overlay">
            <?php if ($esp['familia']): ?>
            <div class="hero-familia"><?= htmlspecialchars($esp['familia']) ?></div>
            <?php endif; ?>
            <?php if ($esp['nome_popular']): ?>
            <h1 class="hero-popular"><?= htmlspecialchars(mb_strtoupper($esp['nome_popular'])) ?></h1>
            <?php endif; ?>
            <div class="hero-cientifico">
                <em><?= htmlspecialchars($esp['nome']) ?></em>
                <button class="btn-falar" onclick="falarNome(this)"
                        data-nome="<?= htmlspecialchars(implode(' ', array_slice(explode(' ', $esp['nome']), 0, 2))) ?>"
                        title="Ouvir pronúncia">
                    <i class="fa-solid fa-volume-high"></i>
                </button>
            </div>
            <?php if ($st && $st !== 'sem_dados'): ?>
            <span class="hero-status st-<?= htmlspecialchars($st) ?>"><?= htmlspecialchars($status_label[$st] ?? $st) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- GALERIA DE IMAGENS -->
    <?php if (!empty($todas_imgs)): ?>
    <div class="ficha-galeria" id="gal-<?= $espId ?>">
        <?php foreach ($todas_imgs as $idx => $img): ?>
        <div class="gal-item"
             tabindex="0"
             role="button"
             aria-label="Ver imagem: <?= htmlspecialchars($img['parte']) ?>"
             data-url="<?= htmlspecialchars($img['url'], ENT_QUOTES) ?>"
             data-parte="<?= htmlspecialchars($img['parte'], ENT_QUOTES) ?>"
             data-cred="<?= htmlspecialchars($img['cred'], ENT_QUOTES) ?>"
             data-fonte-url="<?= htmlspecialchars($img['fonte_url'], ENT_QUOTES) ?>"
             data-gal="gal-<?= $espId ?>"
             data-idx="<?= $idx ?>">
            <img src="<?= htmlspecialchars($img['url']) ?>"
                 alt="<?= htmlspecialchars($img['parte']) ?>"
                 loading="<?= $idx < 4 ? 'eager' : 'lazy' ?>">
            <div class="gal-parte"><?= htmlspecialchars($img['parte']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- CONTEÚDO: artigo + características -->
    <div class="ficha-conteudo">

        <!-- ARTIGO -->
        <?php if (!empty($esp['artigo_html'])): ?>
        <div class="ficha-artigo-texto">
            <?= str_replace('<h3 class="art-secao">Prancha Fotográfica</h3>', '', $esp['artigo_html']) ?>
        </div>
        <?php endif; ?>

        <!-- CARACTERÍSTICAS -->
        <?php
        $grupos_caract = [
            ['nome' => 'Folha',   'icon' => 'fa-leaf',           'dados' => $esp['folha']],
            ['nome' => 'Flor',    'icon' => 'fa-spa',            'dados' => $esp['flor']],
            ['nome' => 'Fruto',   'icon' => 'fa-apple-whole',    'dados' => $esp['fruto']],
            ['nome' => 'Semente', 'icon' => 'fa-seedling',       'dados' => $esp['semente']],
            ['nome' => 'Caule',   'icon' => 'fa-ruler-vertical', 'dados' => $esp['caule']],
            ['nome' => 'Outras',  'icon' => 'fa-circle-info',    'dados' => $esp['outras']],
        ];
        $tem_caract = false;
        foreach ($grupos_caract as $g) { if (!empty($g['dados'])) { $tem_caract = true; break; } }
        ?>
        <?php if ($tem_caract): ?>
        <div class="secao-caract">
            <div class="secao-titulo"><i class="fas fa-list-ul"></i> Características morfológicas</div>
            <?php foreach ($grupos_caract as $grupo):
                if (empty($grupo['dados'])) continue;
            ?>
            <details class="caract-grupo" open>
                <summary><i class="fas <?= $grupo['icon'] ?>"></i>&nbsp; <?= htmlspecialchars($grupo['nome']) ?></summary>
                <div class="caract-grid">
                    <?php foreach ($grupo['dados'] as $lbl => $val): ?>
                    <div class="caract-item">
                        <div class="caract-label"><?= htmlspecialchars($lbl) ?></div>
                        <div class="caract-valor"><?= htmlspecialchars($val) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </details>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div><!-- /ficha-conteudo -->

    <!-- CRÉDITOS -->
    <?php if ($autores_credito): ?>
    <div class="ficha-creditos">
        <div class="creditos-titulo"><i class="fas fa-users"></i> Contribuições</div>
        <div class="creditos-pessoas">
            <?php foreach ($autores_credito as $a): ?>
            <div class="credito-pessoa">
                <span class="credito-pessoa-nome"><?= htmlspecialchars($a['nome']) ?></span>
                <?php if ($a['numeros']): ?>
                <span style="display:flex;gap:3px;">
                    <?php foreach ($a['numeros'] as $n): ?>
                    <span class="credito-num" title="<?= htmlspecialchars($legenda_acoes[$n]) ?>"><?= $n ?></span>
                    <?php endforeach; ?>
                </span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <div class="credito-pessoa">
                <span class="credito-pessoa-nome" style="color:#94a3b8;">Penomato — UFMS / UEMS</span>
            </div>
        </div>
        <?php if ($acoes_usadas): ?>
        <div class="creditos-legenda">
            <?php foreach ($acoes_usadas as $n => $_): ?>
            <div class="legenda-item">
                <span class="legenda-num"><?= $n ?></span>
                <span><?= htmlspecialchars($legenda_acoes[$n]) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- RODAPÉ -->
    <div class="ficha-rodape">
        <?php
        $artigo_status_label = [
            'rascunho'   => 'Rascunho',
            'em_revisao' => 'Em revisão',
            'aprovado'   => 'Aprovado',
            'publicado'  => 'Publicado',
        ];
        $ast_label = $artigo_status_label[$esp['artigo_status']] ?? null;
        ?>
        <?php if (!empty($esp['artigo_html']) && $ast_label): ?>
        <a href="<?= APP_BASE ?>/src/Views/publico/gerar_pdf.php?id=<?= $espId ?>" target="_blank" class="btn-pdf">
            <i class="fas fa-file-pdf"></i> Ver artigo — <?= $ast_label ?>
        </a>
        <?php else: ?>
        <span class="btn-sem-artigo">Artigo ainda não gerado</span>
        <?php endif; ?>
    </div>

</article>
<?php endforeach; ?>
</div><!-- /paginas -->

<script>
// ── GALERIA → LIGHTBOX ─────────────────────────────────────────────────────
// Monta mapa de galerias e liga event listeners nos itens
var galeriaMap = {};

document.querySelectorAll('.ficha-galeria').forEach(function (galEl) {
    var galId = galEl.id;
    var items = Array.from(galEl.querySelectorAll('.gal-item'));
    galeriaMap[galId] = items.map(function (el) {
        return {
            url:      el.dataset.url,
            parte:    el.dataset.parte,
            cred:     el.dataset.cred,
            fonteUrl: el.dataset.fonteUrl,
        };
    });
    items.forEach(function (el, idx) {
        el.addEventListener('click', function () { lbAbrir(galId, idx); });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); lbAbrir(galId, idx); }
        });
    });
});

// ── LIGHTBOX ───────────────────────────────────────────────────────────────
var lb        = document.getElementById('lb');
var lbImg     = document.getElementById('lb-img');
var lbPrevBtn = document.getElementById('lb-prev');
var lbNextBtn = document.getElementById('lb-next');
var lbParteEl = document.getElementById('lb-parte');
var lbCredEl  = document.getElementById('lb-cred');
var lbCountEl = document.getElementById('lb-counter');

var lbGalId = null;
var lbIdx   = 0;

function lbAbrir(galId, idx) {
    lbGalId = galId; lbIdx = idx;
    lbMostrar();
    lb.classList.add('ativo');
    document.body.style.overflow = 'hidden';
}

function lbFechar() {
    lb.classList.remove('ativo');
    lbImg.src = '';
    document.body.style.overflow = '';
    lbResetZoom();
}

function lbMostrar() {
    var lista = galeriaMap[lbGalId];
    var item  = lista[lbIdx];
    lbResetZoom();
    lbImg.src = item.url;
    lbParteEl.textContent = item.parte || '';
    if (item.fonteUrl) {
        lbCredEl.innerHTML = '<a href="' + item.fonteUrl + '" target="_blank" rel="noopener" '
            + 'style="color:#93c5fd;text-decoration:underline;text-underline-offset:3px;">'
            + (item.cred || item.fonteUrl) + ' <i class="fas fa-arrow-up-right-from-square" style="font-size:.7em;"></i></a>';
    } else {
        lbCredEl.textContent = item.cred || '';
    }
    lbCountEl.textContent = (lbIdx + 1) + ' / ' + lista.length;
    lbPrevBtn.disabled = lbIdx === 0;
    lbNextBtn.disabled = lbIdx === lista.length - 1;
}

function lbIr(delta) {
    var n = galeriaMap[lbGalId].length;
    var novo = lbIdx + delta;
    if (novo >= 0 && novo < n) { lbIdx = novo; lbMostrar(); }
}

lbPrevBtn.addEventListener('click', function (e) { e.stopPropagation(); lbIr(-1); });
lbNextBtn.addEventListener('click', function (e) { e.stopPropagation(); lbIr(+1); });
document.getElementById('lb-fechar').addEventListener('click', lbFechar);
lb.addEventListener('click', function (e) { if (e.target === lb) lbFechar(); });

document.addEventListener('keydown', function (e) {
    if (!lb.classList.contains('ativo')) return;
    if (e.key === 'Escape')     lbFechar();
    if (e.key === 'ArrowLeft')  lbIr(-1);
    if (e.key === 'ArrowRight') lbIr(+1);
});

// ── ZOOM / PAN / PINCH ─────────────────────────────────────────────────────
var lbScale = 1, lbPx = 0, lbPy = 0;
var dragging = false, ds = {x:0,y:0}, ps = {x:0,y:0};
var pinching = false, pinchD = 0;
var lastTap = 0, swipeX0 = 0, swipeY0 = 0;

function lbApply() {
    lbImg.style.transform = 'translate(' + lbPx + 'px,' + lbPy + 'px) scale(' + lbScale + ')';
    lbImg.style.cursor = lbScale > 1 ? (dragging ? 'grabbing' : 'grab') : 'zoom-in';
}

function lbResetZoom() { lbScale = 1; lbPx = 0; lbPy = 0; lbApply(); }

function lbCenterOf() {
    var r = lb.getBoundingClientRect();
    return { x: r.left + r.width / 2, y: r.top + r.height / 2 };
}

function lbZoomAt(cx, cy, factor) {
    var ns = Math.min(Math.max(lbScale * factor, 1), 10);
    var c = lbCenterOf();
    var mx = cx - c.x, my = cy - c.y;
    lbPx = mx - (mx - lbPx) * (ns / lbScale);
    lbPy = my - (my - lbPy) * (ns / lbScale);
    lbScale = ns;
    if (lbScale <= 1) { lbScale = 1; lbPx = 0; lbPy = 0; }
    lbApply();
}

// Scroll → zoom (desktop)
lb.addEventListener('wheel', function (e) {
    if (!lb.classList.contains('ativo')) return;
    e.preventDefault();
    lbZoomAt(e.clientX, e.clientY, e.deltaY < 0 ? 1.15 : 1 / 1.15);
}, { passive: false });

// Duplo clique → zoom / reset (desktop)
lbImg.addEventListener('dblclick', function (e) {
    e.stopPropagation();
    if (lbScale > 1) lbResetZoom();
    else lbZoomAt(e.clientX, e.clientY, 2.5);
});

// Arrastar → pan (desktop, quando ampliado)
lbImg.addEventListener('pointerdown', function (e) {
    if (lbScale <= 1) return;
    e.stopPropagation();
    dragging = true;
    ds = { x: e.clientX, y: e.clientY };
    ps = { x: lbPx, y: lbPy };
    lbImg.setPointerCapture(e.pointerId);
    lbApply();
});
lbImg.addEventListener('pointermove', function (e) {
    if (!dragging) return;
    lbPx = ps.x + (e.clientX - ds.x);
    lbPy = ps.y + (e.clientY - ds.y);
    lbApply();
});
lbImg.addEventListener('pointerup',   function () { dragging = false; lbApply(); });
lbImg.addEventListener('click',       function (e) { if (lbScale > 1) e.stopPropagation(); });

// Touch: pinch + double-tap + swipe + pan
lb.addEventListener('touchstart', function (e) {
    if (!lb.classList.contains('ativo')) return;
    if (e.touches.length === 2) {
        pinching = true; dragging = false;
        pinchD = Math.hypot(e.touches[0].clientX - e.touches[1].clientX,
                            e.touches[0].clientY - e.touches[1].clientY);
        e.preventDefault();
    } else if (e.touches.length === 1) {
        pinching = false;
        swipeX0 = e.touches[0].clientX;
        swipeY0 = e.touches[0].clientY;
        var now = Date.now();
        if (now - lastTap < 300) {
            e.preventDefault();
            var t = e.touches[0];
            if (lbScale > 1) lbResetZoom();
            else lbZoomAt(t.clientX, t.clientY, 2.5);
            lastTap = 0;
        } else {
            lastTap = now;
            if (lbScale > 1) {
                dragging = true;
                ds = { x: e.touches[0].clientX, y: e.touches[0].clientY };
                ps = { x: lbPx, y: lbPy };
                e.preventDefault();
            }
        }
    }
}, { passive: false });

lb.addEventListener('touchmove', function (e) {
    if (!lb.classList.contains('ativo')) return;
    e.preventDefault();
    if (e.touches.length === 2 && pinching) {
        var d  = Math.hypot(e.touches[0].clientX - e.touches[1].clientX,
                            e.touches[0].clientY - e.touches[1].clientY);
        var cx = (e.touches[0].clientX + e.touches[1].clientX) / 2;
        var cy = (e.touches[0].clientY + e.touches[1].clientY) / 2;
        if (pinchD > 0) lbZoomAt(cx, cy, d / pinchD);
        pinchD = d;
    } else if (e.touches.length === 1 && dragging) {
        lbPx = ps.x + (e.touches[0].clientX - ds.x);
        lbPy = ps.y + (e.touches[0].clientY - ds.y);
        lbApply();
    }
}, { passive: false });

lb.addEventListener('touchend', function (e) {
    if (e.touches.length < 2) pinching = false;
    if (e.touches.length === 0) {
        // Swipe para navegar (só quando não ampliado)
        if (!dragging && lbScale <= 1) {
            var dx = e.changedTouches[0].clientX - swipeX0;
            var dy = e.changedTouches[0].clientY - swipeY0;
            if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.5) {
                lbIr(dx < 0 ? 1 : -1);
            }
        }
        dragging = false;
    }
}, { passive: true });

// ── FALAR NOME ────────────────────────────────────────────────────────────
function falarNome(btn) {
    if (!window.speechSynthesis) return;
    speechSynthesis.cancel();
    var nome = btn.dataset.nome;
    var u = new SpeechSynthesisUtterance(nome);
    u.lang = 'it-IT'; u.rate = 0.82;
    btn.classList.add('falando');
    u.onend = u.onerror = function () { btn.classList.remove('falando'); };
    speechSynthesis.speak(u);
}

// ── REFERÊNCIAS CLICÁVEIS ─────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.ficha-artigo-texto .art-refs li').forEach(function (li, i) {
        li.id = 'ref-' + (i + 1);
        li.style.scrollMarginTop = '70px';
        li.innerHTML = li.innerHTML.replace(
            /(https?:\/\/[^\s<"]+)/g,
            '<a href="$1" target="_blank" rel="noopener" style="color:var(--cor-primaria);word-break:break-all;">$1</a>'
        );
    });
    document.querySelectorAll('.ficha-artigo-texto sup.art-ref').forEach(function (sup) {
        var texto   = sup.textContent.trim().replace(/[\[\]]/g, '');
        var numeros = texto.split(',').map(function (n) { return n.trim(); });
        sup.innerHTML = numeros.map(function (n) {
            var ref = document.getElementById('ref-' + n);
            return ref
                ? '<a href="#ref-' + n + '" class="sup-link" title="Ver referência ' + n + '">[' + n + ']</a>'
                : '[' + n + ']';
        }).join(',');
    });
});
</script>
</body>
</html>
