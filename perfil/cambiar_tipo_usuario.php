<?php
// perfil/cambiar_tipo_usuario.php — Cambio seguro de modo comprador / vendedor

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in()) {
    redirect('auth/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('perfil/mis_pedidos.php');
}

$nuevo_tipo = $_POST['tipo_usuario'] ?? '';
$permitidos = ['comprador', 'vendedor'];

if (!in_array($nuevo_tipo, $permitidos, true)) {
    setMsg('danger', 'Tipo de perfil no válido.');
    redirect('perfil/mis_pedidos.php');
}

$user_id = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT id, rol, tipo_usuario FROM clientes WHERE id = :id AND eliminado = 0 LIMIT 1');
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch();

if (!$user) {
    setMsg('danger', 'Usuario no encontrado.');
    redirect('auth/logout.php');
}

if ($user['rol'] === 'admin') {
    setMsg('warning', 'Las cuentas de administrador no cambian de modo desde el perfil.');
    redirect('admin/dashboard.php');
}

if ($nuevo_tipo === ($user['tipo_usuario'] ?? 'comprador')) {
    redirect('perfil/mis_pedidos.php');
}

try {
    $upd = $pdo->prepare(
        "UPDATE clientes SET tipo_usuario = :tipo, rol = :rol WHERE id = :id AND rol != 'admin'"
    );
    $upd->execute([
        'tipo' => $nuevo_tipo,
        'rol' => $nuevo_tipo,
        'id' => $user_id,
    ]);

    $user['tipo_usuario'] = $nuevo_tipo;
    $user['rol'] = $nuevo_tipo;
    sync_session_user_role($user);

    if ($nuevo_tipo === 'vendedor') {
        setMsg('success', 'Perfil de vendedor activado. Ya puedes publicar y gestionar ventas.');
        redirect('vendedor/dashboard.php');
    }

    setMsg('success', 'Modo comprador activado. Puedes seguir comprando en el catálogo.');
    redirect('perfil/mis_pedidos.php');
} catch (PDOException $e) {
    setMsg('danger', 'No se pudo actualizar el perfil. Verifica que ejecutaste la migración SQL.');
    redirect('perfil/mis_pedidos.php');
}
