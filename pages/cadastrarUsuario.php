<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';

?>


<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Usuário</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

</head>

<body>
    <?php include_once(ROOT_PATH . '/inc/menu.php') ?>


    <div class="container mt-5">
        <div class="header-container">
            <h3>Cadastrar Usuário</h3>
            <p>Preencha as informações abaixo </p>
        </div>

        <div class="container-body mt-5 p-3">
            <form id="formUser" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-4">
                        <label for="nome">Nome<span style="color:red">*</span> :</label>
                        <input type="text" name="nome" class="form-control mt-2" required>
                    </div>
                    <div class="col-md-4">
                        <label for="email">E-mail<span style="color:red">*</span> :</label>
                        <input type="email" name="email" id="email" class="form-control mt-2" required>
                    </div>
                    <div class="col-md-4">
                        <label for="celular">Celular/Telefone: </label>
                        <input type="tel" name="telefone" id="telefone" class="form-control mt-2" placeholder="(00) 00000-0000" maxlength="15">
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-md-4">
                        <label for="tipoUser">Perfil: </label>
                        <select class="form-control mt-2" name="tipoUser" id="origem">
                            <option value="">Selecione um perfil</option>
                            <option value="1">Vendedor</option>
                            <option value="2">Operacional</option>
                            <option value="3">Comercial</option>
                            <option value="4">Administrador</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="pass">Senha<span style="color:red">*</span> :</label>
                        <input type="password" name="pass" id="pass" class="form-control mt-2" required>
                    </div>
                    <div class="col-md-4">
                        <label for="passconfirm">Confirmar senha<span style="color:red">*</span> : </label>
                        <input type="password" name="passconfirm" id="passconfirm" class="form-control mt-2" required>
                    </div>
                </div>
                <div class="row mt-4">
                    <button class="btn btn-primary" type="button" onclick="submitForm()">Salvar</button>
                </div>
            </form>
        </div>
    </div>



    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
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

        function submitForm() {
            var form = document.getElementById('formUser')
            var dataForm = new FormData(form)

            $.ajax({
                url: '../ajax/cadastrarUsuario.php',
                type: 'POST',
                data: dataForm,
                dataType: 'json',
                processData: false,
                contentType: false,
                success: function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sucesso!',
                        text: "Usuario cadastrado com sucesso!",
                    });

                    setTimeout(function() {
                        window.location = './cockpitcaptacao.php';
                    }, 3000)
                }
            })
        }
    </script>
</body>

</html>