<?php
require_once "config/database.php";
require_once "includes/auth.php";
requiereLogin();

$usuario = usuarioActual();
$mensaje = "";
$error = "";

$puedeGestionar = esAdministrador() || esGerente();
$puedeSoloActualizar = esMiembro();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    try {
        if ($accion === "crear" && $puedeGestionar) {
            $titulo = trim($_POST["titulo"]);
            $descripcion = trim($_POST["descripcion"]);
            $estado = $_POST["estado"];
            $usuario_id = intval($_POST["usuario_id"]);

            $stmt = $pdo->prepare("INSERT INTO tareas (titulo, descripcion, estado, usuario_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$titulo, $descripcion, $estado, $usuario_id]);
            $mensaje = "Tarea creada y asignada correctamente.";
        }

        if ($accion === "editar" && $puedeGestionar) {
            $id = intval($_POST["id"]);
            $titulo = trim($_POST["titulo"]);
            $descripcion = trim($_POST["descripcion"]);
            $estado = $_POST["estado"];
            $usuario_id = intval($_POST["usuario_id"]);

            $stmt = $pdo->prepare("UPDATE tareas SET titulo = ?, descripcion = ?, estado = ?, usuario_id = ? WHERE id = ?");
            $stmt->execute([$titulo, $descripcion, $estado, $usuario_id, $id]);
            $mensaje = "Tarea actualizada correctamente.";
        }

        if ($accion === "eliminar" && $puedeGestionar) {
            $id = intval($_POST["id"]);
            $stmt = $pdo->prepare("DELETE FROM tareas WHERE id = ?");
            $stmt->execute([$id]);
            $mensaje = "Tarea eliminada correctamente.";
        }

        if ($accion === "actualizar_estado" && $puedeSoloActualizar) {
            $id = intval($_POST["id"]);
            $estado = $_POST["estado"];

            $stmt = $pdo->prepare("UPDATE tareas SET estado = ? WHERE id = ? AND usuario_id = ?");
            $stmt->execute([$estado, $id, $usuario["id"]]);

            if ($stmt->rowCount() > 0) {
                $mensaje = "Estado actualizado correctamente.";
            } else {
                $error = "No tienes permiso para modificar esta tarea.";
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$estadosPermitidos = ["Pendiente", "En proceso", "Completado"];

$stmtMiembros = $pdo->prepare("SELECT u.id, u.nombre, u.email
                               FROM usuarios u
                               INNER JOIN roles r ON u.rol_id = r.rol_id
                               WHERE r.rol_nombre = 'Miembro del equipo'
                               ORDER BY u.nombre");
$stmtMiembros->execute();
$miembros = $stmtMiembros->fetchAll();

if ($puedeGestionar) {
    $stmtTareas = $pdo->query("SELECT t.*, u.nombre AS responsable, u.email AS email_responsable
                               FROM tareas t
                               INNER JOIN usuarios u ON t.usuario_id = u.id
                               ORDER BY t.id DESC");
} else {
    $stmtTareas = $pdo->prepare("SELECT t.*, u.nombre AS responsable, u.email AS email_responsable
                                 FROM tareas t
                                 INNER JOIN usuarios u ON t.usuario_id = u.id
                                 WHERE t.usuario_id = ?
                                 ORDER BY t.id DESC");
    $stmtTareas->execute([$usuario["id"]]);
}
$tareas = $stmtTareas->fetchAll();

include "includes/header.php";
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 fw-bold">Gestión de tareas</h1>
        <?php if ($puedeGestionar): ?>
            <p class="text-muted mb-0">Puedes crear, editar, eliminar y asignar tareas al equipo.</p>
        <?php else: ?>
            <p class="text-muted mb-0">Puedes ver tus tareas asignadas y cambiar su estado.</p>
        <?php endif; ?>
    </div>
    <?php if ($puedeGestionar): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrearTarea">Nueva tarea</button>
    <?php endif; ?>
</div>

<?php if ($mensaje): ?><div class="alert alert-success"><?= htmlspecialchars($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card shadow-sm border-0">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-primary">
                <tr>
                    <th>ID</th>
                    <th>Título</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Responsable</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($tareas) === 0): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">No hay tareas disponibles.</td>
                </tr>
                <?php endif; ?>

                <?php foreach ($tareas as $t): ?>
                <tr>
                    <td><?= $t["id"] ?></td>
                    <td><?= htmlspecialchars($t["titulo"]) ?></td>
                    <td><?= htmlspecialchars($t["descripcion"]) ?></td>
                    <td>
                        <?php
                        $badge = "bg-secondary";
                        if ($t["estado"] === "Pendiente") $badge = "bg-warning text-dark";
                        if ($t["estado"] === "En proceso") $badge = "bg-info text-dark";
                        if ($t["estado"] === "Completado") $badge = "bg-success";
                        ?>
                        <span class="badge <?= $badge ?>"><?= htmlspecialchars($t["estado"]) ?></span>
                    </td>
                    <td>
                        <?= htmlspecialchars($t["responsable"]) ?><br>
                        <small class="text-muted"><?= htmlspecialchars($t["email_responsable"]) ?></small>
                    </td>
                    <td class="text-end">
                        <?php if ($puedeGestionar): ?>
                            <button class="btn btn-warning btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditarTarea<?= $t["id"] ?>">Editar</button>

                            <form method="POST" class="d-inline form-eliminar">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= $t["id"] ?>">
                                <button class="btn btn-danger btn-sm">Eliminar</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" class="d-flex gap-2 justify-content-end">
                                <input type="hidden" name="accion" value="actualizar_estado">
                                <input type="hidden" name="id" value="<?= $t["id"] ?>">
                                <select name="estado" class="form-select form-select-sm estado-select">
                                    <?php foreach ($estadosPermitidos as $estado): ?>
                                        <option value="<?= $estado ?>" <?= $estado === $t["estado"] ? "selected" : "" ?>><?= $estado ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-success btn-sm">Guardar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>

                <?php if ($puedeGestionar): ?>
                <div class="modal fade" id="modalEditarTarea<?= $t["id"] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header bg-warning">
                                <h5 class="modal-title">Editar tarea</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="accion" value="editar">
                                <input type="hidden" name="id" value="<?= $t["id"] ?>">

                                <div class="mb-3">
                                    <label class="form-label">Título</label>
                                    <input type="text" name="titulo" class="form-control" maxlength="50" required value="<?= htmlspecialchars($t["titulo"]) ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Descripción</label>
                                    <textarea name="descripcion" class="form-control" maxlength="300" rows="3"><?= htmlspecialchars($t["descripcion"]) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Estado</label>
                                    <select name="estado" class="form-select" required>
                                        <?php foreach ($estadosPermitidos as $estado): ?>
                                            <option value="<?= $estado ?>" <?= $estado === $t["estado"] ? "selected" : "" ?>><?= $estado ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Asignar a miembro</label>
                                    <select name="usuario_id" class="form-select" required>
                                        <?php foreach ($miembros as $m): ?>
                                            <option value="<?= $m["id"] ?>" <?= $m["id"] == $t["usuario_id"] ? "selected" : "" ?>>
                                                <?= htmlspecialchars($m["nombre"]) ?> - <?= htmlspecialchars($m["email"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-warning">Guardar cambios</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($puedeGestionar): ?>
<div class="modal fade" id="modalCrearTarea" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Crear tarea</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="accion" value="crear">

                <div class="mb-3">
                    <label class="form-label">Título</label>
                    <input type="text" name="titulo" class="form-control" maxlength="50" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Descripción</label>
                    <textarea name="descripcion" class="form-control" maxlength="300" rows="3"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-select" required>
                        <?php foreach ($estadosPermitidos as $estado): ?>
                            <option value="<?= $estado ?>"><?= $estado ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Asignar a miembro</label>
                    <select name="usuario_id" class="form-select" required>
                        <?php foreach ($miembros as $m): ?>
                            <option value="<?= $m["id"] ?>"><?= htmlspecialchars($m["nombre"]) ?> - <?= htmlspecialchars($m["email"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (count($miembros) === 0): ?>
                        <div class="text-danger small mt-2">Primero crea un usuario con rol Miembro del equipo.</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" <?= count($miembros) === 0 ? "disabled" : "" ?>>Crear tarea</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include "includes/footer.php"; ?>
