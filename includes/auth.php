<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function estaLogueado() {
    return isset($_SESSION["usuario"]);
}

function usuarioActual() {
    return $_SESSION["usuario"] ?? null;
}

function requiereLogin() {
    if (!estaLogueado()) {
        header("Location: index.php");
        exit;
    }
}

function requiereRol($rolesPermitidos) {
    requiereLogin();
    $usuario = usuarioActual();
    if (!in_array($usuario["rol_nombre"], $rolesPermitidos)) {
        header("Location: dashboard.php?error=sin_permiso");
        exit;
    }
}

function esAdministrador() {
    $usuario = usuarioActual();
    return $usuario && $usuario["rol_nombre"] === "Administrador";
}

function esGerente() {
    $usuario = usuarioActual();
    return $usuario && $usuario["rol_nombre"] === "Gerente de proyecto";
}

function esMiembro() {
    $usuario = usuarioActual();
    return $usuario && $usuario["rol_nombre"] === "Miembro del equipo";
}
?>
