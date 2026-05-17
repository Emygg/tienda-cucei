<?php
// carrito/exito.php
require_once __DIR__ . '/../includes/header.php';
$folio = $_GET['folio'] ?? '---';
?>

<div class="row justify-content-center py-4">
    <div class="col-md-7 col-lg-6">
        <div class="card text-center p-4 p-md-5">
            <div class="empty-state__icon text-success mb-3"><i class="fas fa-check-circle fa-4x" aria-hidden="true"></i></div>
            <h1 class="h3 fw-bold text-success mb-3">¡Gracias por tu compra!</h1>
            <p class="text-muted mb-4">Tu pedido fue registrado. El vendedor te contactará para la entrega en el punto acordado.</p>
            <div class="checkout-summary mb-4 mx-auto" style="max-width:280px">
                <p class="small text-muted mb-1">Folio</p>
                <p class="checkout-summary__total mb-0" style="font-size:1.25rem">#<?php echo e($folio); ?></p>
            </div>
            <div class="d-grid gap-2">
                <a href="<?php echo BASE_URL; ?>perfil/mis_pedidos.php" class="btn btn-outline-primary">Ver mis pedidos</a>
                <a href="<?php echo BASE_URL; ?>catalogo.php" class="btn btn-primary">Seguir comprando</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>