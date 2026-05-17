<?php
// auth/login.php
require_once __DIR__ . '/../includes/header.php';

// Si ya está logueado, redirigir al inicio o panel
if (is_logged_in()) {
    redirect('index.php');
}

// PROCESAR FORMULARIO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    if (empty($correo)) {
        setMsg('danger', 'Por favor ingresa tu correo institucional.');
    } else {
        // 1. Buscar usuario por correo
        $stmt = $pdo->prepare("SELECT * FROM clientes WHERE correo = :correo AND eliminado = 0 LIMIT 1");
        $stmt->execute(['correo' => $correo]);
        $user = $stmt->fetch();

        if ($user) {
            // FASE 3.3: Generar Magic Link
            $token = bin2hex(random_bytes(32));
            $expiracion = date('Y-m-d H:i:s', strtotime('+15 minutes'));

            // Guardar token en BD
            $sql_token = "INSERT INTO login_tokens (cliente_id, token, expiracion) VALUES (:id, :token, :expira)";
            $stmt_token = $pdo->prepare($sql_token);
            $stmt_token->execute([
                'id' => $user['id'],
                'token' => $token,
                'expira' => $expiracion
            ]);

            // Enviar correo
            require_once __DIR__ . '/../includes/PHPMailer/src/Exception.php';
            require_once __DIR__ . '/../includes/PHPMailer/src/PHPMailer.php';
            require_once __DIR__ . '/../includes/PHPMailer/src/SMTP.php';

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USER;
                $mail->Password   = SMTP_PASS;
                $mail->Port       = SMTP_PORT;

                $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                $mail->addAddress($correo, $user['nombre']);

                $mail->isHTML(true);
                $mail->Subject = 'Tu Magic Link - Marqueta CUCEI';
                
                $link_magico = "http://" . $_SERVER['HTTP_HOST'] . BASE_URL . "auth/magic_login.php?token=" . $token;
                
                $mail->Body = "<h2>¡Hola " . e($user['nombre']) . "!</h2>
                               <p>Haz solicitado iniciar sesión en Marqueta CUCEI.</p>
                               <p>Haz clic en el siguiente enlace para entrar de forma segura (sin contraseñas):</p>
                               <p><a href='$link_magico' style='display:inline-block; padding:10px 20px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:5px;'>Entrar a Marqueta CUCEI</a></p>
                               <p>Este enlace <strong>expirará en 15 minutos</strong>.</p>";

                $mail->send();
                setMsg('success', 'Te hemos enviado un enlace mágico a tu correo. ¡Haz clic en él para iniciar sesión!');
                
            } catch (Exception $e) {
                setMsg('danger', "Error al enviar el correo: {$mail->ErrorInfo}");
            }
        } else {
            // Por seguridad, damos el mismo mensaje aunque el correo no exista
            setMsg('success', 'Si el correo existe en nuestro sistema, recibirás un enlace mágico.');
        }
    }
}
?>

<div class="row justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="col-md-5 col-lg-4">
        
        <div class="card shadow-lg border-0 rounded-4 animate__animated animate__fadeInUp">
            <div class="card-body p-5">
                
                <div class="text-center mb-4">
                    <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3 text-primary" style="width: 70px; height: 70px;">
                        <i class="fas fa-user-circle fa-3x"></i>
                    </div>
                    <h3 class="fw-bold text-dark">Iniciar Sesión</h3>
                    <p class="text-muted small">Ingresa a tu cuenta institucional</p>
                </div>

                <form method="POST" action="login.php">
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control rounded-3" id="correo" name="correo" placeholder="name@alumnos.udg.mx" required value="<?php echo e($_POST['correo'] ?? ''); ?>">
                        <label for="correo"><i class="fas fa-envelope me-2 text-muted"></i>Correo Institucional</label>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg rounded-pill shadow-sm">
                            Enviar Enlace Mágico <i class="fas fa-magic ms-2"></i>
                        </button>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <p class="small text-muted mb-0">¿No tienes cuenta?</p>
                    <a href="registro.php" class="fw-bold text-primary text-decoration-none">Regístrate aquí</a>
                </div>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>