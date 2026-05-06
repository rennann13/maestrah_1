<?php

require_once 'auth.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/connection.php';

$stmt = $mysqli->prepare("
    SELECT * FROM leads WHERE VENDEDOR = ? AND DATA_VISITA IS NULL AND ACESSADO = 1 AND DATA_DECLINACAO IS NULL
");
$stmt->bind_param('i', $_SESSION['id']);
$stmt->execute();

$result = $stmt->get_result();

$stmt_novos = $mysqli->prepare("
    SELECT * FROM leads WHERE VENDEDOR = ? AND DATA_VISITA IS NULL AND ACESSADO = 0 AND DATA_DECLINACAO IS NULL
");
$stmt_novos->bind_param('i', $_SESSION['id']);
$stmt_novos->execute();

$result_novos = $stmt_novos->get_result();

$stmtAgendadas = $mysqli->prepare("
    SELECT * FROM leads WHERE VENDEDOR = ? AND DATA_VISITA IS NOT NULL
");
$stmtAgendadas->bind_param('i', $_SESSION['id']);
$stmtAgendadas->execute();

$resultAgendadas = $stmtAgendadas->get_result();

$stmtDeclinados = $mysqli->prepare("
    SELECT * FROM leads 
    WHERE VENDEDOR = ? 
      AND DATA_DECLINACAO IS NOT NULL
      AND DATA_DECLINACAO >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stmtDeclinados->bind_param('i', $_SESSION['id']);
$stmtDeclinados->execute();
$resultDeclinados = $stmtDeclinados->get_result();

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

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MGPX</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/index.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>

    <style>
        .empresa-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 20px 24px;
            max-width: 420px;

            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;

            cursor: pointer;
        }

        .empresa-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .empresa-nome {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 12px;
        }

        .empresa-info p {
            margin: 4px 0;
            font-size: 14.5px;
            color: #4b5563;
        }

        .card-cards {
            background-color: #001c37;
            border-radius: 10px;
        }

        h5 {
            color: #ffffff;
        }

        .dash-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 20px 24px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .dash-title {
            font-weight: 700;
            color: #111827;
            font-size: 16px;
            margin-bottom: 12px;
        }

        .dash-metric {
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
        }

        .dash-sub {
            color: #6b7280;
            font-size: 13px;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-andamento {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-concluida {
            background: #dcfce7;
            color: #166534;
        }

        .status-pausada {
            background: #fef3c7;
            color: #92400e;
        }

        .status-atrasada {
            background: #fee2e2;
            color: #991b1b;
        }

        .calendar-wrap {
            background: #ffffff;
            border-radius: 20px;
            padding: 18px 18px 8px 18px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(15, 23, 42, 0.08);
        }

        .fc .fc-toolbar-title {
            font-weight: 800;
            color: #0f172a;
        }

        .fc .fc-button-primary {
            background: #0f172a;
            border-color: #0f172a;
            border-radius: 999px;
            padding: 6px 14px;
            font-weight: 600;
        }

        .fc .fc-button-primary:not(:disabled):hover {
            background: #111827;
            border-color: #111827;
        }

        .fc .fc-daygrid-day-frame {
            padding: 6px;
        }

        .fc .fc-daygrid-day-number {
            font-weight: 700;
            color: #475569;
        }

        .fc .fc-daygrid-day.fc-day-today {
            background: rgba(59, 130, 246, 0.08);
        }

        .fc .fc-daygrid-event {
            border-radius: 10px;
            padding: 2px 6px;
            font-weight: 600;
            background: #e0f2fe;
            border: 1px solid #bae6fd;
            color: #0c4a6e;
        }

        .visita-card {
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 14px;
            padding: 12px 14px;
            background: #f8fafc;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .visita-title {
            font-weight: 700;
            color: #0f172a;
        }

        .visita-meta {
            font-size: 13px;
            color: #64748b;
        }

        .visita-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.12);
        }
    </style>
</head>

<body>

    <?php include_once('inc/menu.php') ?>

    <?php
    $stmtVisitas = $mysqli->prepare("
        SELECT ID, RAZAO_SOCIAL, CPF_CNPJ, LOGRADOURO, NUMERO, BAIRRO, CIDADE, UF, DATA_VISITA
        FROM leads
        WHERE DATA_VISITA IS NOT NULL
    ");
    $stmtVisitas->execute();
    $resultVisitas = $stmtVisitas->get_result();

    $visitasEventos = [];
    while ($v = $resultVisitas->fetch_assoc()) {
        $rawData = $v['DATA_VISITA'];
        if (!$rawData || $rawData === '0000-00-00 00:00:00') {
            continue;
        }
        $ts = strtotime($rawData);
        if ($ts === false) {
            continue;
        }
        $dataIso = date('Y-m-d\\TH:i:s', $ts);
        $visitasEventos[] = [
            'title' => $v['RAZAO_SOCIAL'],
            'start' => $dataIso,
            'extendedProps' => [
                'id' => $v['ID'],
                'razao' => $v['RAZAO_SOCIAL'],
                'cpfcnpj' => $v['CPF_CNPJ'],
                'endereco' => trim($v['LOGRADOURO'] . ', ' . $v['NUMERO'] . ' - ' . $v['BAIRRO'] . ' - ' . $v['CIDADE'] . '/' . $v['UF']),
                'data' => $v['DATA_VISITA']
            ]
        ];
    }
    ?>

    <div class="container mt-5">
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <div class="dash-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dash-title">Dashboard de Faturamento</div>
                        <div class="dash-sub">Dados fixos</div>
                    </div>
                    <div class="dash-metric">R$ 1.248.000</div>
                    <div class="dash-sub mb-3">Acumulado no ano</div>
                    <canvas id="chartFaturamento" height="140"></canvas>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="dash-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dash-title">Dashboard de Conversão de Leads</div>
                        <div class="dash-sub">Dados fixos</div>
                    </div>
                    <div class="dash-metric">18,6%</div>
                    <div class="dash-sub mb-3">Leads convertidos</div>
                    <canvas id="chartConversao" height="140"></canvas>
                </div>
            </div>
            <div class="col-12">
                <div class="dash-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="dash-title">Dashboard de Status de Obras</div>
                        <div class="dash-sub">Andamento, Concluída, Pausada e Atrasada</div>
                    </div>
                    <div class="row g-3 align-items-center">
                        <div class="col-12 col-lg-5">
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="status-pill status-andamento"><i class="bi bi-arrow-repeat"></i> Andamento: 24</span>
                                <span class="status-pill status-concluida"><i class="bi bi-check2-circle"></i> Concluída: 15</span>
                                <span class="status-pill status-pausada"><i class="bi bi-pause-circle"></i> Pausada: 6</span>
                                <span class="status-pill status-atrasada"><i class="bi bi-exclamation-octagon"></i> Atrasada: 4</span>
                            </div>
                            <div class="dash-sub">Total de obras: 49</div>
                        </div>
                        <div class="col-12 col-lg-7">
                            <canvas id="chartObras" height="120"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-5">
        <div class="dash-card">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="dash-title">Calendário de Visitas</div>
                <div class="dash-sub">Clique em uma visita para ver detalhes</div>
            </div>
            <div class="calendar-wrap">
                <div id="calendar"></div>
            </div>
        </div>
    </div>

    <div class="container mt-5 mb-5">
        <div class="card card-cards p-5">
            <h5>Novos leads</h5>
            <div class="row">
                <?php while ($leads = $result_novos->fetch_assoc()) { ?>
                    <div class="col-md-4 mt-3">
                        <div class="empresa-card" onclick="goLeads(<?php echo $leads['ID'] ?>)">
                            <h3 class="empresa-nome"><?php echo $leads['RAZAO_SOCIAL'] ?></h3>

                            <div class="empresa-info">
                                <p><strong>CNPJ:</strong> <?php echo mascaraCpfCnpj($leads['CPF_CNPJ']) ?></p>
                                <p><strong>Endereço:</strong> <?php echo $leads['LOGRADOURO'] ?>, <?php echo $leads['NUMERO'] ?> – <?php echo $leads['BAIRRO'] ?> – <?php echo $leads['CIDADE'] ?>/<?php echo $leads['UF'] ?></p>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

    </div>

    <div class="container mt-5 mb-5">
        <div class="card card-cards p-5">
            <h5>Meus leads</h5>
            <div class="row">
                <?php while ($leads = $result->fetch_assoc()) { ?>
                    <div class="col-md-4 mt-3">
                        <div class="empresa-card" onclick="goLeads(<?php echo $leads['ID'] ?>)">
                            <h3 class="empresa-nome"><?php echo $leads['RAZAO_SOCIAL'] ?></h3>

                            <div class="empresa-info">
                                <p><strong>CNPJ:</strong> <?php echo mascaraCpfCnpj($leads['CPF_CNPJ']) ?></p>
                                <p><strong>Endereço:</strong> <?php echo $leads['LOGRADOURO'] ?>, <?php echo $leads['NUMERO'] ?> – <?php echo $leads['BAIRRO'] ?> – <?php echo $leads['CIDADE'] ?>/<?php echo $leads['UF'] ?></p>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

    </div>

    <div class="container mt-5">
        <div class="card card-cards p-5">
            <h5>Visitas Marcadas</h5>
            <div class="row">
                <?php while ($leads = $resultAgendadas->fetch_assoc()) { ?>
                    <div class="col-md-4 mt-3">
                        <div class="empresa-card" onclick="goLeads(<?php echo $leads['ID'] ?>)">
                            <h3 class="empresa-nome"><?php echo $leads['RAZAO_SOCIAL'] ?></h3>

                            <div class="empresa-info">
                                <p><strong>CNPJ:</strong> <?php echo mascaraCpfCnpj($leads['CPF_CNPJ']) ?></p>
                                <p><strong>Endereço:</strong> <?php echo $leads['LOGRADOURO'] ?>, <?php echo $leads['NUMERO'] ?> – <?php echo $leads['BAIRRO'] ?> – <?php echo $leads['CIDADE'] ?>/<?php echo $leads['UF'] ?></p>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <div class="container mt-5 mb-5">
        <div class="card card-cards p-5">
            <h5>Leads declinados (Últimos 30 dias)</h5>
            <div class="row">
                <?php while ($leads = $resultDeclinados->fetch_assoc()) { ?>
                    <div class="col-md-4 mt-3">
                        <div class="empresa-card" onclick="goLeads(<?php echo $leads['ID'] ?>)">
                            <h3 class="empresa-nome"><?php echo $leads['RAZAO_SOCIAL'] ?></h3>

                            <div class="empresa-info">
                                <p><strong>CNPJ:</strong> <?php echo mascaraCpfCnpj($leads['CPF_CNPJ']) ?></p>
                                <p><strong>Endereço:</strong> <?php echo $leads['LOGRADOURO'] ?>, <?php echo $leads['NUMERO'] ?> â€“ <?php echo $leads['BAIRRO'] ?> â€“ <?php echo $leads['CIDADE'] ?>/<?php echo $leads['UF'] ?></p>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalVisita" tabindex="-1" aria-labelledby="modalVisitaLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalVisitaLabel">Detalhes da Visita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><strong>Empresa:</strong> <span id="visitaRazao"></span></div>
                    <div class="mb-2"><strong>CPF/CNPJ:</strong> <span id="visitaCpf"></span></div>
                    <div class="mb-2"><strong>Endereço:</strong> <span id="visitaEndereco"></span></div>
                    <div class="mb-2"><strong>Data da visita:</strong> <span id="visitaData"></span></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDia" tabindex="-1" aria-labelledby="modalDiaLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalDiaLabel">Visitas do Dia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 text-muted" id="modalDiaData"></div>
                    <div class="d-grid gap-2" id="modalDiaLista"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const faturamentoCtx = document.getElementById('chartFaturamento');
        if (faturamentoCtx) {
            new Chart(faturamentoCtx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
                    datasets: [{
                        label: 'Faturamento (R$ mil)',
                        data: [58, 72, 64, 88, 92, 105, 118, 110, 96, 123, 131, 141],
                        borderColor: '#0ea5e9',
                        backgroundColor: 'rgba(14, 165, 233, 0.18)',
                        fill: true,
                        tension: 0.35
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.06)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }

        const conversaoCtx = document.getElementById('chartConversao');
        if (conversaoCtx) {
            new Chart(conversaoCtx, {
                type: 'bar',
                data: {
                    labels: ['Leads', 'Contato', 'Visita', 'Proposta', 'Venda'],
                    datasets: [{
                        label: 'Quantidade',
                        data: [420, 260, 190, 110, 78],
                        backgroundColor: ['#94a3b8', '#38bdf8', '#22c55e', '#a3e635', '#f59e0b']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.06)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }

        const obrasCtx = document.getElementById('chartObras');
        if (obrasCtx) {
            new Chart(obrasCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Andamento', 'Concluída', 'Pausada', 'Atrasada'],
                    datasets: [{
                        data: [24, 15, 6, 4],
                        backgroundColor: ['#38bdf8', '#22c55e', '#f59e0b', '#ef4444']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }

        const visitasEventos = <?php echo json_encode($visitasEventos, JSON_UNESCAPED_UNICODE); ?>;
        const calendarEl = document.getElementById('calendar');
        if (calendarEl) {
            const modalVisita = new bootstrap.Modal(document.getElementById('modalVisita'));
            const modalDia = new bootstrap.Modal(document.getElementById('modalDia'));
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                height: 'auto',
                locale: 'pt-br',
                events: visitasEventos,
                eventClick: function(info) {
                    const props = info.event.extendedProps || {};
                    document.getElementById('visitaRazao').textContent = props.razao || info.event.title || '-';
                    document.getElementById('visitaCpf').textContent = props.cpfcnpj || '-';
                    document.getElementById('visitaEndereco').textContent = props.endereco || '-';
                    document.getElementById('visitaData').textContent = props.data || info.event.startStr || '-';
                    modalVisita.show();
                },
                dateClick: function(info) {
                    const dataClicada = info.dateStr;
                    const eventosDia = visitasEventos.filter(e => (e.start || '').substring(0, 10) === dataClicada);
                    document.getElementById('modalDiaData').textContent = `Data: ${dataClicada}`;
                    const lista = document.getElementById('modalDiaLista');
                    lista.innerHTML = '';
                    if (eventosDia.length === 0) {
                        lista.innerHTML = '<div class="text-muted">Nenhuma visita marcada para este dia.</div>';
                    } else {
                        eventosDia.forEach(ev => {
                            const props = ev.extendedProps || {};
                            const card = document.createElement('div');
                            card.className = 'visita-card';
                            card.innerHTML = `
                                <div class="visita-title">${props.razao || ev.title || '-'}</div>
                                <div class="visita-meta"><strong>CPF/CNPJ:</strong> ${props.cpfcnpj || '-'}</div>
                                <div class="visita-meta"><strong>Endereço:</strong> ${props.endereco || '-'}</div>
                                <div class="visita-meta"><strong>Data:</strong> ${props.data || ev.start || '-'}</div>
                            `;
                            lista.appendChild(card);
                        });
                    }
                    modalDia.show();
                }
            });
            calendar.render();
        }

        function goLeads(id) {
            window.location = './pages/edicaoLeads.php?id=' + id
        }
    </script>
</body>

</html>