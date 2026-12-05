<?php
// ================================================
// UPLOAD DE IMAGENS - VERSÃO COM BOTÃO AVANÇAR
// ================================================

session_start();

require_once __DIR__ . '/../../config/banco_de_dados.php';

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

// ================================================
// VERIFICAR SESSÃO TEMPORÁRIA
// ================================================
$temp_id = isset($_GET['temp_id']) ? $_GET['temp_id'] : '';

if (empty($temp_id) || !isset($_SESSION['importacao_temporaria']) || $_SESSION['importacao_temporaria']['temp_id'] !== $temp_id) {
    die("Sessão temporária inválida ou expirada. Volte e inicie uma nova importação.");
}

$dados_temporarios = $_SESSION['importacao_temporaria'];
$especie_id = $dados_temporarios['especie_id'];
$dados_caracteristicas = $dados_temporarios['dados'];

// Verificar se o usuário da sessão é o mesmo que iniciou a importação
if ($_SESSION['importacao_temporaria']['usuario_id'] != $id_usuario) {
    die("Você não tem permissão para acessar esta importação.");
}

// ================================================
// BUSCAR DADOS DA ESPÉCIE NO BANCO (APENAS PARA EXIBIÇÃO)
// ================================================
$stmt = $pdo->prepare("SELECT id, nome_cientifico FROM especies_administrativo WHERE id = ?");
$stmt->execute([$especie_id]);
$especie = $stmt->fetch();

if (!$especie) {
    die("Espécie não encontrada.");
}

// ================================================
// CONTAGEM POR PARTE — VEM DO BANCO DE DADOS
// ================================================
$contagem_por_parte = [
    'folha' => 0, 'flor' => 0, 'fruto' => 0, 'caule' => 0,
    'semente' => 0, 'habito' => 0, 'exsicata_completa' => 0, 'detalhe' => 0
];

$stmt_prog = $pdo->prepare(
    "SELECT parte_planta, COUNT(*) AS total
       FROM especies_imagens
      WHERE especie_id = ? AND status_validacao = 'aprovado'
      GROUP BY parte_planta"
);
$stmt_prog->execute([$especie_id]);
while ($row = $stmt_prog->fetch()) {
    if (isset($contagem_por_parte[$row['parte_planta']])) {
        $contagem_por_parte[$row['parte_planta']] = (int)$row['total'];
    }
}

// ================================================
// DEFINIR STATUS DAS IMAGENS
// ================================================
$partes_obrigatorias = ['folha', 'flor', 'fruto', 'caule', 'habito'];
$partes_completas = 0;

foreach ($partes_obrigatorias as $parte) {
    if ($contagem_por_parte[$parte] > 0) {
        $partes_completas++;
    }
}

$progresso = round(($partes_completas / count($partes_obrigatorias)) * 100);

// ================================================
// PROCESSAR MENSAGENS DE RETORNO
// ================================================
$mensagem_sucesso = isset($_GET['sucesso']) ? urldecode($_GET['sucesso']) : '';
$mensagem_erro = isset($_GET['erro']) ? urldecode($_GET['erro']) : '';

// ================================================
// PARTE SELECIONADA (para destacar no grid)
// ================================================
$parte_selecionada = isset($_GET['parte']) ? $_GET['parte'] : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penomato - Upload de Imagens</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha384-blOohCVdhjmtROpu8+CfTnUWham9nkX7P7OZQMst+RUnhtoY/9qemFAkIKOYxDI3" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/estilo.css">
    <style>
        body {
            background-color: var(--cinza-50);
            padding: var(--esp-8) var(--esp-5);
            color: var(--cinza-800);
        }

        .container {
            max-width: 960px;
            margin: 0 auto;
            position: relative;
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
            z-index: 100;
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
            color: var(--perigo-cor);
            text-decoration: none;
            font-size: 0.9rem;
            padding: 5px 10px;
            border-radius: 20px;
            transition: all 0.2s;
        }
        
        .user-logout:hover {
            background: var(--perigo-cor);
            color: white;
        }

        /* Cabeçalho */
        .header {
            background: white;
            padding: 30px 40px;
            border-radius: 12px 12px 0 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-bottom: 4px solid var(--cor-primaria);
            margin-bottom: 5px;
        }

        .header h1 {
            color: var(--cor-primaria);
            font-size: 2rem;
            font-weight: 500;
        }

        .header .subtitle {
            color: var(--cinza-500);
            font-style: italic;
            margin-top: 10px;
            font-size: 0.95rem;
        }

        /* Aviso temporário */
        .temp-warning {
            background-color: #fff3cd;
            color: #856404;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #ffc107;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .temp-warning strong {
            font-size: 1.1rem;
        }

        /* Card principal */
        .card {
            background: white;
            padding: 30px 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        /* Informações da espécie */
        .species-info {
            background-color: var(--verde-50);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .species-name {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--cor-primaria);
        }

        .temp-badge {
            background-color: #ffc107;
            color: #2c3e50;
            padding: 5px 15px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Barra de progresso */
        .progress-container {
            margin: 20px 0 30px;
        }

        .progress-bar {
            height: 8px;
            background-color: var(--cinza-200);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .progress-fill {
            height: 100%;
            background-color: var(--cor-primaria);
            transition: width 0.3s ease;
        }

        .progress-text {
            text-align: center;
            font-size: 0.9rem;
            color: var(--cinza-500);
        }

        /* Alertas */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .alert-success {
            background-color: var(--sucesso-fundo);
            color: var(--sucesso-texto);
            border-left: 4px solid var(--sucesso-cor);
        }

        .alert-danger {
            background-color: var(--perigo-fundo);
            color: var(--perigo-texto);
            border-left: 4px solid var(--perigo-cor);
        }

        /* Grid de partes */
        .partes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 30px 0;
        }

        .parte-card {
            background-color: var(--cinza-50);
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            border: 2px solid var(--cinza-200);
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .parte-card:hover {
            border-color: var(--cor-primaria);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .parte-card.selecionado {
            border-color: var(--cor-primaria);
            background-color: #e6f7e6;
            border-width: 3px;
        }

        .parte-card.completa {
            background-color: #d4edda;
            border-color: var(--sucesso-cor);
        }

        .parte-icone {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .parte-nome {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .parte-contagem {
            font-size: 0.9rem;
            color: var(--cinza-500);
        }

        .parte-contagem span {
            font-weight: 600;
            color: var(--cor-primaria);
        }

        /* Formulário de upload */
        .upload-parte-form {
            background-color: white;
            border: 1px solid var(--cinza-200);
            border-top: 3px solid var(--cor-primaria);
            border-radius: 8px;
            padding: 24px;
            margin: 24px 0;
        }

        .upload-parte-form h3 {
            color: var(--cor-primaria);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.4rem;
        }

        .parte-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding: 15px;
            background-color: var(--verde-50);
            border-radius: 8px;
        }

        .parte-info-icone {
            font-size: 2rem;
        }

        .parte-info-nome {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--cor-primaria);
        }

        .parte-info-status {
            margin-left: auto;
            padding: 8px 20px;
            border-radius: 30px;
            font-weight: 600;
            background-color: <?php echo ($parte_selecionada && ($contagem_por_parte[$parte_selecionada] ?? 0) > 0) ? '#d4edda' : '#fff3cd'; ?>;
            color: <?php echo ($parte_selecionada && ($contagem_por_parte[$parte_selecionada] ?? 0) > 0) ? '#155724' : '#856404'; ?>;
        }

        /* ================================================ */
        /* ÁREA: COLAR IMAGEM (Ctrl+V) */
        /* ================================================ */
        .colar-area {
            border: 2px dashed var(--cor-primaria);
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            background-color: var(--verde-50);
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 20px;
        }

        .colar-area:hover {
            background-color: #e0f0e0;
            border-color: var(--cor-primaria-hover);
        }

        .colar-area .icone {
            font-size: 4rem;
            margin-bottom: 15px;
            color: var(--cor-primaria);
        }

        .colar-area .texto {
            font-size: 1.2rem;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .colar-area .subtexto {
            font-size: 0.9rem;
            color: var(--cinza-500);
        }

        /* Textarea escondido para capturar o Ctrl+V */
        #colarInput {
            position: absolute;
            opacity: 0;
            height: 0;
            width: 0;
            pointer-events: none;
        }

        /* Botões de seleção de arquivo / câmera */
        .upload-botoes {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .btn-upload-arquivo,
        .btn-upload-camera {
            flex: 1;
            min-width: 140px;
            padding: 12px 20px;
            border: 2px solid var(--cor-primaria);
            border-radius: 50px;
            background: var(--branco);
            color: var(--cor-primaria);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .btn-upload-arquivo:hover,
        .btn-upload-camera:hover {
            background: var(--cor-primaria);
            color: var(--branco);
        }

        /* Visibilidade desktop/mobile */
        .apenas-desktop { display: inline; }
        .apenas-mobile  { display: none; }

        /* ================================================ */
        /* CAMPOS DA FONTE (URL SEPARADA) */
        /* ================================================ */
        .fonte-info {
            background-color: var(--cinza-50);
            border: 1px solid var(--cinza-200);
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .fonte-info h4 {
            color: var(--cor-primaria);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .fonte-info .form-group {
            margin-bottom: 15px;
        }

        .fonte-info label {
            display: block;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 5px;
        }

        .fonte-info input, 
        .fonte-info select {
            width: 100%;
            padding: 10px;
            border: 2px solid var(--cinza-200);
            border-radius: 6px;
            font-size: 1rem;
        }

        .fonte-info input:focus,
        .fonte-info select:focus {
            outline: none;
            border-color: var(--cor-primaria);
        }

        .fonte-info small {
            color: var(--cinza-500);
            font-size: 0.85rem;
            display: block;
            margin-top: 5px;
        }

        /* Preview das imagens */
        .preview-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .preview-item {
            background: white;
            border: 2px solid var(--cinza-200);
            border-radius: 8px;
            overflow: hidden;
            position: relative;
        }

        .preview-image {
            height: 150px;
            background-color: var(--cinza-50);
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid var(--cinza-200);
        }

        .preview-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .preview-info {
            padding: 15px;
        }

        .preview-info strong {
            display: block;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .preview-info small {
            color: var(--cinza-500);
        }

        .remove-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid var(--perigo-cor);
            color: var(--perigo-cor);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.2s;
        }

        .remove-btn:hover {
            background: var(--perigo-cor);
            color: white;
        }

        /* Botões de ação */
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 30px 0;
            flex-wrap: wrap;
        }

        .btn {
            padding: 15px 40px;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary {
            background-color: var(--cor-primaria);
            color: white;
            box-shadow: 0 4px 10px rgba(11,94,66,0.3);
        }

        .btn-primary:hover {
            background-color: var(--cor-primaria-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(11,94,66,0.4);
        }

        .btn-primary:disabled {
            background-color: var(--cinza-300);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-success {
            background-color: var(--sucesso-cor);
            color: white;
            box-shadow: 0 4px 10px rgba(40,167,69,0.3);
        }

        .btn-success:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(40,167,69,0.4);
        }

        .btn-avancar {
            background-color: var(--cor-primaria);
            color: white;
            box-shadow: 0 4px 10px rgba(11,94,66,0.3);
        }

        .btn-avancar:hover {
            background-color: var(--cor-primaria-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(11,94,66,0.4);
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        .btn-limpar {
            background-color: #fff3cd;
            color: #856404;
            border: 2px solid #ffc107 !important;
        }

        .btn-limpar:hover {
            background-color: #ffe69c;
            transform: translateY(-2px);
        }

        .footer {
            text-align: center;
            color: var(--cinza-500);
            font-size: 0.85rem;
            margin-top: 30px;
        }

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

        @media (max-width: 768px) {
            body { padding: var(--esp-3); }

            .user-info {
                position: static;
                margin-bottom: 20px;
                justify-content: center;
            }

            .header { padding: 20px; }
            .header h1 { font-size: 1.3rem; }

            .card { padding: 20px; }

            .partes-grid {
                grid-template-columns: repeat(auto-fill, minmax(90px, 1fr));
                gap: 8px;
            }
            .parte-icone { font-size: 1.5rem; }

            .upload-parte-form { padding: 16px; }
            .upload-parte-form h3 { font-size: 1rem; flex-wrap: wrap; }

            .parte-info { flex-wrap: wrap; }
            .parte-info-status { margin-left: 0; width: 100%; text-align: center; margin-top: 8px; }
            .parte-info-icone { font-size: 2rem; }
            .parte-info-nome { font-size: 1.3rem; }

            .colar-area { padding: 24px 16px; }
            .colar-area .icone { font-size: 2.5rem; }

            .apenas-desktop { display: none; }
            .apenas-mobile  { display: inline; }

            /* No mobile, câmera fica preenchida por padrão */
            .btn-upload-camera {
                background: var(--cor-primaria);
                color: var(--branco);
            }

            /* Modal de busca */
            .busca-header { flex-wrap: wrap; padding: var(--esp-3) var(--esp-4); }
            .busca-header h2 { font-size: 1rem; white-space: normal; }
            .busca-especie-nome { order: 3; width: 100%; white-space: normal; }

            /* Botões de fonte — wrap */
            #buscaFontes { gap: 4px; padding: 8px 12px; }
            .btn-fonte { font-size: 0.75rem; padding: 4px 10px; }

            .action-buttons { flex-direction: column; align-items: stretch; }
            .action-buttons > * { width: 100%; }
            .action-buttons .btn,
            .action-buttons a.btn { justify-content: center; }

            .btn { padding: 12px 24px; font-size: 1rem; }
        }

        /* ================================================ */
        /* MODAL: BUSCA AUTOMÁTICA DE IMAGENS               */
        /* ================================================ */
        .busca-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.75);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: var(--esp-5);
        }
        .busca-overlay.aberto { display: flex; }

        .busca-container {
            background: var(--branco);
            border-radius: var(--raio-lg);
            box-shadow: var(--sombra-lg);
            width: 100%;
            max-width: 660px;
            max-height: 95vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .busca-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--esp-4) var(--esp-6);
            border-bottom: 2px solid var(--cor-primaria);
            position: sticky;
            top: 0;
            background: var(--branco);
            z-index: 10;
            gap: var(--esp-3);
        }
        .busca-header h2 {
            color: var(--cor-primaria);
            font-size: var(--texto-lg);
            margin: 0;
            white-space: nowrap;
        }
        .btn-fonte {
            padding: 5px 11px;
            border: 2px solid var(--cinza-300);
            border-radius: var(--raio-full);
            background: var(--branco);
            color: var(--cinza-600);
            font-size: var(--texto-xs);
            font-weight: var(--peso-semi);
            cursor: pointer;
            transition: var(--transicao);
        }
        .btn-fonte:hover { border-color: var(--cor-primaria); color: var(--cor-primaria); }
        .btn-fonte.ativo { background: var(--cor-primaria); border-color: var(--cor-primaria); color: var(--branco); }
        .busca-especie-nome {
            color: var(--cinza-500);
            font-style: italic;
            font-size: var(--texto-sm);
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .btn-fechar-busca {
            background: none;
            border: 2px solid var(--cinza-300);
            border-radius: var(--raio-full);
            width: 36px; height: 36px;
            font-size: var(--texto-lg);
            cursor: pointer;
            color: var(--cinza-600);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            transition: var(--transicao);
        }
        .btn-fechar-busca:hover { background: var(--perigo-fundo); color: var(--perigo-cor); border-color: var(--perigo-cor); }

        .busca-corpo { padding: var(--esp-5) var(--esp-6); }

        /* Loading */
        .busca-loading { text-align: center; padding: var(--esp-12) 0; }
        .spinner {
            width: 48px; height: 48px;
            border: 5px solid var(--cinza-200);
            border-top-color: var(--cor-primaria);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto var(--esp-4);
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Sem resultados / sem mais */
        .busca-vazio, .busca-sem-mais { text-align: center; padding: var(--esp-8) 0; color: var(--cinza-600); }
        .busca-vazio p, .busca-sem-mais p { margin-bottom: var(--esp-4); font-size: var(--texto-lg); }

        /* Contador */
        .busca-counter {
            text-align: center;
            font-size: var(--texto-sm);
            color: var(--cinza-500);
            margin-bottom: var(--esp-3);
        }

        /* Imagem */
        .busca-img-wrap {
            background: var(--cinza-50);
            border-radius: var(--raio-md);
            border: 2px solid var(--cinza-200);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 240px;
            max-height: 320px;
            overflow: hidden;
            margin-bottom: var(--esp-3);
        }
        .busca-img-wrap img {
            max-width: 100%;
            max-height: 300px;
            object-fit: contain;
            cursor: zoom-in;
        }

        /* Metadata */
        .busca-meta {
            display: flex;
            flex-wrap: wrap;
            gap: var(--esp-2) var(--esp-5);
            background: var(--cinza-50);
            border-radius: var(--raio-md);
            padding: var(--esp-3) var(--esp-4);
            margin-bottom: var(--esp-4);
            font-size: var(--texto-xs);
            color: var(--cinza-600);
        }
        .busca-meta-item { display: flex; align-items: center; gap: 4px; }
        .busca-meta-item i { color: var(--cor-primaria); font-size: 0.7rem; }

        /* Part assignment buttons */
        .partes-atribuicao {
            display: flex;
            flex-wrap: wrap;
            gap: var(--esp-2);
            justify-content: center;
            margin-bottom: var(--esp-4);
        }
        .btn-parte-atribuir {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: var(--raio-full);
            border: 2px solid var(--cinza-200);
            background: var(--branco);
            cursor: pointer;
            font-size: var(--texto-sm);
            font-weight: var(--peso-semi);
            color: var(--cinza-700);
            transition: var(--transicao);
        }
        .btn-parte-atribuir:hover:not(:disabled) {
            border-color: var(--cor-primaria);
            background: var(--verde-50);
            color: var(--cor-primaria);
        }
        .btn-parte-atribuir.tem-imagem {
            border-color: var(--sucesso-cor);
            background: var(--sucesso-fundo);
            color: var(--sucesso-texto);
        }
        .btn-parte-atribuir:disabled { opacity: 0.5; cursor: not-allowed; }
        .parte-count { font-size: 0.75rem; opacity: 0.8; }

        /* Descartar */
        .busca-descartar { text-align: center; }
        .btn-descartar-img {
            background: none;
            border: 2px solid var(--cinza-300);
            color: var(--cinza-600);
            padding: 8px 24px;
            border-radius: var(--raio-full);
            cursor: pointer;
            font-size: var(--texto-sm);
            transition: var(--transicao);
        }
        .btn-descartar-img:hover { border-color: var(--perigo-cor); color: var(--perigo-cor); background: var(--perigo-fundo); }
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
        
        <!-- Cabeçalho -->
        <div class="header">
            <h1>📸 PENOMATO • UPLOAD DE IMAGENS</h1>
        </div>

        <!-- Indicador de passos -->
        <div class="steps-bar">
            <div class="step done">
                <span class="step-num">✓</span>
                <span class="step-label">Espécie</span>
            </div>
            <div class="step-line done"></div>
            <div class="step active">
                <span class="step-num">2</span>
                <span class="step-label">Imagens</span>
            </div>
            <div class="step-line"></div>
            <div class="step">
                <span class="step-num">3</span>
                <span class="step-label">Dados</span>
            </div>
        </div>

        <!-- Aviso temporário -->
        <div class="temp-warning">
            <span>⚠️</span>
            <div>
                <strong>Dados temporários</strong> - As imagens ainda não foram salvas no banco.
                Utilize os botões abaixo para adicionar imagens a cada parte.
                Quando terminar, clique em "AVANÇAR PARA DADOS".
            </div>
        </div>

        <!-- Card principal -->
        <div class="card">
            
            <!-- Informações da espécie -->
            <div class="species-info">
                <div>
                    <span class="species-name"><?php echo htmlspecialchars($especie['nome_cientifico']); ?></span>
                    <span style="margin-left: 15px; color: var(--cinza-500);">ID: <?php echo $especie_id; ?></span>
                </div>
                <div>
                    <span class="temp-badge">⚡ SESSÃO: <?php echo substr($temp_id, -8); ?></span>
                </div>
            </div>

            <!-- Barra de progresso -->
            <div class="progress-container">
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill" style="width:<?php echo $progresso; ?>%"></div>
                </div>
                <div class="progress-text" id="progressText">
                    <?php echo $partes_completas; ?> de <?php echo count($partes_obrigatorias); ?> partes obrigatórias completas (<?php echo $progresso; ?>%)
                </div>
            </div>

            <!-- Mensagens de retorno -->
            <?php if ($mensagem_sucesso): ?>
                <div class="alert alert-success">✅ <?php echo htmlspecialchars($mensagem_sucesso, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            
            <?php if ($mensagem_erro): ?>
                <div class="alert alert-danger">❌ <?php echo htmlspecialchars($mensagem_erro, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <!-- Botão de busca automática -->
            <div style="display:flex;justify-content:space-between;align-items:center;margin:20px 0 10px;flex-wrap:wrap;gap:10px;">
                <h3 style="margin:0;">📍 PARTES DA PLANTA</h3>
                <button type="button" onclick="abrirBusca()" class="btn btn-primary" style="padding:10px 24px;font-size:1rem;">
                    🔍 Buscar Imagens Automaticamente
                </button>
            </div>
            <div class="partes-grid">
                <?php
                $partes = [
                    'folha' => ['icone' => '🍃', 'nome' => 'Folha', 'obrigatoria' => true],
                    'flor' => ['icone' => '🌸', 'nome' => 'Flor', 'obrigatoria' => true],
                    'fruto' => ['icone' => '🍎', 'nome' => 'Fruto', 'obrigatoria' => true],
                    'caule' => ['icone' => '🌿', 'nome' => 'Caule', 'obrigatoria' => true],
                    'semente' => ['icone' => '🌱', 'nome' => 'Semente', 'obrigatoria' => false],
                    'habito' => ['icone' => '🌳', 'nome' => 'Hábito', 'obrigatoria' => true],
                    'exsicata_completa' => ['icone' => '📋', 'nome' => 'Exsicata', 'obrigatoria' => false],
                    'detalhe' => ['icone' => '🔍', 'nome' => 'Detalhe', 'obrigatoria' => false]
                ];

                foreach ($partes as $key => $parte):
                    $contagem = $contagem_por_parte[$key] ?? 0;
                    $classe = 'parte-card';
                    if ($key === $parte_selecionada) $classe .= ' selecionado';
                    if ($contagem > 0 && in_array($key, $partes_obrigatorias)) $classe .= ' completa';
                ?>
                <a href="?temp_id=<?php echo urlencode($temp_id); ?>&parte=<?php echo $key; ?>"
                   class="<?php echo $classe; ?>"
                   data-parte="<?php echo $key; ?>"
                   style="text-decoration:none;color:inherit;">
                    <div class="parte-icone"><?php echo $parte['icone']; ?></div>
                    <div class="parte-nome"><?php echo $parte['nome']; ?></div>
                    <div class="parte-contagem">
                        <span id="count-<?php echo $key; ?>"><?php echo $contagem; ?></span> imagem(ns)
                    </div>
                    <?php if ($parte['obrigatoria'] && $contagem == 0): ?>
                        <div style="font-size:0.8rem;color:var(--perigo-cor);margin-top:5px;">⛔ Obrigatória</div>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div><!-- /partes-grid -->

            <!-- Formulário de upload para a parte selecionada -->
            <?php if ($parte_selecionada && isset($partes[$parte_selecionada])): 
                $parte_atual = $partes[$parte_selecionada];
            ?>
            <div class="upload-parte-form">
                <h3>
                    <span>📤</span>
                    ADICIONAR IMAGENS PARA: <?php echo $parte_atual['icone']; ?> <?php echo $parte_atual['nome']; ?>
                </h3>

                <div class="parte-info">
                    <span class="parte-info-icone"><?php echo $parte_atual['icone']; ?></span>
                    <span class="parte-info-nome"><?php echo $parte_atual['nome']; ?></span>
                    <span class="parte-info-status">
                        <?php echo $contagem_por_parte[$parte_selecionada]; ?> imagem(ns) já adicionadas
                    </span>
                </div>

                <form id="uploadForm" action="../Controllers/processar_upload_temporario.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="temp_id" value="<?php echo htmlspecialchars($temp_id); ?>">
                    <input type="hidden" name="parte_planta" value="<?php echo $parte_selecionada; ?>">
                    
                    <!-- ================================================ -->
                    <!-- ÁREA PARA COLAR A IMAGEM (Ctrl+V) / SELECIONAR NO MOBILE -->
                    <!-- ================================================ -->
                    <div class="colar-area" id="colarArea" onclick="colarAreaClicada()">
                        <div class="icone">📋</div>
                        <div class="texto">
                            <span class="apenas-desktop">Cole a imagem aqui (Ctrl+V)</span>
                            <span class="apenas-mobile">Toque para escolher imagem da galeria</span>
                        </div>
                        <div class="subtexto">
                            <span class="apenas-desktop">Copie a imagem de qualquer lugar e cole neste campo</span>
                            <span class="apenas-mobile">Ou use os botões abaixo para câmera / galeria</span>
                        </div>
                        <textarea id="colarInput" placeholder="Clique aqui e pressione Ctrl+V para colar a imagem..."></textarea>
                    </div>

                    <!-- Botões de seleção de arquivo / câmera -->
                    <div class="upload-botoes">
                        <button type="button" class="btn-upload-arquivo" onclick="document.getElementById('arquivoInput').click()">
                            <i class="fas fa-images"></i>
                            <span class="apenas-desktop">Selecionar arquivo</span>
                            <span class="apenas-mobile">Galeria</span>
                        </button>
                        <button type="button" class="btn-upload-camera" onclick="document.getElementById('cameraInput').click()">
                            <i class="fas fa-camera"></i> Câmera
                        </button>
                    </div>
                    <input type="file" id="arquivoInput" accept="image/*" style="display:none">
                    <input type="file" id="cameraInput" accept="image/*" capture="environment" style="display:none">

                    <!-- Campo hidden para armazenar a imagem em base64 -->
                    <input type="hidden" name="imagem_base64" id="imagemBase64">

                    <!-- ================================================ -->
                    <!-- CAMPOS DA FONTE (URL SEPARADA) -->
                    <!-- ================================================ -->
                    <div class="fonte-info">
                        <h4><i class="fas fa-link"></i> URL da fonte (de onde você copiou a imagem)</h4>
                        <div class="form-group">
                            <label for="fonte_url">Cole a URL da fonte aqui:</label>
                            <input type="url" id="fonte_url" name="fonte_url" placeholder="https://exemplo.com/fonte-da-imagem" value="<?php echo isset($dados_caracteristicas['fonte_url']) ? htmlspecialchars($dados_caracteristicas['fonte_url']) : ''; ?>">
                            <small>Ex: link do site, artigo, herbário digital, etc.</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="fonte_nome">Nome da fonte (opcional):</label>
                            <input type="text" id="fonte_nome" name="fonte_nome" placeholder="Ex: Flora do Brasil, Lorenzi, etc." value="<?php echo isset($dados_caracteristicas['fonte_nome']) ? htmlspecialchars($dados_caracteristicas['fonte_nome']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="autor_imagem">Autor da imagem (opcional):</label>
                            <input type="text" id="autor_imagem" name="autor_imagem" placeholder="Nome do fotógrafo/ilustrador">
                        </div>
                        
                        <div class="form-group">
                            <label for="licenca">Licença:</label>
                            <select id="licenca" name="licenca" onchange="toggleLicencaOutros(this.value)">
                                <option value="">Selecione...</option>
                                <option value="Domínio público">Domínio público</option>
                                <option value="CC BY 4.0">CC BY 4.0</option>
                                <option value="CC BY-SA 4.0">CC BY-SA 4.0</option>
                                <option value="CC BY-NC 4.0">CC BY-NC 4.0</option>
                                <option value="CC0">CC0 (Domínio público)</option>
                                <option value="Privado">Privado</option>
                                <option value="outros">Outros...</option>
                            </select>
                        </div>
                        <div class="form-group" id="licenca_outros_grupo" style="display:none;">
                            <label for="licenca_outros">Especifique a licença:</label>
                            <input type="text" id="licenca_outros" name="licenca_outros" placeholder="Descreva o tipo de direitos autorais">
                        </div>
                    </div>

                    <!-- Preview das imagens coladas -->
                    <div id="previewContainer" class="preview-container"></div>

                    <!-- Botões -->
                    <div class="action-buttons">
                        <button type="submit" class="btn btn-primary" id="btnEnviar" disabled>
                            📤 ADICIONAR À SESSÃO TEMPORÁRIA
                        </button>
                        <a href="?temp_id=<?php echo urlencode($temp_id); ?>" class="btn btn-secondary">
                            ⏪ VOLTAR AO GRID
                        </a>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- ================================================ -->
            <!-- BOTÕES DE AÇÃO GLOBAL - MODIFICADO -->
            <!-- ================================================ -->
            <div class="action-buttons">
                <a href="../Controllers/inserir_dados_internet.php?temp_id=<?php echo urlencode($temp_id); ?>" class="btn btn-avancar">
                    ➡️ AVANÇAR PARA DADOS (PASSO 3)
                </a>

                <form method="POST" action="../Controllers/limpar_importacao_especie.php"
                      onsubmit="return confirm('Cancelar importação? Todas as imagens já enviadas para esta espécie serão apagadas.')">
                    <input type="hidden" name="especie_id" value="<?php echo (int)$especie_id; ?>">
                    <button type="submit" class="btn btn-secondary">⏪ CANCELAR IMPORTAÇÃO</button>
                </form>
            </div>
            
            <!-- Informação adicional -->
            <p style="text-align: center; margin-top: 20px; color: var(--cinza-500); font-size: 0.9rem;">
                <i class="fas fa-info-circle"></i> 
                Você pode adicionar imagens agora ou clicar em "AVANÇAR PARA DADOS" para ir para o próximo passo.
                As imagens já adicionadas ficarão salvas na sessão.
            </p>

        </div>

        <div class="footer">
            Penomato • PASSO 2 DE 3 - Upload de imagens
        </div>
    </div>

    <!-- ================================================ -->
    <!-- MODAL: BUSCA AUTOMÁTICA DE IMAGENS               -->
    <!-- ================================================ -->
    <div id="buscaModal" class="busca-overlay">
        <div class="busca-container">

            <!-- Cabeçalho -->
            <div class="busca-header">
                <h2>🔍 Busca de Imagens</h2>
                <span id="buscaNomeEspecie" class="busca-especie-nome"></span>
                <button id="btnFecharBusca" class="btn-fechar-busca" onclick="cancelarBusca()" title="Cancelar e fechar sem salvar">✕</button>
            </div>

            <!-- Botões de fonte -->
            <div id="buscaFontes" style="display:flex;flex-wrap:wrap;gap:6px;padding:10px 16px;border-bottom:1px solid var(--cinza-200);">
                <button onclick="trocarFonte('todas')"         class="btn-fonte ativo" data-fonte="todas">🌐 Todas</button>
                <button onclick="trocarFonte('inaturalist')"   class="btn-fonte" data-fonte="inaturalist">🦋 iNaturalist</button>
                <button onclick="trocarFonte('gbif')"          class="btn-fonte" data-fonte="gbif">🔬 GBIF</button>
                <button onclick="trocarFonte('wikimedia')"     class="btn-fonte" data-fonte="wikimedia">📷 Wikimedia</button>
                <button class="btn-fonte" disabled title="Flora Digital carrega imagens via JavaScript — indisponível" style="opacity:.4;cursor:not-allowed;">🌿 Flora Digital</button>
                <button onclick="trocarFonte('powo')"          class="btn-fonte" data-fonte="powo">🏛️ POWO/Kew</button>
            </div>

            <div class="busca-corpo">

                <!-- Loading -->
                <div id="buscaLoading" class="busca-loading">
                    <div class="spinner"></div>
                    <p style="color:var(--cinza-600);">Buscando no iNaturalist, GBIF, Wikimedia, Flora Digital UFSC e POWO/Kew...</p>
                </div>

                <!-- Sem resultados -->
                <div id="buscaVazio" style="display:none;" class="busca-vazio">
                    <p>😕 Nenhuma imagem encontrada nas fontes automáticas.</p>
                    <button onclick="cancelarBusca()" class="btn btn-secondary" style="margin:0 auto;">Fechar</button>
                </div>

                <!-- Sem mais imagens -->
                <div id="buscaSemMais" style="display:none;" class="busca-sem-mais">
                    <p>📭 Sem mais imagens disponíveis.</p>
                    <button onclick="confirmarEFechar()" class="btn btn-primary" style="margin:0 auto;">✓ Confirmar e salvar</button>
                </div>

                <!-- Imagem + ações -->
                <div id="buscaConteudo" style="display:none;">

                    <!-- Contador -->
                    <div class="busca-counter" id="buscaCounter">1 / 10</div>

                    <!-- Imagem -->
                    <div class="busca-img-wrap">
                        <img id="buscaImg" src="" alt="Imagem candidata" title="Clique para abrir em tamanho original">
                    </div>

                    <!-- Metadados -->
                    <div class="busca-meta">
                        <div class="busca-meta-item"><i class="fas fa-user"></i><span id="buscaMetaAutor">—</span></div>
                        <div class="busca-meta-item"><i class="fas fa-balance-scale"></i><span id="buscaMetaLicenca">—</span></div>
                        <div class="busca-meta-item"><i class="fas fa-database"></i><span id="buscaMetaFonte">—</span></div>
                    </div>

                    <!-- Botões de parte (gerados por JS) -->
                    <div class="partes-atribuicao" id="partesAtribuicao"></div>

                    <!-- Navegação: voltar / descartar -->
                    <div class="busca-descartar">
                        <button id="btnVoltarImagem" onclick="voltarImagem()" class="btn-descartar-img" style="display:none;">← Voltar</button>
                        <button onclick="descartarImagem()" class="btn-descartar-img">→ Descartar esta imagem</button>
                    </div>

                </div><!-- /buscaConteudo -->
            </div><!-- /busca-corpo -->

            <!-- Rodapé com botão de confirmação explícito -->
            <div id="buscaRodape" style="display:none; padding:16px 24px; border-top:1px solid var(--cinza-200); display:flex; justify-content:space-between; align-items:center; gap:12px;">
                <span id="buscaRodapeInfo" style="font-size:0.9rem; color:var(--cinza-600);"></span>
                <div style="display:flex; gap:10px;">
                    <button onclick="cancelarBusca()" class="btn btn-secondary" style="padding:8px 20px;">Cancelar</button>
                    <button id="btnConfirmarBusca" onclick="confirmarEFechar()" class="btn btn-primary" style="padding:8px 20px;" disabled>✓ Confirmar seleção</button>
                </div>
            </div>

        </div><!-- /busca-container -->
    </div><!-- /buscaModal -->

    <script>
    // ================================================
    // BUSCA AUTOMÁTICA — estado global
    // ================================================
    const ESPECIE_ID = <?php echo (int)$especie_id; ?>;
    const TEMP_ID    = <?php echo json_encode($temp_id); ?>;
    const NOME_CIENT = <?php echo json_encode($especie['nome_cientifico']); ?>;

    const PARTES_INFO = {
        folha:             { icone: '🍃', nome: 'Folha',    obrigatoria: true  },
        flor:              { icone: '🌸', nome: 'Flor',     obrigatoria: true  },
        fruto:             { icone: '🍎', nome: 'Fruto',    obrigatoria: true  },
        caule:             { icone: '🌿', nome: 'Caule',    obrigatoria: true  },
        semente:           { icone: '🌱', nome: 'Semente',  obrigatoria: false },
        habito:            { icone: '🌳', nome: 'Hábito',   obrigatoria: true  },
        exsicata_completa: { icone: '📋', nome: 'Exsicata', obrigatoria: false },
        detalhe:           { icone: '🔍', nome: 'Detalhe',  obrigatoria: false },
    };

    // Contagem atual de imagens por parte (vinda do banco, atualizada via JS)
    const contagemPorParte = <?php echo json_encode($contagem_por_parte); ?>;
    const totalObrigatorias = <?php echo count($partes_obrigatorias); ?>;

    function atualizarBarraProgresso() {
        let completas = 0;
        for (const [parte, info] of Object.entries(PARTES_INFO)) {
            if (info.obrigatoria && (contagemPorParte[parte] || 0) > 0) completas++;
        }
        const pct = Math.round(completas / totalObrigatorias * 100);
        const fill = document.getElementById('progressFill');
        const text = document.getElementById('progressText');
        if (fill) fill.style.width = pct + '%';
        if (text) text.textContent = completas + ' de ' + totalObrigatorias + ' partes obrigatórias completas (' + pct + '%)';
    }

    let busca = {
        imagens:     [],
        indice:      0,
        pagina:      1,
        carregando:  false,
        atribuicoes: {},   // {parte: [imageObj, ...]}
    };

    // ------------------------------------------------
    // Abrir modal de busca
    // ------------------------------------------------
    function abrirBusca() {
        busca = { imagens: [], indice: 0, pagina: 1, carregando: false, atribuicoes: {}, fonte: 'todas' };

        document.getElementById('buscaModal').classList.add('aberto');
        document.getElementById('buscaNomeEspecie').textContent = NOME_CIENT;

        // Reset botões de fonte
        document.querySelectorAll('.btn-fonte').forEach(b => b.classList.remove('ativo'));
        document.querySelector('.btn-fonte[data-fonte="todas"]').classList.add('ativo');

        mostrarEstadoBusca('loading');
        carregarImagens();
    }

    function trocarFonte(fonte) {
        busca.imagens    = [];
        busca.indice     = 0;
        busca.pagina     = 1;
        busca.carregando = false;
        busca.fonte      = fonte;

        document.querySelectorAll('.btn-fonte').forEach(b => b.classList.remove('ativo'));
        document.querySelector('.btn-fonte[data-fonte="' + fonte + '"]').classList.add('ativo');

        mostrarEstadoBusca('loading');
        carregarImagens();
    }

    // ------------------------------------------------
    // Carregar página de imagens da API
    // ------------------------------------------------
    function carregarImagens() {
        if (busca.carregando) return;
        busca.carregando = true;

        const fd = new FormData();
        fd.append('especie_id', ESPECIE_ID);
        fd.append('pagina',     busca.pagina);
        fd.append('fonte',      busca.fonte || 'todas');

        fetch('../Controllers/buscar_imagens_automatico.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                busca.carregando = false;

                if (!data.sucesso || !data.candidatas || data.candidatas.length === 0) {
                    if (busca.imagens.length === 0) {
                        mostrarEstadoBusca('vazio');
                    } else {
                        mostrarEstadoBusca('sem-mais');
                    }
                    return;
                }
                busca.imagens.push(...data.candidatas);
                busca.pagina++;
                mostrarEstadoBusca('imagem');
                mostrarImagemAtual();
            })
            .catch(() => {
                busca.carregando = false;
                mostrarEstadoBusca(busca.imagens.length === 0 ? 'vazio' : 'sem-mais');
            });
    }

    // ------------------------------------------------
    // Alternar estado do modal
    // ------------------------------------------------
    function mostrarEstadoBusca(estado) {
        document.getElementById('buscaLoading').style.display   = estado === 'loading'  ? 'block' : 'none';
        document.getElementById('buscaVazio').style.display     = estado === 'vazio'    ? 'block' : 'none';
        document.getElementById('buscaSemMais').style.display   = estado === 'sem-mais' ? 'block' : 'none';
        document.getElementById('buscaConteudo').style.display  = estado === 'imagem'   ? 'block' : 'none';
    }


    // ------------------------------------------------
    // Mostrar imagem atual
    // ------------------------------------------------
    function mostrarImagemAtual() {
        const c = busca.imagens[busca.indice];
        if (!c) {
            if (!busca.carregando) {
                mostrarEstadoBusca('loading');
                carregarImagens();
            }
            return;
        }

        mostrarEstadoBusca('imagem');

        document.getElementById('buscaCounter').textContent =
            (busca.indice + 1) + ' / ' + busca.imagens.length;

        const btnVoltar = document.getElementById('btnVoltarImagem');
        if (btnVoltar) btnVoltar.style.display = busca.indice > 0 ? 'inline-block' : 'none';

        const img = document.getElementById('buscaImg');
        img.src     = c.url_thumbnail || c.url_foto;
        img.onclick = () => window.open(c.url_foto, '_blank');

        document.getElementById('buscaMetaAutor').textContent   = c.autor      || '—';
        document.getElementById('buscaMetaLicenca').textContent = c.licenca    || '—';
        document.getElementById('buscaMetaFonte').textContent   = c.fonte_nome || c.fonte || '—';

        renderBotaoPartes();
    }

    // ------------------------------------------------
    // Renderizar botões de atribuição de parte
    // ------------------------------------------------
    function renderBotaoPartes() {
        const container = document.getElementById('partesAtribuicao');
        container.innerHTML = Object.entries(PARTES_INFO).map(([key, info]) => {
            const count = (busca.atribuicoes[key] || []).length;
            const cheia = count >= 5;
            return `<button class="btn-parte-atribuir ${count > 0 ? 'tem-imagem' : ''}"
                            onclick="atribuirParte('${key}')"
                            ${cheia ? 'disabled' : ''}>
                        ${info.icone} ${info.nome}
                        <span class="parte-count">${count}/5</span>
                    </button>`;
        }).join('');
    }

    // ------------------------------------------------
    // Atribuir imagem atual a uma parte
    // ------------------------------------------------
    function atribuirParte(parte) {
        const c = busca.imagens[busca.indice];
        if (!c) return;
        if (!busca.atribuicoes[parte]) busca.atribuicoes[parte] = [];
        if (busca.atribuicoes[parte].length >= 5) return;

        const ehPrincipal = busca.atribuicoes[parte].length === 0 ? 1 : 0;
        busca.atribuicoes[parte].push({ ...c, principal: ehPrincipal });

        // Atualiza contador no card da parte (página principal)
        const span = document.getElementById('count-' + parte);
        if (span) span.textContent = busca.atribuicoes[parte].length;

        avancarImagem();
        verificarAutoFechamento();
    }

    // ------------------------------------------------
    // Descartar imagem e avançar
    // ------------------------------------------------
    function descartarImagem() {
        avancarImagem();
    }

    // ------------------------------------------------
    // Avançar para a próxima imagem
    // ------------------------------------------------
    function avancarImagem() {
        busca.indice++;
        if (busca.indice >= busca.imagens.length) {
            mostrarEstadoBusca('loading');
            carregarImagens();
        } else {
            mostrarImagemAtual();
        }
    }

    // ------------------------------------------------
    // Voltar para a imagem anterior
    // ------------------------------------------------
    function voltarImagem() {
        if (busca.indice > 0) {
            busca.indice--;
            mostrarImagemAtual();
        }
    }

    // ------------------------------------------------
    // Atualizar rodapé e verificar se todas obrigatórias estão preenchidas
    // ------------------------------------------------
    function verificarAutoFechamento() {
        const total = Object.values(busca.atribuicoes).reduce((s, a) => s + a.length, 0);

        const todasCompletas = Object.entries(PARTES_INFO)
            .filter(([, info]) => info.obrigatoria)
            .every(([key]) => busca.atribuicoes[key] && busca.atribuicoes[key].length > 0);

        const rodape    = document.getElementById('buscaRodape');
        const info      = document.getElementById('buscaRodapeInfo');
        const btnConf   = document.getElementById('btnConfirmarBusca');

        if (total > 0) {
            rodape.style.display = 'flex';
            info.textContent = total + ' imagem(ns) selecionada(s)' + (todasCompletas ? ' ✅ Partes obrigatórias completas' : '');
            btnConf.disabled = false;
        } else {
            rodape.style.display = 'none';
            btnConf.disabled = true;
        }
        // SEM auto-fechamento — o usuário confirma explicitamente
    }

    // ------------------------------------------------
    // Fechar sem salvar (descartar seleção)
    // ------------------------------------------------
    function cancelarBusca() {
        const total = Object.values(busca.atribuicoes).reduce((s, a) => s + a.length, 0);
        if (total > 0 && !confirm(total + ' imagem(ns) selecionada(s) serão descartadas. Confirmar?')) return;
        document.getElementById('buscaModal').classList.remove('aberto');
        document.getElementById('buscaRodape').style.display = 'none';
    }

    // ------------------------------------------------
    // Confirmar seleção e salvar
    // ------------------------------------------------
    function confirmarEFechar() {
        const total = Object.values(busca.atribuicoes).reduce((s, a) => s + a.length, 0);
        if (total === 0) {
            cancelarBusca();
            return;
        }
        salvarAtribuicoes();
    }

    // Mantido para compatibilidade (usado em buscaSemMais, etc.)
    function fecharBusca() {
        confirmarEFechar();
    }

    // ------------------------------------------------
    // POST das atribuições para salvar_atribuicoes.php
    // ------------------------------------------------
    function salvarAtribuicoes() {
        const btnFechar = document.getElementById('btnFecharBusca');
        if (btnFechar) { btnFechar.textContent = '⏳'; btnFechar.disabled = true; }

        const lista = [];
        for (const [parte, imgs] of Object.entries(busca.atribuicoes)) {
            for (const img of imgs) {
                lista.push({
                    parte:           parte,
                    url_foto:        img.url_foto,
                    url_thumbnail:   img.url_thumbnail,
                    fonte_nome:      img.fonte_nome,
                    fonte_url:       img.fonte_url,
                    autor:           img.autor,
                    licenca:         img.licenca,
                    local_coleta:    img.local_coleta,
                    data_observacao: img.data_observacao,
                    principal:       img.principal,
                });
            }
        }

        const fd = new FormData();
        fd.append('temp_id',          TEMP_ID);
        fd.append('atribuicoes_json', JSON.stringify(lista));

        fetch('../Controllers/salvar_atribuicoes.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                document.getElementById('buscaModal').classList.remove('aberto');
                if (data.sucesso) {
                    for (const [parte, imgs] of Object.entries(busca.atribuicoes)) {
                        if (imgs.length > 0) {
                            const card = document.querySelector('[data-parte="' + parte + '"]');
                            if (card) card.classList.add('completa');
                            contagemPorParte[parte] = (contagemPorParte[parte] || 0) + imgs.length;
                            const span = document.getElementById('count-' + parte);
                            if (span) span.textContent = contagemPorParte[parte];
                        }
                    }
                    atualizarBarraProgresso();
                    mostrarAlertaSucesso(data.salvas + ' imagem(ns) salva(s)!');
                } else {
                    alert('Erro ao salvar: ' + (data.erro || 'Tente novamente.'));
                }
            })
            .catch(() => {
                document.getElementById('buscaModal').classList.remove('aberto');
                alert('Erro de conexão ao salvar imagens.');
            });
    }

    // Fechar clicando fora do container — descarta sem salvar
    document.getElementById('buscaModal').addEventListener('click', function(e) {
        if (e.target === this) cancelarBusca();
    });

    // ------------------------------------------------
    // Alerta de sucesso temporário
    // ------------------------------------------------
    function mostrarAlertaSucesso(msg) {
        const div = document.createElement('div');
        div.className = 'alerta--sucesso';
        div.style.cssText = 'position:fixed;top:24px;left:50%;transform:translateX(-50%);z-index:9999;padding:14px 28px;border-radius:8px;white-space:nowrap;box-shadow:0 4px 15px rgba(0,0,0,0.15);';
        div.textContent = '✅ ' + msg;
        document.body.appendChild(div);
        setTimeout(() => div.remove(), 3500);
    }

    // ================================================
    // SCRIPT PARA COLAR IMAGEM (Ctrl+V) E SELEÇÃO DE ARQUIVO / CÂMERA
    // ================================================
    const colarArea = document.getElementById('colarArea');
    const colarInput = document.getElementById('colarInput');
    const previewContainer = document.getElementById('previewContainer');
    const imagemBase64 = document.getElementById('imagemBase64');
    const btnEnviar = document.getElementById('btnEnviar');

    let imagemColada = null;

    // ------------------------------------------------
    // Exibir imagem selecionada/colada na colar-area
    // ------------------------------------------------
    function exibirImagemNaArea(dataUrl, tamanhoKB) {
        imagemColada = dataUrl;
        imagemBase64.value = dataUrl;
        colarArea.innerHTML = `
            <img src="${dataUrl}" alt="Imagem selecionada"
                 style="max-width:100%;max-height:320px;border-radius:6px;box-shadow:0 2px 10px rgba(0,0,0,0.15);display:block;margin:0 auto;">
            <div style="margin-top:12px;font-size:0.9rem;color:#155724;font-weight:600;">
                ✅ Imagem carregada (${tamanhoKB} KB)
            </div>
            <button type="button" onclick="removerImagem()"
                    style="margin-top:10px;padding:6px 18px;border:2px solid var(--perigo-cor);background:white;color:var(--perigo-cor);border-radius:20px;cursor:pointer;font-weight:600;">
                × Remover imagem
            </button>
        `;
        colarArea.style.backgroundColor = 'var(--verde-50)';
        colarArea.style.borderColor = 'var(--sucesso-cor)';
        colarArea.style.padding = '20px';
        previewContainer.innerHTML = '';
        btnEnviar.disabled = false;
        btnEnviar.innerHTML = '📤 ADICIONAR À SESSÃO TEMPORÁRIA';
    }

    // ------------------------------------------------
    // Remover imagem selecionada (volta ao estado inicial)
    // ------------------------------------------------
    function removerImagem() {
        imagemColada = null;
        imagemBase64.value = '';
        btnEnviar.disabled = true;
        btnEnviar.innerHTML = '📤 ADICIONAR À SESSÃO TEMPORÁRIA';
        colarArea.style.backgroundColor = '';
        colarArea.style.borderColor = '';
        colarArea.style.padding = '';
        colarArea.innerHTML = `
            <div class="icone">📋</div>
            <div class="texto">
                <span class="apenas-desktop">Cole a imagem aqui (Ctrl+V)</span>
                <span class="apenas-mobile">Toque para escolher imagem da galeria</span>
            </div>
            <div class="subtexto">
                <span class="apenas-desktop">Copie a imagem de qualquer lugar e cole neste campo</span>
                <span class="apenas-mobile">Ou use os botões abaixo para câmera / galeria</span>
            </div>
            <textarea id="colarInput" placeholder="Clique aqui e pressione Ctrl+V para colar a imagem..."></textarea>
        `;
        // Re-registrar o evento paste no novo textarea
        registrarPaste();
    }

    // ------------------------------------------------
    // Processar paste (Ctrl+V — desktop)
    // ------------------------------------------------
    function processarImagemColada(item) {
        if (item.type && item.type.indexOf('image') !== -1) {
            const blob = item.getAsFile();
            const reader = new FileReader();
            reader.onload = function(e) {
                exibirImagemNaArea(e.target.result, (blob.size / 1024).toFixed(1));
            };
            reader.readAsDataURL(blob);
        }
    }

    // ------------------------------------------------
    // Processar arquivo selecionado via input[type=file]
    // ------------------------------------------------
    function processarArquivo(arquivo) {
        if (!arquivo || !arquivo.type.startsWith('image/')) {
            alert('Por favor selecione uma imagem válida.');
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            exibirImagemNaArea(e.target.result, (arquivo.size / 1024).toFixed(1));
        };
        reader.readAsDataURL(arquivo);
    }

    // ------------------------------------------------
    // Clique na colar-area: mobile abre galeria, desktop foca textarea
    // ------------------------------------------------
    function colarAreaClicada() {
        if (imagemColada) return; // já tem imagem, não faz nada
        const ehMobile = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
        if (ehMobile) {
            document.getElementById('arquivoInput').click();
        } else {
            const input = document.getElementById('colarInput');
            if (input) {
                input.focus();
                colarArea.style.backgroundColor = '#e0f0e0';
                colarArea.style.borderColor = 'var(--cor-primaria-hover)';
            }
        }
    }

    // ------------------------------------------------
    // Registrar evento paste (chamado no init e no removerImagem)
    // ------------------------------------------------
    function registrarPaste() {
        if (!colarArea) return;
        document.addEventListener('paste', function handler(e) {
            const input = document.getElementById('colarInput');
            if (!input) { document.removeEventListener('paste', handler); return; }
            if (colarArea.contains(document.activeElement) || document.activeElement === input) {
                e.preventDefault();
                const items = (e.clipboardData || e.originalEvent.clipboardData).items;
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type.indexOf('image') !== -1) {
                        processarImagemColada(items[i]);
                        break;
                    }
                }
            }
        });
    }

    // Seção de upload — só existe quando uma parte está selecionada
    if (colarArea) {
        registrarPaste();

        // Event listeners para inputs de arquivo
        const arquivoInput = document.getElementById('arquivoInput');
        const cameraInput  = document.getElementById('cameraInput');
        if (arquivoInput) arquivoInput.addEventListener('change', function() {
            if (this.files[0]) processarArquivo(this.files[0]);
            this.value = ''; // reset para permitir re-seleção do mesmo arquivo
        });
        if (cameraInput) cameraInput.addEventListener('change', function() {
            if (this.files[0]) processarArquivo(this.files[0]);
            this.value = '';
        });

        // Validação antes de enviar
        const uploadForm = document.getElementById('uploadForm');
        if (uploadForm) {
            uploadForm.addEventListener('submit', function(e) {
                if (!imagemColada) {
                    e.preventDefault();
                    alert('Por favor, selecione ou cole uma imagem primeiro!');
                }
            });
        }
    }

    // Mostrar/esconder campo "Outros" na licença (sempre presente na página)
    function toggleLicencaOutros(valor) {
        const grupo = document.getElementById('licenca_outros_grupo');
        const input = document.getElementById('licenca_outros');
        if (valor === 'outros') {
            grupo.style.display = 'block';
            input.required = true;
        } else {
            grupo.style.display = 'none';
            input.required = false;
            input.value = '';
        }
    }

    </script>
</body>
</html>