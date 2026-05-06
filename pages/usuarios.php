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
    <title>Usuários</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

</head>

<body>
    <?php include_once(ROOT_PATH . '/inc/menu.php') ?>

    <?php
    $usuarios = [];
    $stmt = $mysqli->prepare("SELECT id, nome, tipo_user FROM users ORDER BY nome ASC");
    if ($stmt && $stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $usuarios[] = $row;
        }
        $stmt->close();
    }

    function tipoUserLabel($tipo)
    {
        switch ((int)$tipo) {
            case 1:
                return 'Vendedor';
            case 2:
                return 'Operacional';
            case 3:
                return 'Comercial';
            case 4:
                return 'Administrador';
            default:
                return 'Não definido';
        }
    }
    ?>

    <div class="container mt-5">
        <div class="header-container">
            <h3>Usuários</h3>
            <p>Lista de usuários cadastrados</p>
        </div>

        <div class="container-body mt-4 p-3">
            <div class="table-responsive">
                <table class="table table-striped align-middle" id="usuariosTable">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Tipo</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u) : ?>
                            <tr data-id="<?= (int)$u['id'] ?>">
                                <td class="col-nome"><?= htmlspecialchars($u['nome']) ?></td>
                                <td class="col-tipo" data-tipo="<?= (int)$u['tipo_user'] ?>"><?= tipoUserLabel($u['tipo_user']) ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary btn-edit"
                                        data-id="<?= (int)$u['id'] ?>"
                                        data-nome="<?= htmlspecialchars($u['nome']) ?>"
                                        data-tipo="<?= (int)$u['tipo_user'] ?>">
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

    <div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-labelledby="modalEditarUsuarioLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarUsuarioLabel">Editar Usuário</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarUsuario">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_nome" class="form-label">Nome</label>
                            <input type="text" name="nome" id="edit_nome" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_tipo" class="form-label">Perfil</label>
                            <select class="form-control" name="tipoUser" id="edit_tipo" required>
                                <option value="1">Vendedor</option>
                                <option value="2">Operacional</option>
                                <option value="3">Comercial</option>
                                <option value="4">Administrador</option>
                            </select>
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
        const modalEl = document.getElementById('modalEditarUsuario');
        const modalEditar = new bootstrap.Modal(modalEl);

        function labelTipo(tipo) {
            switch (parseInt(tipo, 10)) {
                case 1:
                    return 'Vendedor';
                case 2:
                    return 'Operacional';
                case 3:
                    return 'Comercial';
                case 4:
                    return 'Administrador';
                default:
                    return 'Não definido';
            }
        }

        $(document).on('click', '.btn-edit', function() {
            const id = $(this).data('id');
            const nome = $(this).data('nome');
            const tipo = $(this).data('tipo');

            $('#edit_id').val(id);
            $('#edit_nome').val(nome);
            $('#edit_tipo').val(tipo);

            modalEditar.show();
        });

        $('#btnSalvarEdicao').on('click', function() {
            const dataForm = $('#formEditarUsuario').serialize();

            Swal.fire({
                title: 'Salvando...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: '../ajax/editarUsuario.php',
                type: 'POST',
                data: dataForm,
                dataType: 'json',
                success: function(res) {
                    if (res && res.status) {
                        const id = $('#edit_id').val();
                        const nome = $('#edit_nome').val();
                        const tipo = $('#edit_tipo').val();

                        const row = $('#usuariosTable tbody tr[data-id="' + id + '"]');
                        row.find('.col-nome').text(nome);
                        row.find('.col-tipo').text(labelTipo(tipo)).attr('data-tipo', tipo);

                        row.find('.btn-edit')
                            .data('nome', nome)
                            .data('tipo', tipo);

                        Swal.fire({
                            icon: 'success',
                            title: 'Sucesso!',
                            text: res.msg || 'Usuário atualizado com sucesso!'
                        });
                        modalEditar.hide();
                    } else {
                        Swal.fire('Erro', (res && res.msg) ? res.msg : 'Erro ao atualizar usuário', 'error');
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