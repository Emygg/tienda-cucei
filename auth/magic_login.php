<?php
// auth/magic_login.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar si ya hay sesión
if (is_logged_in()) {
    redirect('index.php');
}

$token = $_GET['token'] ?? '';

if (empty($token)) {
    setMsg('danger', 'Token de acceso no proporcionado.');
    redirect('login.php');
}

try {
    // 1. Buscar token en la base de datos
    $stmt = $pdo->prepare("
        SELECT lt.*, c.nombre, c.rol, c.tipo_usuario 
        FROM login_tokens lt 
        JOIN clientes c ON lt.cliente_id = c.id 
        WHERE lt.token = :token AND lt.usado = FALSE 
        LIMIT 1
    ");
    $stmt->execute(['token' => $token]);
    $token_data = $stmt->fetch();

    if ($token_data) {
        // 2. Verificar expiración
        $ahora = new DateTime();
        $expiracion = new DateTime($token_data['expiracion']);
        
        if ($ahora > $expiracion) {
            setMsg('danger', 'El enlace mágico ha expirado. Por favor, solicita uno nuevo.');
            redirect('login.php');
            exit;
        }

        // 3. Iniciar sesión del usuario
        $_SESSION['user_id'] = $token_data['cliente_id'];
        $_SESSION['user_nombre'] = $token_data['nombre'];
        
        // Sincronizar roles
        $user_simulado = [
            'id' => $token_data['cliente_id'],
            'tipo_usuario' => $token_data['tipo_usuario'],
            'rol' => $token_data['rol']
        ];
        sync_session_user_role($user_simulado);

        // 4. Marcar token como usado
        $upd = $pdo->prepare("UPDATE login_tokens SET usado = TRUE WHERE id = :id");
        $upd->execute(['id' => $token_data['id']]);

        setMsg('success', '¡Bienvenido de nuevo, ' . e($token_data['nombre']) . '!');

        // 5. Redireccionar según el rol
        $rol_activo = $_SESSION['user_rol'];
        if ($rol_activo === 'vendedor') {
            redirect('vendedor/dashboard.php');
        } elseif ($rol_activo === 'admin') {
            redirect('admin/dashboard.php');
        } else {
            redirect('index.php');
        }

    } else {
        setMsg('danger', 'El enlace mágico es inválido o ya ha sido utilizado.');
        redirect('login.php');
    }
} catch (PDOException $e) {
    setMsg('danger', 'Error de conexión: ' . $e->getMessage());
    redirect('login.php');
}
?>
