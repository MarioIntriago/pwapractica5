<?php
require_once "config/database.php";
require_once "includes/auth.php";
requiereRol(["Administrador"]);

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    try {
        if ($accion === "crear") {
            $nombre = trim($_POST["nombre"]);
            $email = trim($_POST["email"]);
            $password = password_hash($_POST["password"], PASSWORD_DEFAULT);
            $rol_id = intval($_POST["rol_id"]);

            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, `contraseña`, rol_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nombre, $email, $password, $rol_id]);
            $mensaje = "Usuario creado correctamente.";
        }

        if ($accion === "editar") {
            $id = intval($_POST["id"]);
            $nombre = trim($_POST["nombre"]);
            $email = trim($_POST["email"]);
            $rol_id = intval($_POST["rol_id"]);
            $password = $_POST["password"] ?? "";

            if ($password !== "") {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, `contraseña` = ?, rol_id = ? WHERE id = ?");
                $stmt->execute([$nombre, $email, $passwordHash, $rol_id, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, rol_id = ? WHERE id = ?");
                $stmt->execute([$nombre, $email, $rol_id, $id]);
            }

            if ($_SESSION["usuario"]["id"] == $id) {
                $_SESSION["usuario"]["nombre"] = $nombre;
                $_SESSION["usuario"]["email"] = $email;
                $stmtRol = $pdo->prepare("SELECT rol_nombre FROM roles WHERE rol_id = ?");
                $stmtRol->execute([$rol_id]);
                $_SESSION["usuario"]["rol_nombre"] = $stmtRol->fetch()["rol_nombre"];
            }

            $mensaje = "Usuario actualizado correctamente.";
        }

        if ($accion === "eliminar") {
            $id = intval($_POST["id"]);

            if ($_SESSION["usuario"]["id"] == $id) {
                $error = "No puedes eliminar el usuario con el que estás conectado.";
            } else {
                $stmtTareas = $pdo->prepare("SELECT COUNT(*) AS total FROM tareas WHERE usuario_id = ?");
                $stmtTareas->execute([$id]);
                $totalTareas = $stmtTareas->fetch()["total"];

                if ($totalTareas > 0) {
                    $error = "No se puede eliminar el usuario porque tiene tareas asignadas.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
                    $stmt->execute([$id]);
                    $mensaje = "Usuario eliminado correctamente.";
                }
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$roles = $pdo->query("SELECT * FROM roles ORDER BY rol_id")->fetchAll();

$stmtUsuarios = $pdo->query("SELECT u.id, u.nombre, u.email, r.rol_id, r.rol_nombre
                             FROM usuarios u
                             INNER JOIN roles r ON u.rol_id = r.rol_id
                             ORDER BY u.id DESC");
$usuarios = $stmtUsuarios->fetchAll();

include "includes/header.php";
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold">Gestión de usuarios</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">Nuevo usuario</button>
</div>

<?php if ($mensaje): ?><div class="alert alert-success"><?= htmlspecialchars($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card shadow-sm border-0">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-primary">
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><?= $u["id"] ?></td>
                    <td><?= htmlspecialchars($u["nombre"]) ?></td>
                    <td><?= htmlspecialchars($u["email"]) ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($u["rol_nombre"]) ?></span></td>
                    <td class="text-end">
                        <button class="btn btn-warning btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditarUsuario<?= $u["id"] ?>">Editar</button>

                        <form method="POST" class="d-inline form-eliminar">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= $u["id"] ?>">
                            <button class="btn btn-danger btn-sm">Eliminar</button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="modalEditarUsuario<?= $u["id"] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header bg-warning">
                                <h5 class="modal-title">Editar usuario</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="accion" value="editar">
                                <input type="hidden" name="id" value="<?= $u["id"] ?>">

                                <div class="mb-3">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" name="nombre" class="form-control" required maxlength="50" value="<?= htmlspecialchars($u["nombre"]) ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" required maxlength="100" value="<?= htmlspecialchars($u["email"]) ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nueva contraseña</label>
                                    <input type="password" name="password" class="form-control" placeholder="Dejar vacío para no cambiar">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Rol</label>
                                    <select name="rol_id" class="form-select" required>
                                        <?php foreach ($roles as $rol): ?>
                                            <option value="<?= $rol["rol_id"] ?>" <?= $rol["rol_id"] == $u["rol_id"] ? "selected" : "" ?>>
                                                <?= htmlspecialchars($rol["rol_nombre"]) ?>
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
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalCrearUsuario" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Crear usuario</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="accion" value="crear">
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="nombre" class="form-control" maxlength="50" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control" required minlength="4">
                </div>
                <div class="mb-3">
                    <label class="form-label">Rol</label>
                    <select name="rol_id" class="form-select" required>
                        <?php foreach ($roles as $rol): ?>
                            <option value="<?= $rol["rol_id"] ?>"><?= htmlspecialchars($rol["rol_nombre"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary">Crear usuario</button>
            </div>
        </form>
    </div>
</div>

<?php include "includes/footer.php"; ?>
