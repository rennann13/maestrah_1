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
    <title>Clientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        .containercards {
            display: flex;
            gap: 20px;
            padding: 40px;
            justify-content: center;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            padding: 30px;
            width: 250px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-10px) scale(1.03);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        /* linha animada padrão */
        .card::before {
            content: "";
            position: absolute;
            width: 100%;
            height: 4px;
            top: 0;
            left: 0;
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .card:hover::before {
            transform: scaleX(1);
        }

        /* 🔵 TOTAL */
        .card-total .numero {
            color: #4facfe;
        }

        .card-total::before {
            background: linear-gradient(90deg, #4facfe, #00f2fe);
        }

        /* 🟢 FECHADOS */
        .card-fechados .numero {
            color: #28a745;
        }

        .card-fechados::before {
            background: linear-gradient(90deg, #28a745, #5cd65c);
        }

        /* 🔴 NÃO FECHADOS */
        .card-nao-fechados .numero {
            color: #dc3545;
        }

        .card-nao-fechados::before {
            background: linear-gradient(90deg, #dc3545, #ff6b6b);
        }

        .card h3 {
            margin-bottom: 10px;
            color: #333;
        }

        .numero {
            font-size: 32px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <?php include_once(ROOT_PATH . '/inc/menu.php') ?>

    <?php
    $clientes = [];
    $totalClientes = 0;
    $totalFechados = 0;
    $totalNaoFechados = 0;
    $stmt = $mysqli->prepare("SELECT 
        ID,
        ORIGEM,
        ORIGEM_CANAL,
        STATUS,
        RAZAO_SOCIAL,
        NOME_FANTASIA,
        CEL_TEL,
        EMAIL,
        CPF_CNPJ,
        CEP,
        LOGRADOURO,
        NUMERO,
        BAIRRO,
        UF,
        CIDADE,
        REPRESENTANTE,
        CARGO,
        PARECER
        FROM clientes
        ORDER BY RAZAO_SOCIAL ASC
    ");
    if ($stmt && $stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $clientes[] = $row;
            $totalClientes++;
            if ((int)($row['STATUS'] ?? 0) === 1) {
                $totalFechados++;
            } elseif ((int)($row['STATUS'] ?? 0) === 2) {
                $totalNaoFechados++;
            }
        }
        $stmt->close();
    }
    ?>
    <?php
    function e($value)
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES);
    }
    ?>

    <div class="container mt-5">
        <div class="header-container">
            <h3>Clientes</h3>
            <p>Lista de clientes cadastrados</p>
        </div>

        <div class="containercards">
            <div class="card card-total">
                <h3>Clientes cadastrados</h3>
                <p class="numero"><?= (int)$totalClientes ?></p>
            </div>

            <div class="card card-fechados">
                <h3>Clientes que fecharam</h3>
                <p class="numero"><?= (int)$totalFechados ?></p>
            </div>

            <div class="card card-nao-fechados">
                <h3>Clientes que não fecharam</h3>
                <p class="numero"><?= (int)$totalNaoFechados ?></p>
            </div>
        </div>

        <div class="container-body mt-4 p-3">
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="filtro_nome" class="form-label">Pesquisar por nome</label>
                    <input type="text" id="filtro_nome" class="form-control" placeholder="Digite o nome do cliente">
                </div>
                <div class="col-md-4">
                    <label for="filtro_uf" class="form-label">UF</label>
                    <select id="filtro_uf" class="form-control">
                        <option value="">Todas</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filtro_cidade" class="form-label">Cidade</label>
                    <select id="filtro_cidade" class="form-control">
                        <option value="">Todas</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-striped align-middle" id="clientesTable">
                    <thead>
                        <tr>
                            <th>RazÃ£o Social</th>
                            <th>Contato</th>
                            <th>Cidade/UF</th>
                            <th class="text-end">AÃ§Ãµes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clientes as $c) : ?>
                            <tr data-id="<?= (int)$c['ID'] ?>"
                                data-razao="<?= e($c['RAZAO_SOCIAL']) ?>"
                                data-uf="<?= e($c['UF']) ?>"
                                data-cidade="<?= e($c['CIDADE']) ?>">
                                <td class="col-razao"><?= e($c['RAZAO_SOCIAL']) ?></td>
                                <td class="col-contato">
                                    <?= e($c['CEL_TEL']) ?><br>
                                    <small><?= e($c['EMAIL']) ?></small>
                                </td>
                                <td class="col-cidade-uf"><?= e($c['CIDADE']) ?>/<?= e($c['UF']) ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary btn-edit"
                                        data-id="<?= (int)$c['ID'] ?>"
                                        data-origem="<?= (int)($c['ORIGEM'] ?? 0) ?>"
                                        data-origemcanal="<?= (int)($c['ORIGEM_CANAL'] ?? 0) ?>"
                                        data-razao="<?= e($c['RAZAO_SOCIAL']) ?>"
                                        data-fantasia="<?= e($c['NOME_FANTASIA']) ?>"
                                        data-telefone="<?= e($c['CEL_TEL']) ?>"
                                        data-email="<?= e($c['EMAIL']) ?>"
                                        data-cpfcnpj="<?= e($c['CPF_CNPJ']) ?>"
                                        data-cep="<?= e($c['CEP']) ?>"
                                        data-logradouro="<?= e($c['LOGRADOURO']) ?>"
                                        data-numero="<?= e($c['NUMERO']) ?>"
                                        data-bairro="<?= e($c['BAIRRO']) ?>"
                                        data-uf="<?= e($c['UF']) ?>"
                                        data-cidade="<?= e($c['CIDADE']) ?>"
                                        data-representante="<?= e($c['REPRESENTANTE']) ?>"
                                        data-cargo="<?= (int)($c['CARGO'] ?? 0) ?>"
                                        data-parecer="<?= e($c['PARECER']) ?>">
                                        <i class="bi bi-pencil-square"></i> Editar
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditarCliente" tabindex="-1" aria-labelledby="modalEditarClienteLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarClienteLabel">Editar Cliente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarCliente">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="edit_origem" class="form-label">Origem</label>
                                <select class="form-control" name="origem" id="edit_origem">
                                    <option value="0">Selecione</option>
                                    <option value="1">Google ADS</option>
                                    <option value="2">IndicaÃ§Ã£o / Carteira</option>
                                    <option value="3">Aditivo / MudanÃ§a Escopo</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_origemcanal" class="form-label">Origem Canal</label>
                                <select class="form-control" name="origemcanal" id="edit_origemcanal">
                                    <option value="0">Selecione</option>
                                    <option value="1">Telefone</option>
                                    <option value="2">WhatsApp</option>
                                    <option value="3">E-mail</option>
                                    <option value="4">FormulÃ¡rio</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_razao" class="form-label">RazÃ£o Social</label>
                                <input type="text" name="razao" id="edit_razao" class="form-control">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="edit_fantasia" class="form-label">Nome Fantasia</label>
                                <input type="text" name="fantasia" id="edit_fantasia" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_telefone" class="form-label">Telefone</label>
                                <input type="text" name="telefone" id="edit_telefone" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_email" class="form-label">E-mail</label>
                                <input type="email" name="email" id="edit_email" class="form-control">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="edit_cpfcnpj" class="form-label">CPF/CNPJ</label>
                                <input type="text" name="cpfcnpj" id="edit_cpfcnpj" class="form-control">
                            </div>
                        </div>

                        <div class="row">
                            <h6>EndereÃ§o</h6>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="edit_cep" class="form-label">CEP</label>
                                <input type="text" name="cep" id="edit_cep" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_logradouro" class="form-label">Logradouro</label>
                                <input type="text" name="logradouro" id="edit_logradouro" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_numero" class="form-label">NÃºmero</label>
                                <input type="text" name="numero" id="edit_numero" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="edit_bairro" class="form-label">Bairro</label>
                                <input type="text" name="bairro" id="edit_bairro" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_uf" class="form-label">UF</label>
                                <input type="text" name="uf" id="edit_uf" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_cidade" class="form-label">Cidade</label>
                                <input type="text" name="cidade" id="edit_cidade" class="form-control">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="edit_representante" class="form-label">Representante</label>
                                <input type="text" name="representante" id="edit_representante" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_cargo" class="form-label">Cargo</label>
                                <select name="cargo" id="edit_cargo" class="form-control">
                                    <option value="0">Selecione</option>
                                    <option value="1">ProprietÃ¡rio</option>
                                    <option value="2">Engenheiro</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="edit_parecer" class="form-label">Parecer</label>
                                <textarea name="parecer" id="edit_parecer" class="form-control" rows="4"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnSalvarEdicao">Salvar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
        const modalEl = document.getElementById('modalEditarCliente');
        const modalEditar = new bootstrap.Modal(modalEl);

        function normalizeText(value) {
            return (value || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }

        function buildSelectOptions(selectEl, values) {
            const current = selectEl.value;
            selectEl.innerHTML = '<option value=\"\">Todas</option>';
            values.forEach(v => {
                const opt = document.createElement('option');
                opt.value = v;
                opt.textContent = v;
                selectEl.appendChild(opt);
            });
            selectEl.value = current;
        }

        function aplicarFiltros() {
            const termo = normalizeText(document.getElementById('filtro_nome').value);
            const uf = document.getElementById('filtro_uf').value;
            const cidade = document.getElementById('filtro_cidade').value;

            $('#clientesTable tbody tr').each(function() {
                const $tr = $(this);
                const razao = normalizeText($tr.data('razao'));
                const rowUf = $tr.data('uf') || '';
                const rowCidade = $tr.data('cidade') || '';

                const matchNome = !termo || razao.includes(termo);
                const matchUf = !uf || rowUf === uf;
                const matchCidade = !cidade || rowCidade === cidade;

                $tr.toggle(matchNome && matchUf && matchCidade);
            });
        }

        function carregarFiltros() {
            const ufs = new Set();
            const cidades = new Set();

            $('#clientesTable tbody tr').each(function() {
                const $tr = $(this);
                const uf = ($tr.data('uf') || '').toString().trim();
                const cidade = ($tr.data('cidade') || '').toString().trim();
                if (uf) ufs.add(uf);
                if (cidade) cidades.add(cidade);
            });

            buildSelectOptions(document.getElementById('filtro_uf'), Array.from(ufs).sort());
            buildSelectOptions(document.getElementById('filtro_cidade'), Array.from(cidades).sort());
        }

        document.getElementById('filtro_nome').addEventListener('input', aplicarFiltros);
        document.getElementById('filtro_uf').addEventListener('change', aplicarFiltros);
        document.getElementById('filtro_cidade').addEventListener('change', aplicarFiltros);

        document.addEventListener('DOMContentLoaded', function() {
            carregarFiltros();
        });

        $(document).on('click', '.btn-edit', function() {
            const btn = $(this);
            $('#edit_id').val(btn.data('id'));
            $('#edit_origem').val(btn.data('origem'));
            $('#edit_origemcanal').val(btn.data('origemcanal'));
            $('#edit_razao').val(btn.data('razao'));
            $('#edit_fantasia').val(btn.data('fantasia'));
            $('#edit_telefone').val(btn.data('telefone'));
            $('#edit_email').val(btn.data('email'));
            $('#edit_cpfcnpj').val(btn.data('cpfcnpj'));
            $('#edit_cep').val(btn.data('cep'));
            $('#edit_logradouro').val(btn.data('logradouro'));
            $('#edit_numero').val(btn.data('numero'));
            $('#edit_bairro').val(btn.data('bairro'));
            $('#edit_uf').val(btn.data('uf'));
            $('#edit_cidade').val(btn.data('cidade'));
            $('#edit_representante').val(btn.data('representante'));
            $('#edit_cargo').val(btn.data('cargo'));
            $('#edit_parecer').val(btn.data('parecer'));

            modalEditar.show();
        });

        $('#btnSalvarEdicao').on('click', function() {
            const dataForm = $('#formEditarCliente').serialize();

            Swal.fire({
                title: 'Salvando...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: '../ajax/editarCliente.php',
                type: 'POST',
                data: dataForm,
                dataType: 'json',
                success: function(res) {
                    if (res && res.status) {
                        const id = $('#edit_id').val();
                        const razao = $('#edit_razao').val();
                        const telefone = $('#edit_telefone').val();
                        const email = $('#edit_email').val();
                        const cidade = $('#edit_cidade').val();
                        const uf = $('#edit_uf').val();

                        const row = $('#clientesTable tbody tr[data-id=\"' + id + '\"]');
                        row.find('.col-razao').text(razao);
                        row.find('.col-contato').html(telefone + '<br><small>' + email + '</small>');
                        row.find('.col-cidade-uf').text(cidade + '/' + uf);

                        row.find('.btn-edit')
                            .data('origem', $('#edit_origem').val())
                            .data('origemcanal', $('#edit_origemcanal').val())
                            .data('razao', razao)
                            .data('fantasia', $('#edit_fantasia').val())
                            .data('telefone', telefone)
                            .data('email', email)
                            .data('cpfcnpj', $('#edit_cpfcnpj').val())
                            .data('cep', $('#edit_cep').val())
                            .data('logradouro', $('#edit_logradouro').val())
                            .data('numero', $('#edit_numero').val())
                            .data('bairro', $('#edit_bairro').val())
                            .data('uf', uf)
                            .data('cidade', cidade)
                            .data('representante', $('#edit_representante').val())
                            .data('cargo', $('#edit_cargo').val())
                            .data('parecer', $('#edit_parecer').val());

                        Swal.fire({
                            icon: 'success',
                            title: 'Sucesso!',
                            text: res.msg || 'Cliente atualizado com sucesso!'
                        });
                        modalEditar.hide();
                        aplicarFiltros();
                    } else {
                        Swal.fire('Erro', (res && res.msg) ? res.msg : 'Erro ao atualizar cliente', 'error');
                    }
                },
                error: function() {
                    Swal.fire('Erro', 'Falha ao comunicar com o servidor', 'error');
                }
            });
        });
    </script>
</body>

</html>









