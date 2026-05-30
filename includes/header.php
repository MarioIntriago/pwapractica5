<?php
require_once __DIR__ . "/auth.php";
$usuarioSesion = usuarioActual();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema de Gestión de Tareas</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="public/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">Tareas por Equipos</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuPrincipal">
            <?php if ($usuarioSesion): ?>
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Inicio</a></li>
                <li class="nav-item"><a class="nav-link" href="tareas.php">Tareas</a></li>
                <?php if ($usuarioSesion["rol_nombre"] === "Administrador"): ?>
                <li class="nav-item"><a class="nav-link" href="usuarios.php">Usuarios</a></li>
                <?php endif; ?>
            </ul>
            <span class="navbar-text text-white me-3">
                <?= htmlspecialchars($usuarioSesion["nombre"]) ?> | <?= htmlspecialchars($usuarioSesion["rol_nombre"]) ?>
            </span>
            <a href="logout.php" class="btn btn-light btn-sm">Cerrar sesión</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container py-4">
