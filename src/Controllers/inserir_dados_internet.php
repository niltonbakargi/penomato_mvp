<?php
// ==============================src\Controllers\inserir_dados_internet.php==================
// INSERIR DADOS INTERNET - VERSÃO MODIFICADA
// AGORA É A TERCEIRA TELA (depois das imagens)
// ================================================

session_start();
ob_start();

// ================================================
// VERIFICAR SE USUÁRIO ESTÁ LOGADO
// ================================================
if (!isset($_SESSION['usuario_id'])) {
    $url_atual = urlencode($_SERVER['REQUEST_URI']);
    header("Location: ../Views/auth/login.php?redirect=" . $url_atual);
    exit;
}

$id_usuario = $_SESSION['usuario_id'];
$nome_usuario = $_SESSION['usuario_nome'] ?? 'Usuário';

require_once __DIR__ . '/../../config/banco_de_dados.php';

// ================================================
// VERIFICAR SESSÃO TEMPORÁRIA
// ================================================
$temp_id = isset($_GET['temp_id']) ? $_GET['temp_id'] : '';

if (empty($temp_id) || !isset($_SESSION['importacao_temporaria']) || $_SESSION['importacao_temporaria']['temp_id'] !== $temp_id) {
    header("Location: escolher_especie.php?erro=" . urlencode("Sessão expirada. Inicie novamente."));
    exit;
}

// Verificar se o usuário da sessão é o mesmo
if ($_SESSION['importacao_temporaria']['usuario_id'] != $id_usuario) {
    header("Location: escolher_especie.php?erro=" . urlencode("Você não tem permissão para acessar esta importação."));
    exit;
}

$dados_temporarios = $_SESSION['importacao_temporaria'];
$especie_id = $dados_temporarios['especie_id'];

// Buscar nome da espécie para exibir
$stmt_nome = $pdo->prepare("SELECT nome_cientifico FROM especies_administrativo WHERE id = ?");
$stmt_nome->execute([$especie_id]);
$nome_cientifico = $stmt_nome->fetchColumn() ?: 'Espécie desconhecida';

// ================================================
// LISTA DE VALORES PADRONIZADOS PARA VALIDAÇÃO
// Fonte única: src/Config/enums_caracteristicas.php
// ================================================
$opcoes_validas = require_once __DIR__ . '/../Config/enums_caracteristicas.php';

// ── CSRF ────────────────────────────────────────
if (empty($_SESSION['csrf_inserir_dados'])) {
    $_SESSION['csrf_inserir_dados'] = bin2hex(random_bytes(32));
}

// ================================================
// PROCESSAR O ENVIO DO FORMULÁRIO (FINALIZAR)
// ================================================
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalizar_importacao'])) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_inserir_dados'] ?? '', $csrf)) {
        $erro = 'Requisição inválida. Tente novamente.';
        goto fim_post_inserir;
    }
    $_SESSION['csrf_inserir_dados'] = bin2hex(random_bytes(32));
    
    // Pega os dados do JSON do POST (campos ocultos gerados pelo JavaScript)
    $dados_caracteristicas = [];
    $todos_campos = [
        'nome_cientifico_completo', 'nome_cientifico_completo_ref',
        'sinonimos', 'sinonimos_ref', 'nome_popular', 'nome_popular_ref',
        'familia', 'familia_ref',
        'forma_vida', 'forma_vida_ref', 'origem', 'origem_ref',
        'endemismo', 'endemismo_ref', 'biomas', 'biomas_ref',
        'estados_ocorrencia', 'estados_ocorrencia_ref',
        'forma_folha', 'forma_folha_ref',
        'filotaxia_folha', 'filotaxia_folha_ref', 'tipo_folha', 'tipo_folha_ref',
        'divisao_folha', 'divisao_folha_ref', 'paridade_pinnacao', 'paridade_pinnacao_ref',
        'tamanho_folha', 'tamanho_folha_ref', 'textura_folha', 'textura_folha_ref',
        'margem_folha', 'margem_folha_ref', 'venacao_folha', 'venacao_folha_ref',
        'cor_flores', 'cor_flores_ref', 'simetria_floral', 'simetria_floral_ref',
        'numero_petalas', 'numero_petalas_ref', 'disposicao_flores', 'disposicao_flores_ref',
        'aroma', 'aroma_ref', 'tamanho_flor', 'tamanho_flor_ref',
        'tipo_fruto', 'tipo_fruto_ref', 'tamanho_fruto', 'tamanho_fruto_ref',
        'cor_fruto', 'cor_fruto_ref', 'textura_fruto', 'textura_fruto_ref',
        'dispersao_fruto', 'dispersao_fruto_ref', 'aroma_fruto', 'aroma_fruto_ref',
        'tipo_semente', 'tipo_semente_ref', 'tamanho_semente', 'tamanho_semente_ref',
        'cor_semente', 'cor_semente_ref', 'textura_semente', 'textura_semente_ref',
        'quantidade_sementes', 'quantidade_sementes_ref',
        'tipo_caule', 'tipo_caule_ref',
        'textura_caule', 'textura_caule_ref', 'cor_caule', 'cor_caule_ref',
        'forma_caule', 'forma_caule_ref', 'modificacao_caule', 'modificacao_caule_ref',
        'ramificacao_caule', 'ramificacao_caule_ref',
        'possui_espinhos', 'possui_espinhos_ref', 'possui_latex', 'possui_latex_ref',
        'possui_seiva', 'possui_seiva_ref', 'possui_resina', 'possui_resina_ref',
        'referencias'
    ];
    
    foreach ($todos_campos as $campo) {
        if (isset($_POST[$campo]) && $_POST[$campo] !== '') {
            $dados_caracteristicas[$campo] = $_POST[$campo];
        }
    }
    
    // Adicionar especie_id da sessão
    $dados_caracteristicas['especie_id'] = $especie_id;
    
    // ATUALIZAR A SESSÃO COM OS DADOS CARREGADOS
    $_SESSION['importacao_temporaria']['dados'] = $dados_caracteristicas;
    
    // REDIRECIONAR PARA FINALIZAR (que vai processar tudo)
    header("Location: finalizar_upload_temporario.php?temp_id=" . urlencode($temp_id));
    exit;
}
fim_post_inserir:
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penomato - Importar Dados da Espécie</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
    <link rel="stylesheet" href="../../assets/css/estilo.css">
    <style>
        /* ── Planilha de campos ── */
        .section-title {
            color: var(--cor-primaria);
            padding: 10px 0 8px;
            margin: 28px 0 12px;
            border-bottom: 2px solid var(--cor-primaria);
            font-size: 0.95em;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            user-select: none;
        }
        .section-title::after {
            content: '▲';
            font-size: 0.65rem;
            opacity: 0.6;
            transition: transform 0.2s;
        }
        .section-title.collapsed::after { transform: rotate(180deg); }
        .accordion-body.collapsed { display: none; }
        .input-group {
            display: flex;
            gap: 12px;
            margin-bottom: 14px;
            align-items: flex-start;
        }
        .main-input { flex: 3; }
        .ref-col    { flex: 1; }
        .input-group label {
            display: block;
            font-weight: 600;
            font-size: 0.88em;
            margin-bottom: 4px;
            color: #2d3d2d;
        }
        .input-group label .subtext { font-weight: normal; font-size: 0.9em; color: #666; }
        .info-text { font-size: 0.78em; color: #666; margin-top: 3px; }
        .input-group select,
        .input-group input[type="text"],
        .input-group textarea {
            width: 100%;
            padding: 7px 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 1rem; /* >= 16px evita zoom automático no iOS */
            font-family: inherit;
            transition: border-color 0.15s;
        }
        .input-group select:focus,
        .input-group input[type="text"]:focus,
        .input-group textarea:focus { border-color: var(--cor-primaria); outline: none; }
        .input-group textarea { resize: vertical; }
        .auto-filled { border-color: var(--cor-primaria) !important; background: #f0faf5; }
        .ref-wrapper { display: flex; }
        .ref-wrapper input { flex: 1; }
        /* ── Banner IA ── */
        .ia-banner {
            display: flex;
            align-items: center;
            gap: 16px;
            background: linear-gradient(135deg, var(--verde-50) 0%, #d6f0e0 100%);
            border: 1.5px solid var(--cor-primaria);
            border-radius: 10px;
            padding: 18px 22px;
            margin-bottom: 20px;
        }
        .ia-banner-icon { font-size: 2.2rem; flex-shrink: 0; }
        .ia-banner-text { flex: 1; }
        .ia-banner-text strong { display: block; font-size: 1rem; color: var(--cor-primaria); margin-bottom: 3px; }
        .ia-banner-text span   { font-size: 0.82rem; color: var(--cinza-600); }
        .ia-banner-actions     { display: flex; gap: 8px; flex-shrink: 0; flex-wrap: wrap; justify-content: flex-end; }
        .ia-reflora-btn {
            padding: 9px 16px;
            border: 1.5px solid var(--cor-primaria);
            border-radius: 30px;
            background: white;
            color: var(--cor-primaria);
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .ia-reflora-btn:hover { background: var(--verde-50); }
        .ia-banner-btn {
            padding: 10px 22px;
            border: none;
            border-radius: 30px;
            background: var(--cor-primaria);
            color: white;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s;
        }
        .ia-banner-btn:hover { background: var(--cor-primaria-hover); transform: translateY(-1px); }
        #ia_status { margin-bottom: 16px; }

        /* ── Indicador de passos ── */
        .steps-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0 4px;
        }
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
        }
        .step-num {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: var(--cinza-200);
            color: var(--cinza-500);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.88rem;
        }
        .step.done .step-num  { background: var(--sucesso-cor); color: white; }
        .step.active .step-num {
            background: var(--cor-primaria);
            color: white;
            box-shadow: 0 0 0 4px rgba(11,94,66,0.15);
        }
        .step-label {
            font-size: 0.72rem;
            color: var(--cinza-500);
            font-weight: 500;
            white-space: nowrap;
        }
        .step.done .step-label   { color: var(--sucesso-cor); font-weight: 600; }
        .step.active .step-label { color: var(--cor-primaria); font-weight: 700; }
        .step-line {
            height: 2px;
            width: 80px;
            background: var(--cinza-200);
            margin: 0 6px 24px;
        }
        .step-line.done { background: var(--sucesso-cor); }
        *, *::before, *::after { box-sizing: border-box; }

        body {
            background-color: var(--cinza-50);
            padding: 30px 20px;
            color: #2c3e50;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            position: relative;
        }
        
        .paper-header {
            background: white;
            padding: 30px 40px;
            border-radius: 12px 12px 0 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-bottom: 4px solid var(--cor-primaria);
            margin-bottom: 5px;
        }
        
        .paper-header h1 {
            color: var(--cor-primaria);
            font-size: 2rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .paper-header .subtitle {
            color: #666;
            font-style: italic;
            margin-top: 10px;
            font-size: 0.95rem;
        }
        
        /* Informações do usuário */
        .user-info {
            position: absolute;
            top: 20px;
            right: 20px;
            background: white;
            padding: 10px 25px;
            border-radius: 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
            z-index: 10;
        }
        
        .user-info i {
            color: var(--cor-primaria);
            font-size: 1.2rem;
        }
        
        .user-name {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .user-logout {
            color: #dc3545;
            text-decoration: none;
            font-size: 0.9rem;
            padding: 5px 10px;
            border-radius: 20px;
            transition: all 0.2s;
        }
        
        .user-logout:hover {
            background: #dc3545;
            color: white;
        }
        
        /* Info da espécie atual */
        .current-species {
            background-color: #e8f5e9;
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
            display: flex;
            align-items: center;
            gap: 15px;
            border-left: 4px solid var(--cor-primaria);
        }
        
        .current-species i {
            font-size: 2rem;
            color: var(--cor-primaria);
        }
        
        .current-species h2 {
            font-size: 1.5rem;
            color: var(--cor-primaria);
            font-style: italic;
        }
        
        .current-species span {
            margin-left: auto;
            background-color: var(--cor-primaria);
            color: white;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 0.9rem;
        }
        
        .paper-card {
            background: white;
            padding: 30px 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            margin: 15px 0;
        }
        
        textarea:focus {
            outline: none;
            border-color: var(--cor-primaria);
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 28px;
            border: none;
            border-radius: 30px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background-color: var(--cor-primaria);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--cor-primaria-hover);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background-color: #e2e8f0;
            color: #2d3748;
        }
        
        .btn-secondary:hover {
            background-color: #cbd5e0;
        }
        
        .btn-back {
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-back:hover {
            background-color: #5a6268;
        }
        
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-container {
            background-color: white;
            border-radius: 12px;
            width: 90%;
            max-width: 700px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            padding: 20px 25px;
            background-color: var(--cor-primaria);
            color: white;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .modal-header h2 {
            font-size: 1.3rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .modal-header .badge {
            background-color: #ffc107;
            color: #2c3e50;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.9rem;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 1.8rem;
            cursor: pointer;
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .campo-validacao {
            background-color: #f8fafc;
            border-left: 4px solid var(--cor-primaria);
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 0 8px 8px 0;
        }
        
        .campo-titulo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--cor-primaria);
            margin-bottom: 10px;
        }
        
        .campo-json {
            background-color: #edf2f7;
            padding: 12px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            margin-bottom: 15px;
            border-left: 3px solid #718096;
        }
        
        .opcoes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
        }
        
        .opcao-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background-color: white;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .opcao-item:hover {
            border-color: var(--cor-primaria);
        }
        
        .opcao-item.selecionado {
            border-color: var(--cor-primaria);
            background-color: #e6f7e6;
            font-weight: 500;
        }
        
        .opcao-item.sugerida {
            border-left: 4px solid var(--cor-primaria);
        }
        
        .opcao-item input[type="radio"] {
            width: 16px;
            height: 16px;
        }
        
        .modal-footer {
            padding: 20px 25px;
            background-color: #f8fafc;
            border-top: 2px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            position: sticky;
            bottom: 0;
            z-index: 10;
        }
        
        .btn-modal {
            padding: 12px 30px;
            border: none;
            border-radius: 30px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-modal-confirm {
            background-color: var(--cor-primaria);
            color: white;
        }
        
        .btn-modal-confirm:hover:not(:disabled) {
            background-color: var(--cor-primaria-hover);
        }
        
        .btn-modal-confirm:disabled {
            background-color: #cbd5e0;
            cursor: not-allowed;
        }
        
        .btn-modal-cancel {
            background-color: #e2e8f0;
            color: #2d3748;
        }
        
        .technical-paper {
            margin-top: 30px;
        }
        
        .species-title {
            font-size: 2rem;
            font-style: italic;
            color: var(--cor-primaria);
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .info-item {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
        }
        
        .info-item strong {
            color: var(--cor-primaria);
            display: block;
            margin-bottom: 5px;
            font-size: 0.85rem;
            text-transform: uppercase;
        }
        
        .section-divider {
            font-size: 1.3rem;
            color: var(--cor-primaria);
            margin: 30px 0 15px;
            padding-bottom: 5px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .characteristic-block {
            background-color: #faf9f7;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .characteristic-item {
            margin-bottom: 10px;
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
        }
        
        .characteristic-label {
            font-weight: 600;
            min-width: 140px;
            color: #4a5568;
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        
        .characteristic-value {
            font-size: 1rem;
            color: #1a202c;
            flex: 1;
        }
        
        .ref-note {
            display: inline-block;
            font-size: 0.7rem;
            color: var(--cor-primaria);
            background: #e8f0fe;
            padding: 2px 6px;
            border-radius: 12px;
            margin-left: 8px;
            vertical-align: super;
        }
        
        .references-section {
            margin-top: 30px;
            padding: 20px;
            background-color: #f8fafc;
            border-radius: 8px;
            border-top: 3px solid var(--cor-primaria);
        }
        
        .references-title {
            font-size: 1.1rem;
            color: var(--cor-primaria);
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .reference-list {
            list-style: none;
            padding: 0;
            counter-reset: item;
        }
        
        .reference-list li {
            margin-bottom: 8px;
            padding-left: 25px;
            position: relative;
            font-size: 0.9rem;
            color: #4a5568;
        }
        
        .reference-list li::before {
            content: "[" counter(item) "]";
            counter-increment: item;
            position: absolute;
            left: 0;
            color: var(--cor-primaria);
            font-size: 0.85rem;
        }
        
        .save-button-container {
            text-align: center;
            margin: 30px 0;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-save {
            background-color: var(--cor-primaria);
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 1.2rem;
            border-radius: 40px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-save:hover:not(:disabled) {
            background-color: var(--cor-primaria-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(11,94,66,0.3);
        }
        
        .btn-save:disabled {
            background-color: #cbd5e0;
            cursor: not-allowed;
        }
        
        .btn-back-to-images {
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            padding: 15px 40px;
            font-size: 1.2rem;
            border-radius: 40px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }
        
        .btn-back-to-images:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 15px 0;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }
        
        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }
        
        .footer {
            text-align: center;
            color: #718096;
            font-size: 0.85rem;
            margin-top: 30px;
        }
        
        @media (max-width: 768px) {
            body { padding: 12px; }

            .user-info {
                position: static;
                margin-bottom: 20px;
                justify-content: center;
            }

            .current-species {
                flex-direction: column;
                text-align: center;
            }

            .current-species span {
                margin-left: 0;
            }

            .paper-header { padding: 20px; }
            .paper-header h1 { font-size: 1.3rem; }

            /* Campos do formulário: empilhar campo + ref */
            .input-group {
                flex-direction: column;
                gap: 4px;
            }
            .main-input, .ref-col { flex: none; width: 100%; }

            /* Banner IA */
            .ia-banner { flex-direction: column; align-items: stretch; }
            .ia-banner-actions { justify-content: stretch; }
            .ia-reflora-btn, .ia-banner-btn { width: 100%; text-align: center; }

            /* Botões de salvar */
            .save-button-container {
                flex-direction: column;
                align-items: stretch;
            }
            .save-button-container .btn-save,
            .save-button-container .btn-back-to-images {
                width: 100%;
                justify-content: center;
                text-align: center;
            }

            /* Modal de divergências */
            .modal-container {
                padding: 16px;
                width: 95vw;
                max-width: 95vw;
            }
        }
    </style>
</head>
<body>
    <div class="container">

        <!-- Informações do usuário logado -->
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span class="user-name"><?php echo htmlspecialchars($nome_usuario); ?></span>
            <a href="../Controllers/auth/logout_controlador.php" class="user-logout" onclick="return confirm('Deseja sair do sistema?')">
                <i class="fas fa-sign-out-alt"></i> Sair
            </a>
        </div>

        <div class="paper-header">
            <h1><span>📄</span> PENOMATO • IMPORTAR DADOS</h1>
            <div class="subtitle">PASSO 3: Use a pesquisa por IA para preencher as características morfológicas</div>
        </div>

        <!-- Indicador de passos -->
        <div class="steps-bar">
            <div class="step done">
                <span class="step-num">✓</span>
                <span class="step-label">Espécie</span>
            </div>
            <div class="step-line done"></div>
            <div class="step done">
                <span class="step-num">✓</span>
                <span class="step-label">Imagens</span>
            </div>
            <div class="step-line done"></div>
            <div class="step active">
                <span class="step-num">3</span>
                <span class="step-label">Dados</span>
            </div>
        </div>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger">❌ <?php echo $erro; ?></div>
        <?php endif; ?>

        <!-- Informação da espécie atual -->
        <div class="current-species">
            <i class="fas fa-tree"></i>
            <h2><?php echo htmlspecialchars($nome_cientifico); ?></h2>
            <span>ID: <?php echo $especie_id; ?></span>
        </div>

        <!-- ══════════════════════════════════════════
             PLANILHA MANUAL
        ══════════════════════════════════════════ -->
        <div class="paper-card">

            <div class="ia-banner">
                <div class="ia-banner-icon">🤖</div>
                <div class="ia-banner-text">
                    <strong>Preenchimento automático por IA</strong>
                    <span>A IA pesquisa em bases científicas e preenche os campos abaixo. Revise antes de salvar.</span>
                </div>
                <div class="ia-banner-actions">
                    <button type="button" id="btn_buscar_reflora" class="ia-reflora-btn">🌿 REFLORA</button>
                    <button type="button" id="btn_pesquisar_ia" class="ia-banner-btn">🤖 Pesquisar com IA</button>
                </div>
            </div>
            <div id="ia_status" style="display:none;" class="alert"></div>

            <div id="form_wrapper">

            <div class="alert alert-info" style="margin-bottom:20px;">
                <i class="fas fa-info-circle"></i>
                <strong>Imagens já adicionadas:</strong>
                <?php
                $stmt_imgs = $pdo->prepare(
                    "SELECT COUNT(*) FROM especies_imagens WHERE especie_id = ? AND tipo_imagem = 'provisoria'"
                );
                $stmt_imgs->execute([$especie_id]);
                $total_imagens = (int)$stmt_imgs->fetchColumn();
                echo $total_imagens > 0
                    ? "{$total_imagens} imagem(ns) salva(s)"
                    : "Nenhuma imagem ainda — <a href='upload_imagens_internet.php?temp_id=" . urlencode($temp_id) . "'>volte para adicionar</a>";
                ?>
            </div>

            <form method="POST" action="" id="form_principal">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_inserir_dados'], ENT_QUOTES); ?>">
                <input type="hidden" name="temp_id" value="<?php echo htmlspecialchars($temp_id); ?>">

                <!-- ── IDENTIFICAÇÃO BÁSICA ── -->
                <div class="section-title">📌 Identificação Básica</div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="nome_cientifico_completo">Nome Científico Completo</label>
                        <input type="text" id="nome_cientifico_completo" name="nome_cientifico_completo"
                               placeholder="Ex: Mauritia flexuosa L.f.">
                    </div>
                    <div class="ref-col">
                        <label for="nome_cientifico_completo_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="nome_cientifico_completo_ref" name="nome_cientifico_completo_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="sinonimos">Sinônimos <span class="subtext">(nomes científicos antigos)</span></label>
                        <input type="text" id="sinonimos" name="sinonimos" placeholder="Separados por vírgula">
                    </div>
                    <div class="ref-col">
                        <label for="sinonimos_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="sinonimos_ref" name="sinonimos_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="nome_popular">Nome Popular</label>
                        <input type="text" id="nome_popular" name="nome_popular" placeholder="Nome popular da espécie">
                    </div>
                    <div class="ref-col">
                        <label for="nome_popular_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="nome_popular_ref" name="nome_popular_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="familia">Família</label>
                        <input type="text" id="familia" name="familia" placeholder="Família botânica">
                    </div>
                    <div class="ref-col">
                        <label for="familia_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="familia_ref" name="familia_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <!-- ── DISTRIBUIÇÃO E ECOLOGIA ── -->
                <div class="section-title">🌍 Distribuição e Ecologia</div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="forma_vida">Forma de Vida</label>
                        <select id="forma_vida" name="forma_vida">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Árvore</option><option>Arbusto</option><option>Subarbusto</option>
                            <option>Erva</option><option>Trepadeira</option><option>Palmeira</option>
                            <option>Bambu</option><option>Epífita</option><option>Hemiparasita</option><option>Parasita</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="forma_vida_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="forma_vida_ref" name="forma_vida_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="origem">Origem</label>
                        <select id="origem" name="origem">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Nativa</option><option>Exótica</option><option>Naturalizada</option><option>Cultivada</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="origem_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="origem_ref" name="origem_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="endemismo">Endemismo</label>
                        <select id="endemismo" name="endemismo">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Endêmica</option><option>Não endêmica</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="endemismo_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="endemismo_ref" name="endemismo_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="biomas">Biomas de Ocorrência <span class="subtext">(separados por vírgula)</span></label>
                        <input type="text" id="biomas" name="biomas" placeholder="Ex: Cerrado, Amazônia">
                    </div>
                    <div class="ref-col">
                        <label for="biomas_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="biomas_ref" name="biomas_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="estados_ocorrencia">Estados de Ocorrência <span class="subtext">(siglas separadas por vírgula)</span></label>
                        <input type="text" id="estados_ocorrencia" name="estados_ocorrencia" placeholder="Ex: GO, MS, MT, DF">
                    </div>
                    <div class="ref-col">
                        <label for="estados_ocorrencia_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="estados_ocorrencia_ref" name="estados_ocorrencia_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <!-- ── FOLHA ── -->
                <div class="section-title">🍃 Características da Folha</div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="forma_folha">Forma</label>
                        <select id="forma_folha" name="forma_folha">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Lanceolada</option><option>Linear</option><option>Elíptica</option>
                            <option>Ovada</option><option>Orbicular</option><option>Cordiforme</option>
                            <option>Espatulada</option><option>Sagitada</option><option>Reniforme</option>
                            <option>Obovada</option><option>Trilobada</option><option>Palmada</option><option>Lobada</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="forma_folha_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="forma_folha_ref" name="forma_folha_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="filotaxia_folha">Filotaxia</label>
                        <select id="filotaxia_folha" name="filotaxia_folha">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Alterna</option><option>Oposta Simples</option><option>Oposta Decussada</option>
                            <option>Verticilada</option><option>Dística</option><option>Espiralada</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="filotaxia_folha_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="filotaxia_folha_ref" name="filotaxia_folha_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="tipo_folha">Tipo</label>
                        <select id="tipo_folha" name="tipo_folha">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Simples</option>
                            <option>Composta</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="tipo_folha_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="tipo_folha_ref" name="tipo_folha_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group" id="grp-divisao-folha" style="display:none">
                    <div class="main-input">
                        <label for="divisao_folha">Divisão</label>
                        <select id="divisao_folha" name="divisao_folha">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Trifoliada</option>
                            <option>Digitada</option>
                            <option>Pinnada</option>
                            <option>Bipinnada</option>
                            <option>Tripinnada</option>
                            <option>Tetrapinnada</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="divisao_folha_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="divisao_folha_ref" name="divisao_folha_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group" id="grp-paridade-pinnacao" style="display:none">
                    <div class="main-input">
                        <label for="paridade_pinnacao">Paridade</label>
                        <select id="paridade_pinnacao" name="paridade_pinnacao">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Paripinnada</option>
                            <option>Imparipinnada</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="paridade_pinnacao_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="paridade_pinnacao_ref" name="paridade_pinnacao_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="tamanho_folha">Tamanho</label>
                        <select id="tamanho_folha" name="tamanho_folha">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Microfilas (&lt; 2 cm)</option><option>Nanofilas (2–7 cm)</option>
                            <option>Mesofilas (7–20 cm)</option><option>Macrófilas (20–50 cm)</option><option>Megafilas (&gt; 50 cm)</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="tamanho_folha_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="tamanho_folha_ref" name="tamanho_folha_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="textura_folha">Textura</label>
                        <select id="textura_folha" name="textura_folha">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Coriácea</option><option>Cartácea</option><option>Membranácea</option>
                            <option>Suculenta</option><option>Pilosa</option><option>Glabra</option>
                            <option>Rugosa</option><option>Cerosa</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="textura_folha_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="textura_folha_ref" name="textura_folha_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="margem_folha">Margem</label>
                        <select id="margem_folha" name="margem_folha">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Inteira</option><option>Serrada</option><option>Dentada</option>
                            <option>Crenada</option><option>Ondulada</option><option>Lobada</option>
                            <option>Partida</option><option>Revoluta</option><option>Involuta</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="margem_folha_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="margem_folha_ref" name="margem_folha_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div id="obs-margem-composta" style="display:none; margin: -4px 0 14px; padding: 8px 12px; background: #fffbeb; border-left: 3px solid #f59e0b; border-radius: 0 6px 6px 0; font-size: .82rem; color: #78350f;">
                    <strong>Observação:</strong> <span id="obs-margem-texto"></span>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="venacao_folha">Venação</label>
                        <select id="venacao_folha" name="venacao_folha">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Reticulada Pinnada</option><option>Reticulada Palmada</option><option>Paralela</option>
                            <option>Peninérvea</option><option>Dicotômica</option><option>Curvinérvea</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="venacao_folha_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="venacao_folha_ref" name="venacao_folha_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <!-- ── FLORES ── -->
                <div class="section-title">🌸 Características das Flores</div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="cor_flores">Cor das Flores</label>
                        <select id="cor_flores" name="cor_flores">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Alaranjada</option><option>Amarela</option><option>Avermelhada</option>
                            <option>Azul</option><option>Branca</option><option>Esverdeada</option>
                            <option>Lilás</option><option>Púrpura</option><option>Rósea</option>
                            <option>Roxa</option><option>Vermelha</option><option>Vinácea</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="cor_flores_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="cor_flores_ref" name="cor_flores_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="simetria_floral">Simetria Floral</label>
                        <select id="simetria_floral" name="simetria_floral">
                            <option value="" disabled selected>Selecione…</option>
                            <option value="Actinomorfa">Actinomorfa (simetria radial)</option>
                            <option value="Zigomorfa">Zigomorfa (simetria bilateral)</option>
                            <option value="Assimétrica">Assimétrica (sem simetria)</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="simetria_floral_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="simetria_floral_ref" name="simetria_floral_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="numero_petalas">Número de Pétalas</label>
                        <select id="numero_petalas" name="numero_petalas">
                            <option value="" disabled selected>Selecione…</option>
                            <option>3 pétalas</option><option>4 pétalas</option><option>5 pétalas</option>
                            <option>6 pétalas</option><option>Muitas pétalas</option><option>Ausentes</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="numero_petalas_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="numero_petalas_ref" name="numero_petalas_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="disposicao_flores">Disposição das Flores</label>
                        <select id="disposicao_flores" name="disposicao_flores">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Solitária</option><option>Capítulo</option><option>Cacho</option>
                            <option>Corimbo</option><option>Espádice</option><option>Espiga</option>
                            <option>Panícula</option><option>Umbela</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="disposicao_flores_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="disposicao_flores_ref" name="disposicao_flores_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="aroma">Aroma das Flores</label>
                        <select id="aroma" name="aroma">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Ausente</option><option>Suave</option><option>Forte</option>
                            <option>Desagradável</option><option>Adocicada</option><option>Cítrica</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="aroma_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="aroma_ref" name="aroma_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="tamanho_flor">Tamanho da Flor</label>
                        <select id="tamanho_flor" name="tamanho_flor">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Pequena</option><option>Média</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="tamanho_flor_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="tamanho_flor_ref" name="tamanho_flor_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <!-- ── FRUTOS ── -->
                <div class="section-title">🍎 Características dos Frutos</div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="tipo_fruto">Tipo de Fruto</label>
                        <select id="tipo_fruto" name="tipo_fruto">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Baga</option><option>Drupa</option><option>Cápsula</option>
                            <option>Folículo</option><option>Legume</option><option>Síliqua</option>
                            <option>Aquênio</option><option>Sâmara</option><option>Cariopse</option>
                            <option>Pixídio</option><option>Hespéridio</option><option>Pepo</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="tipo_fruto_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="tipo_fruto_ref" name="tipo_fruto_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="tamanho_fruto">Tamanho do Fruto</label>
                        <select id="tamanho_fruto" name="tamanho_fruto">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Pequeno</option><option>Médio</option><option>Grande</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="tamanho_fruto_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="tamanho_fruto_ref" name="tamanho_fruto_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="cor_fruto">Cor do Fruto</label>
                        <select id="cor_fruto" name="cor_fruto">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Verde</option><option>Amarelo</option><option>Vermelho</option>
                            <option>Roxo</option><option>Laranja</option><option>Marrom</option>
                            <option>Preto</option><option>Branco</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="cor_fruto_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="cor_fruto_ref" name="cor_fruto_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="textura_fruto">Textura do Fruto</label>
                        <select id="textura_fruto" name="textura_fruto">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Lisa</option><option>Rugosa</option><option>Coriácea</option>
                            <option>Peluda</option><option>Espinhosa</option><option>Cerosa</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="textura_fruto_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="textura_fruto_ref" name="textura_fruto_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="dispersao_fruto">Tipo de Dispersão</label>
                        <select id="dispersao_fruto" name="dispersao_fruto">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Zoocórica</option><option>Anemocórica</option><option>Hidrocórica</option>
                            <option>Autocórica</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="dispersao_fruto_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="dispersao_fruto_ref" name="dispersao_fruto_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="aroma_fruto">Aroma do Fruto</label>
                        <select id="aroma_fruto" name="aroma_fruto">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Ausente</option><option>Suave</option><option>Forte</option>
                            <option>Adocicado</option><option>Cítrico</option><option>Desagradável</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="aroma_fruto_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="aroma_fruto_ref" name="aroma_fruto_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <!-- ── SEMENTES ── -->
                <div class="section-title">🌱 Características das Sementes</div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="tipo_semente">Tipo de Semente</label>
                        <select id="tipo_semente" name="tipo_semente">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Alada</option><option>Carnosa</option><option>Dura</option>
                            <option>Oleaginosa</option><option>Plumosa</option><option>Ruminada</option><option>Arilada</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="tipo_semente_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="tipo_semente_ref" name="tipo_semente_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="tamanho_semente">Tamanho da Semente</label>
                        <select id="tamanho_semente" name="tamanho_semente">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Pequena</option><option>Média</option><option>Grande</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="tamanho_semente_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="tamanho_semente_ref" name="tamanho_semente_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="cor_semente">Cor da Semente</label>
                        <select id="cor_semente" name="cor_semente">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Preta</option><option>Marrom</option><option>Branca</option>
                            <option>Amarela</option><option>Verde</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="cor_semente_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="cor_semente_ref" name="cor_semente_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="textura_semente">Textura da Semente</label>
                        <select id="textura_semente" name="textura_semente">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Lisa</option><option>Rugosa</option><option>Estriada</option>
                            <option>Cerosa</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="textura_semente_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="textura_semente_ref" name="textura_semente_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="quantidade_sementes">Quantidade de Sementes por Fruto</label>
                        <select id="quantidade_sementes" name="quantidade_sementes">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Uma</option><option>Poucas</option><option>Muitas</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="quantidade_sementes_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="quantidade_sementes_ref" name="quantidade_sementes_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <!-- ── CAULE ── -->
                <div class="section-title">🌿 Características do Caule</div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="tipo_caule">Tipo de Caule</label>
                        <select id="tipo_caule" name="tipo_caule">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Tronco</option><option>Estipe</option><option>Colmo</option>
                            <option>Liana</option><option>Haste</option><option>Escapo</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="tipo_caule_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="tipo_caule_ref" name="tipo_caule_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="textura_caule">Textura do Caule</label>
                        <select id="textura_caule" name="textura_caule">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Lisa</option><option>Rugosa</option><option>Sulcada</option>
                            <option>Fissurada</option><option>Estriada</option><option>Escamosa</option>
                            <option>Suberosa</option><option>Aculeada</option><option>Cerosa</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="textura_caule_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="textura_caule_ref" name="textura_caule_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="cor_caule">Cor do Caule</label>
                        <select id="cor_caule" name="cor_caule">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Acinzentado</option><option>Alaranjado</option><option>Avermelhado</option>
                            <option>Esbranquiçado</option><option>Esverdeado</option><option>Marrom</option><option>Pardacento</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="cor_caule_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="cor_caule_ref" name="cor_caule_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="forma_caule">Forma do Caule</label>
                        <select id="forma_caule" name="forma_caule">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Cilíndrico</option><option>Quadrangular</option><option>Triangular</option>
                            <option>Achatado</option><option>Alado</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="forma_caule_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="forma_caule_ref" name="forma_caule_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="modificacao_caule">Modificações do Caule</label>
                        <select id="modificacao_caule" name="modificacao_caule">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Estolão</option><option>Cladódio</option><option>Rizoma</option>
                            <option>Tubérculo</option><option>Espinhos</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="modificacao_caule_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="modificacao_caule_ref" name="modificacao_caule_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="ramificacao_caule">Ramificação do Caule</label>
                        <select id="ramificacao_caule" name="ramificacao_caule">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Dicotômica</option><option>Monopodial</option><option>Simpodial</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="ramificacao_caule_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="ramificacao_caule_ref" name="ramificacao_caule_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <!-- ── OUTRAS ── -->
                <div class="section-title">⚡ Outras Características</div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="possui_espinhos">Possui Espinhos?</label>
                        <select id="possui_espinhos" name="possui_espinhos">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Sim</option><option>Não</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="possui_espinhos_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="possui_espinhos_ref" name="possui_espinhos_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="possui_latex">Possui Látex?</label>
                        <select id="possui_latex" name="possui_latex">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Sim</option><option>Não</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="possui_latex_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="possui_latex_ref" name="possui_latex_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="possui_seiva">Possui Seiva?</label>
                        <select id="possui_seiva" name="possui_seiva">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Sim</option><option>Não</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="possui_seiva_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="possui_seiva_ref" name="possui_seiva_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <div class="main-input">
                        <label for="possui_resina">Possui Resina?</label>
                        <select id="possui_resina" name="possui_resina">
                            <option value="" disabled selected>Selecione…</option>
                            <option>Sim</option><option>Não</option>
                        </select>
                    </div>
                    <div class="ref-col">
                        <label for="possui_resina_ref">Referência</label>
                        <div class="ref-wrapper">
                            <input type="text" id="possui_resina_ref" name="possui_resina_ref" placeholder="URL ou nº">
                        </div>
                    </div>
                </div>

                <!-- ── REFERÊNCIAS ── -->
                <div class="section-title">📚 Referências</div>
                <div class="input-group">
                    <div class="main-input">
                        <label for="referencias">Lista Completa de Referências</label>
                        <textarea id="referencias" name="referencias" rows="6"
                            placeholder="1. Lorenzi, H. (2002). Árvores Brasileiras Vol.1&#10;2. https://floradobrasil.jbrj.gov.br/"></textarea>
                        <div class="info-text">Use [1], [2]… nos campos de referência para referenciar esta lista</div>
                    </div>
                </div>

                <div class="save-button-container">
                    <a href="upload_imagens_internet.php?temp_id=<?php echo urlencode($temp_id); ?>" class="btn-back-to-images">
                        <i class="fas fa-arrow-left"></i> Voltar às Imagens
                    </a>
                    <button type="submit" name="finalizar_importacao" value="1" class="btn-save" id="btn_finalizar">
                        ✅ FINALIZAR IMPORTAÇÃO
                    </button>
                </div>
                <p style="text-align:center;margin-top:10px;color:#666;font-size:0.9rem;">
                    ⚠️ Após finalizar, todas as imagens e dados serão salvos permanentemente.
                </p>
            </form>
            </div><!-- /#form_wrapper -->
        </div>


        <div class="footer">Penomato • Importação de dados - PASSO 3 DE 3</div>
    </div>
    
    <!-- MODAL DE VALIDAÇÃO -->
    <div class="modal-overlay" id="modalValidacao">
        <div class="modal-container">
            <div class="modal-header">
                <h2><span>⚠️</span> Validar termos não padronizados</h2>
                <span class="badge" id="modal-contador">0/0</span>
                <button class="modal-close" onclick="fecharModal()">&times;</button>
            </div>
            <div class="modal-body" id="modal-body"></div>
            <div class="modal-footer">
                <button class="btn-modal btn-modal-cancel" onclick="fecharModal()">CANCELAR</button>
                <button class="btn-modal btn-modal-confirm" id="btnConfirmarValidacao" onclick="confirmarValidacao()" disabled>CONFIRMAR ESCOLHAS</button>
            </div>
        </div>
    </div>
    
    <script>

    // ================================================
    // PREENCHER campo visível (select ou input/textarea)
    // ================================================
    function preencherCampo(id, valor) {
        const el = document.getElementById(id);
        if (!el || valor === null || valor === undefined || valor === '') return;
        const v = String(valor).trim();
        if (!v) return;
        if (el.tagName === 'SELECT') {
            const opts = Array.from(el.options);
            let match = opts.find(o => o.value === v);
            if (!match) match = opts.find(o => o.text.trim() === v);
            if (!match) match = opts.find(o => o.value.startsWith(v) || v.startsWith(o.value));
            if (!match) match = opts.find(o => o.text.trim().startsWith(v) || v.startsWith(o.text.trim()));
            if (match) { el.value = match.value; el.classList.add('auto-filled'); }
        } else {
            el.value = v;
            el.classList.add('auto-filled');
        }
    }

    // ================================================
    // LIMPAR PLANILHA
    // ================================================
    function limparPlanilha() {
        document.querySelectorAll('#form_principal input[type="text"], #form_principal textarea').forEach(el => {
            el.value = ''; el.classList.remove('auto-filled');
        });
        document.querySelectorAll('#form_principal select').forEach(el => {
            el.value = ''; el.classList.remove('auto-filled');
            if (el.options[0] && el.options[0].disabled) el.selectedIndex = 0;
        });

    }

    // ================================================
    // PESQUISAR COM IA — fetch para buscar_dados_especie_ai.php
    // ================================================
    (function() {
        const btnIA = document.getElementById('btn_pesquisar_ia');
        if (!btnIA) return;

        btnIA.addEventListener('click', function() {
            const statusDiv = document.getElementById('ia_status');
            btnIA.disabled = true;
            btnIA.textContent = '⏳ Pesquisando...';
            statusDiv.style.display = 'none';

            const fd = new FormData();
            fd.append('temp_id', '<?php echo addslashes($temp_id); ?>');

            fetch('buscar_dados_especie_ai.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(resp) {
                btnIA.disabled = false;
                btnIA.textContent = '🤖 Pesquisar com IA';

                if (!resp.sucesso) {
                    statusDiv.style.display = 'block';
                    statusDiv.className = 'alert alert-warning';
                    statusDiv.textContent = '⚠️ ' + resp.erro;
                    return;
                }

                const validos = resp.campos_validos || {};
                let preenchidos = 0;
                Object.keys(validos).forEach(function(campo) {
                    preencherCampo(campo, validos[campo]);
                    preenchidos++;
                });

                // Re-acionar cascatas após preencher (tipo_folha → divisao → paridade)
                ['tipo_folha', 'divisao_folha'].forEach(function(id) {
                    var el = document.getElementById(id);
                    if (el) el.dispatchEvent(new Event('change'));
                });

                if (resp.campos_divergentes && resp.campos_divergentes.length > 0) {
                    abrirModalDivergentes(resp.campos_divergentes);
                } else {
                    statusDiv.style.display = 'block';
                    statusDiv.className = 'alert alert-success';
                    statusDiv.textContent = '✅ ' + preenchidos + ' campos preenchidos! Revise e finalize.';
                    document.getElementById('form_wrapper').scrollIntoView({ behavior: 'smooth' });
                }
            })
            .catch(function(err) {
                btnIA.disabled = false;
                btnIA.textContent = '🤖 Pesquisar com IA';
                statusDiv.style.display = 'block';
                statusDiv.className = 'alert alert-warning';
                statusDiv.textContent = '⚠️ Erro de rede: ' + err.message;
            });
        });
    })();

    // ================================================
    // REFLORA + FALLBACK IA DE DISTRIBUIÇÃO
    // ================================================
    var _nomeCientifico = <?php echo json_encode($nome_cientifico, JSON_HEX_TAG); ?>;
    var _especieIdInt   = <?php echo (int)$especie_id; ?>;

    // Adiciona texto à lista de referências e retorna o número (1-based)
    function adicionarReferencia(texto) {
        if (!texto) return null;
        var ta = document.getElementById('referencias');
        if (!ta) return null;
        var linhas = ta.value ? ta.value.split('\n').filter(function(l) { return l.trim(); }) : [];
        // Verifica se já existe
        for (var i = 0; i < linhas.length; i++) {
            if (linhas[i].indexOf(texto) !== -1) {
                var m = linhas[i].match(/^(\d+)\./);
                return m ? parseInt(m[1]) : (i + 1);
            }
        }
        var proximo = linhas.length + 1;
        linhas.push(proximo + '. ' + texto);
        ta.value = linhas.join('\n');
        return proximo;
    }

    function atribuirRef(campo, numRef) {
        if (!numRef) return;
        var refEl = document.getElementById(campo + '_ref');
        if (refEl && !refEl.value) refEl.value = String(numRef);
    }

    function buscarDistribuicaoIA() {
        fetch('confirmar_caracteristicas.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ acao: 'buscar_distribuicao_ia', especie_id: _especieIdInt })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (!res.ok) { mostrarStatus('⚠️ IA distribuição: ' + (res.erro || 'Erro'), 'warning'); return; }
            var numRef = res.referencia ? adicionarReferencia(res.referencia) : null;
            var campos = ['forma_vida','origem','endemismo','biomas','estados_ocorrencia'];
            var preenchidos = 0;
            campos.forEach(function(c) {
                if (res[c] && !document.getElementById(c).value) {
                    preencherCampo(c, res[c]);
                    atribuirRef(c, numRef);
                    preenchidos++;
                }
            });
            if (preenchidos > 0)
                mostrarStatus('🌿 Distribuição preenchida via IA (' + (res.confianca || 0) + '% confiança). Verifique os valores.', 'success');
            else
                mostrarStatus('⚠️ IA não encontrou dados de distribuição.', 'warning');
        })
        .catch(function() { mostrarStatus('⚠️ Erro ao buscar distribuição via IA.', 'warning'); });
    }

    function mostrarStatus(msg, tipo) {
        var s = document.getElementById('ia_status');
        if (!s) return;
        s.style.display = 'block';
        s.className = 'alert alert-' + (tipo === 'success' ? 'success' : 'warning');
        s.textContent = msg;
    }

    (function() {
        var btn = document.getElementById('btn_buscar_reflora');
        if (!btn) return;
        btn.addEventListener('click', function() {
            btn.disabled = true;
            btn.textContent = '⏳ Buscando…';
            mostrarStatus('', 'info');

            fetch('confirmar_caracteristicas.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ acao: 'buscar_reflora', nome_cientifico: _nomeCientifico })
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                btn.disabled = false;
                btn.textContent = '🌿 Buscar no REFLORA';

                if (!res.ok) {
                    mostrarStatus('REFLORA indisponível — buscando distribuição via IA…', 'warning');
                    buscarDistribuicaoIA();
                    return;
                }

                // Adiciona URL do REFLORA na lista de referências
                var numRef = res.ref_url ? adicionarReferencia(res.ref_url) : null;

                // Preenche campos taxonômicos e de distribuição
                var campos = ['nome_cientifico_completo','familia','nome_popular','sinonimos',
                              'forma_vida','origem','endemismo','biomas','estados_ocorrencia'];
                var preenchidos = 0;
                campos.forEach(function(campo) {
                    var valor = res[campo] || '';
                    if (!valor) return;
                    var el = document.getElementById(campo);
                    if (!el || el.value) return; // não sobrescreve
                    preencherCampo(campo, valor);
                    atribuirRef(campo, numRef);
                    preenchidos++;
                });

                // Campos de distribuição ainda vazios → fallback IA
                var distVazios = ['forma_vida','origem','endemismo','biomas','estados_ocorrencia']
                    .filter(function(c) { var el = document.getElementById(c); return el && !el.value; });

                if (distVazios.length > 0) {
                    mostrarStatus('REFLORA: distribuição incompleta — buscando via IA…', 'warning');
                    buscarDistribuicaoIA();
                } else {
                    mostrarStatus('✅ REFLORA: ' + preenchidos + ' campo(s) preenchido(s)! Referência [' + numRef + '] adicionada.', 'success');
                }
            })
            .catch(function() {
                btn.disabled = false;
                btn.textContent = '🌿 Buscar no REFLORA';
                mostrarStatus('REFLORA indisponível — buscando distribuição via IA…', 'warning');
                buscarDistribuicaoIA();
            });
        });
    })();

    // ================================================
    // MODAL DE DIVERGÊNCIAS
    // ================================================
    var _divergentes = [];
    var _escolhas    = {};

    function abrirModalDivergentes(divergentes) {
        _divergentes = divergentes;
        _escolhas    = {};

        const body     = document.getElementById('modal-body');
        const contador = document.getElementById('modal-contador');
        body.innerHTML = '';

        divergentes.forEach(function(item, idx) {
            const nome = item.campo.replace(/_/g, ' ')
                             .replace(/\b\w/g, function(c) { return c.toUpperCase(); });

            var opcoesHtml = '<div class="opcoes-grid">';
            item.opcoes.forEach(function(opcao) {
                var sugerida = (opcao === item.sugestao) ? ' style="font-weight:700;"' : '';
                opcoesHtml += '<label class="opcao-item"' + sugerida + '>'
                    + '<input type="radio" name="modal_campo_' + idx + '" value="' + opcao + '"'
                    + (opcao === item.sugestao ? ' checked' : '') + '> ' + opcao
                    + '</label>';
            });
            opcoesHtml += '</div>';

            _escolhas[item.campo] = item.sugestao;

            const bloco = document.createElement('div');
            bloco.className = 'campo-validacao';
            bloco.innerHTML = '<div class="campo-titulo">⚠️ ' + nome + '</div>'
                + '<div class="campo-json">IA retornou: <strong>' + item.valor_ia + '</strong>'
                + ' — sugestão: <strong>' + item.sugestao + '</strong></div>'
                + opcoesHtml;

            bloco.querySelectorAll('input[type=radio]').forEach(function(radio) {
                radio.addEventListener('change', function() {
                    _escolhas[item.campo] = this.value;
                    atualizarContadorModal();
                });
            });

            body.appendChild(bloco);
        });

        atualizarContadorModal();
        const modal = document.getElementById('modalValidacao');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function atualizarContadorModal() {
        const total   = _divergentes.length;
        const prontos = Object.keys(_escolhas).length;
        document.getElementById('modal-contador').textContent = prontos + '/' + total;
        document.getElementById('btnConfirmarValidacao').disabled = (prontos < total);
    }

    function fecharModal() {
        document.getElementById('modalValidacao').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    function confirmarValidacao() {
        Object.keys(_escolhas).forEach(function(campo) {
            preencherCampo(campo, _escolhas[campo]);
        });
        fecharModal();
        const statusDiv = document.getElementById('ia_status');
        statusDiv.style.display = 'block';
        statusDiv.className = 'alert alert-success';
        statusDiv.textContent = '✅ Campos preenchidos e divergências resolvidas! Revise e finalize.';
        document.getElementById('form_wrapper').scrollIntoView({ behavior: 'smooth' });
    }


    window.onclick = function(event) {
        const modal = document.getElementById('modalValidacao');
        if (modal && event.target === modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    };
    // ── CASCATA: tipo_folha → divisao_folha → paridade_pinnacao ──
    (function () {
        var divPinadas = ['Pinnada','Bipinnada','Tripinnada'];
        var tipoSel      = document.getElementById('tipo_folha');
        var divisaoSel   = document.getElementById('divisao_folha');
        var paridadeSel  = document.getElementById('paridade_pinnacao');
        var grpDivisao   = document.getElementById('grp-divisao-folha');
        var grpParidade  = document.getElementById('grp-paridade-pinnacao');

        function atualizarCascata() {
            var tipo    = tipoSel    ? tipoSel.value    : '';
            var divisao = divisaoSel ? divisaoSel.value : '';

            if (tipo === 'Composta') {
                grpDivisao.style.display = '';
            } else {
                grpDivisao.style.display = 'none';
                if (divisaoSel) divisaoSel.value = '';
                if (paridadeSel) paridadeSel.value = '';
                grpParidade.style.display = 'none';
            }

            if (divPinadas.indexOf(divisao) !== -1) {
                grpParidade.style.display = '';
            } else {
                grpParidade.style.display = 'none';
                if (paridadeSel) paridadeSel.value = '';
            }
        }

        if (tipoSel)    tipoSel.addEventListener('change', atualizarCascata);
        if (divisaoSel) divisaoSel.addEventListener('change', atualizarCascata);
        atualizarCascata();
    })();

    // ── OBSERVAÇÃO: margem em folhas compostas ──
    (function () {
        var tipoSel    = document.getElementById('tipo_folha');
        var divisaoSel = document.getElementById('divisao_folha');
        var obs        = document.getElementById('obs-margem-composta');
        var txt        = document.getElementById('obs-margem-texto');

        var msgFoliolo   = 'Em folhas compostas a margem se refere ao <strong>folíolulo</strong> (a menor subdivisão da folha).';
        var msgFolioloS  = 'Em folhas compostas a margem se refere ao <strong>folíolo</strong>.';
        var divFoliolo   = ['Bipinnada','Tripinnada','Tetrapinnada'];
        var divFolioloS  = ['Pinnada','Trifoliada','Digitada'];

        function atualizar() {
            var tipo    = tipoSel    ? tipoSel.value    : '';
            var divisao = divisaoSel ? divisaoSel.value : '';
            if (tipo !== 'Composta') { obs.style.display = 'none'; return; }
            if (divFoliolo.indexOf(divisao) !== -1) {
                txt.innerHTML = msgFoliolo; obs.style.display = 'block';
            } else if (divFolioloS.indexOf(divisao) !== -1) {
                txt.innerHTML = msgFolioloS; obs.style.display = 'block';
            } else {
                obs.style.display = 'none';
            }
        }

        if (tipoSel)    tipoSel.addEventListener('change', atualizar);
        if (divisaoSel) divisaoSel.addEventListener('change', atualizar);
        atualizar();
    })();

    // ── Acordeão das seções ──────────────────────────────────────
    document.querySelectorAll('.section-title').forEach(function(title) {
        title.addEventListener('click', function() {
            var collapsed = this.classList.toggle('collapsed');
            var next = this.nextElementSibling;
            while (next && !next.classList.contains('section-title')) {
                next.style.display = collapsed ? 'none' : '';
                next = next.nextElementSibling;
            }
        });
    });
    </script>
</body>
</html>