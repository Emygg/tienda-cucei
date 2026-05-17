<?php
// auth/registro.php

// 1. CARGA DE DEPENDENCIAS (Antes de cualquier HTML)
// Cargamos la BD y funciones manualmente aquí para procesar la lógica primero
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar si ya hay sesión
if (is_logged_in()) {
    redirect('index.php');
}

// 2. PROCESAR REGISTRO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $pass1 = $_POST['password'] ?? '';
    $pass2 = $_POST['confirm_password'] ?? '';
    $rol = $_POST['rol'] ?? 'comprador';

    $errores = [];

    // Validaciones
    if (strpos($correo, '@alumnos.udg.mx') === false) {
        $errores[] = "Debes usar un correo institucional (@alumnos.udg.mx).";
    }
    if ($pass1 !== $pass2) {
        $errores[] = "Las contraseñas no coinciden.";
    }
    if (strlen($pass1) < 6) {
        $errores[] = "La contraseña debe tener al menos 6 caracteres.";
    }

    // Verificar duplicados
    try {
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE correo = :c");
        $stmt->execute(['c' => $correo]);
        if ($stmt->rowCount() > 0) {
            $errores[] = "Este correo ya está registrado.";
        }
    } catch (PDOException $e) {
        $errores[] = "Error de conexión: " . $e->getMessage();
    }

    // Si no hay errores, insertar
    if (empty($errores)) {
        // Encriptar contraseña
        $hash = password_hash($pass1, PASSWORD_DEFAULT);

        try {
            $sql = "INSERT INTO clientes (nombre, apellidos, correo, password, rol) VALUES (:nom, :ape, :cor, :pass, :rol)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'nom' => $nombre,
                'ape' => $apellidos,
                'cor' => $correo,
                'pass' => $hash,
                'rol' => $rol
            ]);

            setMsg('success', 'Cuenta creada con éxito. ¡Inicia sesión!');
            
            // REDIRECCIÓN: Ahora funcionará porque no hemos impreso HTML aún
            redirect('auth/login.php');

        } catch (PDOException $e) {
            setMsg('danger', 'Error en base de datos: ' . $e->getMessage());
        }
    } else {
        // Cargar errores en el sistema de mensajes para mostrarlos abajo
        foreach ($errores as $error) {
            setMsg('danger', $error);
        }
    }
}

// 3. CARGAR VISTA (Ahora sí cargamos el HTML)
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap my-3 my-md-4">
    <div class="card auth-card shadow border-0">
        <div class="auth-card__header">
            <div class="mb-2 opacity-75"><i class="fas fa-user-plus fa-2x"></i></div>
            <h2 class="mb-1">Crear cuenta</h2>
            <p class="mb-0 small opacity-90">Únete a la comunidad Marqueta CUCEI</p>
        </div>

        <div class="auth-card__body">
            <form method="POST" action="registro.php" class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="nombre">Nombre</label>
                    <input type="text" name="nombre" id="nombre" class="form-control" required value="<?php echo e($_POST['nombre'] ?? ''); ?>">
                </div>

                <div class="col-sm-6">
                    <label class="form-label" for="apellidos">Apellidos</label>
                    <input type="text" name="apellidos" id="apellidos" class="form-control" required value="<?php echo e($_POST['apellidos'] ?? ''); ?>">
                </div>

                <div class="col-12">
                    <label class="form-label" for="correo">Correo institucional</label>
                    <div class="input-group input-group-icon">
                        <span class="input-group-text"><i class="fas fa-graduation-cap" aria-hidden="true"></i></span>
                        <input type="email" name="correo" id="correo" class="form-control" placeholder="codigo@alumnos.udg.mx" required value="<?php echo e($_POST['correo'] ?? ''); ?>">
                    </div>
                    <div class="form-text text-primary small mt-1"><i class="fas fa-info-circle me-1" aria-hidden="true"></i>Solo correos @alumnos.udg.mx</div>
                </div>

                <div class="col-sm-6">
                    <label class="form-label" for="password">Contraseña</label>
                    <input type="password" name="password" id="password" class="form-control" required minlength="6" autocomplete="new-password">
                </div>

                <div class="col-sm-6">
                    <label class="form-label" for="confirm_password">Confirmar contraseña</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required autocomplete="new-password">
                </div>

                <div class="col-12">
                    <span class="form-label d-block">Tipo de cuenta</span>
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <label class="role-option d-flex align-items-center gap-2 mb-0">
                            <input class="form-check-input flex-shrink-0" type="radio" name="rol" id="rol1" value="comprador" checked>
                            <span><i class="fas fa-shopping-bag text-primary me-1" aria-hidden="true"></i> Comprador</span>
                        </label>
                        <label class="role-option d-flex align-items-center gap-2 mb-0">
                            <input class="form-check-input flex-shrink-0" type="radio" name="rol" id="rol2" value="vendedor" <?php echo (($_POST['rol'] ?? '') === 'vendedor') ? 'checked' : ''; ?>>
                            <span><i class="fas fa-store text-primary me-1" aria-hidden="true"></i> Vendedor</span>
                        </label>
                    </div>
                </div>

                <div class="col-12 pt-2">
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
                        <i class="fas fa-user-check me-2" aria-hidden="true"></i>Registrarme
                    </button>
                </div>
            </form>

            <p class="text-center mt-4 mb-0 small text-muted">
                ¿Ya tienes cuenta?
                <a href="login.php" class="fw-bold text-primary text-decoration-none">Inicia sesión</a>
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
