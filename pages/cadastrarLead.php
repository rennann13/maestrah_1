<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../connection.php';

?>


<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/cadastrarLead.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

</head>

<body>
    <?php include_once(ROOT_PATH . '/inc/menu.php') ?>

    <?php
    $clientes = [];
    $stmtClientes = $mysqli->prepare("SELECT ID, RAZAO_SOCIAL FROM clientes ORDER BY RAZAO_SOCIAL ASC");
    if ($stmtClientes && $stmtClientes->execute()) {
        $resultClientes = $stmtClientes->get_result();
        while ($row = $resultClientes->fetch_assoc()) {
            $clientes[] = $row;
        }
        $stmtClientes->close();
    }

    function e($value)
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES);
    }
    ?>

    <div class="container mt-5 mb-5">
        <div class="header-container">
            <h3>Cadastrar Lead</h3>
            <p>Preencha as informações abaixo </p>
        </div>
        <div class="container-body mt-5 p-3">
            <form id="formLead" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6">
                        <label for="cliente_id">Cliente:</label>
                        <select class="form-control selectpicker mt-2" name="cliente_id" id="cliente_id" data-live-search="true" title="Selecione um cliente">
                            <?php foreach ($clientes as $c) : ?>
                                <option value="<?= (int)$c['ID'] ?>"><?= e($c['RAZAO_SOCIAL']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row mt-4">
                    <h5>Endereço</h5>
                </div>

                <div class="row mt-3">
                    <div class="col-md-4">
                        <label for="cep">CEP: </label>
                        <input type="text" name="cep" id="cep" class="form-control mt-2" placeholder="00000-000" maxlength="9">
                    </div>

                    <div class="col-md-4">
                        <label for="logradouro">Logradouro</label>
                        <input type="text" class="form-control mt-2" name="logradouro" id="logradouro">
                    </div>
                    <div class="col-md-4">
                        <label for="numero">Número</label>
                        <input type="text" class="form-control mt-2" name="numero" id="numero">
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-4">
                        <label for="bairro">Bairro</label>
                        <input type="text" class="form-control mt-2" name="bairro" id="bairro">
                    </div>
                    <div class="col-md-4">
                        <label for="">UF</label>
                        <input type="text" class="form-control mt-2" id="uf" name="uf" readonly>
                    </div>
                    <div class="col-md-4">
                        <label for="cidade">Cidade</label>
                        <input type="text" class="form-control mt-2" name="cidade" id="cidade" readonly>
                    </div>
                </div>

                <div class="container mt-5">
                    <div id="map" style="height: 350px; width: 100%;"></div>
                </div>

                <div class="container mt-5">
                    <div class="row">
                        <div class="col-md-4">
                            <label for="representante">Representante: </label>
                            <input type="text" name="representante" id="representante" class="form-control mt-2">
                        </div>
                        <div class="col-md-4">
                            <label for="cargo">Cargo: </label>
                            <select name="cargo" id="cargo" class="form-control mt-2">
                                <option value="">Selecione o cargo</option>
                                <option value="1">Proprietário</option>
                                <option value="2">Engenheiro</option>
                            </select>
                        </div>
                        </div>
                    <div class="row mt-4">
                        <button class="btn btn-primary" type="button" onclick="submitForm()">Salvar</button>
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
        document.addEventListener('DOMContentLoaded', function() {
            abrirMapa();
            if ($('.selectpicker').length) {
                $('.selectpicker').selectpicker();
            }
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

        var mapa;
        var marcadorMapa;

        function abrirMapa() {
            mapa = L.map('map').setView([-23.5505, -46.6333], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(mapa);
        }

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

                    buscarNoPhoton(viaCep.logradouro, viaCep.bairro, viaCep.localidade, viaCep.uf, cep)
                })


        }

        function buscarNoPhoton(rua, bairro, cidade, uf, cep) {
            var endereco = `${rua}${bairro ? ',' + bairro : ''},${cidade}-${uf},${cep},Brasil`;

            var url = `https://photon.komoot.io/api/?q=${encodeURIComponent(endereco)}&limit=1`;

            fetch(url)
                .then(res => res.json())
                .then(data => {

                    if (!data.features || data.features.length === 0) {
                        Swal.fire('Erro', 'Endereço não encontrado', 'error');
                        return;
                    }

                    var [lon, lat] = data.features[0].geometry.coordinates;

                    mapa.setView([lat, lon], 16);

                    if (marcadorMapa) mapa.removeLayer(marcadorMapa);

                    marcadorMapa = L.marker([lat, lon]).addTo(mapa)
                        .bindPopup("<b>Local do empreendimento</b><br>")
                        .openPopup();

                    Swal.close();
                })
        }

        function submitForm() {
            var form = document.getElementById('formLead')
            var dataForm = new FormData(form)

            $.ajax({
                url: '../ajax/cadastrarLead.php',
                type: 'POST',
                data: dataForm,
                dataType: 'json',
                processData: false,
                contentType: false,
                success: function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sucesso!',
                        text: "Lead cadastrado com sucesso!",
                    });

                    setTimeout(function(){
                        window.location = './cockpitcaptacao.php';
                    }, 3000)
                }
            })
        }
    </script>

</body>

</html>







