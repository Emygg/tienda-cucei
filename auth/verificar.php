<?php
// auth/verificar.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    setMsg('danger', 'Token de verificación no proporcionado.');
    redirect('index.php');
}

try {
    // Buscar al usuario en la tabla temporal
    $stmt = $pdo->prepare("SELECT * FROM clientes_temp WHERE token_verificacion = :token LIMIT 1");
    $stmt->execute(['token' => $token]);
    $user_temp = $stmt->fetch();

    if ($user_temp) {
        // Iniciar transacción
        $pdo->beginTransaction();

        // Insertar en la tabla final 'clientes'
        $sql_insert = "INSERT INTO clientes (nombre, apellidos, correo, password, rol, tipo_usuario)
                       VALUES (:nom, :ape, :cor, :pass, :rol, :tipo)";
        $stmt_insert = $pdo->prepare($sql_insert);
        $stmt_insert->execute([
            'nom' => $user_temp['nombre'],
            'ape' => $user_temp['apellidos'],
            'cor' => $user_temp['correo'],
            'pass' => $user_temp['password'],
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

    } else {
        setMsg('danger', 'El enlace de verificación es inválido o ya ha sido utilizado.');
        redirect('index.php');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setMsg('danger', 'Error en base de datos: ' . $e->getMessage());
    redirect('index.php');
}
?>
