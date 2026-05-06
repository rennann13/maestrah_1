<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../connection.php';

$sql = "SELECT * FROM materiais ORDER BY nome ASC";
$result = $mysqli->query($sql);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materiais</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>

<body>
    <?php include_once(ROOT_PATH . '/inc/menu.php') ?>

    <div class="container py-5">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card shadow p-4">
                    <h4 class="card-title mb-4">Cadastrar Material</h4>
                    <form id="formMaterial">
                        <div class="mb-2">
                            <label for="material_nome" class="form-label">Nome</label>
                            <input type="text" id="material_nome" name="nome" class="form-control" placeholder="Nome" required>
                        </div>
                        <div class="mb-2">
                            <label for="material_descricao" class="form-label">Descrição</label>
                            <textarea id="material_descricao" name="descricao" class="form-control" placeholder="Descrição"></textarea>
                        </div>
                        <div class="mb-2">
                            <label for="material_unidade" class="form-label">Unidade</label>
                            <input type="text" id="material_unidade" name="unidade" class="form-control" placeholder="Unidade (kg, litro, m²)" required>
                        </div>
                        <div class="mb-2">
                            <label for="material_preco_unitario" class="form-label">Preço unitário</label>
                            <input type="text" id="material_preco_unitario" name="preco_unitario" class="form-control" placeholder="R$ 0,00" required>
                        </div>
                        <div class="mb-2">
                            <label for="material_estoque_atual" class="form-label">Estoque atual</label>
                            <input type="number" step="0.01" id="material_estoque_atual" name="estoque_atual" class="form-control" placeholder="Estoque atual" value="0">
                        </div>
                        <div class="mb-2">
                            <label for="material_estoque_minimo" class="form-label">Estoque mínimo</label>
                            <input type="number" step="0.01" id="material_estoque_minimo" name="estoque_minimo" class="form-control" placeholder="Estoque mínimo" value="0">
                        </div>
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="ativo" id="ativoMaterial" checked><label class="form-check-label" for="ativoMaterial">Ativo</label></div>
                        <button type="button" onclick="cadastrarMaterial()" class="btn btn-primary w-100">Salvar</button>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow p-4">
                    <h4 class="card-title mb-4">Lista de Materiais</h4>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Unidade</th>
                                    <th>Estoque</th>
                                    <th>Preço</th>
                                    <th>Ativo</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabelaMateriais">
                                <?php while ($row = $result->fetch_assoc()) : ?>
                                    <tr data-id="<?= $row['id'] ?>" data-descricao="<?= htmlspecialchars($row['descricao'], ENT_QUOTES) ?>" data-ativo="<?= $row['ativo'] ? 1 : 0 ?>" data-estoque-minimo="<?= $row['estoque_minimo'] ?>">
                                        <td class="nome"><?= htmlspecialchars($row['nome']) ?></td>
                                        <td class="unidade"><?= htmlspecialchars($row['unidade']) ?></td>
                                        <td class="estoque"><?= htmlspecialchars($row['estoque_atual']) ?></td>
                                        <td class="preco"><?= number_format($row['preco_unitario'], 2, ',', '.') ?></td>
                                        <td class="ativo"><?= $row['ativo'] ? 'Sim' : 'Não' ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary me-1" onclick="abrirModalEditarMaterial(this)">Editar</button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deletarMaterial(<?= $row['id'] ?>)">Deletar</button>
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

    <div class="modal fade" id="modalEditarMaterial" tabindex="-1" aria-labelledby="modalEditarMaterialLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarMaterialLabel">Editar Material</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarMaterial">
                        <input type="hidden" name="id" id="edit_material_id">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="edit_material_nome" class="form-label">Nome</label>
                                <input type="text" name="nome" id="edit_material_nome" class="form-control" placeholder="Nome" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_material_unidade" class="form-label">Unidade</label>
                                <input type="text" name="unidade" id="edit_material_unidade" class="form-control" placeholder="Unidade" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_material_preco_unitario" class="form-label">Preço unitário</label>
                                <input type="text" step="0.01" name="preco_unitario" id="edit_material_preco_unitario" class="form-control" placeholder="R$ 0,00" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_material_estoque_atual" class="form-label">Estoque atual</label>
                                <input type="number" step="0.01" name="estoque_atual" id="edit_material_estoque_atual" class="form-control" placeholder="Estoque atual" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_material_estoque_minimo" class="form-label">Estoque mínimo</label>
                                <input type="number" step="0.01" name="estoque_minimo" id="edit_material_estoque_minimo" class="form-control" placeholder="Estoque mínimo" required>
                            </div>
                            <div class="col-12">
                                <label for="edit_material_descricao" class="form-label">Descrição</label>
                                <textarea name="descricao" id="edit_material_descricao" class="form-control" rows="2" placeholder="Descrição"></textarea>
                            </div>
                            <div class="col-md-6 form-check"><input class="form-check-input" type="checkbox" name="ativo" id="edit_material_ativo"><label class="form-check-label" for="edit_material_ativo">Ativo</label></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="atualizarMaterial()">Salvar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
        const modalMaterial = new bootstrap.Modal(document.getElementById('modalEditarMaterial'));

        function cadastrarMaterial() {
            const data = new FormData($('#formMaterial')[0]);
            data.set('preco_unitario', getPrecoLimpo('#material_preco_unitario'));
            data.set('ativo', $('#ativoMaterial')[0].checked ? 1 : 0);
            Swal.fire({ title: 'Salvando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            $.ajax({
                url: '../ajax/ajaxCadastraMaterial.php',
                type: 'POST',
                data: data,
                processData: false,
                contentType: false,
                dataType: 'json',
                success(resp) {
                    if (resp.status) location.reload(); else Swal.fire('Erro', resp.msg || 'Erro ao cadastrar', 'error');
                },
                error() { Swal.fire('Erro', 'Falha no servidor', 'error'); }
            });
        }

        function deletarMaterial(id) {
            Swal.fire({ title: 'Confirmar exclusão?', text: 'Esta ação não pode ser desfeita.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Sim, excluir' }).then((result) => {
                if (!result.isConfirmed) return;
                Swal.fire({ title: 'Excluindo...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                $.ajax({
                    url: '../ajax/ajaxDeletaMaterial.php?id=' + id,
                    type: 'GET', dataType: 'json',
                    success(resp) { if (resp.status) location.reload(); else Swal.fire('Erro', resp.msg || 'Erro ao excluir', 'error'); },
                    error() { Swal.fire('Erro', 'Falha no servidor', 'error'); }
                });
            });
        }

        function abrirModalEditarMaterial(button) {
            const row = $(button).closest('tr');
            $('#edit_material_id').val(row.data('id'));
            $('#edit_material_nome').val(row.find('.nome').text());
            $('#edit_material_unidade').val(row.find('.unidade').text());
            $('#edit_material_estoque_atual').val(row.find('.estoque').text());
            $('#edit_material_estoque_minimo').val(row.data('estoque_minimo') || '');
            $('#edit_material_preco_unitario').val(formatarDinheiro(row.find('.preco').text()));
            $('#edit_material_descricao').val(row.data('descricao'));
            $('#edit_material_ativo').prop('checked', row.data('ativo') == 1);
            modalMaterial.show();
        }

        function atualizarMaterial() {
            const data = $('#formEditarMaterial').serializeArray();
            const params = {};
            data.forEach(item => params[item.name] = item.value);
            params.preco_unitario = getPrecoLimpo('#edit_material_preco_unitario');
            params.ativo = $('#edit_material_ativo').is(':checked') ? 1 : 0;
            Swal.fire({ title: 'Atualizando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            $.ajax({
                url: '../ajax/ajaxAtualizarMaterial.php',
                type: 'POST',
                data: params,
                dataType: 'json',
                success(resp) { if (resp.status) { Swal.fire('Sucesso', resp.msg || 'Atualizado com sucesso', 'success'); modalMaterial.hide(); location.reload(); } else { Swal.fire('Erro', resp.msg || 'Erro ao atualizar', 'error'); } },
                error() { Swal.fire('Erro', 'Falha no servidor', 'error'); }
            });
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

        $('#material_preco_unitario, #edit_material_preco_unitario').on('input', function () {
            const digits = getSomenteNumeros(this.value);
            this.value = digits;
        });

        $('#material_preco_unitario, #edit_material_preco_unitario').on('focus', function () {
            const digits = getSomenteNumeros(this.value);
            this.value = digits;
        });

        $('#material_preco_unitario, #edit_material_preco_unitario').on('blur', function () {
            const digits = getSomenteNumeros(this.value);
            this.value = formatarDinheiro(digits);
            const normalized = normalizarDinheiro(this.value);
            this.dataset.raw = normalized;
        });

        function getPrecoLimpo(selector) {
            const value = $(selector).val();
            return normalizarDinheiro(value);
        }
    </script>
</body>

</html>