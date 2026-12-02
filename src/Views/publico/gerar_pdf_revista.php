<?php
// ================================================
// GERAR PDF — ESTILO REVISTA CIENTÍFICA
// Penomato · Documentação Botânica do Cerrado
// DomPDF v3 · Layout inspirado em Rodriguésia / Acta Bot. Bras.
// ================================================

session_start();
require_once __DIR__ . '/../../../config/banco_de_dados.php';
require_once __DIR__ . '/../../helpers/autores_artigo.php';
require_once __DIR__ . '/../../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$especie_id = (int)($_GET['id'] ?? 0);
if (!$especie_id) {
    header('Location: ' . APP_BASE . '/src/Views/publico/busca_caracteristicas.php');
    exit;
}

// ── Buscar artigo + dados ecológicos ─────────────────────────
try {
    $stmt = $pdo->prepare("
        SELECT a.texto_html, a.status AS artigo_status,
               e.nome_cientifico, e.data_publicado,
               c.familia, c.nome_popular, c.sinonimos, c.nome_cientifico_completo,
               c.forma_vida, c.biomas, c.estados_ocorrencia, c.origem, c.endemismo
        FROM artigos a
        INNER JOIN especies_administrativo e ON e.id = a.especie_id
        LEFT JOIN especies_caracteristicas c ON c.especie_id = e.id
        WHERE a.especie_id = ?
        LIMIT 1
    ");
    $stmt->execute([$especie_id]);
    $artigo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$artigo) {
        header('Location: ' . APP_BASE . '/src/Views/publico/busca_caracteristicas.php');
        exit;
    }
} catch (Exception $e) {
    header('Location: ' . APP_BASE . '/src/Views/publico/busca_caracteristicas.php');
    exit;
}

// ── Buscar imagens ────────────────────────────────────────────
$raiz = realpath(__DIR__ . '/../../../');

$partes_label = [
    'habito'            => 'Hábito',
    'folha'             => 'Folha',
    'flor'              => 'Flor',
    'fruto'             => 'Fruto',
    'caule'             => 'Caule',
    'semente'           => 'Semente',
    'exsicata_completa' => 'Exsicata',
    'detalhe'           => 'Detalhe',
];

$imagens_por_parte = [];
try {
    $stmt_img = $pdo->prepare("
        SELECT parte_planta, caminho_imagem, fonte_nome, fonte_url, autor_imagem, licenca
        FROM especies_imagens
        WHERE especie_id = ?
        ORDER BY FIELD(parte_planta,'habito','folha','flor','fruto','caule','semente','exsicata_completa','detalhe'), data_upload ASC
    ");
    $stmt_img->execute([$especie_id]);
    foreach ($stmt_img->fetchAll(PDO::FETCH_ASSOC) as $img) {
        $abs = $raiz . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $img['caminho_imagem']);
        if (!file_exists($abs)) continue;
        $img['abs_path'] = str_replace('\\', '/', $abs);
        $imagens_por_parte[$img['parte_planta']][] = $img;
    }
} catch (Exception $e) {}

// ── Autores ───────────────────────────────────────────────────
$autores_raw = montarAutoresArtigo($pdo, $especie_id);

// ── Metadados ─────────────────────────────────────────────────
$nome_cientifico = $artigo['nome_cientifico_completo'] ?: $artigo['nome_cientifico'];
$data_pub = $artigo['data_publicado']
    ? date('d/m/Y', strtotime($artigo['data_publicado']))
    : date('d/m/Y');
$ano_pub = $artigo['data_publicado']
    ? date('Y', strtotime($artigo['data_publicado']))
    : date('Y');
$num_acesso = sprintf('PNM-%04d-%s', $especie_id, $ano_pub);

// ── Processar HTML do artigo ──────────────────────────────────
$texto_html = preg_replace_callback(
    '/src="\/penomato_mvp\/([^"]+)"/',
    function ($m) use ($raiz) {
        $abs = $raiz . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $m[1]);
        return file_exists($abs)
            ? 'src="' . str_replace('\\', '/', $abs) . '"'
            : 'src=""';
    },
    $artigo['texto_html']
);
// Remove prancha e galeria (exibidos em seção própria)
$texto_html = str_replace('<h3 class="art-secao">Prancha Fotográfica</h3>', '', $texto_html);
$texto_html = preg_replace('/<div class="art-galeria">.*?<\/div>/s', '', $texto_html);
// Remove links
$texto_html = preg_replace('/<a\s[^>]*>(.*?)<\/a>/s', '$1', $texto_html);

// ── Badge de status ───────────────────────────────────────────
$status_cfg = [
    'rascunho'   => ['texto' => 'RASCUNHO · Não revisado por especialista', 'bg' => '#7f1d1d', 'border' => '#ef4444'],
    'em_revisao' => ['texto' => 'EM REVISÃO CIENTÍFICA',                    'bg' => '#78350f', 'border' => '#f59e0b'],
    'aprovado'   => ['texto' => 'APROVADO · Aguardando publicação',         'bg' => '#1e3a5f', 'border' => '#3b82f6'],
];
$aviso_html = '';
if (isset($status_cfg[$artigo['artigo_status']])) {
    $sc = $status_cfg[$artigo['artigo_status']];
    $aviso_html = sprintf(
        '<div class="aviso-status" style="background:%s;border-left-color:%s">&#9888;&nbsp; %s</div>',
        $sc['bg'], $sc['border'], htmlspecialchars($sc['texto'])
    );
}

// ── Ficha taxonômica ─────────────────────────────────────────
$ficha = [];
if (!empty($artigo['familia']))             $ficha[] = ['Família',          htmlspecialchars($artigo['familia'])];
if (!empty($artigo['nome_popular']))        $ficha[] = ['Nomes populares',  htmlspecialchars($artigo['nome_popular'])];
if (!empty($artigo['forma_vida']))          $ficha[] = ['Hábito',           htmlspecialchars($artigo['forma_vida'])];
if (!empty($artigo['origem']))              $ficha[] = ['Origem',           htmlspecialchars($artigo['origem'])];
if (!empty($artigo['biomas']))              $ficha[] = ['Biomas',           htmlspecialchars($artigo['biomas'])];
if (!empty($artigo['estados_ocorrencia'])) $ficha[] = ['Ocorrência (BR)',   htmlspecialchars($artigo['estados_ocorrencia'])];
if (!empty($artigo['endemismo']))           $ficha[] = ['Endemismo',        htmlspecialchars($artigo['endemismo'])];
if (!empty($artigo['sinonimos']))           $ficha[] = ['Sinonímia',        '<em>' . htmlspecialchars($artigo['sinonimos']) . '</em>'];

// ── Prancha botânica ──────────────────────────────────────────
function buildPranchaRevista(array $imagens_por_parte, array $partes_label, string $nome): string
{
    if (empty($imagens_por_parte)) return '';

    $html  = '<div style="page-break-before: always;">';

    // Faixa de abertura da prancha
    $html .= '<div class="prancha-faixa">';
    $html .= '<span class="prancha-faixa-titulo">PRANCHA BOTÂNICA</span>';
    $html .= '<span class="prancha-faixa-especie"> — ' . htmlspecialchars($nome) . '</span>';
    $html .= '</div>';

    $primeira_parte = true;
    foreach ($partes_label as $parte => $label) {
        if (empty($imagens_por_parte[$parte])) continue;

        $html .= $primeira_parte
            ? '<div class="prancha-parte">'
            : '<div class="prancha-parte" style="page-break-before: always;">';
        $primeira_parte = false;

        // Título da parte — estilo "linha ═══ NOME ═══ linha"
        $html .= '<table class="prancha-parte-header"><tr>';
        $html .= '<td class="prancha-linha-dec"></td>';
        $html .= '<td class="prancha-label-cell">' . htmlspecialchars(strtoupper($label)) . '</td>';
        $html .= '<td class="prancha-linha-dec"></td>';
        $html .= '</tr></table>';

        // Grid 2 × N
        $pares = array_chunk($imagens_por_parte[$parte], 2);
        $html .= '<table class="prancha-grid"><tbody>';
        foreach ($pares as $par) {
            $html .= '<tr>';
            foreach ($par as $img) {
                $cred = [];
                if (!empty($img['autor_imagem'])) $cred[] = '© ' . htmlspecialchars($img['autor_imagem']);
                if (!empty($img['fonte_nome']))   $cred[] = htmlspecialchars($img['fonte_nome']);
                if (!empty($img['licenca']))      $cred[] = htmlspecialchars($img['licenca']);
                $cred_txt = implode(' · ', $cred);

                $html .= '<td class="prancha-cell">';
                $html .= '<div class="prancha-img-quadro">';
                $html .= '<img src="' . htmlspecialchars($img['abs_path']) . '" alt="' . htmlspecialchars($label) . '">';
                $html .= '</div>';
                if ($cred_txt) {
                    $html .= '<p class="prancha-credito">' . $cred_txt . '</p>';
                }
                $html .= '</td>';
            }
            if (count($par) < 2) $html .= '<td class="prancha-cell"></td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        $html .= '</div>';
    }

    $html .= '</div>';
    return $html;
}

$prancha_html = buildPranchaRevista($imagens_por_parte, $partes_label, $nome_cientifico);

// ── Montar HTML do PDF ────────────────────────────────────────
ob_start();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<style>

/* ══════════════════════════════════════════════
   PÁGINA A4
══════════════════════════════════════════════ */
@page {
    size: A4 portrait;
    margin: 2.8cm 2cm 2.3cm 2.5cm;
}

body {
    font-family: 'Times New Roman', Times, serif;
    font-size: 11pt;
    line-height: 1.6;
    color: #111;
    background: #fff;
    margin: 0; padding: 0;
}

/* ══════════════════════════════════════════════
   CABEÇALHO FIXO (repete em todas as páginas)
══════════════════════════════════════════════ */
.fixed-header {
    position: fixed;
    top: -2.5cm;
    left: 0; right: 0;
    height: 1.6cm;
    background: #1b5e38;
}

.fixed-header-inner {
    display: table;
    width: 100%;
    height: 100%;
    padding: 0 0.4cm;
    box-sizing: border-box;
}

.fixed-header-left {
    display: table-cell;
    vertical-align: middle;
    text-align: left;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 7pt;
    font-weight: bold;
    letter-spacing: 2px;
    color: #a3d5b8;
    text-transform: uppercase;
}

.fixed-header-right {
    display: table-cell;
    vertical-align: middle;
    text-align: right;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 7.5pt;
    font-style: italic;
    color: #d4ead9;
}

/* ══════════════════════════════════════════════
   RODAPÉ FIXO (repete em todas as páginas)
══════════════════════════════════════════════ */
.fixed-footer {
    position: fixed;
    bottom: -2cm;
    left: 0; right: 0;
    height: 1.4cm;
    border-top: 1px solid #d1d5db;
    padding-top: 0.25cm;
    text-align: center;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 7.5pt;
    color: #9ca3af;
}

/* ══════════════════════════════════════════════
   AVISO DE STATUS
══════════════════════════════════════════════ */
.aviso-status {
    color: #fff;
    border-left: 4px solid;
    padding: 5pt 9pt;
    margin-bottom: 14pt;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 8.5pt;
    letter-spacing: 0.5px;
}

/* ══════════════════════════════════════════════
   CABEÇALHO DO ARTIGO (Capa)
══════════════════════════════════════════════ */

/* Faixa verde de abertura */
.capa-faixa {
    background: #1b5e38;
    padding: 0.5cm 0.8cm;
    margin: 0 0 0 0;
}

.capa-faixa-titulo {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 8pt;
    font-weight: bold;
    letter-spacing: 4px;
    color: #a3d5b8;
    text-transform: uppercase;
    display: block;
}

.capa-faixa-subtitulo {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 7.5pt;
    color: #6bbf8e;
    display: block;
    margin-top: 2pt;
}

/* Linha dourada */
.capa-linha-ouro {
    border: none;
    border-top: 2.5px solid #b5892a;
    margin: 0 0 14pt 0;
}

/* Família e hierarquia */
.capa-familia {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 8pt;
    font-weight: bold;
    letter-spacing: 3px;
    color: #b5892a;
    text-transform: uppercase;
    margin: 0 0 5pt 0;
}

/* Nome científico — elemento central */
.capa-nome-cientifico {
    font-family: 'Times New Roman', Times, serif;
    font-size: 20pt;
    font-weight: bold;
    font-style: italic;
    color: #0f3d22;
    line-height: 1.2;
    margin: 0 0 6pt 0;
}

/* Nome popular */
.capa-nome-popular {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 9.5pt;
    color: #4b5563;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin: 0 0 14pt 0;
}

/* Linha divisória antes dos autores */
.capa-linha-autores {
    border: none;
    border-top: 1px solid #d1d5db;
    margin: 0 0 10pt 0;
}

/* Lista de autores */
.capa-autores {
    font-family: 'Times New Roman', Times, serif;
    font-size: 10.5pt;
    text-align: center;
    color: #1f2937;
    margin: 0 0 4pt 0;
}

/* Linha divisória depois dos autores */
.capa-linha-meta {
    border: none;
    border-top: 1px solid #e5e7eb;
    margin: 10pt 0 8pt 0;
}

/* Linha de metadados (acesso, data, status) */
.capa-meta {
    display: table;
    width: 100%;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 8pt;
    color: #6b7280;
    margin-bottom: 20pt;
}

.capa-meta-left  { display: table-cell; text-align: left;  vertical-align: middle; }
.capa-meta-right { display: table-cell; text-align: right; vertical-align: middle; }

/* ══════════════════════════════════════════════
   FICHA TAXONÔMICA
══════════════════════════════════════════════ */
.ficha-wrap {
    background: #f0f8f3;
    border: 1px solid #a7d3b6;
    border-left: 4px solid #1b5e38;
    margin-bottom: 22pt;
    padding: 10pt 12pt;
}

.ficha-titulo {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 7.5pt;
    font-weight: bold;
    letter-spacing: 3px;
    color: #1b5e38;
    text-transform: uppercase;
    margin: 0 0 8pt 0;
}

.ficha-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 9.5pt;
}

.ficha-table td {
    padding: 2.5pt 4pt;
    vertical-align: top;
}

.ficha-label {
    font-family: Arial, Helvetica, sans-serif;
    font-weight: bold;
    color: #374151;
    white-space: nowrap;
    width: 30%;
    font-size: 8.5pt;
}

.ficha-valor {
    color: #111;
    font-family: 'Times New Roman', Times, serif;
}

.ficha-sep {
    border-top: 1px solid #c8e0d0;
    margin: 6pt 0;
}

/* ══════════════════════════════════════════════
   CORPO DO ARTIGO
══════════════════════════════════════════════ */
.artigo { }

/* Ocultar elementos redundantes com a capa */
.art-titulo, .art-familia, .art-sinonimos,
.art-nomes,  .art-autores { display: none; }

/* Cabeçalhos de seção */
.art-secao {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 8.5pt;
    font-weight: bold;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: #1b5e38;
    margin: 20pt 0 0 0;
    padding: 0;
    page-break-after: avoid;
}

/* Sublinhado duplo verde–dourado abaixo de cada seção */
.art-secao-linha {
    display: block;
    border: none;
    border-top: 2px solid #1b5e38;
    margin: 3pt 0 8pt 0;
}

/* Parágrafos */
.art-paragrafo {
    font-size: 11pt;
    line-height: 1.65;
    text-align: justify;
    text-indent: 1.25cm;
    margin: 0 0 4pt 0;
    color: #111;
}

/* Referências em linha */
.art-ref {
    font-size: 7.5pt;
    color: #374151;
    vertical-align: super;
}

/* Observações de campo */
.art-obs {
    color: #4b5563;
    font-style: italic;
}

/* Lista de referências */
.art-refs {
    font-size: 10pt;
    line-height: 1.55;
    padding-left: 18pt;
    margin: 0;
    color: #111;
}

.art-refs li {
    margin-bottom: 5pt;
    text-align: justify;
}

/* ══════════════════════════════════════════════
   PRANCHA BOTÂNICA
══════════════════════════════════════════════ */

/* Faixa de cabeçalho da prancha */
.prancha-faixa {
    background: #0f3d22;
    padding: 0.5cm 0.8cm;
    margin: 0 0 20pt 0;
}

.prancha-faixa-titulo {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 8pt;
    font-weight: bold;
    letter-spacing: 4px;
    color: #a3d5b8;
    text-transform: uppercase;
}

.prancha-faixa-especie {
    font-family: 'Times New Roman', Times, serif;
    font-size: 10pt;
    font-style: italic;
    color: #d4ead9;
}

/* Cada parte da planta */
.prancha-parte {
    margin-bottom: 10pt;
}

/* Linha decorativa ══ NOME ══ */
.prancha-parte-header {
    width: 100%;
    border-collapse: collapse;
    margin: 0 0 14pt 0;
}

.prancha-linha-dec {
    border-top: 2px solid #1b5e38;
    width: 38%;
}

.prancha-label-cell {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11pt;
    font-weight: bold;
    letter-spacing: 5px;
    color: #1b5e38;
    text-align: center;
    white-space: nowrap;
    padding: 0 12pt;
}

/* Grid de imagens */
.prancha-grid {
    width: 100%;
    border-collapse: collapse;
}

.prancha-cell {
    width: 50%;
    text-align: center;
    vertical-align: top;
    padding: 0 8pt 14pt 8pt;
}

.prancha-img-quadro {
    border: 1px solid #c8e0d0;
    background: #f9fdfb;
    padding: 4pt;
    display: inline-block;
}

.prancha-img-quadro img {
    max-width: 230px;
    max-height: 175px;
    display: block;
    margin: 0 auto;
}

.prancha-credito {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 6.5pt;
    color: #6b7280;
    text-align: center;
    margin: 5pt 0 0 0;
    font-style: italic;
    line-height: 1.4;
}

</style>
</head>
<body>

<!-- ── Cabeçalho fixo (todas as páginas) ── -->
<div class="fixed-header">
    <div class="fixed-header-inner">
        <span class="fixed-header-left">Penomato &middot; Rev. Doc. Bot. Cerrado</span>
        <span class="fixed-header-right"><?= htmlspecialchars($nome_cientifico) ?></span>
    </div>
</div>

<!-- ── Rodapé fixo (todas as páginas) ── -->
<div class="fixed-footer">
    Penomato &middot; penomato.app.br &middot; Plataforma Colaborativa de Documentação Botânica do Cerrado
</div>

<!-- ── Script: número de página ── -->
<script type="text/php">
if (isset($pdf)) {
    $pdf->page_script(function($pageNumber, $pageCount, $canvas, $fontMetrics) {
        $font  = $fontMetrics->getFont("serif", "normal");
        $size  = 8;
        $text  = $pageNumber . " / " . $pageCount;
        $w     = $fontMetrics->getTextWidth($text, $font, $size);
        $canvas->text(539 - $w, 802, $text, $font, $size, [0.6, 0.6, 0.6]);
    });
}
</script>

<!-- ══════════════════════════════════════════
     CAPA DO ARTIGO
══════════════════════════════════════════ -->

<!-- Faixa verde topo -->
<div class="capa-faixa">
    <span class="capa-faixa-titulo">Penomato</span>
    <span class="capa-faixa-subtitulo">Revista de Documentação Botânica do Cerrado Brasileiro</span>
</div>
<hr class="capa-linha-ouro">

<?php if ($aviso_html): ?>
    <?= $aviso_html ?>
<?php endif; ?>

<?php if (!empty($artigo['familia'])): ?>
    <p class="capa-familia"><?= htmlspecialchars($artigo['familia']) ?></p>
<?php endif; ?>

<p class="capa-nome-cientifico"><?= htmlspecialchars($nome_cientifico) ?></p>

<?php if (!empty($artigo['nome_popular'])): ?>
    <p class="capa-nome-popular"><?= htmlspecialchars($artigo['nome_popular']) ?></p>
<?php endif; ?>

<hr class="capa-linha-autores">

<?php if ($autores_raw): ?>
    <?php
    $nomes = array_map(fn($a) => htmlspecialchars($a['nome']), $autores_raw);
    ?>
    <p class="capa-autores"><?= implode(';&nbsp; ', $nomes) ?></p>
<?php endif; ?>

<hr class="capa-linha-meta">

<div class="capa-meta">
    <span class="capa-meta-left">
        <strong>Nº de acesso:</strong> <?= htmlspecialchars($num_acesso) ?>
        &nbsp;&nbsp;
        <strong>Publicado:</strong> <?= htmlspecialchars($data_pub) ?>
    </span>
    <span class="capa-meta-right">penomato.app.br</span>
</div>

<!-- ── Ficha taxonômica ── -->
<?php if ($ficha): ?>
<div class="ficha-wrap">
    <p class="ficha-titulo">Ficha Taxonômica</p>
    <table class="ficha-table">
        <?php foreach ($ficha as $i => [$label, $valor]): ?>
            <?php if ($i > 0 && $i % 3 === 0): ?>
                <tr><td colspan="2"><hr class="ficha-sep"></td></tr>
            <?php endif; ?>
            <tr>
                <td class="ficha-label"><?= htmlspecialchars($label) ?></td>
                <td class="ficha-valor"><?= $valor ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>

<!-- ══════════════════════════════════════════
     CORPO DO ARTIGO
══════════════════════════════════════════ -->

<?php
// Injeta a linha decorativa após cada cabeçalho de seção
$texto_processado = preg_replace(
    '/<h3 class="art-secao">([^<]+)<\/h3>/',
    '<h3 class="art-secao">$1</h3><span class="art-secao-linha"></span>',
    $texto_html
);
?>

<div class="artigo">
    <?= $texto_processado ?>
</div>

<!-- ══════════════════════════════════════════
     PRANCHA BOTÂNICA
══════════════════════════════════════════ -->

<?= $prancha_html ?>

</body>
</html>
<?php
$html_pdf = ob_get_clean();

// ── Configurar DomPDF ─────────────────────────────────────────
$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'serif');
$options->set('chroot', [$raiz, sys_get_temp_dir()]);
$options->set('logOutputFile', '');
$options->set('isPhpEnabled', true);  // necessário para o page_script

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html_pdf, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// ── Streaming ─────────────────────────────────────────────────
$nome_arquivo = 'Penomato_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $nome_cientifico) . '.pdf';

$modo_download = isset($_GET['download']) ? 1 : 0;
$dompdf->stream($nome_arquivo, ['Attachment' => $modo_download]);
