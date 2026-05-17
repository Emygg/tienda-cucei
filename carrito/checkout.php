<?php
// carrito/checkout.php
require_once __DIR__ . '/../includes/header.php';

// Verificar login
if (!is_logged_in()) {
    setMsg('warning', 'Debes iniciar sesión para completar tu compra.');
    redirect('auth/login.php');
}

// Verificar carrito vacío
if (empty($_SESSION['carrito'])) {
    redirect('carrito/ver_carrito.php');
}

// Recalcular total rápido para mostrar en el botón
$total = 0;
$ids = array_keys($_SESSION['carrito']);
$placeholders = str_repeat('?,', count($ids) - 1) . '?';
$stmt = $pdo->prepare("SELECT id, precio FROM productos WHERE id IN ($placeholders)");
$stmt->execute($ids);
while($row = $stmt->fetch()){
    $total += $row['precio'] * $_SESSION['carrito'][$row['id']];
}
?>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <header class="page-hero text-center mb-4">
            <h1 class="page-hero__title"><span class="text-gradient">Finalizar compra</span></h1>
            <p class="page-hero__subtitle">Confirma entrega y método de pago</p>
        </header>
        <div class="checkout-steps">
            <span class="checkout-step active"><span class="checkout-step__num">1</span> Entrega</span>
            <span class="checkout-step active"><span class="checkout-step__num">2</span> Pago</span>
        </div>
        <div class="checkout-summary mb-4">
            <p class="small text-muted mb-1">Total a pagar</p>
            <p class="checkout-summary__total mb-0">$<?php echo number_format($total, 2); ?></p>
        </div>
        <form action="finalizar.php" method="POST">
            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0 fw-bold">Datos de entrega</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="lugar_entrega">Lugar en CUCEI</label>
                        <select name="lugar_entrega" id="lugar_entrega" class="form-select" required>
                            <option value="Entrada Principal (Blvd. Marcelino)">Entrada Principal (Blvd. Marcelino)</option>
                            <option value="Entrada Olímpica">Entrada Olímpica</option>
                            <option value="Ciberjardín">Ciberjardín</option>
                            <option value="Rectoría">Rectoría</option>
                            <option value="Biblioteca">Biblioteca</option>
                            <option value="Módulos (Especificar en notas)">Módulos (Especificar en notas)</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="nota">Nota / horario</label>
                        <textarea name="nota" id="nota" class="form-control" rows="2" placeholder="Ej: Llevo playera roja, mesas del jardín..."></textarea>
                    </div>
                </div>
            </div>
            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0 fw-bold">Método de pago</h2></div>
                <div class="card-body">
                    <label class="payment-option d-block">
                        <input class="form-check-input" type="radio" name="metodo_pago" id="pago_efectivo" value="Efectivo" checked>
                        <span class="ms-2"><i class="fas fa-money-bill-wave text-success me-2"></i><strong>Efectivo contra entrega</strong><br><small class="text-muted">Pagas al recibir tu producto.</small></span>
                    </label>
                    <label class="payment-option d-block mb-0">
                        <input class="form-check-input" type="radio" name="metodo_pago" id="pago_paypal" value="PayPal">
                        <span class="ms-2 d-flex justify-content-between align-items-start w-100">
                            <span><i class="fab fa-paypal text-primary me-2"></i><strong>PayPal / tarjeta</strong><br><small class="text-muted">Pago seguro en línea.</small></span>
                            <span><i class="fab fa-cc-visa fa-lg text-secondary"></i> <i class="fab fa-cc-mastercard fa-lg text-secondary"></i></span>
                        </span>
                    </label>
                </div>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg py-3 fw-bold">
                    Confirmar pedido ($<?php echo number_format($total, 2); ?>)
                </button>
                <a href="ver_carrito.php" class="btn btn-link text-muted text-center">Volver al carrito</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>