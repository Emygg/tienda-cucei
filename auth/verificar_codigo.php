<?php
// auth/verificar_codigo.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar si ya hay sesión
if (is_logged_in()) {
    redirect('index.php');
}

$correo = $_GET['correo'] ?? ($_POST['correo'] ?? '');

if (empty($correo)) {
    setMsg('danger', 'No se especificó un correo para verificar.');
    redirect('registro.php');
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo_ingresado = strtoupper(trim($_POST['codigo'] ?? ''));
    
    if (empty($codigo_ingresado) || strlen($codigo_ingresado) !== 6) {
        setMsg('danger', 'Por favor ingresa un código válido de 6 caracteres.');
    } else {
        try {
            // Buscar al usuario en la tabla temporal por correo y código
            $stmt = $pdo->prepare("SELECT * FROM clientes_temp WHERE correo = :correo AND codigo_verificacion = :codigo LIMIT 1");
            $stmt->execute(['correo' => $correo, 'codigo' => $codigo_ingresado]);
            $user_temp = $stmt->fetch();

            if ($user_temp) {
                // Verificar si expiró
                $ahora = new DateTime();
                $expiracion = new DateTime($user_temp['expiracion_codigo']);
                
                if ($ahora > $expiracion) {
                    setMsg('danger', 'El código de verificación ha expirado. Por favor, regístrate nuevamente.');
                    // Opcional: eliminar el registro expirado
                    $del = $pdo->prepare("DELETE FROM clientes_temp WHERE id = :id");
                    $del->execute(['id' => $user_temp['id']]);
                    redirect('registro.php');
                    exit;
                }

                // Iniciar transacción para mover a tabla final
                $pdo->beginTransaction();

                $sql_insert = "INSERT INTO clientes (nombre, apellidos, correo, rol, tipo_usuario)
                               VALUES (:nom, :ape, :cor, :rol, :tipo)";
                $stmt_insert = $pdo->prepare($sql_insert);
                $stmt_insert->execute([
                    'nom' => $user_temp['nombre'],
                    'ape' => $user_temp['apellidos'],
                    'cor' => $user_temp['correo'],
                    'rol' => $user_temp['rol'],
                    'tipo' => $user_temp['tipo_usuario']
                ]);

                // Eliminar de la tabla temporal
                $sql_delete = "DELETE FROM clientes_temp WHERE id = :id";
                $stmt_delete = $pdo->prepare($sql_delete);
                $stmt_delete->execute(['id' => $user_temp['id']]);

                // Confirmar transacción
                $pdo->commit();

                setMsg('success', '¡Cuenta verificada con éxito! Ya puedes iniciar sesión.');
                redirect('auth/login.php');
                exit;

            } else {
                setMsg('danger', 'El código ingresado es incorrecto.');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setMsg('danger', 'Error en base de datos: ' . $e->getMessage());
        }
    }
}

// Cargar Vista
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap my-3 my-md-4">
    <div class="card auth-card shadow border-0">
        <div class="auth-card__header">
            <div class="mb-2 opacity-75"><i class="fas fa-shield-alt fa-2x"></i></div>
            <h2 class="mb-1">Verifica tu cuenta</h2>
            <p class="mb-0 small opacity-90">Ingresa el código de 6 dígitos que enviamos a <strong><?php echo e($correo); ?></strong></p>
        </div>

        <div class="auth-card__body">
            <form method="POST" action="verificar_codigo.php">
                <input type="hidden" name="correo" value="<?php echo e($correo); ?>">
                
                <div class="mb-4">
                    <label class="form-label text-center d-block" for="codigo">Código de Verificación</label>
                    <input type="text" name="codigo" id="codigo" class="form-control form-control-lg text-center fw-bold" placeholder="EJ: A1B2C3" maxlength="6" style="letter-spacing: 5px; text-transform: uppercase;" required autofocus>
                    <div class="form-text text-center mt-2">El código expira en 15 minutos.</div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg fw-bold">
                        <i class="fas fa-check-circle me-2" aria-hidden="true"></i>Verificar Código
                    </button>
                </div>
            </form>
            
            <p class="text-center mt-4 mb-0 small text-muted">
                ¿No recibiste el código?
                <a href="registro.php" class="fw-bold text-primary text-decoration-none">Intenta registrarte de nuevo</a>
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
