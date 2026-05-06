<?php


require_once __DIR__ . '/../config.php';

?>

<style>
    nav {
        background-color: #001121;
        border-bottom: 1px solid #d9d3d3;
    }

    .linkNav {
        color: #ffffff;
    }
</style>

<nav class=" nav d-flex fixed-position ps-5 align-items-center ">
    <a href="<?php echo BASE_URL . '/index.php' ?>"><img src="<?= BASE_URL ?>/assets/images/logo.png" alt=""></a>
    <li class="nav-item dropdown">
        <p class="dropdown-toggle linkNav fw-semibold" href="#" id="navbarDropdownMenuLink" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            Cadastrar
        </p>
        <ul class="dropdown-menu" aria-labelledby="navbarDropdownMenuLink">
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/cadastrarLead.php">Lead</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/cadastrarCliente.php">Cliente</a></li>
        </ul>
    </li>
    <?php if ($_SESSION['tipo_user'] != 1) { ?>
        <li class="nav-item dropdown ms-5">
            <p class="dropdown-toggle linkNav fw-semibold" href="#" id="navbarDropdownMenuLinkCockpit" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                Cockpit
            </p>
            <ul class="dropdown-menu" aria-labelledby="navbarDropdownMenuLinkCockpit">
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/cockpitcaptacao.php">Cockpit de captação</a></li>
            </ul>
        </li>
        <li class="nav-item dropdown ms-5">
            <p class="dropdown-toggle linkNav fw-semibold" href="#" id="navbarDropdownMenuLinkAdmin" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                Gestão
            </p>
            <ul class="dropdown-menu" aria-labelledby="navbarDropdownMenuLinkAdmin">
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/cadastrarUsuario.php">Cadastrar Usuário</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/usuarios.php">Usuários</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/clientes.php">Clientes</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/acessorios.php">Acessórios</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/materiais.php">Materiais</a></li>
            </ul>
        </li>
    <?php } ?>
    <?php if ($_SESSION['tipo_user'] != 1) { ?>
        <li class="nav-item dropdown ms-5">
            <p class="dropdown-toggle linkNav fw-semibold" href="#" id="navbarDropdownMenuLinkCockpit" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                Administrador
            </p>
            <ul class="dropdown-menu" aria-labelledby="navbarDropdownMenuLinkCockpit">
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/revestimentos.php">Revestimentos</a></li>
            </ul>
        </li>
    <?php } ?>
    <li class="nav-item dropdown ms-5 ms-auto me-5">
        <p class=" linkNav fw-semibold" href="#" id="navbarDropdownMenuLinkAdmin" role="button" onclick="goOut('<?php echo BASE_URL . '/logout.php' ?>')">
            Sair <i class="bi bi-box-arrow-right"></i>
        </p>
    </li>
</nav>

<script>
    function goOut(caminho) {
        window.location.href = caminho
    }

    function goIndex(caminho) {
        window.location.href = caminho
    }
</script>

