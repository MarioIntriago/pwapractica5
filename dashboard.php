<?php
require_once "config/database.php";
require_once "includes/auth.php";
requiereLogin();

$usuario = usuarioActual();

$totalUsuarios = $pdo->query("SELECT COUNT(*) AS total FROM usuarios")->fetch()["total"];
$totalTareas = $pdo->query("SELECT COUNT(*) AS total FROM tareas")->fetch()["total"];

$stmtEstados = $pdo->query("SELECT estado, COUNT(*) AS total FROM tareas GROUP BY estado");
$estados = $stmtEstados->fetchAll();

include "includes/header.php";
?>

<?php if (isset($_GET["error"]) && $_GET["error"] === "sin_permiso"): ?>
<div class="alert alert-warning">No tienes permisos para acceder a esa sección.</div>
<?php endif; ?>

<div class="p-4 bg-white rounded shadow-sm mb-4">
    <h1 class="h3 fw-bold">Panel principal</h1>
    <p class="mb-0">Bienvenido, <?= htmlspecialchars($usuario["nombre"]) ?>. Tu rol es <strong><?= htmlspecialchars($usuario["rol_nombre"]) ?></strong>.</p>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card dashboard-card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title text-primary">Usuarios registrados</h5>
                <p class="display-6 fw-bold"><?= $totalUsuarios ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card dashboard-card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title text-success">Tareas registradas</h5>
                <p class="display-6 fw-bold"><?= $totalTareas ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card dashboard-card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title text-secondary">Permisos del rol</h5>
                <?php if ($usuario["rol_nombre"] === "Administrador"): ?>
                    <p>Crear, editar y eliminar usuarios. Ver y administrar tareas.</p>
                <?php elseif ($usuario["rol_nombre"] === "Gerente de proyecto"): ?>
                    <p>Crear, editar, eliminar y asignar tareas al equipo.</p>
                <?php else: ?>
                    <p>Ver sus tareas asignadas y actualizar su estado.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4 shadow-sm border-0">
    <div class="card-header bg-primary text-white">Resumen por estado</div>
    <div class="card-body">
        <?php if (count($estados) > 0): ?>
            <div class="row g-3">
                <?php foreach ($estados as $estado): ?>
                    <div class="col-md-4">
                        <div class="estado-box">
                            <span><?= htmlspecialchars($estado["estado"]) ?></span>
                            <strong><?= $estado["total"] ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted mb-0">No existen tareas registradas.</p>
        <?php endif; ?>
    </div>
</div>

<?php include "includes/footer.php"; ?>
