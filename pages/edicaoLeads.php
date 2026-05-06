<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
include_once('../connection.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID Inválido');
}

$id = (int) $_GET['id'];


$stmt = $mysqli->prepare("SELECT 
    l.*,
    c.ORIGEM AS C_ORIGEM,
    c.ORIGEM_CANAL AS C_ORIGEM_CANAL,
    c.RAZAO_SOCIAL AS C_RAZAO_SOCIAL,
    c.NOME_FANTASIA AS C_NOME_FANTASIA,
    c.CEL_TEL AS C_CEL_TEL,
    c.EMAIL AS C_EMAIL,
    c.CPF_CNPJ AS C_CPF_CNPJ,
    c.REPRESENTANTE AS C_REPRESENTANTE,
    c.CARGO AS C_CARGO,
    c.PARECER AS C_PARECER
    FROM leads l
    LEFT JOIN clientes c ON c.ID = l.ID_CLIENTE
    WHERE l.id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();

$result = $stmt->get_result();
$lead = $result->fetch_assoc();

$cliente_origem = (int) ($lead['C_ORIGEM'] ?? $cliente_origem ?? 0);
$cliente_origem_canal = (int) ($lead['C_ORIGEM_CANAL'] ?? $cliente_origem_canal ?? 0);
$cliente_razao = $lead['C_RAZAO_SOCIAL'] ?? $cliente_razao ?? '';
$cliente_fantasia = $lead['C_NOME_FANTASIA'] ?? $cliente_fantasia ?? '';
$cliente_tel = $lead['C_CEL_TEL'] ?? $cliente_tel ?? '';
$cliente_email = $lead['C_EMAIL'] ?? $cliente_email ?? '';
$cliente_cpf_cnpj = $lead['C_CPF_CNPJ'] ?? $cliente_cpf_cnpj ?? '';
$cliente_representante = $lead['C_REPRESENTANTE'] ?? $cliente_representante ?? '';
$cliente_cargo = (int) ($lead['C_CARGO'] ?? $cliente_cargo ?? 0);
$cliente_parecer = $lead['C_PARECER'] ?? $cliente_parecer ?? '';

$dataVisitaLocal = '';
if (!empty($lead['DATA_VISITA']) && $lead['DATA_VISITA'] !== '0000-00-00 00:00:00') {
    $tsVisita = strtotime($lead['DATA_VISITA']);
    if ($tsVisita !== false) {
        $dataVisitaLocal = date('Y-m-d\TH:i', $tsVisita);
    }
}
$temVisita = !empty($lead['DATA_VISITA']) && $lead['DATA_VISITA'] !== '0000-00-00 00:00:00';

$stmtVendedor = $mysqli->prepare("SELECT * FROM users WHERE tipo_user = 1");
$stmtVendedor->execute();
$resultVendedor = $stmtVendedor->get_result();

$stmtNotifations = $mysqli->prepare("
    SELECT n.DATA, 
    n.ACAO,
    u.NOME as QUEM_ENVIOU,
    v.NOME as QUEM_RECEBEU
    FROM notificacoes AS n
    INNER JOIN users AS u ON u.id = n.QUEM_ENVIOU
    INNER JOIN users AS v ON v.id = n.QUEM_RECEBEU
    WHERE ID_LEADS = ?
");
$stmtNotifations->bind_param('i', $id) .
    $stmtNotifations->execute();
$resultNotifications = $stmtNotifations->get_result();

$stmtHistorico = $mysqli->prepare("SELECT l.*, u.nome as NOME FROM lead_historico as l INNER JOIN users u ON u.id =  l.vendedor_id WHERE lead_id = ?");
$stmtHistorico->bind_param('i', $id);
$stmtHistorico->execute();
$resultHistorico = $stmtHistorico->get_result();

$stmtDeclinado = $mysqli->prepare("SELECT COUNT(*) AS total FROM lead_historico WHERE lead_id = ? AND tipo_acao = 'Lead declinado'");
$stmtDeclinado->bind_param('i', $id);
$stmtDeclinado->execute();
$resDeclinado = $stmtDeclinado->get_result();
$rowDeclinado = $resDeclinado->fetch_assoc();
$leadDeclinado = (int) ($rowDeclinado['total'] ?? 0) > 0;
$stmtDeclinado->close();

$stmtAnexos = $mysqli->prepare("SELECT a.*, u.NOME  FROM anexos_leads as a INNER JOIN users u ON u.id =  a.user_id WHERE lead_id = ?");
$stmtAnexos->bind_param('i', $id);
$stmtAnexos->execute();
$resultAnexos = $stmtAnexos->get_result();
$totalAnexos = $resultAnexos->num_rows;

$stmtAnexosObra = $mysqli->prepare("SELECT *  FROM anexos_obra WHERE lead_id = ?");
$stmtAnexosObra->bind_param('i', $id);
$stmtAnexosObra->execute();
$resultAnexosObra = $stmtAnexosObra->get_result();

$stmtPropostas = $mysqli->prepare("SELECT * FROM propostas_anexos WHERE lead_id = ? ORDER BY created_at DESC, id DESC");
$stmtPropostas->bind_param('i', $id);
$stmtPropostas->execute();
$resultPropostas = $stmtPropostas->get_result();

$revestimento_result = $mysqli->query("SELECT * FROM revestimentos");

$materiais_result = $mysqli->query("SELECT id, nome, preco_unitario FROM materiais WHERE ativo = 1");
$acessorios_result = $mysqli->query("SELECT id, nome, preco_unitario FROM acessorios WHERE ativo = 1");

$materiais = [];
while ($row = $materiais_result->fetch_assoc()) {
    $materiais[] = $row;
}

$acessorios = [];
while ($row = $acessorios_result->fetch_assoc()) {
    $acessorios[] = $row;
}

function mascaraTelefone($telefone)
{
    // Remove tudo que não for número
    $telefone = preg_replace('/\D/', '', $telefone);

    // Celular com DDD (11 dígitos) → (11) 91234-5678
    if (strlen($telefone) === 11) {
        return preg_replace('/(\d{2})(\d{5})(\d{4})/', '($1) $2-$3', $telefone);
    }

    // Telefone fixo com DDD (10 dígitos) → (11) 1234-5678
    if (strlen($telefone) === 10) {
        return preg_replace('/(\d{2})(\d{4})(\d{4})/', '($1) $2-$3', $telefone);
    }

    // Se não bater com nenhum padrão, retorna como veio
    return $telefone;
}

function mascaraCEP($cep)
{
    // Remove tudo que não for número
    $cep = preg_replace('/\D/', '', $cep);

    // Garante no máximo 8 dígitos
    $cep = substr($cep, 0, 8);

    // Formata: 12345-678
    if (strlen($cep) === 8) {
        return preg_replace('/(\d{5})(\d{3})/', '$1-$2', $cep);
    }

    // Se estiver incompleto, retorna como está
    return $cep;
}

function formatarBytes($bytes)
{
    $bytes = (int) $bytes;
    if ($bytes <= 0) {
        return '0 B';
    }
    $unidades = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($unidades) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $unidades[$i];
}

function mascaraDataHora($dataHora)
{
    if (empty($dataHora)) {
        return '';
    }

    try {
        $date = new DateTime($dataHora);
        return $date->format('d/m/Y H:i');
    } catch (Exception $e) {
        return $dataHora;
    }
}

function mascaraCpfCnpj($valor)
{
    // Remove tudo que não for número
    $valor = preg_replace('/\D/', '', $valor);

    // CPF → 11 dígitos
    if (strlen($valor) === 11) {
        return preg_replace(
            '/(\d{3})(\d{3})(\d{3})(\d{2})/',
            '$1.$2.$3-$4',
            $valor
        );
    }

    // CNPJ → 14 dígitos
    if (strlen($valor) === 14) {
        return preg_replace(
            '/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/',
            '$1.$2.$3/$4-$5',
            $valor
        );
    }

    // Retorna como veio se não bater
    return $valor;
}

switch ($lead['STATUS_LEADS']) {
    case 1:
        $barra = "0";
        break;
    case 2:
        $barra = "25";
        break;
    case 3:
        $barra = "50";
        break;
    case 4:
        $barra = "75";
        break;
    case 5:
        $barra = "100";
        break;
    default:
        $barra = "0";
}

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        .accordion {
            width: 100%;
            border-radius: 8px;
            font-family: Arial, sans-serif;
        }

        .accordion-item {
            border-bottom: 1px solid #ddd;
        }

        .accordion-header {
            padding: 15px;
            cursor: pointer;
            background: #01203d;
            color: #ffffff;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        .accordion-header:hover {
            background: #001121;
        }

        .accordion-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.35s ease;
            padding: 0 15px;
        }

        .accordion-content p {
            padding: 15px 0;
            margin: 0;
        }

        /* Card base */
        .card-historico {
            border-radius: 10px;
            transition:
                transform 0.25s ease,
                box-shadow 0.25s ease,
                border-left-width 0.25s ease;
        }

        .card-visita-agendada {
            border-left: 4px solid #0d6efd;
        }

        .card-cadastro-leads {
            border-left: 4px solid #198754;
        }

        .card-proposta-gerada {
            border-left: 4px solid #dc3545;
        }

        .card-lead-declinado {
            border-left: 4px solid #6c757d;
        }

        /* Hover */
        .card-historico:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
            border-left-width: 7px;
            cursor: pointer;
        }

        .modalAnexo {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
        }

        .modal-content-anexo {
            position: relative;
            margin: 5% auto;
            padding: 10px;
            width: 80%;
            height: 80%;
            max-width: 100%;
            background-color: #ffffff;
            border-radius: 8px;
            text-align: center;
        }

        .fecharModal {
            position: absolute;
            right: 5px;
            top: -35px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #ffffff;
        }

        /* Modal proposta - visual moderno */
        .modal-proposta .modal-content {
            border: none;
            border-radius: 18px;
            background: linear-gradient(180deg, #ffffff 0%, #f7f9fc 100%);
            box-shadow: 0 24px 60px rgba(2, 12, 27, 0.2);
        }

        .modal-proposta .modal-header {
            border-bottom: none;
            padding: 24px 28px 8px 28px;
        }

        .modal-proposta .modal-title {
            font-weight: 700;
            letter-spacing: 0.2px;
        }

        .modal-proposta .modal-body {
            padding: 12px 28px 20px 28px;
        }

        .modal-proposta .modal-footer {
            border-top: none;
            padding: 0 28px 24px 28px;
        }

        .modal-proposta .form-control,
        .modal-proposta .form-select {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 12px 14px;
        }

        .modal-proposta .form-control:focus,
        .modal-proposta .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
        }

        .modal-proposta .btn-primary {
            border-radius: 12px;
            padding: 10px 18px;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <?php include_once(ROOT_PATH . '/inc/menu.php') ?>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-3 text-center <?php if ($lead['STATUS_LEADS'] == 1) {
                                                    echo "fw-bold fs-5";
                                                } ?>">Captação <?php if ($lead['STATUS_LEADS'] > 1) {
                                                                    echo "<i class='bi bi-check-circle' style='color: green'></i>";
                                                                } elseif ($lead['STATUS_LEADS'] === 1) {
                                                                    echo "<i class='bi bi-hourglass-split' style='color: orange'></i>";
                                                                } ?></div>
            <div class="col-md-3 text-center <?php if ($lead['STATUS_LEADS'] == 2) {
                                                    echo "fw-bold fs-5";
                                                } ?>">Visita/Cotação <?php if ($lead['STATUS_LEADS'] > 2) {
                                                                            echo "<i class='bi bi-check-circle' style='color: green'></i>";
                                                                        } elseif ($lead['STATUS_LEADS'] === 2) {
                                                                            echo "<i class='bi bi-hourglass-split' style='color: orange'></i>";
                                                                        } ?></div>
            <div class="col-md-3 text-center <?php if ($lead['STATUS_LEADS'] == 3) {
                                                    echo "fw-bold fs-5";
                                                } ?>">Obra <?php if ($lead['STATUS_LEADS'] > 3) {
                                                                echo "<i class='bi bi-check-circle' style='color: green'></i>";
                                                            } elseif ($lead['STATUS_LEADS'] === 3) {
                                                                echo "<i class='bi bi-hourglass-split' style='color: orange'></i>";
                                                            } ?></div>
            <div class="col-md-3 text-center <?php if ($lead['STATUS_LEADS'] == 4) {
                                                    echo "fw-bold fs-5";
                                                } ?>">Pós Obras <?php if ($lead['STATUS_LEADS'] > 4) {
                                                                    echo "<i class='bi bi-check-circle' style='color: green'></i>";
                                                                } elseif ($lead['STATUS_LEADS'] === 4) {
                                                                    echo "<i class='bi bi-hourglass-split' style='color: orange'></i>";
                                                                } ?></div>
        </div>
        <div class="progress mt-3" role="progressbar" aria-label="Basic example" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar" style="width: <?php echo $barra ?>%"></div>
        </div>

        <div class="container mt-5 mb-5">
            <div class="d-flex" id="header-acoes">
                <h4><?php echo $cliente_razao ?></h4>

                <div class="ms-auto">
                    <?php if ($lead['STATUS_LEADS'] === 1) { ?>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalSelect"><i class="bi bi-person-lines-fill"></i> Transferir para vendedor</button>
                    <?php } ?>
                    <?php if ($lead['STATUS_LEADS'] == 2 && $_SESSION['tipo_user'] == 1) { ?>
                        <?php if ($leadDeclinado) { ?>
                            <button type="button" class="btn btn-outline-danger" disabled><i class="bi bi-x-octagon"></i> Declinado</button>
                        <?php } else { ?>
                            <?php if ($lead['DATA_VISITA'] === null) { ?>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalVisita"><i class="bi bi-calendar"></i> Marcar visita</button>
                            <?php } else { ?>
                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalVisita"><i class="bi bi-calendar-event"></i> Reagendar visita</button>
                            <?php } ?>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalProposta"><i class="bi bi-file-earmark-pdf"></i> Gerar proposta</button>
                            <?php if ($lead['DATA_VISITA'] !== null) { ?>
                                <button type="button" class="btn btn-success" onclick="atualizarStatusLead(<?php echo $id ?>, 3, 'aceitar')"><i class="bi bi-check-circle"></i> Aceitar</button>
                                <button type="button" class="btn btn-outline-danger" onclick="atualizarStatusLead(<?php echo $id ?>, 2, 'recusar')"><i class="bi bi-x-circle"></i> Recusar</button>
                            <?php } ?>
                            <button type="button" class="btn btn-outline-danger" onclick="declinarLead(<?php echo $id ?>)"><i class="bi bi-x-octagon"></i> Declinar</button>
                        <?php } ?>
                    <?php } ?>
                    <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#modalConsumo"><i class="bi bi-calculator"></i> Calcular consumo</button>
                    <button type="button" class="btn btn-primary" onclick="updateDados(<?php echo $id ?>)"><i class="bi bi-floppy"></i> Atualizar dados</button>
                    <input type="button" class="btn btn-primary" onclick="expandirTudo(<?php echo $id ?>)" id="btnExpandir" value="+ Expandir tudo">
                </div>
            </div>

            <form id="formEdicao">
                <input type="hidden" id="estimativa_consumo" name="estimativa_consumo" value="<?php echo isset($lead['ESTIMATIVA_CONSUMO']) ? $lead['ESTIMATIVA_CONSUMO'] : ''; ?>">

                <!-- Modal Proposta -->
                <div class="modal fade modal-proposta" id="modalProposta" tabindex="-1" aria-labelledby="modalPropostaLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content">

                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title" id="modalPropostaLabel">Gerar proposta</h5>
                                    <div class="text-muted small">Preencha os dados abaixo</div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                            </div>

                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="area_m2" class="form-label">Area em m²</label>
                                    <input type="number" class="form-control" id="area_m2" name="area_m2" placeholder="Ex: 120" min="0" step="0.01">
                                </div>

                                <div class="mb-3">
                                    <label for="tipo_revestimento" class="form-label">Tipo de revestimento</label>
                                    <select class="selectpicker" id="tipo_revestimento" name="tipo_revestimento" data-live-search="true" data-width="100%" title="Selecione o tipo">
                                        <option selected disabled>Selecione o tipo</option>
                                        <?php while ($row = $revestimento_result->fetch_assoc()) { ?>
                                            <option value="<?php echo $row['ID'] ?>"><?php echo $row['NOME'] ?></option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <div class="mb-3">
                                        <label for="entrada" class="form-label">Entrada</label>
                                        <select class="form-select" id="entrada" name="entrada">
                                            <option selected disabled>Selecione a entrada</option>
                                            <option value="5">5%</option>
                                            <option value="15">15%</option>
                                            <option value="30">30%</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="parcelas" class="form-label">Parcelas</label>
                                    <select class="form-select" id="parcelas" name="parcela">
                                        <option selected disabled>Selecione as parcelas</option>
                                        <option value="3">3x</option>
                                        <option value="6">6x</option>
                                        <option value="9">9x</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="justificativa_orcamento" class="form-label">Justificativa (obrigatÃ³ria quando nÃ£o hÃ¡ visita)</label>
                                    <textarea class="form-control" id="justificativa_orcamento" name="justificativa_orcamento" rows="3" placeholder="Descreva o motivo para gerar o orÃ§amento sem visita"></textarea>
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="button" class="btn btn-primary" onclick="gerarPDF(<?php echo $id ?>)">Continuar</button>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Modal Vendedor -->
                <div class="modal fade" id="modalSelect" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content rounded-4 shadow">
                            <div class="modal-header">
                                <h5 class="modal-title">Selecionar opção</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>

                            <div class="modal-body">
                                <label class="form-label">Escolha uma opção</label>
                                <select class="form-select" name="vendedor">
                                    <option value="">Selecione...</option>
                                    <?php
                                    while ($vendedor = $resultVendedor->fetch_assoc()) {
                                        echo "<option value=" . $vendedor['id'] . ">" . $vendedor['nome'] . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="modal-footer">
                                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button>
                                <button class="btn btn-primary" type="button" onclick="atualizarDados(<?php echo $id ?>)">Confirmar</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Visita -->
                <div class="modal fade" id="modalVisita" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content rounded-4 shadow">
                            <div class="modal-header">
                                <h5 class="modal-title">Preencha a data</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>

                            <div class="modal-body">
                                <label class="form-label">Data</label>
                                <input type="datetime-local" name="dataVisita" id="dataVisita" class="form-control" value="<?php echo $dataVisitaLocal; ?>">
                            </div>

                            <div class="modal-footer">
                                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button>
                                <button class="btn btn-primary" type="button" onclick="marcarVisita(<?php echo $id ?>)">Confirmar</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Consumo -->
                <div class="modal fade" id="modalConsumo" tabindex="-1" aria-labelledby="modalConsumoLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-xl">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="modalConsumoLabel">Calculadora de Consumo</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label for="item_tipo" class="form-label">Tipo</label>
                                        <select class="form-select" id="item_tipo">
                                            <option value="">Selecione...</option>
                                            <option value="material">Material</option>
                                            <option value="acessorio">Acessório</option>
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label for="item_selecionado" class="form-label">Item</label>
                                        <select class="form-select" id="item_selecionado" disabled>
                                            <option value="">Selecione primeiro o tipo</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="item_quantidade" class="form-label">Quantidade</label>
                                        <input type="number" class="form-control" id="item_quantidade" min="0.01" step="0.01" value="1">
                                    </div>
                                    <div class="col-12 text-end">
                                        <button type="button" class="btn btn-primary" id="btnAdicionarItem">Adicionar item</button>
                                    </div>
                                </div>

                                <div class="table-responsive mt-3">
                                    <table class="table table-bordered" id="tabelaConsumo">
                                        <thead>
                                            <tr>
                                                <th>Tipo</th>
                                                <th>Item</th>
                                                <th>Preço unitário</th>
                                                <th>Quantidade</th>
                                                <th>Total</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-md-4">
                                        <div class="fw-bold">Total Materiais: <span id="totalMateriais">R$ 0,00</span></div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="fw-bold">Total Acessórios: <span id="totalAcessorios">R$ 0,00</span></div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="fw-bold">Total Geral: <span id="totalGeral">R$ 0,00</span></div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                                <button type="button" class="btn btn-success" id="btnSalvarConsumo">Salvar estimativa</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-main mt-5">
                    <div class="accordion">

                        <div class="accordion-item">
                            <div class="accordion-header">
                                Dados do cliente
                            </div>
                            <div class="accordion-content">
                                <div class="container-accordion p-3">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <label for="origem">Origem: </label>
                                            <select class="form-control mt-2" name="origem" id="origem">
                                                <option value="">Selecione uma origem</option>
                                                <option value="1" <?php if ($cliente_origem === 1) {
                                                                        echo "selected";
                                                                    } ?>>Google ADS</option>
                                                <option value="2" <?php if ($cliente_origem === 2) {
                                                                        echo "selected";
                                                                    } ?>>Indicação / Carteira</option>
                                                <option value="3" <?php if ($cliente_origem === 3) {
                                                                        echo "selected";
                                                                    } ?>>Aditivo / Mudança Escopo</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="origemcanal">Origem Canal: </label>
                                            <select class="form-control mt-2" name="origemcanal" id="origemcanal">
                                                <option value="">Selecione o canal de origem</option>
                                                <option value="1" <?php if ($cliente_origem_canal === 1) {
                                                                        echo "selected";
                                                                    } ?>>Telefone</option>
                                                <option value="2" <?php if ($cliente_origem_canal === 2) {
                                                                        echo "selected";
                                                                    } ?>>WhatsApp</option>
                                                <option value="3" <?php if ($cliente_origem_canal === 3) {
                                                                        echo "selected";
                                                                    } ?>>E-mail</option>
                                                <option value="4" <?php if ($cliente_origem_canal === 4) {
                                                                        echo "selected";
                                                                    } ?>>Formulário</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="razao">Razão Social:</label>
                                            <input type="text" name="razao" class="form-control mt-2" value="<?php echo $cliente_razao ?>">
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-md-4">
                                            <label for="fantasia">Nome Fantasia:</label>
                                            <input type="text" name="fantasia" class="form-control mt-2" value="<?php echo $cliente_fantasia ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="celular">Celular/Telefone: </label>
                                            <input type="tel" name="telefone" id="telefone" class="form-control mt-2" placeholder="(00) 00000-0000" maxlength="15" value="<?php echo mascaraTelefone($cliente_tel) ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="email">E-mail:</label>
                                            <input type="email" name="email" id="email" class="form-control mt-2" value="<?php echo $cliente_email ?>" required>
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-md-4">
                                            <label for="cpfcnpj">CNPJ/CPF:</label>
                                            <input type="text" name="cpfcnpj" id="cpfcnpj" class="form-control mt-2" maxlength="18" value="<?php echo mascaraCpfCnpj($cliente_cpf_cnpj) ?>">
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-md-4">
                                            <label for="representante">Representante: </label>
                                            <input type="text" name="representante" id="representante" class="form-control mt-2" value="<?php echo $cliente_representante ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="cargo">Cargo: </label>
                                            <select name="cargo" id="cargo" class="form-control mt-2">
                                                <option value="">Selecione o cargo</option>
                                                <option value="1" <?php if ($cliente_cargo === 1) {
                                                                        echo "selected";
                                                                    } ?>>Proprietário</option>
                                                <option value="2" <?php if ($cliente_cargo === 2) {
                                                                        echo "selected";
                                                                    } ?>>Engenheiro</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row mt-4">
                                        <div class="col-md-12">
                                            <label for="parecer">Parecer: </label>
                                            <Textarea class="form-control mt-2" name="parecer" rows="10"><?php echo $cliente_parecer ?></Textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <div class="accordion-header">
                                Endereço
                            </div>
                            <div class="accordion-content">
                                <div class="container-accordion p-3">
                                    <div class="row mt-3">
                                        <div class="col-md-4">
                                            <label for="cep">CEP: </label>
                                            <input type="text" name="cep" id="cep" class="form-control mt-2" placeholder="00000-000" maxlength="9" value="<?php echo mascaraCEP($lead['CEP']) ?>">
                                        </div>

                                        <div class="col-md-4">
                                            <label for="logradouro">Logradouro</label>
                                            <input type="text" class="form-control mt-2" name="logradouro" id="logradouro" value="<?php echo $lead['LOGRADOURO'] ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="numero">Número</label>
                                            <input type="text" class="form-control mt-2" name="numero" id="numero" value="<?php echo $lead['NUMERO'] ?>">
                                        </div>
                                    </div>

                                    <div class="row mt-3">
                                        <div class="col-md-4">
                                            <label for="bairro">Bairro</label>
                                            <input type="text" class="form-control mt-2" name="bairro" id="bairro" value="<?php echo $lead['BAIRRO'] ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="">UF</label>
                                            <input type="text" class="form-control mt-2" id="uf" name="uf" value="<?php echo $lead['UF'] ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="cidade">Cidade</label>
                                            <input type="text" class="form-control mt-2" name="cidade" id="cidade" value="<?php echo $lead['CIDADE'] ?>" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <div class="accordion-header">
                                Anexos
                            </div>
                            <div class="accordion-content">
                                <div class="container-accordion p-3">
                                    <h6 class="mb-2">Adicione os arquivos em "Atualizar Dados"</h6>
                                    <table class="table table-hover">
                                        <thead>
                                            <th>Arquivo</th>
                                            <th>Criado por</th>
                                            <th>Data criação</th>
                                            <th>Vizualizar</th>
                                        </thead>
                                        <tbody>
                                            <?php while ($anexo = $resultAnexos->fetch_assoc()) { ?>
                                                <tr>
                                                    <td><?php echo $anexo['NOME_ARQUIVO'] ?></td>
                                                    <td><?php echo $anexo['NOME'] ?></td>
                                                    <td><?php echo mascaraDataHora($anexo['DATA_CRIACAO']) ?></td>
                                                    <td><button type="button" class="btn btn-primary" onclick="abrirModalAnexo('<?php echo $anexo['CAMINHO_ARQUIVO'] ?>')"><i class="bi bi-search"></i></button></td>
                                                </tr>

                                            <?php } ?>
                                        </tbody>
                                    </table>
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <label for="docs">Anexar arquivos: </label>
                                            <input type="file" name="docs[]" id="docs" class="form-control mt-2" multiple>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <div class="accordion-header">
                                Propostas
                            </div>
                            <div class="accordion-content">
                                <div class="container-accordion p-3">
                                    <?php if ($resultPropostas->num_rows === 0) { ?>
                                        <div class="text-muted">Nenhuma proposta gerada ainda.</div>
                                    <?php } else { ?>
                                        <table class="table table-hover">
                                            <thead>
                                                <th>Arquivo</th>
                                                <th>VersÃ£o</th>
                                                <th>Status</th>
                                                <th>Tamanho</th>
                                                <th>Data</th>
                                                <th>Visualizar</th>
                                            </thead>
                                            <tbody>
                                                <?php while ($prop = $resultPropostas->fetch_assoc()) { ?>
                                                    <tr>
                                                        <td><?php echo $prop['nome_arquivo'] ?></td>
                                                        <td><?php echo (int) $prop['versao'] ?></td>
                                                        <td><?php echo $prop['status'] ?></td>
                                                        <td><?php echo formatarBytes($prop['tamanho']) ?></td>
                                                        <td><?php echo mascaraDataHora($prop['created_at']) ?></td>
                                                        <td><button type="button" class="btn btn-primary" onclick="abrirModalAnexo('../<?php echo $prop['caminho_arquivo'] ?>')"><i class="bi bi-search"></i></button></td>
                                                    </tr>
                                                <?php } ?>
                                            </tbody>
                                        </table>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <div class="accordion-header">
                                Arquivos obra
                            </div>
                            <div class="accordion-content">
                                <div class="container-accordion p-3">
                                    <table class="table table-hover">
                                        <thead>
                                            <th>Arquivo</th>
                                            <th>Data criação</th>
                                            <th>Vizualizar</th>
                                        </thead>
                                        <tbody>
                                            <?php while ($anexo = $resultAnexosObra->fetch_assoc()) { ?>
                                                <tr>
                                                    <td><?php echo $anexo['NOME_ARQUIVO'] ?></td>
                                                    <td><?php echo mascaraDataHora($anexo['DATA_CRIACAO']) ?></td>
                                                    <td><button type="button" class="btn btn-primary" onclick="abrirModalAnexo('../<?php echo $anexo['CAMINHO_ARQUIVO'] ?>')"><i class="bi bi-search"></i></button></td>
                                                </tr>

                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div id="modalanexo" class="modalAnexo">
                            <div class="modal-content-anexo">
                                <span onclick="fecharModalAnexo()" class="fecharModal">&times;</span>
                                <iframe id="previewFrame" style="width: 100%; height: 100%; border: none;"></iframe>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <div class="accordion-header">
                                Notificações
                            </div>
                            <div class="accordion-content">
                                <div class="container-accordion p-3">
                                    <table class="table table-hover">
                                        <thead>
                                            <th>Ação</th>
                                            <th>Enviado por</th>
                                            <th>Para</th>
                                            <th>Data</th>
                                        </thead>
                                        <tbody>
                                            <?php while ($notification = $resultNotifications->fetch_assoc()) { ?>
                                                <tr>
                                                    <td><?php echo $notification['ACAO'] ?></td>
                                                    <td><?php echo $notification['QUEM_ENVIOU'] ?></td>
                                                    <td><?php echo $notification['QUEM_RECEBEU'] ?></td>
                                                    <td><?php echo mascaraDataHora($notification['DATA']) ?></td>
                                                </tr>

                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <div class="accordion-header">
                                Histórico
                            </div>
                            <div class="accordion-content">
                                <div class="container-accordion p-3">
                                    <div class="row">

                                        <?php while ($historico = $resultHistorico->fetch_assoc()) {

                                            $modelo = 0;

                                            switch ($historico['tipo_acao']) {

                                                case "Visita Marcada":
                                                    $modelo = 1;
                                                    break;

                                                case "Cadastro de leads":
                                                    $modelo = 2;
                                                    break;

                                                case "Proposta gerada":
                                                    $modelo = 3;
                                                    break;

                                                case "Lead declinado":
                                                    $modelo = 4;
                                                    break;

                                                default:
                                                    // caso não seja nenhum
                                                    break;
                                            }


                                        ?>

                                            <?php if ($modelo === 1) { ?>
                                                <div class="col-12">
                                                    <div class="card card-historico card-visita-agendada mb-3">
                                                        <div class="card-body d-flex justify-content-between align-items-start flex-wrap">

                                                            <!-- Esquerda -->
                                                            <div class="d-flex gap-3">
                                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                                                    style="width:48px;height:48px;">
                                                                    <i class="bi bi-calendar-check fs-4"></i>
                                                                </div>

                                                                <div>
                                                                    <h6 class="mb-1 fw-bold"><?php echo $historico['tipo_acao'] ?></h6>
                                                                    <?php if (!empty($historico['descricao'])) { ?>
                                                                        <div class="text-muted small"><?php echo $historico['descricao'] ?></div>
                                                                    <?php } ?>
                                                                    <small class="text-muted">
                                                                        Vendedor: <strong><?php echo $historico['NOME'] ?></strong>
                                                                    </small>
                                                                </div>
                                                            </div>

                                                            <!-- Direita -->
                                                            <div class="text-end mt-3 mt-md-0">
                                                                <div class="small text-muted">
                                                                    Agendada para:
                                                                    <div class="fw-semibold"><?php echo mascaraDataHora($historico['data_agendada']) ?></div>
                                                                </div>

                                                                <div class="small text-muted mt-2">
                                                                    Registrado em:
                                                                    <div><?php echo mascaraDataHora($historico['criado_em']) ?></div>
                                                                </div>
                                                            </div>

                                                        </div>
                                                    </div>
                                                </div>
                                            <?php } elseif ($modelo === 2) { ?>
                                                <div class="col-12">
                                                    <div class="card card-historico card-cadastro-leads mb-3">
                                                        <div class="card-body d-flex justify-content-between align-items-start flex-wrap">

                                                            <!-- Esquerda -->
                                                            <div class="d-flex gap-3">
                                                                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center"
                                                                    style="width:48px;height:48px;">
                                                                    <i class="bi bi-person-plus-fill fs-4"></i>
                                                                </div>

                                                                <div>
                                                                    <h6 class="mb-1 fw-bold"><?php echo $historico['tipo_acao'] ?></h6>
                                                                    <?php if (!empty($historico['descricao'])) { ?>
                                                                        <div class="text-muted small"><?php echo $historico['descricao'] ?></div>
                                                                    <?php } ?>
                                                                    <small class="text-muted">
                                                                        Usuário: <strong><?php echo $historico['NOME'] ?></strong>
                                                                    </small>
                                                                </div>
                                                            </div>

                                                            <!-- Direita -->
                                                            <div class="text-end mt-3 mt-md-0">

                                                                <div class="small text-muted mt-2">
                                                                    Registrado em:
                                                                    <div><?php echo mascaraDataHora($historico['criado_em']) ?></div>
                                                                </div>
                                                            </div>

                                                        </div>
                                                    </div>
                                                </div>
                                            <?php } elseif ($modelo === 3) { ?>
                                                <div class="col-12">
                                                    <div class="card card-historico card-proposta-gerada mb-3">
                                                        <div class="card-body d-flex justify-content-between align-items-start flex-wrap">

                                                            <!-- Esquerda -->
                                                            <div class="d-flex gap-3">
                                                                <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center"
                                                                    style="width:48px;height:48px;">
                                                                    <i class="bi bi-filetype-pdf fs-4"></i>
                                                                </div>

                                                                <div>
                                                                    <h6 class="mb-1 fw-bold"><?php echo $historico['tipo_acao'] ?></h6>
                                                                    <?php if (!empty($historico['descricao'])) { ?>
                                                                        <div class="text-muted small"><?php echo $historico['descricao'] ?></div>
                                                                    <?php } ?>
                                                                    <small class="text-muted">
                                                                        Usuário: <strong><?php echo $historico['NOME'] ?></strong>
                                                                    </small>
                                                                </div>
                                                            </div>

                                                            <!-- Direita -->
                                                            <div class="text-end mt-3 mt-md-0">

                                                                <div class="small text-muted mt-2">
                                                                    Registrado em:
                                                                    <div><?php echo mascaraDataHora($historico['criado_em']) ?></div>
                                                                </div>
                                                            </div>

                                                        </div>
                                                    </div>
                                                </div>
                                            <?php } elseif ($modelo === 4) { ?>
                                                <div class="col-12">
                                                    <div class="card card-historico card-lead-declinado mb-3">
                                                        <div class="card-body d-flex justify-content-between align-items-start flex-wrap">

                                                            <!-- Esquerda -->
                                                            <div class="d-flex gap-3">
                                                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center"
                                                                    style="width:48px;height:48px;">
                                                                    <i class="bi bi-x-octagon fs-4"></i>
                                                                </div>

                                                                <div>
                                                                    <h6 class="mb-1 fw-bold"><?php echo $historico['tipo_acao'] ?></h6>
                                                                    <?php if (!empty($historico['descricao'])) { ?>
                                                                        <div class="text-muted small"><?php echo $historico['descricao'] ?></div>
                                                                    <?php } ?>
                                                                    <small class="text-muted">
                                                                        Vendedor: <strong><?php echo $historico['NOME'] ?></strong>
                                                                    </small>
                                                                </div>
                                                            </div>

                                                            <!-- Direita -->
                                                            <div class="text-end mt-3 mt-md-0">
                                                                <div class="small text-muted mt-2">
                                                                    Registrado em:
                                                                    <div><?php echo mascaraDataHora($historico['criado_em']) ?></div>
                                                                </div>
                                                            </div>

                                                        </div>
                                                    </div>
                                                </div>
                                            <?php } ?>



                                        <?php } ?>


                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>

            </form>
        </div>
    </div>



    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
        $(function() {
            $('.selectpicker').selectpicker();
        });

        const leadTemVisita = <?php echo $temVisita ? 'true' : 'false'; ?>;
        const anexosExistentes = <?php echo (int) $totalAnexos; ?>;

        function getAnexosSelecionadosCount() {
            const input = document.getElementById('docs');
            if (!input || !input.files) return 0;
            return input.files.length;
        }

        function hasAnexosObrigatorios() {
            return anexosExistentes > 0 || getAnexosSelecionadosCount() > 0;
        }

        document.querySelectorAll('.accordion-header').forEach(header => {
            header.addEventListener('click', () => {
                const content = header.nextElementSibling;

                if (content.style.maxHeight) {
                    // Fecha
                    content.style.maxHeight = null;
                } else {
                    // Abre
                    content.style.maxHeight = content.scrollHeight + "px";
                }
            });
        });

        document.getElementById('valor').addEventListener('input', function(e) {
            let value = e.target.value;

            // Remove tudo que não for número
            value = value.replace(/\D/g, '');

            // Converte para centavos
            value = (value / 100).toFixed(2);

            // Formata para pt-BR
            value = value.replace('.', ',');
            value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

            e.target.value = 'R$ ' + value;
        });

        document.getElementById('telefone').addEventListener('input', function(e) {
            let valor = e.target.value.replace(/\D/g, '');

            if (valor.length > 11) {
                valor = valor.slice(0, 11);
            }

            if (valor.length > 10) {
                // celular
                valor = valor.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
            } else if (valor.length > 6) {
                // telefone fixo
                valor = valor.replace(/^(\d{2})(\d{4})(\d{0,4})$/, '($1) $2-$3');
            } else if (valor.length > 2) {
                valor = valor.replace(/^(\d{2})(\d{0,4})$/, '($1) $2');
            } else if (valor.length > 0) {
                valor = valor.replace(/^(\d{0,2})$/, '($1');
            }

            e.target.value = valor;
        });

        document.getElementById('cpfcnpj').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');

            if (value.length <= 11) {
                // CPF: 000.000.000-00
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            } else {
                // CNPJ: 00.000.000/0000-00
                value = value.replace(/^(\d{2})(\d)/, '$1.$2');
                value = value.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
                value = value.replace(/\.(\d{3})(\d)/, '.$1/$2');
                value = value.replace(/(\d{4})(\d{1,2})$/, '$1-$2');
            }

            e.target.value = value;
        });

        document.getElementById('cep').addEventListener('input', function(e) {
            let valor = e.target.value.replace(/\D/g, '');

            if (valor.length > 8) {
                valor = valor.slice(0, 8);
            }

            if (valor.length > 5) {
                valor = valor.replace(/^(\d{5})(\d{1,3})$/, '$1-$2');
            }

            e.target.value = valor;
        });

        document.getElementById('cep').addEventListener('input', function(e) {
            let valor = e.target.value.replace(/\D/g, '');

            if (valor.length === 8) {
                buscarEndereco()
            }
        })

        function buscarEndereco() {
            var cep = document.getElementById("cep").value.replace(/\D/g, '');

            Swal.fire({
                title: 'Buscando endereço...',
                text: 'Aguarde um momento',
                width: 500,
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            })

            fetch(`https://viacep.com.br/ws/${cep}/json/`)
                .then(res => res.json())
                .then(viaCep => {

                    if (viaCep.erro) {
                        console.log(viaCep);
                        Swal.fire('Erro', 'CEP não encontrado', 'error');
                    }

                    document.getElementById('logradouro').value = viaCep.logradouro;
                    document.getElementById('bairro').value = viaCep.bairro;
                    document.getElementById('uf').value = viaCep.uf;
                    document.getElementById('cidade').value = viaCep.localidade;

                    Swal.close();
                })


        }

        function expandirTudo() {

            const btn = document.getElementById('btnExpandir')

            btn.value = "- Recolher tudo";
            btn.onclick = fecharTudo

            document.querySelectorAll('.accordion-content').forEach(content => {
                content.style.maxHeight = content.scrollHeight + "px";
            });
        }

        function fecharTudo() {

            const btn = document.getElementById('btnExpandir')

            btn.value = "+ Expandir tudo";
            btn.onclick = expandirTudo

            document.querySelectorAll('.accordion-content').forEach(content => {
                content.style.maxHeight = null;
            });
        }

        function atualizarDados(id) {
            var form = document.getElementById('formEdicao');
            var dataForm = new FormData(form);

            $.ajax({
                url: '../ajax/ajaxAtualizarLeads.php?id=' + id,
                type: 'POST',
                data: dataForm,
                dataType: 'json',
                processData: false,
                contentType: false,
                beforeSend: function() {
                    Swal.fire({
                        title: 'Atualizando leads...',
                        text: 'Aguarde um momento',
                        width: 500,
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    })
                },
                success: function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sucesso!',
                        text: "Leads atualizado com sucesso!",
                    });

                    setTimeout(function() {
                        location.reload();
                    }, 3000)
                }
            })
        }

        function updateDados(id) {
            var form = document.getElementById('formEdicao');
            var dataForm = new FormData(form);

            $.ajax({
                url: '../ajax/ajaxUpdateLeads.php?id=' + id,
                type: 'POST',
                data: dataForm,
                dataType: 'json',
                processData: false,
                contentType: false,
                beforeSend: function() {
                    Swal.fire({
                        title: 'Atualizando leads...',
                        text: 'Aguarde um momento',
                        width: 500,
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    })
                },
                success: function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sucesso!',
                        text: "Leads atualizado com sucesso!",
                    });

                    setTimeout(function() {
                        location.reload();
                    }, 3000)
                }
            })
        }

        function marcarVisita(id) {

            var dataVisita = $('#dataVisita').val();

            if (!dataVisita) {
                Swal.fire('AtenÃ§Ã£o', 'Informe a data da visita.', 'warning');
                return;
            }

            if (!hasAnexosObrigatorios()) {
                Swal.fire('AtenÃ§Ã£o', 'Anexe pelo menos uma foto/arquivo para agendar a visita.', 'warning');
                return;
            }

            const formData = new FormData();
            formData.append('datavisita', dataVisita);

            const docsInput = document.getElementById('docs');
            if (docsInput && docsInput.files) {
                Array.from(docsInput.files).forEach(file => {
                    formData.append('docs[]', file);
                });
            }

            $.ajax({
                url: '../ajax/ajaxMarcarVisita.php?id=' + id,
                type: 'POST',
                data: formData,
                dataType: 'json',
                processData: false,
                contentType: false,
                beforeSend: function() {
                    Swal.fire({
                        title: 'Marcando Visita...',
                        text: 'Aguarde um momento',
                        width: 500,
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    })
                },
                success: function(res) {

                    if (res.status) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Sucesso!',
                            text: "Visita marcada com sucesso!",
                        });

                        setTimeout(function() {
                            location.reload();
                        }, 3000)
                    } else {
                        Swal.fire('Erro', `${res.msg}`, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Erro', 'Falha ao comunicar com o servidor', 'error');
                }
            })
        }

        function gerarPDF(id) {
            var form = document.getElementById('formEdicao');
            var dataForm = new FormData(form);

            const justificativa = (document.getElementById('justificativa_orcamento')?.value || '').trim();

            if (!leadTemVisita) {
                if (!justificativa) {
                    Swal.fire('AtenÃ§Ã£o', 'Justificativa obrigatÃ³ria para gerar proposta sem visita.', 'warning');
                    return;
                }

                if (!hasAnexosObrigatorios()) {
                    Swal.fire('AtenÃ§Ã£o', 'Anexe pelo menos uma foto/arquivo para gerar proposta sem visita.', 'warning');
                    return;
                }
            }

            $.ajax({
                url: '../ajax/ajaxGerarPDF.php?id=' + id,
                type: 'POST',
                data: dataForm,
                processData: false,
                contentType: false,
                xhrFields: {
                    responseType: 'blob'
                },
                beforeSend: function() {
                    Swal.fire({
                        title: 'Gerando PDF...',
                        text: 'Aguarde um momento',
                        width: 500,
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    })
                },
                success: function(res, status, xhr) {
                    const contentType = xhr.getResponseHeader('Content-Type') || '';
                    if (contentType.includes('application/json')) {
                        const reader = new FileReader();
                        reader.onload = function() {
                            try {
                                const data = JSON.parse(reader.result);
                                Swal.fire('Erro', data.msg || 'Erro ao gerar proposta', 'error');
                            } catch (e) {
                                Swal.fire('Erro', 'Erro ao gerar proposta', 'error');
                            }
                        };
                        reader.readAsText(res);
                        return;
                    }

                    const blob = new Blob([res], {
                        type: "application/pdf"
                    })

                    var link = document.createElement('a')

                    link.href = window.URL.createObjectURL(blob)
                    link.download = "proposta.pdf"
                    link.click()

                    Swal.fire({
                        icon: 'success',
                        title: 'Proposta gerada',
                        text: "Proposta gerada com sucesso!",
                        showConfirmButton: true
                    });

                    setTimeout(function() {
                        location.reload();
                    }, 3000)
                },
                error: function(xhr) {
                    const contentType = xhr.getResponseHeader('Content-Type') || '';
                    if (xhr.response && contentType.includes('application/json')) {
                        const reader = new FileReader();
                        reader.onload = function() {
                            try {
                                const data = JSON.parse(reader.result);
                                Swal.fire('Erro', data.msg || 'Erro ao gerar proposta', 'error');
                            } catch (e) {
                                Swal.fire('Erro', 'Erro ao gerar proposta', 'error');
                            }
                        };
                        reader.readAsText(xhr.response);
                        return;
                    }
                    Swal.fire('Erro', 'Falha ao comunicar com o servidor', 'error');
                }
            })
        }

        // Dados de materiais e acessórios para cálculo de consumo
        const materiaisData = <?php echo json_encode($materiais); ?>;
        const acessoriosData = <?php echo json_encode($acessorios); ?>;

        const consumoItens = [];

        function formatarMoeda(valor) {
            return valor.toLocaleString('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            });
        }

        function recarregarTabelaConsumo() {
            const tbody = document.querySelector('#tabelaConsumo tbody');
            tbody.innerHTML = '';

            let totalMat = 0;
            let totalAcess = 0;

            consumoItens.forEach((item, index) => {
                const linha = document.createElement('tr');

                linha.innerHTML = `
                    <td>${item.tipo === 'material' ? 'Material' : 'Acessório'}</td>
                    <td>${item.nome}</td>
                    <td>${formatarMoeda(item.preco)}</td>
                    <td>${item.quantidade}</td>
                    <td>${formatarMoeda(item.total)}</td>
                    <td><button type="button" class="btn btn-sm btn-danger" onclick="removerItemConsumo(${index})">Remover</button></td>
                `;

                tbody.appendChild(linha);

                if (item.tipo === 'material') {
                    totalMat += item.total;
                } else {
                    totalAcess += item.total;
                }
            });

            const totalGeral = totalMat + totalAcess;

            document.getElementById('totalMateriais').innerText = formatarMoeda(totalMat);
            document.getElementById('totalAcessorios').innerText = formatarMoeda(totalAcess);
            document.getElementById('totalGeral').innerText = formatarMoeda(totalGeral);

            document.getElementById('estimativa_consumo').value = totalGeral;
        }

        function removerItemConsumo(index) {
            consumoItens.splice(index, 1);
            recarregarTabelaConsumo();
        }

        function montarSelectItem(tipo) {
            const select = document.getElementById('item_selecionado');
            select.innerHTML = '<option value="">Selecione...</option>';

            let lista = tipo === 'material' ? materiaisData : acessoriosData;

            lista.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = `${item.nome} - ${formatarMoeda(parseFloat(item.preco_unitario))}`;
                option.dataset.preco = item.preco_unitario;
                select.appendChild(option);
            });

            select.disabled = false;
        }

        document.getElementById('item_tipo').addEventListener('change', function() {
            const tipo = this.value;
            if (!tipo) {
                document.getElementById('item_selecionado').innerHTML = '<option value="">Selecione primeiro o tipo</option>';
                document.getElementById('item_selecionado').disabled = true;
                return;
            }
            montarSelectItem(tipo);
        });

        document.getElementById('btnAdicionarItem').addEventListener('click', function() {
            const tipo = document.getElementById('item_tipo').value;
            const itemSelecionado = document.getElementById('item_selecionado');
            const itemId = itemSelecionado.value;
            const quantidade = parseFloat(document.getElementById('item_quantidade').value);

            if (!tipo || !itemId || !quantidade || quantidade <= 0) {
                Swal.fire('Atenção', 'Preencha tipo, item e quantidade válidos.', 'warning');
                return;
            }

            const dados = (tipo === 'material' ? materiaisData : acessoriosData).find(entry => String(entry.id) === itemId);
            if (!dados) {
                Swal.fire('Erro', 'Item não encontrado.', 'error');
                return;
            }

            const preco = parseFloat(dados.preco_unitario);
            const total = preco * quantidade;

            consumoItens.push({
                tipo: tipo,
                id: itemId,
                nome: dados.nome,
                preco: preco,
                quantidade: quantidade,
                total: total
            });

            recarregarTabelaConsumo();
        });

        document.getElementById('btnSalvarConsumo').addEventListener('click', function() {
            $('#modalConsumo').modal('hide');
            Swal.fire({
                icon: 'success',
                title: 'Estimativa salva',
                text: 'O valor estimado foi salvo no formulário.'
            });
        });

        function getModalAnexosRefs() {
            return {
                modal: document.getElementById('modalanexo'),
                frame: document.getElementById('previewFrame')
            };
        }

        function declinarLead(id) {
            Swal.fire({
                title: 'Declinar lead',
                input: 'textarea',
                inputLabel: 'Motivo',
                inputPlaceholder: 'Descreva o motivo do declínio...',
                showCancelButton: true,
                confirmButtonText: 'Declinar',
                cancelButtonText: 'Cancelar',
                preConfirm: (value) => {
                    if (!value || !value.trim()) {
                        Swal.showValidationMessage('Informe o motivo');
                        return false;
                    }
                    return value.trim();
                }
            }).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: '../ajax/ajaxDeclinarLead.php',
                    type: 'POST',
                    data: {
                        id: id,
                        motivo: result.value
                    },
                    dataType: 'json',
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Declinando lead...',
                            text: 'Aguarde um momento',
                            width: 500,
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        })
                    },
                    success: function(res) {
                        if (res && res.status) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Sucesso!',
                                text: res.msg || 'Lead declinado.'
                            });
                            setTimeout(function() {
                                location.reload();
                            }, 1500)
                        } else {
                            Swal.fire('Erro', (res && res.msg) ? res.msg : 'Erro ao declinar lead', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Erro', 'Falha ao comunicar com o servidor', 'error');
                    }
                });
            });
        }

        function atualizarStatusLead(id, status, acao) {
            const titulo = acao === 'aceitar' ? 'Aceitar proposta?' : 'Recusar proposta?';
            const texto = acao === 'aceitar' ? 'O lead vai avanÃ§ar para Obra.' : 'O lead permanecerÃ¡ em Visita/CotaÃ§Ã£o.';

            Swal.fire({
                title: titulo,
                text: texto,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Confirmar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: '../ajax/ajaxAtualizarStatusLead.php',
                    type: 'POST',
                    data: {
                        id: id,
                        status: status
                    },
                    dataType: 'json',
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Atualizando status...',
                            text: 'Aguarde um momento',
                            width: 500,
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        })
                    },
                    success: function(res) {
                        if (res && res.status) {
                            const msg = acao === 'aceitar' ? 'Lead avanÃ§ado para Obra!' : 'Proposta recusada.';
                            Swal.fire({
                                icon: 'success',
                                title: 'Sucesso!',
                                text: msg
                            });

                            setTimeout(function() {
                                location.reload();
                            }, 1500)
                        } else {
                            Swal.fire('Erro', (res && res.msg) ? res.msg : 'Erro ao atualizar status', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Erro', 'Falha ao comunicar com o servidor', 'error');
                    }
                });
            });
        }

        function abrirModalAnexo(caminho) {
            const refs = getModalAnexosRefs();
            if (!refs.modal || !refs.frame) return;
            refs.frame.src = caminho;
            refs.modal.style.display = 'block';
        }

        function fecharModalAnexo() {
            const refs = getModalAnexosRefs();
            if (!refs.modal || !refs.frame) return;
            refs.frame.src = '';
            refs.modal.style.display = 'none';
        }

        window.addEventListener('click', (e) => {
            const refs = getModalAnexosRefs();
            if (refs.modal && e.target === refs.modal) {
                refs.modal.style.display = 'none';
            }
        })
    </script>

</body>

</html>


