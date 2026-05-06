<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../connection.php';

$sql = "SELECT * FROM acessorios ORDER BY nome ASC";
$result = $mysqli->query($sql);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acessórios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>

<body>
    <?php include_once(ROOT_PATH . '/inc/menu.php') ?>

    <div class="container py-5">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card shadow p-4">
                    <h4 class="card-title mb-4">Cadastrar Acessório</h4>
                    <form id="formAcessorio">
                        <div class="mb-2">
                            <label for="nome" class="form-label">Nome</label>
                            <input type="text" id="nome" name="nome" class="form-control" placeholder="Nome" required>
                        </div>
                        <div class="mb-2">
                            <label for="descricao" class="form-label">Descrição</label>
                            <textarea id="descricao" name="descricao" class="form-control" placeholder="Descrição"></textarea>
                        </div>
                        <div class="mb-2">
                            <label for="tipo" class="form-label">Tipo</label>
                            <input type="text" id="tipo" name="tipo" class="form-control" placeholder="Tipo (ferramenta, EPI, consumível)">
                        </div>
                        <div class="mb-2">
                            <label for="unidade" class="form-label">Unidade</label>
                            <input type="text" id="unidade" name="unidade" class="form-control" placeholder="Unidade (unidade, par, rolo)">
                        </div>
                        <div class="mb-2">
                            <label for="preco_unitario" class="form-label">Preço unitário</label>
                            <input type="text" id="preco_unitario" name="preco_unitario" class="form-control" placeholder="R$ 0,00">
                        </div>
                        <div class="mb-2">
                            <label for="estoque_atual" class="form-label">Estoque atual</label>
                            <input type="number" id="estoque_atual" name="estoque_atual" class="form-control" placeholder="Estoque atual" value="0">
                        </div>
                        <div class="mb-2">
                            <label for="estoque_minimo" class="form-label">Estoque mínimo</label>
                            <input type="number" id="estoque_minimo" name="estoque_minimo" class="form-control" placeholder="Estoque mínimo" value="0">
                        </div>
                        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="reutilizavel" id="reutilizavel"><label class="form-check-label" for="reutilizavel">Reutilizável</label></div>
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="ativo" id="ativo" checked><label class="form-check-label" for="ativo">Ativo</label></div>
                        <button type="button" onclick="cadastrarAcessorio()" class="btn btn-primary w-100">Salvar</button>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow p-4">
                    <h4 class="card-title mb-4">Lista de Acessórios</h4>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Tipo</th>
                                    <th>Unidade</th>
                                    <th>Estoque</th>
                                    <th>Preço</th>
                                    <th>Ativo</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabelaAcessorios">
                                <?php while ($row = $result->fetch_assoc()) : ?>
                                    <tr data-id="<?= $row['id'] ?>"
                                        data-descricao="<?= htmlspecialchars($row['descricao'], ENT_QUOTES) ?>"
                                        data-reutilizavel="<?= $row['reutilizavel'] ? 1 : 0 ?>"
                                        data-ativo="<?= $row['ativo'] ? 1 : 0 ?>">
                                        <td class="nome"><?= htmlspecialchars($row['nome']) ?></td>
                                        <td class="tipo"><?= htmlspecialchars($row['tipo']) ?></td>
                                        <td class="unidade"><?= htmlspecialchars($row['unidade']) ?></td>
                                        <td class="estoque"><?= htmlspecialchars($row['estoque_atual']) ?></td>
                                        <td class="preco"><?= number_format($row['preco_unitario'], 2, ',', '.') ?></td>
                                        <td class="ativo"><?= $row['ativo'] ? 'Sim' : 'Não' ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary me-1" onclick="abrirModalEditarAcessorio(this)">Editar</button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deletarAcessorio(<?= $row['id'] ?>)">Deletar</button>
                                        </td>
                                    </tr>
                                <?php endwhile ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditarAcessorio" tabindex="-1" aria-labelledby="modalEditarAcessorioLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarAcessorioLabel">Editar Acessório</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarAcessorio">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="edit_nome" class="form-label">Nome</label>
                                <input type="text" name="nome" id="edit_nome" class="form-control" placeholder="Nome" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_tipo" class="form-label">Tipo</label>
                                <input type="text" name="tipo" id="edit_tipo" class="form-control" placeholder="Tipo">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_unidade" class="form-label">Unidade</label>
                                <input type="text" name="unidade" id="edit_unidade" class="form-control" placeholder="Unidade">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_preco_unitario" class="form-label">Preço unitário</label>
                                <input type="text" name="preco_unitario" id="edit_preco_unitario" class="form-control" placeholder="R$ 0,00">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_estoque_atual" class="form-label">Estoque atual</label>
                                <input type="number" name="estoque_atual" id="edit_estoque_atual" class="form-control" placeholder="Estoque atual">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_estoque_minimo" class="form-label">Estoque mínimo</label>
                                <input type="number" name="estoque_minimo" id="edit_estoque_minimo" class="form-control" placeholder="Estoque mínimo">
                            </div>
                            <div class="col-12">
                                <label for="edit_descricao" class="form-label">Descrição</label>
                                <textarea name="descricao" id="edit_descricao" class="form-control" rows="2" placeholder="Descrição"></textarea>
                            </div>
                            <div class="col-md-6 form-check"><input class="form-check-input" type="checkbox" name="reutilizavel" id="edit_reutilizavel"><label class="form-check-label" for="edit_reutilizavel">Reutilizável</label></div>
                            <div class="col-md-6 form-check"><input class="form-check-input" type="checkbox" name="ativo" id="edit_ativo"><label class="form-check-label" for="edit_ativo">Ativo</label></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="atualizarAcessorio()">Salvar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
        const modalAcessorio = new bootstrap.Modal(document.getElementById('modalEditarAcessorio'));

        function deletarAcessorio(id) {            Swal.fire({
                title: 'Confirmar exclusão?',
                text: 'Esta ação não pode ser desfeita.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sim, excluir'
            }).then((result) => {
                if (!result.isConfirmed) return;

                Swal.fire({ title: 'Excluindo...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

                $.ajax({
                    url: '../ajax/ajaxDeletaAcessorio.php?id=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success(resp) {
                        if (resp.status) location.reload();
                        else Swal.fire('Erro', resp.msg || 'Erro ao excluir', 'error');
                    },
                    error() { Swal.fire('Erro', 'Falha no servidor', 'error'); }
                });
            });
        }

        function abrirModalEditarAcessorio(button) {
            const row = $(button).closest('tr');
            const id = row.data('id');
            $('#edit_id').val(id);
            $('#edit_nome').val(row.find('.nome').text());
            $('#edit_tipo').val(row.find('.tipo').text());
            $('#edit_unidade').val(row.find('.unidade').text());
            $('#edit_estoque_atual').val(row.find('.estoque').text());
            $('#edit_preco_unitario').val(formatarDinheiro(row.find('.preco').text()));
            $('#edit_descricao').val(row.data('descricao'));
            $('#edit_reutilizavel').prop('checked', row.data('reutilizavel') == 1);
            $('#edit_ativo').prop('checked', row.data('ativo') == 1);
            modalAcessorio.show();
        }

        function formatarDinheiro(valor) {
            let v = String(valor || '');
            v = v.replace(/\D/g, '');
            if (v === '') return '';
            const n = parseInt(v, 10);
            const cents = String(n % 100).padStart(2, '0');
            let intPart = String(Math.floor(n / 100));
            if (intPart === '') intPart = '0';
            intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return 'R$ ' + intPart + ',' + cents;
        }

        function normalizarDinheiro(valor) {
            let v = String(valor || '');
            v = v.replace(/[^0-9,\.]/g, '');
            v = v.replace(/\./g, '');
            v = v.replace(',', '.');
            return v;
        }

        function getSomenteNumeros(valor) {
            return String(valor || '').replace(/\D/g, '');
        }

        $('#preco_unitario, #edit_preco_unitario').on('input', function () {
            const digits = getSomenteNumeros(this.value);
            this.value = digits;
        });

        $('#preco_unitario, #edit_preco_unitario').on('focus', function () {
            const digits = getSomenteNumeros(this.value);
            this.value = digits;
        });

        $('#preco_unitario, #edit_preco_unitario').on('blur', function () {
            const digits = getSomenteNumeros(this.value);
            this.value = formatarDinheiro(digits);
            const normalized = normalizarDinheiro(this.value);
            this.dataset.raw = normalized;
        });

        $('#formAcessorio, #formEditarAcessorio').on('submit', function (e) {
            e.preventDefault();
        });

        // Remove máscara para envio
        function getPrecoLimpo(selector) {
            const value = $(selector).val();
            return normalizarDinheiro(value);
        }

        // Override to send normalized value prior to AJAX
        function cadastrarAcessorio() {
            const data = new FormData($('#formAcessorio')[0]);
            data.set('preco_unitario', getPrecoLimpo('#preco_unitario'));
            data.set('reutilizavel', $('#reutilizavel')[0].checked ? 1 : 0);
            data.set('ativo', $('#ativo')[0].checked ? 1 : 0);

            Swal.fire({ title: 'Salvando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            $.ajax({
                url: '../ajax/ajaxCadastraAcessorio.php',
                type: 'POST',
                data: data,
                processData: false,
                contentType: false,
                dataType: 'json',
                success(resp) {
                    if (resp.status) location.reload();
                    else Swal.fire('Erro', resp.msg || 'Erro ao cadastrar', 'error');
                },
                error() { Swal.fire('Erro', 'Falha no servidor', 'error'); }
            });
        }

        function atualizarAcessorio() {
            const data = $('#formEditarAcessorio').serializeArray();
            const m = {};
            data.forEach(item => m[item.name] = item.value);
            m.preco_unitario = getPrecoLimpo('#edit_preco_unitario');
            m.reutilizavel = $('#edit_reutilizavel').is(':checked') ? 1 : 0;
            m.ativo = $('#edit_ativo').is(':checked') ? 1 : 0;

            Swal.fire({ title: 'Atualizando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            $.ajax({
                url: '../ajax/ajaxAtualizarAcessorio.php',
                type: 'POST',
                data: m,
                dataType: 'json',
                success(resp) {
                    if (resp.status) {
                        Swal.fire('Sucesso', resp.msg || 'Atualizado com sucesso', 'success');
                        modalAcessorio.hide();
                        location.reload();
                    } else {
                        Swal.fire('Erro', resp.msg || 'Erro ao atualizar', 'error');
                    }
                },
                error() { Swal.fire('Erro', 'Falha no servidor', 'error'); }
            });
        }
    </script>
</body>

</html>