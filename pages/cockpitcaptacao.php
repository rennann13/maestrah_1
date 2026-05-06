<?php

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cockpit</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/cockpitcaptacao.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>

<body>
    <?php include_once(ROOT_PATH . '/inc/menu.php') ?>

    <div class="container mt-5 mb-5">
        <h3>Leads</h3>
        <p>Gerencie todos os leads em fase de captação</p>

        <div class="card p-3">
            <h5>Filtros</h5>
            <div class="row">
                <div class="col-md-4">
                    <div class="position-relative">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3  text-muted"></i>
                        <input type="search" id="pesquisa" class="form-control input-custom ps-5" placeholder="Buscar por nome...">
                    </div>
                </div>
                <div class="col-md-4">
                    <select class="form-control" name="origem" id="selectOrigem" onchange="carregarLeadsFilter()">
                        <option value="">Todas origens</option>
                        <option value="1">Google ADS</option>
                        <option value="2">Indicação / Carteira</option>
                        <option value="3">Aditivo / Mudança Escopo</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <select class="form-control" name="origemcanal" id="selectOrigemCanal" onchange="carregarLeadsFilter()">
                        <option value="">Todos canais</option>
                        <option value="1">Telefone</option>
                        <option value="2">WhatsApp</option>
                        <option value="3">E-mail</option>
                        <option value="4">Formulário</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="container-table mt-5">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Empresa</th>
                        <th>Representante</th>
                        <th>Telefone</th>
                        <th>E-mail</th>
                        <th>Origem</th>
                        <th>Canal</th>
                        <th>Data de criação</th>
                    </tr>
                </thead>
                <tbody id="tbodyTabela">
                    <tr>
                        <td colspan="7" class="text-center">
                            <div class="spinner-border"></div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function(e) {
            carregarLeads()
        })

        function carregarLeads() {
            $.ajax({
                url: '../ajax/getLeads.php',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    let linhas = "";

                    res.forEach(item => {

                        let telefone = maskTel(item.CEL_TEL);
                        let data_criacao = formatarDataHora(item.CRIADO_EM);
                        let origem;
                        let canal;
                        switch (item.ORIGEM) {
                            case '1':
                                origem = '<i class="bi bi-google"></i> Google ADS';
                                break;

                            case '2':
                                origem = 'Indicação / Carteira';
                                break;

                            case '3':
                                origem = 'Aditivo / Mudança Escopo';
                                break;

                            default:
                                origem = 'Origem não informada';
                                break;
                        }

                        switch (item.ORIGEM_CANAL) {
                            case '1':
                                canal = '<i class="bi bi-telephone"></i> Telefone';
                                break;

                            case '2':
                                canal = '<i class="bi bi-whatsapp"></i> WhatsApp';
                                break;

                            case '3':
                                canal = '<i class="bi bi-envelope"></i> E-mail';
                                break;

                            case '4':
                                canal = '<i class="bi bi-browser-chrome"></i> Forumlário';
                                break;

                            default:
                                canal = 'Origem não informada';
                                break;
                        }

                        linhas += `
                                    <tr onclick="goLead(${item.ID})">
                                        <td>${item.RAZAO_SOCIAL}</td>
                                        <td>${item.REPRESENTANTE}</td>
                                        <td>${telefone}</td>
                                        <td>${item.EMAIL}</td>
                                        <td>${origem}</td>
                                        <td>${canal}</td>
                                        <td>${data_criacao}</td>


                                    </tr>
                                `
                    })

                    $('#tbodyTabela').html(linhas)
                }
            })
        }

        function carregarLeadsFilter() {
            var origem = $('#selectOrigem').val()
            var origem_canal = $('#selectOrigemCanal').val()

            $.ajax({
                url: '../ajax/getLeads.php',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    let linhas = "";

                    res.forEach(item => {

                        if (origem && origem_canal) {

                            if (item.ORIGEM == origem && item.ORIGEM_CANAL == origem_canal) {
                                let telefone = maskTel(item.CEL_TEL);
                                let data_criacao = formatarDataHora(item.CRIADO_EM);
                                let origem;
                                let canal;
                                switch (item.ORIGEM) {
                                    case '1':
                                        origem = '<i class="bi bi-google"></i> Google ADS';
                                        break;

                                    case '2':
                                        origem = 'Indicação / Carteira';
                                        break;

                                    case '3':
                                        origem = 'Aditivo / Mudança Escopo';
                                        break;

                                    default:
                                        origem = 'Origem não informada';
                                        break;
                                }

                                switch (item.ORIGEM_CANAL) {
                                    case '1':
                                        canal = '<i class="bi bi-telephone"></i> Telefone';
                                        break;

                                    case '2':
                                        canal = '<i class="bi bi-whatsapp"></i> WhatsApp';
                                        break;

                                    case '3':
                                        canal = '<i class="bi bi-envelope"></i> E-mail';
                                        break;

                                    case '4':
                                        canal = '<i class="bi bi-browser-chrome"></i> Forumlário';
                                        break;

                                    default:
                                        canal = 'Origem não informada';
                                        break;
                                }

                                linhas += `
                                    <tr onclick="goLead(${item.ID})">
                                        <td>${item.RAZAO_SOCIAL}</td>
                                        <td>${item.REPRESENTANTE}</td>
                                        <td>${telefone}</td>
                                        <td>${item.EMAIL}</td>
                                        <td>${origem}</td>
                                        <td>${canal}</td>
                                        <td>${data_criacao}</td>


                                    </tr>
                                `
                            }
                        } else if (origem) {
                            if (item.ORIGEM == origem) {
                                let telefone = maskTel(item.CEL_TEL);
                                let data_criacao = formatarDataHora(item.CRIADO_EM);
                                let origem;
                                let canal;
                                switch (item.ORIGEM) {
                                    case '1':
                                        origem = '<i class="bi bi-google"></i> Google ADS';
                                        break;

                                    case '2':
                                        origem = 'Indicação / Carteira';
                                        break;

                                    case '3':
                                        origem = 'Aditivo / Mudança Escopo';
                                        break;

                                    default:
                                        origem = 'Origem não informada';
                                        break;
                                }

                                switch (item.ORIGEM_CANAL) {
                                    case '1':
                                        canal = '<i class="bi bi-telephone"></i> Telefone';
                                        break;

                                    case '2':
                                        canal = '<i class="bi bi-whatsapp"></i> WhatsApp';
                                        break;

                                    case '3':
                                        canal = '<i class="bi bi-envelope"></i> E-mail';
                                        break;

                                    case '4':
                                        canal = '<i class="bi bi-browser-chrome"></i> Forumlário';
                                        break;

                                    default:
                                        canal = 'Origem não informada';
                                        break;
                                }

                                linhas += `
                                    <tr onclick="goLead(${item.ID})">
                                        <td>${item.RAZAO_SOCIAL}</td>
                                        <td>${item.REPRESENTANTE}</td>
                                        <td>${telefone}</td>
                                        <td>${item.EMAIL}</td>
                                        <td>${origem}</td>
                                        <td>${canal}</td>
                                        <td>${data_criacao}</td>


                                    </tr>
                                `
                            }
                        } else if (origem_canal) {
                            if (item.ORIGEM_CANAL == origem_canal) {
                                let telefone = maskTel(item.CEL_TEL);
                                let data_criacao = formatarDataHora(item.CRIADO_EM);
                                let origem;
                                let canal;
                                switch (item.ORIGEM) {
                                    case '1':
                                        origem = '<i class="bi bi-google"></i> Google ADS';
                                        break;

                                    case '2':
                                        origem = 'Indicação / Carteira';
                                        break;

                                    case '3':
                                        origem = 'Aditivo / Mudança Escopo';
                                        break;

                                    default:
                                        origem = 'Origem não informada';
                                        break;
                                }

                                switch (item.ORIGEM_CANAL) {
                                    case '1':
                                        canal = '<i class="bi bi-telephone"></i> Telefone';
                                        break;

                                    case '2':
                                        canal = '<i class="bi bi-whatsapp"></i> WhatsApp';
                                        break;

                                    case '3':
                                        canal = '<i class="bi bi-envelope"></i> E-mail';
                                        break;

                                    case '4':
                                        canal = '<i class="bi bi-browser-chrome"></i> Forumlário';
                                        break;

                                    default:
                                        canal = 'Origem não informada';
                                        break;
                                }

                                linhas += `
                                    <tr onclick="goLead(${item.ID})">
                                        <td>${item.RAZAO_SOCIAL}</td>
                                        <td>${item.REPRESENTANTE}</td>
                                        <td>${telefone}</td>
                                        <td>${item.EMAIL}</td>
                                        <td>${origem}</td>
                                        <td>${canal}</td>
                                        <td>${data_criacao}</td>


                                    </tr>
                                `
                            }
                        } else {
                            let telefone = maskTel(item.CEL_TEL);
                            let data_criacao = formatarDataHora(item.CRIADO_EM);
                            let origem;
                            let canal;
                            switch (item.ORIGEM) {
                                case '1':
                                    origem = '<i class="bi bi-google"></i> Google ADS';
                                    break;

                                case '2':
                                    origem = 'Indicação / Carteira';
                                    break;

                                case '3':
                                    origem = 'Aditivo / Mudança Escopo';
                                    break;

                                default:
                                    origem = 'Origem não informada';
                                    break;
                            }

                            switch (item.ORIGEM_CANAL) {
                                case '1':
                                    canal = '<i class="bi bi-telephone"></i> Telefone';
                                    break;

                                case '2':
                                    canal = '<i class="bi bi-whatsapp"></i> WhatsApp';
                                    break;

                                case '3':
                                    canal = '<i class="bi bi-envelope"></i> E-mail';
                                    break;

                                case '4':
                                    canal = '<i class="bi bi-browser-chrome"></i> Forumlário';
                                    break;

                                default:
                                    canal = 'Origem não informada';
                                    break;
                            }

                            linhas += `
                                    <tr onclick="goLead(${item.ID})">
                                        <td>${item.RAZAO_SOCIAL}</td>
                                        <td>${item.REPRESENTANTE}</td>
                                        <td>${telefone}</td>
                                        <td>${item.EMAIL}</td>
                                        <td>${origem}</td>
                                        <td>${canal}</td>
                                        <td>${data_criacao}</td>


                                    </tr>
                                `
                        }
                    })


                    $('#tbodyTabela').html(linhas)
                }
            })

        }

        function goLead(id){
            window.location = './edicaoLeads.php?id=' + id
        }

        function maskTel(valor) {

            if (valor.length > 11) valor = valor.slice(0, 11);

            if (valor.length > 10) {
                valor = valor.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
            } else if (valor.length > 6) {
                valor = valor.replace(/^(\d{2})(\d{4})(\d+)/, '($1) $2-$3');
            } else if (valor.length > 2) {
                valor = valor.replace(/^(\d{2})(\d+)/, '($1) $2');
            }

            return valor;
        }

        function formatarDataHora(dataJson) {
            if (!dataJson) return '';

            const [data, hora] = dataJson.split(' ');
            const [ano, mes, dia] = data.split('-');
            const [hh, mm] = hora.split(':');

            return `${dia}/${mes}/${ano} ${hh}:${mm}`;
        }

        document.getElementById("pesquisa").addEventListener("keyup", function() {
            let valor = this.value.toLowerCase();
            let linhas = document.querySelectorAll("#tbodyTabela tr");

            linhas.forEach(function(linha) {
                let texto = linha.textContent.toLowerCase();

                if (texto.includes(valor)) {
                    linha.style.display = "";
                } else {
                    linha.style.display = "none";
                }
            });
        });
    </script>
</body>

</html>