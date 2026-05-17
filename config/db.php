<?php
/* config/db.php */

// 1. Configuración de Base de Datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'Tienda-cucei'); // Asegúrate que este sea el nombre real de tu BD en phpMyAdmin
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_CHARSET', 'utf8mb4');

// 2. URL Base (IMPORTANTE)
// Cambia '/mi_tienda/' si tu carpeta tiene otro nombre.
define('BASE_URL', '/tienda-cucei/'); 

// 3. Configuración de Correo (SMTP)
// Por favor, rellena estos campos con los datos de tu servidor SMTP (ej. Mailtrap o Gmail)
define('SMTP_HOST', 'sandbox.smtp.mailtrap.io');
define('SMTP_USER', 'ebe08d95a5d009');
define('SMTP_PASS', 'ec4314ffc6157c');
define('SMTP_PORT', 2525);
define('SMTP_FROM_EMAIL', 'no-reply@marquetacucei.com');
define('SMTP_FROM_NAME', 'Marqueta CUCEI');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (\PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>