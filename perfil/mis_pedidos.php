<?php
// perfil/mis_pedidos.php
require_once __DIR__ . '/../includes/header.php';

if (!is_logged_in()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];

$stmt_user = $pdo->prepare("SELECT * FROM clientes WHERE id = :id");
$stmt_user->execute(['id' => $user_id]);
$user = $stmt_user->fetch();

$sql_pedidos = "SELECT p.id, p.fecha, p.status, p.metodo_pago,
                       COALESCE(SUM(pp.cantidad * pp.precio), 0) as total
                FROM pedidos p
                LEFT JOIN pedidos_productos pp ON p.id = pp.pedido_id
                WHERE p.cliente_id = :uid
                GROUP BY p.id
                ORDER BY p.fecha DESC";

$stmt_pedidos = $pdo->prepare($sql_pedidos);
$stmt_pedidos->execute(['uid' => $user_id]);
$pedidos = $stmt_pedidos->fetchAll();

function badge_estado_pedido(int $status): string {
    return match($status) {
        0 => '<span class="badge bg-warning text-dark badge-status">Pendiente</span>',
        1 => '<span class="badge bg-info text-dark badge-status">Por entregar</span>',
        2 => '<span class="badge bg-primary badge-status">Pagado</span>',
        3 => '<span class="badge bg-success badge-status">Entregado</span>',
        default => '<span class="badge bg-secondary badge-status">Desconocido</span>'
    };
}
?>

<header class="page-hero page-hero--row mb-4">
    <div>
        <h1 class="page-hero__title mb-0"><span class="text-gradient">Mi perfil</span></h1>
        <p class="page-hero__subtitle">Gestiona tu cuenta y revisa tus compras</p>
    </div>
</header>

<div class="row g-4">
    <aside class="col-lg-4">
        <div class="card profile-card h-100">
            <div class="profile-avatar"><?php echo strtoupper(substr($user['nombre'], 0, 1)); ?></div>
            <h2 class="h5 fw-bold text-dark mb-1"><?php echo e($user['nombre'] . ' ' . $user['apellidos']); ?></h2>
            <p class="text-muted small mb-3"><i class="fas fa-envelope me-2" aria-hidden="true"></i><?php echo e($user['correo']); ?></p>
            <span class="badge badge-status bg-primary bg-opacity-10 text-primary text-uppercase mb-4"><?php echo e($user['rol']); ?></span>
            <div class="d-grid">
                <a href="<?php echo BASE_URL; ?>auth/logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-sign-out-alt me-2" aria-hidden="true"></i>Cerrar sesión
                </a>
            </div>
        </div>
    </aside>

    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h6 mb-0 fw-bold"><i class="fas fa-receipt text-primary me-2" aria-hidden="true"></i>Historial de pedidos</h2>
                <span class="badge bg-light text-dark border"><?php echo count($pedidos); ?> registro<?php echo count($pedidos) !== 1 ? 's' : ''; ?></span>
            </div>

            <?php if (empty($pedidos)): ?>
                <div class="empty-state">
                    <div class="empty-state__icon"><i class="fas fa-box-open" aria-hidden="true"></i></div>
                    <p class="text-muted mb-3">Aún no has realizado compras.</p>
                    <a href="<?php echo BASE_URL; ?>catalogo.php" class="btn btn-primary btn-sm">Ir al catálogo</a>
                </div>
            <?php else: ?>
                <div class="orders-table-wrap table-responsive">
                    <table class="table orders-table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Orden</th>
                                <th>Fecha</th>
                                <th>Método</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th class="text-end pe-4">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pedidos as $ped): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-dark">#<?php echo str_pad($ped['id'], 5, "0", STR_PAD_LEFT); ?></td>
                                <td class="small text-muted"><?php echo date("d/m/Y", strtotime($ped['fecha'])); ?></td>
                                <td class="small"><?php echo e($ped['metodo_pago']); ?></td>
                                <td class="fw-bold text-success">$<?php echo number_format($ped['total'], 2); ?></td>
                                <td><?php echo badge_estado_pedido((int)$ped['status']); ?></td>
                                <td class="text-end pe-4">
                                    <a href="detalle_pedido.php?id=<?php echo $ped['id']; ?>" class="btn btn-primary btn-icon btn-sm" title="Ver detalles">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="order-row-mobile p-3">
                    <?php foreach ($pedidos as $ped): ?>
                    <div class="order-mobile-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-bold">#<?php echo str_pad($ped['id'], 5, "0", STR_PAD_LEFT); ?></div>
                                <small class="text-muted"><?php echo date("d/m/Y", strtotime($ped['fecha'])); ?> · <?php echo e($ped['metodo_pago']); ?></small>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-success">$<?php echo number_format($ped['total'], 2); ?></div>
                                <?php echo badge_estado_pedido((int)$ped['status']); ?>
                            </div>
                        </div>
                        <a href="detalle_pedido.php?id=<?php echo $ped['id']; ?>" class="btn btn-outline-primary btn-sm w-100 mt-2">Ver detalle</a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
