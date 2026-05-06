<?php
require '../vendor/autoload.php';
include_once('../connection.php');

session_start();
ob_start();

use Dompdf\Dompdf;
use Dompdf\Options;

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => false,
        'msg' => 'Lead invÃ¡lido para gerar proposta.'
    ]);
    exit;
}

$stmtLead = $mysqli->prepare("SELECT DATA_VISITA FROM leads WHERE id = ?");
$stmtLead->bind_param('i', $id);
$stmtLead->execute();
$resLead = $stmtLead->get_result();
$leadRow = $resLead->fetch_assoc();
$stmtLead->close();

$dataVisita = $leadRow['DATA_VISITA'] ?? null;
$temVisita = !empty($dataVisita) && $dataVisita !== '0000-00-00 00:00:00';
$justificativaOrcamento = trim($_POST['justificativa_orcamento'] ?? '');

$stmtCount = $mysqli->prepare("SELECT COUNT(*) AS total FROM anexos_leads WHERE lead_id = ?");
$stmtCount->bind_param('i', $id);
$stmtCount->execute();
$resCount = $stmtCount->get_result();
$rowCount = $resCount->fetch_assoc();
$totalAnexos = (int) ($rowCount['total'] ?? 0);
$stmtCount->close();

$temNovosArquivos = false;
if (isset($_FILES['docs']) && isset($_FILES['docs']['error'])) {
    foreach ($_FILES['docs']['error'] as $erro) {
        if ($erro === UPLOAD_ERR_OK) {
            $temNovosArquivos = true;
            break;
        }
    }
}

if (!$temVisita) {
    if ($justificativaOrcamento === '') {
        http_response_code(422);
        header('Content-Type: application/json');
        echo json_encode([
            'status' => false,
            'msg' => 'Justificativa obrigatÃ³ria para gerar proposta sem visita.'
        ]);
        exit;
    }

    if ($totalAnexos === 0 && !$temNovosArquivos) {
        http_response_code(422);
        header('Content-Type: application/json');
        echo json_encode([
            'status' => false,
            'msg' => 'Anexos sÃ£o obrigatÃ³rios para gerar proposta sem visita.'
        ]);
        exit;
    }
}

function imagemBase64($path)
{
    if (!is_file($path)) {
        return '';
    }
    $data = file_get_contents($path);
    if ($data === false) {
        return '';
    }
    return 'data:image/jpeg;base64,' . base64_encode($data);
}

/*IMG PAGINA 1*/
$src1 = imagemBase64('../assets/fotos_orcamento/pageOne.jpg');

/*IMG PAGINA 2*/
$src2 = imagemBase64('../assets/fotos_orcamento/pageTwo.jpg');

/*IMG PAGINA 3*/
$src3 = imagemBase64('../assets/fotos_orcamento/pageThree.jpg');

/*IMG PAGINA 5*/
$src5 = imagemBase64('../assets/fotos_orcamento/pageFive.jpg');

/*IMG PAGINA 8*/
$src8 = imagemBase64('../assets/fotos_orcamento/pageEight.jpg');

$dados = array_merge([
    'razao' => '',
    'cpfcnpj' => '',
    'logradouro' => '',
    'numero' => '',
    'bairro' => '',
    'cidade' => '',
    'uf' => '',
    'telefone' => '',
    'entrada' => '',
    'parcela' => '',
    'valor' => ''
], $_POST);

$revestimento_id = (int) $_POST['tipo_revestimento'];

$stmt_revestimento = $mysqli->prepare("SELECT * FROM revestimentos WHERE ID = ?");
$stmt_revestimento->bind_param(
    'i',
    $revestimento_id
);
$stmt_revestimento->execute();
$revestimento_result = $stmt_revestimento->get_result();
$revestimento_row = $revestimento_result->fetch_assoc();
$revestimento_valor = (float) ($revestimento_row['VALOR'] ?? 0);

$metragemRaw = $_POST['area_m2'] ?? '0';
$metragemLimpa = preg_replace('/[^\d,\.]/', '', $metragemRaw);
$metragemLimpa = str_replace(',', '.', $metragemLimpa);
$metragem = (float) $metragemLimpa;

$valorTotal = $revestimento_valor * $metragem;
$valorMaterial = $valorTotal * 0.70;
$valorMaoObra = $valorTotal * 0.30;

$valorMaterialFormatado = 'R$ ' . number_format($valorMaterial, 2, ',', '.');
$valorMaoObraFormatado = 'R$ ' . number_format($valorMaoObra, 2, ',', '.');
$valorTotalFormatado = 'R$ ' . number_format($valorTotal, 2, ',', '.');
$valorTotalExibicao = $dados['valor'] !== '' ? $dados['valor'] : $valorTotalFormatado;

$html = '
<html>
<head>
    <style>

        @import url("https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap");


        @page {
            margin: 0;
            padding: 0;
        }

        body{
            margin: 0;
            padding: 0;
        }

        .page-break {
            page-break-before: always;
        }
        
        .pageOne {
            margin: 0;
            padding: 0;
            width: 210mm;
            height: 297mm;
            background-image: url("' . $src1 . '");
            background-size: contain; /* ⭐ MOSTRA IMAGEM INTEIRA ⭐ */
            background-repeat: no-repeat;
            background-position: center;
        }

        .container{
            position: absolute;
            bottom: 40mm;
            right: 0mm;
            width: 134mm;
            padding: 5mm;
            font-weight: bold;
            font-size: 3mm
        }

        h1 {
            color: white;
            font-family: "Montserrat", sans-serif;
            margin: 0 0 5mm 0;
        }
        p {
            margin: 0 0 3mm 0;
            padding: 0;
            font-family: "Poppins", sans-serif;
        }

        .pageTwo {
            margin: 0;
            padding: 0;
            width: 210mm;
            height: 297mm;
            background-image: url("' . $src2 . '");
            background-size: contain; /* ⭐ MOSTRA IMAGEM INTEIRA ⭐ */
            background-repeat: no-repeat;
            background-position: center;
        }
        
        .container-page-two{
            width: 210mm;     /* Largura do container */
            padding: 70mm 0 0 0;
        }

        .container-endereco {
            float: left;
            width: 77mm;
            padding-left: 15mm
        }

        .endereco{
            position: absolute;
            bottom: 70;
            width: 50mm;
            font-size: 4mm;
        }

        .container-quem-somos{
            float: right;
            width: 133mm;
            padding: 10mm 10mm 10mm 0;
        }

        .title-apresentacao {
            font-family: "Montserrat", sans-serif;
            color: #6f6f6f;
            font-weight: bold;
            font-size: 8mm;
            padding-left: 5mm;
            float: right
        }

        .title-segmento{
            font-family: "Montserrat", sans-serif;
            color: #6f6f6f;
            font-weight: bold;
            font-size: 8mm;
            padding-left: 5mm;
        }

        .infos{
            font-family: "Montserrat", sans-serif;
            font-size: 4.5mm;
            padding-left: 20mm;
            margin: 15mm 0 0 0;
            text-align: justify
        }

        .negrito{
            font-weight: bold
        }

        .italico{
            font-style: italic;
        }

        .nomeEmpresa{
            color: white;
            font-size: 3.54mm
        }

        .pageThree {
            margin: 0;
            padding: 0;
            width: 210mm;
            height: 297mm;
            background-image: url("' . $src3 . '");
            background-size: contain; /* ⭐ MOSTRA IMAGEM INTEIRA ⭐ */
            background-repeat: no-repeat;
            background-position: center;
        }

        .headerpage-three{
            float: right;
            width: 50%;
            padding: 65px
        }

        .div-title-segmento{
            margin-top: 100mm;
            padding-left: 15mm
        }

        .div1{
            width: 40%;
            padding-left: 20mm;
            margin-top: 25mm;
            text-align: justify;
            float: left;
            font-size: 3.5mm
        }

        .div1 > .subtitle{
            font-family: "Montserrat", sans-serif;
            color: #6f6f6f;
            font-weight: bold;
            font-size: 5.5mm;
            width: 90%
        }   

        .div2{
            width: 41%;
            padding-right: 10mm;
            margin-top: 25mm;
            text-align: justify;
            float: right;
            font-size: 3.5mm
        }

        .div2 > .subtitle{
            font-family: "Montserrat", sans-serif;
            color: #6f6f6f;
            font-weight: bold;
            font-size: 5.5mm;
            width: 75%
        }

        .list{
            padding-left: 5mm
        }

        li{
            font-family: "Montserrat", sans-serif;
        }

        .div3{
            width: 41%;
            padding-left: 20mm;
            margin-top: 92mm;
            text-align: justify;
            font-size: 3.5mm
        }


        .div3 > .subtitle{
            font-family: "Montserrat", sans-serif;
            color: #6f6f6f;
            font-weight: bold;
            font-size: 5.5mm;
            width: 90%
        }

        .div4{
            width: 41%;
            padding-left: 20mm;
            text-align: justify;
            font-size: 3.5mm;
            float: rigth
        }


        .div4 > .subtitle{
            font-family: "Montserrat", sans-serif;
            color: #6f6f6f;
            font-weight: bold;
            font-size: 5.5mm;
            width: 90%;
        }

        .pageFive {
            margin: 0;
            padding: 0;
            width: 210mm;
            height: 297mm;
            background-image: url("' . $src5 . '");
            background-size: contain; /* ⭐ MOSTRA IMAGEM INTEIRA ⭐ */
            background-repeat: no-repeat;
            background-position: center;
        }


        .pageEight {
            margin: 0;
            padding: 0;
            width: 210mm;
            height: 297mm;
            background-image: url("' . $src8 . '");
            background-size: contain; /* ⭐ MOSTRA IMAGEM INTEIRA ⭐ */
            background-repeat: no-repeat;
            background-position: center;
        }

        .pageEight > .footer{
            width: 100%;
            position: fixed;
            bottom: 5mm;
            left: 0;
            text-align: center;
            font-family: "Montserrat", sans-serif;
            color: #f2f2f2;
            font-size: 3mm
        }

        .titleFive{
            margin-top: 90mm;
            padding-right: 20mm
        }

        .infoFive{
            color: #6f6f6f;
            font-size: 3.5mm;
            margin-top: 20mm;
            width: 100%;
        }

        .infoFive > p{
            padding-left: 25mm;
            padding-right: 20mm;
            text-align: justify;
        }

        .container-table{
            margin-top: 20mm;
            padding-left: 25mm;
            padding-right: 25mm;
        }

        .tabela-orcamento {
            width: 100%;
            border-collapse: collapse;
            font-family: Arial, sans-serif;
            font-size: 12px;
            table-layout: fixed;
            font-family: "Montserrat", sans-serif;
        }

        .tabela-orcamento th {
            background-color: #f0d429;
            color: #000;
            border: 2px solid #1b2b4a;
            padding: 10px;
            text-align: center;
        }

        .tabela-orcamento td {
            border: 2px solid #1b2b4a;
            padding: 12px;
            vertical-align: middle;
        }

        .tabela-orcamento .servico {
            background-color: #1b2b4a;
            color: #ffffff;
            text-align: left;
        }

        .tabela-orcamento .center {
            text-align: center;
        }

        .container-investimento {
            font-family: "Montserrat", sans-serif;
            width: 150mm;
            height: 30mm;
            margin-top: 5mm;
            margin-left: 27mm;
            border: 2px solid #000;
            padding: 2mm;
            border-radius: 5px
        }

        .container-investimento > h4{
            margin: 0;
            margin-bottom: 2mm;
            padding-left: 10mm;
        }

        .container-investimento > p {
            font-size: 2.5mm;
            padding-left: 10mm;
            padding-right: 10mm;
            font-weight: bold;
            text-align: justify;
        }

        .footerFive{
            margin-top: 10mm;
            margin-right: 20mm;
        }

        .containerPagamento{
            margin-top: 10mm;
            padding-left: 20mm
        }

        .formasPagamento{
            font-family: "Montserrat", sans-serif;
            color: #6f6f6f;
            padding-left: 5mm
        }

        .listPagamentos{
            padding-left: 10mm;
            font-family: "Montserrat", sans-serif;
            color: #6f6f6f;
        }

    </style>
</head>
<body>
    <div class="pageOne">
        <div class="container">
            <h1>PROPOSTA COMERCIAL | N°X
            <p style="margin-bottom: 3.2mm">RAZÃO SOCIAL:         ' . $dados['razao'] . '</p>
            <p style="margin-bottom: 4mm">CNPJ:                   ' . $dados['cpfcnpj'] . '</p>
            <p>ENDEREÇO:                                          ' . $dados['logradouro'] . ',' . $dados['numero'] . ',' . $dados['bairro'] . ',' . $dados['cidade'] . ',' . $dados['uf'] . '</p>
            <p>TELEFONE:                                          ' . $dados['telefone'] . '</p>
        </div>
    </div>

    <div class="page-break"></div>

    <div class="pageTwo">
        <div class="container-page-two">
            <div class="container-endereco">
                <div class="endereco">
                    <p class="nomeEmpresa">
                        <span class="negrito">MGPX REVESTIMENTOS INDUSTRIAIS LTDA</span> <br>
                        Av. Dr. José Luis Leme Maciel N° 384 <br>
                        07787000 - Cajamar, SP <br>
                        <span class="negrito">Fabricante e Prestadora de Serviços</span> <br>
                        <span class="italico">Revestimentos de alto Desempenho</span>
                    </p>
                </div>
            </div>

            <div class="container-quem-somos">
                <p class="title-apresentacao">
                    QUEM SOMOS
                </p>
                <p class="infos">
                    Somos a MGPX, <span class="negrito">especialista em pisos epóxi e revestimentos industriais,</span> com mais de 20 anos de experiência no mercado brasileiro. Atuamos com desenvolvimento, fabricação e aplicação de sistemas de revestimentos monolíticos de alto desempenho para os mais diversos segmentos, incluindo indústrias, centros logísticos, estacionamentos, hospitais, oficinas e áreas comerciais e residenciais.
                </p>
                <p class="infos">
                    A nossa expertise vai além da aplicação: <span class="negrito">produzimos
                    internamente nossas próprias resinas epóxi,</span>
                    garantindo total controle de qualidade e desempenho
                    em cada projeto. Com equipe própria, treinada e
                    equipamentos próprios, oferecemos soluções
                    integradas que unem o melhor da tecnologia com a
                    execução técnica mais avançada

                </p>
                <br>
                <br>
                <p class="title-apresentacao">
                    NOSSOS SEGMENTOS
                </p>
                <p class="infos">
                    Atuamos no desenvolvimento e aplicação de
                    revestimentos de alto desempenho em <span class="negrito">indústrias,
                    logística, áreas alimentícias, farmacêuticas,
                    laboratórios, estacionamentos, áreas comerciais,
                    educacionais e esportivas, entre outros.</span>
                </p>
            </div>
        </div>
    </div>

    <div class="page-break"></div>

    <div class="pageThree">
        <div class="headerpage-three">
            <p class="nomeEmpresa">
                <span class="negrito">MGPX REVESTIMENTOS INDUSTRIAIS LTDA</span> <br>
                Av. Dr. José Luis Leme Maciel N° 384 <br>
                07787000 - Cajamar, SP <br>
                <span class="negrito">Fabricante e Prestadora de Serviços</span> <br>
                <span class="italico">Revestimentos de alto Desempenho</span>
            </p>
        </div>
        <div class="div-title-segmento">
            <p class="title-segmento">
                NOSSO DIFERENCIAL
            </p>
        </div>

        <div class="div1">
            <div class="subtitle">
                <p> MARCA PRÓPRIA COM GARANTIA E ASSISTÊNCIA TÉCNICA </p>
            </div>
            <p>
                Somos a única empresa do setor que
                oferece garantia e assistência técnica 100 %
                própria, sem depender de terceiros em
                qualquer etapa, da fabricação à aplicação.
                Isso se traduz em mais segurança e
                confiança para o cliente
            </p>

            <div style="height: 21mm"></div>

            <div class="subtitle">
                <p> QUALIDADE DO PRODUTO E DA APLICAÇÃO </p>
            </div>
            <p>
                Nossas resinas são produzidas com
                matéria-prima de alta qualidade e
                aplicadas por equipe qualificada, o que
                garante aderência superior, resistência
                mecânica e durabilidade prolongada do
                piso.
            </p>
        </div>

        <div class="div2">
            <div class="subtitle">
                <p> LINHA DIVERSIFICADA DE SISTEMAS EPÓXI </p>
            </div>
            <p>
                Oferecemos uma ampla linha de produtos
                epóxi, incluindo:
            </p>
            <div class="list">
                <li>pintura epóxi de 300 a 800 micras;</li>
                <li>multilayer (1 a 6 mm);</li>
                <li>autonivelante (1 a 6 mm);</li>
                <li>epóxi espatulado (4 mm).</li>
                <li>Cada solução é escolhida de acordo
                    com as necessidades de uso, tráfego e
                    exigências do ambiente.
                </li>
            </div>

            <div style="height: 10mm"></div>

            <div class="subtitle">
                <p> EXPERIÊNCIA TÉCNICA COMPROVADA </p>
            </div>
            <p>
                Com mais de 2 milhões de m² aplicados,
                nossos profissionais dominam desde o
                preparo da base até o acompanhamento
                de cura técnica, assegurando resultados
                que combinam performance, estética e
                funcionalidade;
            </p>
        </div>
    </div>

    <div class="page-break"></div>

    <div class="pageFive">
        <div class="headerpage-three">
            <p class="nomeEmpresa">
                <span class="negrito">MGPX REVESTIMENTOS INDUSTRIAIS LTDA</span> <br>
                Av. Dr. José Luis Leme Maciel N° 384 <br>
                07787000 - Cajamar, SP <br>
                <span class="negrito">Fabricante e Prestadora de Serviços</span> <br>
                <span class="italico">Revestimentos de alto Desempenho</span>
            </p>
        </div>
        <div class="titleFive">
            <p class="title-apresentacao">
                INVESTIMENTO
            </p>
        </div>  
        <div class="infoFive">
            <p>
                O presente escopo contempla o fornecimento de mão de obra especializada, materiais,
                equipamentos e execução completa do sistema de piso epóxi, conforme diagnóstico
                técnico realizado e condições específicas do ambiente.
            </p>
        </div>
        <div class="container-table">
            <table class="tabela-orcamento">
                <thead>
                    <tr>
                        <th>SERVIÇO</th>
                        <th>DESCRIÇÃO</th>
                        <th>MATERIAL</th>
                        <th>MÃO DE OBRA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="servico center">' .
                            $revestimento_row['NOME']
                        . '</td>
                        <td class="center">X</td>
                        <td class="center">70%</td>
                        <td class="center">30%</td>
                    </tr>
                    <tr>
                        <td class="servico center">
                            Mobilização de equipe, material e equipamentos
                        </td>
                        <td class="center">R$ 1.700,00</td>
                        <td class="center">' . $valorMaterialFormatado . '</td>
                        <td class="center">' . $valorMaoObraFormatado . '</td>
                    </tr>
                </tbody>
            </table>
        </div>  
        <div class="container-investimento">
            <h4>TOTAL DE INVESTIMENTO:</h4>
            <h4>' . $valorTotalExibicao . '</h4>
            <p>
                Os valores apresentados nesta proposta incluem todos os custos relacionados à execução dos serviços descritos, não
                havendo taxas ocultas. As condições de pagamento poderão ser ajustadas de comum acordo entre as partes, conforme o
                andamento da obra. Qualquer alteração deverá ser formalizada previamente.
            </p>
        </div>
        <div class="footerFive">
            <p class="title-apresentacao">
                CONDIÇÕES COMERCIAIS
            </p>
            <div class="containerPagamento">
                <p class="formasPagamento">
                    Forma de pagamento:
                </p>
                <div class="listPagamentos">
                    <li>Entrada de ' . $dados['entrada'] . '% na aprovação da proposta;</li>
                    <li>Saldo em ' . $dados['parcela'] . ' parcelas / na conclusão do serviço.</li>
                </div>
            </div>
        </div>
    </div>
        
    <div class="page-break"></div>

    <div class="pageEight">
        <div class="footer">
            <p>MEGAPOXY REVESTIMENTOS - SOLUÇÕES EM PISOS EPÓXI</p>
        </div>
    </div>
</body>
</html>';

$options = new Options();
$options->set('defaultPaperSize', 'A4');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->render();

$pdf = $dompdf->output();

$versao = 1;
$stmtVersao = $mysqli->prepare("SELECT MAX(versao) AS max_versao FROM propostas_anexos WHERE lead_id = ?");
$stmtVersao->bind_param('i', $id);
$stmtVersao->execute();
$resVersao = $stmtVersao->get_result();
if ($rowVersao = $resVersao->fetch_assoc()) {
    $versao = ((int) $rowVersao['max_versao']) + 1;
}

$dirRel = 'uploads/propostas/';
$dirAbs = __DIR__ . '/../' . $dirRel;
if (!is_dir($dirAbs)) {
    mkdir($dirAbs, 0755, true);
}

$nomeArquivo = 'proposta_lead_' . $id . '_v' . $versao . '.pdf';
$caminhoRel = $dirRel . $nomeArquivo;
$caminhoAbs = $dirAbs . $nomeArquivo;
file_put_contents($caminhoAbs, $pdf);

$tamanho = strlen($pdf);
$tipo = 'pdf';

$stmtProp = $mysqli->prepare("
    INSERT INTO propostas_anexos 
        (lead_id, ordem_servico_id, nome_arquivo, caminho_arquivo, tipo_arquivo, tamanho, versao, status, observacoes)
    VALUES
        (?, NULL, ?, ?, ?, ?, ?, 'gerada', ?)
");
$observacoes = $justificativaOrcamento !== '' ? $justificativaOrcamento : null;
$stmtProp->bind_param(
    'isssiis',
    $id,
    $nomeArquivo,
    $caminhoRel,
    $tipo,
    $tamanho,
    $versao,
    $observacoes
);
$stmtProp->execute();

$acaoCampo = 'Proposta';
$descricao = 'VersÃ£o v' . $versao;
if ($justificativaOrcamento !== '') {
    $descricao .= ' | Justificativa: ' . $justificativaOrcamento;
}
$dataAgendada = null;
$tipoAcao = 'Proposta gerada';

$stmt = $mysqli->prepare("INSERT INTO lead_historico (lead_id, vendedor_id, acao, descricao, data_agendada, tipo_acao) VALUES(
        ?, ?, ?, ?, ?, ?
    )");

$stmt->bind_param(
    'iissss',
    $id,
    $_SESSION['id'],
    $acaoCampo,
    $descricao,
    $dataAgendada,
    $tipoAcao
);

$stmt->execute();

if ($temNovosArquivos) {
    $diretorio = '../uploads/';
    if (!is_dir($diretorio)) {
        mkdir($diretorio, 0755, true);
    }

    foreach ($_FILES['docs']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['docs']['error'][$key] !== UPLOAD_ERR_OK) {
            continue;
        }

        $nomeOriginal = $_FILES['docs']['name'][$key];
        $extensao = pathinfo($nomeOriginal, PATHINFO_EXTENSION);
        $novoNome = uniqid() . '.' . $extensao;
        $caminhoFinal = $diretorio . $novoNome;

        if (move_uploaded_file($tmp_name, $caminhoFinal)) {
            $stmtFiles = $mysqli->prepare("INSERT INTO ANEXOS_LEADS (LEAD_ID, USER_ID, NOME_ARQUIVO, CAMINHO_ARQUIVO) VALUES (\n                ?, ?, ?, ?\n            )");
            $stmtFiles->bind_param(
                'iiss',
                $id,
                $_SESSION['id'],
                $nomeOriginal,
                $caminhoFinal
            );
            $stmtFiles->execute();
            $stmtFiles->close();
        }
    }
}

// Cabeçalhos
if (ob_get_length()) {
    ob_end_clean();
}
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="arquivo.pdf"');
header('Content-Length: ' . strlen($pdf));

echo $pdf;
exit;
