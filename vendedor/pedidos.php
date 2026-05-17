<?php
// vendedor/pedidos.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in() || $_SESSION['user_rol'] !== 'vendedor') {
    redirect('index.php');
}

$id_vendedor = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['marcar_entregado_id'])) {
    $pedido_id = (int)$_POST['marcar_entregado_id'];
    $stmt = $pdo->prepare("UPDATE pedidos SET status = 3 WHERE id = :pid");
    if ($stmt->execute(['pid' => $pedido_id])) {
        setMsg('success', 'Pedido marcado como entregado.');
        redirect('vendedor/pedidos.php');
    }
}

$sql = "SELECT p.id as pedido_id, p.fecha, p.status, p.metodo_pago, p.lugar_entrega,
               c.nombre as cliente, c.correo,
               dp.cantidad, dp.precio as precio_venta,
               prod.nombre as producto, prod.archivo
        FROM pedidos_productos dp
        JOIN pedidos p ON dp.pedido_id = p.id
        JOIN productos prod ON dp.producto_id = prod.id
        JOIN clientes c ON p.cliente_id = c.id
        WHERE dp.vendedor_id = :vid
        ORDER BY p.fecha DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute(['vid' => $id_vendedor]);
$pedidos = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<header class="page-hero page-hero--row mb-4">
    <div>
        <h1 class="page-hero__title mb-0"><span class="text-gradient">Gestión de envíos</span></h1>
        <p class="page-hero__subtitle">Administra entregas y seguimiento de pedidos</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Volver al panel</a>
</header>

<?php if (empty($pedidos)): ?>
    <div class="empty-state card">
        <div class="empty-state__icon"><i class="fas fa-truck" aria-hidden="true"></i></div>
        <p class="text-muted mb-0">No tienes ventas registradas aún.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($pedidos as $row):
             $estado = match((int)$row['status']) {
                 1 => ['color' => 'warning', 'texto' => 'Pendiente'],
                 2 => ['color' => 'primary', 'texto' => 'Pagado'],
                 3 => ['color' => 'success', 'texto' => 'Finalizado'],
                 default => ['color' => 'secondary', 'texto' => 'Desconocido']
             };
             $img = $row['archivo'] ? "../uploads/productos/".$row['archivo'] : "https://via.placeholder.com/80";
             if(!file_exists(__DIR__ . "/../uploads/productos/" . $row['archivo'])) $img = "https://via.placeholder.com/80?text=Sin+Foto";
        ?>
            <div class="col-md-6 col-xl-4">
                <article class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-bold text-primary">#<?php echo str_pad($row['pedido_id'], 5, "0", STR_PAD_LEFT); ?></span>
                        <span class="badge bg-<?php echo $estado['color']; ?> badge-status bg-opacity-10 text-<?php echo $estado['color']; ?>">
                            <?php echo $estado['texto']; ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="d-flex gap-3 mb-3">
                            <img src="<?php echo $img; ?>" class="rounded-3 flex-shrink-0" width="72" height="72" style="object-fit:cover" alt="">
                            <div class="min-w-0">
                                <h3 class="h6 fw-bold mb-1 text-truncate"><?php echo e($row['producto']); ?></h3>
                                <p class="mb-0 small text-muted">Cantidad: <strong><?php echo $row['cantidad']; ?></strong></p>
                                <p class="mb-0 fw-bold text-success">$<?php echo number_format($row['cantidad'] * $row['precio_venta'], 2); ?></p>
                            </div>
                        </div>
                        <div class="shipment-card__meta mb-3">
                            <p class="mb-2 small"><i class="fas fa-user text-secondary me-2" aria-hidden="true"></i><strong><?php echo e($row['cliente']); ?></strong></p>
                            <p class="mb-0 small"><i class="fas fa-map-marker-alt text-danger me-2" aria-hidden="true"></i><?php echo e($row['lugar_entrega']); ?></p>
                        </div>
                        <?php if ($row['status'] != 3): ?>
                            <form method="POST">
                                <input type="hidden" name="marcar_entregado_id" value="<?php echo $row['pedido_id']; ?>">
                                <button type="submit" class="btn btn-success w-100" onclick="return confirm('¿Confirmas que ya entregaste el producto?');">
                                    <i class="fas fa-check me-2" aria-hidden="true"></i>Marcar entregado
                                </button>
                            </form>
                        <?php else: ?>
                            <button class="btn btn-outline-secondary w-100" disabled>Entregado</button>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
