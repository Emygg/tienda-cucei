<?php
require_once __DIR__ . '/../includes/functions.php';
$pedido_id = $_GET['pedido'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Procesando pago</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/styles.css">
</head>
<body class="payment-loading">
    <div class="card payment-loading__card border-0">
        <img src="https://upload.wikimedia.org/wikipedia/commons/b/b5/PayPal.svg" alt="PayPal" height="36" class="mb-4">
        <div class="spinner-border text-primary mb-4" role="status" aria-hidden="true"></div>
        <h1 class="h5 fw-bold">Conectando con el banco...</h1>
        <p class="text-muted small mb-0">No cierres esta ventana. Estamos validando tu pago.</p>
    </div>
    <script>
        setTimeout(function() {
            window.location.href = "exito.php?folio=<?php echo $pedido_id; ?>";
        }, 2500);
    </script>
</body>
</html>
