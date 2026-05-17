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
    $correo = trim($_POST['correo'] ?? '');
    // Cuenta única: todos inician como comprador
    $tipo_usuario = 'comprador';
    $rol = 'comprador';

    $errores = [];

    // Validaciones
    if (strpos($correo, '@alumnos.udg.mx') === false) {
        $errores[] = "Debes usar un correo institucional (@alumnos.udg.mx).";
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
        
        // Generar token único para el enlace (se mantiene por si acaso)
        $token = bin2hex(random_bytes(32));

        // FASE 3.2: Generar código de 6 caracteres alfanuméricos
        $caracteres = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $codigo_verificacion = substr(str_shuffle($caracteres), 0, 6);
        
        // Expiración en 15 minutos
        $expiracion = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        try {
            // FASE 3.1 y 3.2: Insertar en clientes_temp
            $sql = "INSERT INTO clientes_temp (nombre, apellidos, correo, rol, tipo_usuario, token_verificacion, codigo_verificacion, expiracion_codigo)
                    VALUES (:nom, :ape, :cor, :rol, :tipo, :token, :codigo, :expira)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'nom' => $nombre,
                'ape' => $apellidos,
                'cor' => $correo,
                'rol' => $rol,
                'tipo' => $tipo_usuario,
                'token' => $token,
                'codigo' => $codigo_verificacion,
                'expira' => $expiracion
            ]);

            // Enviar correo con PHPMailer
            require_once __DIR__ . '/../includes/PHPMailer/src/Exception.php';
            require_once __DIR__ . '/../includes/PHPMailer/src/PHPMailer.php';
            require_once __DIR__ . '/../includes/PHPMailer/src/SMTP.php';

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

            try {
                // Configuración del servidor
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USER;
                $mail->Password   = SMTP_PASS;
                $mail->Port       = SMTP_PORT;

                // Destinatarios
                $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                $mail->addAddress($correo, "$nombre $apellidos");

                // Contenido
                $mail->isHTML(true);
                $mail->Subject = 'Tu codigo de verificacion - Marqueta CUCEI';
                
                $mail->Body    = "<h2>¡Hola $nombre!</h2>
                                  <p>Gracias por registrarte en Marqueta CUCEI. Para activar tu cuenta, ingresa el siguiente código de verificación de 6 dígitos:</p>
                                  <h1 style='font-size: 32px; letter-spacing: 5px; color: #0d6efd; background: #f8f9fa; padding: 10px; text-align: center; border-radius: 5px;'>$codigo_verificacion</h1>
                                  <p>Este código <strong>expirará en 15 minutos</strong>.</p>
                                  <br><p>Si no solicitaste este registro, ignora este correo.</p>";

                $mail->send();
                
                setMsg('success', 'Cuenta creada. Por favor, revisa tu correo electrónico e ingresa el código para verificar tu cuenta.');
                
                // Redirigir a la pantalla de ingreso de código
                redirect('auth/verificar_codigo.php?correo=' . urlencode($correo));
                
            } catch (Exception $e) {
                setMsg('danger', "Registro guardado, pero el mensaje no se pudo enviar. Mailer Error: {$mail->ErrorInfo}");
            }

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

                <div class="col-12">
                    <div class="alert alert-light border small mb-0">
                        <i class="fas fa-info-circle text-primary me-2" aria-hidden="true"></i>
                        Tu cuenta se crea como <strong>comprador</strong>. Podrás activar el perfil de vendedor cuando quieras desde tu panel de perfil.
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
