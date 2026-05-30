<?php
require_once "config/database.php";
require_once "includes/auth.php";

if (estaLogueado()) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("SELECT u.id, u.nombre, u.email, u.`contraseña`, r.rol_nombre
                           FROM usuarios u
                           INNER JOIN roles r ON u.rol_id = r.rol_id
                           WHERE u.email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario) {
        $hashGuardado = $usuario["contraseña"];
        $passwordCorrecta = password_verify($password, $hashGuardado) || hash("sha256", $password) === $hashGuardado || $password === $hashGuardado;

        if ($passwordCorrecta) {
            unset($usuario["contraseña"]);
            $_SESSION["usuario"] = $usuario;
            header("Location: dashboard.php");
            exit;
        }
    }

    $error = "Correo o contraseña incorrectos.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Gestión de Tareas</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="public/css/style.css" rel="stylesheet">
</head>
<body class="login-bg">
<div class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card login-card shadow-lg">
        <div class="card-body p-4">
            <h1 class="h3 text-center mb-3 text-primary fw-bold">Gestión de Tareas</h1>
            <p class="text-center text-muted">Acceso de usuarios por roles</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label">Correo electrónico</label>
                    <input type="email" name="email" class="form-control" required placeholder="admin@demo.com">
                </div>
                <div class="mb-3">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control" required placeholder="123456">
                </div>
                <button class="btn btn-primary w-100">Ingresar</button>
            </form>

            <div class="mt-4 small bg-light rounded p-3">
                <strong>Usuarios de prueba:</strong><br>
                Admin: admin@demo.com / 123456<br>
                Gerente: gerente@demo.com / 123456<br>
                Miembro: miembro@demo.com / 123456
            </div>
        </div>
    </div>
</div>
</body>
</html>
