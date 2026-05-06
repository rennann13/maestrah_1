<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';

require('../connection.php');

$sql = "SELECT * FROM revestimentos";

$result = $mysqli->query($sql);

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Bootstrap</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <style>
        body {
            background: linear-gradient(135deg, #eef2f7, #dfe9f3);
        }

        .card {
            border: none;
            border-radius: 16px;
        }

        .card-title {
            font-weight: bold;
        }

        .table thead {
            background-color: #f1f3f5;
        }

        .btn-primary {
            border-radius: 10px;
        }

        input {
            border-radius: 10px !important;
        }
    </style>
</head>

<body>

    <?php include_once(ROOT_PATH . '/inc/menu.php') ?>

    <div class="container py-5">
        <div class="row g-4">

            <!-- FORM -->
            <div class="col-md-4">
                <div class="card shadow p-4">
                    <h4 class="card-title mb-4">Cadastrar Revestimento</h4>

                    <form id="form">
                        <div class="mb-3">
                            <input type="text" id="nome" name="nome" class="form-control" placeholder="Nome" required>
                        </div>

                        <div class="mb-3">
                            <input type="cod" id="cod" name="cod" class="form-control" placeholder="Código" required>
                        </div>

                        <div class="mb-3">
                            <input type="text" id="valor" name="valor" class="form-control" placeholder="Valor m²" required>
                        </div>

                        <button type="button" onclick="cadastrarRevestimento()" class="btn btn-primary w-100">Salvar</button>
                    </form>
                </div>
            </div>

            <!-- TABLE -->
            <div class="col-md-8">
                <div class="card shadow p-4">
                    <h4 class="card-title mb-4">Lista de Revestimentos</h4>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Código</th>
                                    <th>Valor m²</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela">
                                <?php
                                while ($row = $result->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo $row['NOME'] ?></td>
                                        <td><?php echo $row['COD'] ?></td>
                                        <td><?php echo 'R$ ' . number_format($row['VALOR'], 2, ',', '.');?></td>
                                        <td><button class="btn btn-danger" onclick="deletarRevestimento(<?php echo $row['ID'] ?>)"><i class="bi bi-trash"></i></button></td>
                                    </tr>
                                <?php }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
        function cadastrarRevestimento() {
            var form = document.getElementById('form')
            var dataForm = new FormData(form)

            $.ajax({
                url: '../ajax/ajaxCadastraRevestimento.php',
                type: 'POST',
                data: dataForm,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    Swal.fire({
                        title: 'Cadastrando...',
                        text: 'Por favor aguarde',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                },
                success: function(resp) {
                    if (resp.status) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Sucesso!',
                            text: "Revestimento cadastrado com sucesso!",
                            confirmButtonText: 'Salvar'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                location.reload();
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erro',
                            text: resp.msg || 'Erro ao cadastrar'
                        });
                    }
                }
            })
        }

        function deletarRevestimento(id){
            $.ajax({
                url: '../ajax/ajaxDeletaRevestimento.php?id=' + id,
                type: 'GET',
                beforeSend: function(){
                    Swal.fire({
                        title: 'Excluindo...',
                        text: 'Por favor aguarde',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                },
                success: function(resp) {
                    if (resp.status) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Sucesso!',
                            text: "Revestimento deletado com sucesso!",
                            confirmButtonText: 'Ok'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                location.reload();
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erro',
                            text: resp.msg || 'Erro ao deletar'
                        });
                    }
                }
            })
        }
    </script>

    <script>
        const input = document.getElementById('valor');

        input.addEventListener('input', function(e) {
            let valor = e.target.value;

            // Remove tudo que não é número
            valor = valor.replace(/\D/g, '');

            // Converte para número e divide por 100 (centavos)
            valor = (valor / 100).toFixed(2) + '';

            // Troca ponto por vírgula
            valor = valor.replace('.', ',');

            // Adiciona separador de milhar
            valor = valor.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

            // Adiciona R$
            valor = 'R$ ' + valor;

            e.target.value = valor;
        });
    </script>

</body>

</html>