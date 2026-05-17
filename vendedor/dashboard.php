<?php
// vendedor/dashboard.php
require_once __DIR__ . '/../includes/header.php';

if (!is_logged_in() || $_SESSION['user_rol'] !== 'vendedor') {
    redirect('index.php');
}

$id_vendedor = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM productos WHERE vendedor_id = ? AND eliminado = 0");
$stmt->execute([$id_vendedor]);
$total_prod = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM preguntas p 
                       JOIN productos prod ON p.producto_id = prod.id 
                       WHERE prod.vendedor_id = ? AND p.respuesta IS NULL");
$stmt->execute([$id_vendedor]);
$total_preg = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT p.id) FROM pedidos_productos dp
                       JOIN pedidos p ON dp.pedido_id = p.id
                       WHERE dp.vendedor_id = ? AND (p.status = 1 OR p.status = 2)");
$stmt->execute([$id_vendedor]);
$total_ventas = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT AVG(r.calificacion) FROM resenas r 
                       JOIN productos p ON r.producto_id = p.id 
                       WHERE p.vendedor_id = ?");
$stmt->execute([$id_vendedor]);
$promedio = number_format((float)$stmt->fetchColumn(), 1);
?>

<header class="page-hero page-hero--row mb-4">
    <div>
        <h1 class="page-hero__title mb-0"><span class="text-gradient">Panel de vendedor</span></h1>
        <p class="page-hero__subtitle">Bienvenido, <?php echo e($_SESSION['user_nombre']); ?></p>
    </div>
    <a href="publicar.php" class="btn btn-primary">
        <i class="fas fa-plus me-2" aria-hidden="true"></i>Nuevo producto
    </a>
</header>

<div class="row g-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card stat-card--success">
            <i class="fas fa-box stat-card__icon text-success" aria-hidden="true"></i>
            <div class="stat-card__label text-success">Pedidos pendientes</div>
            <div class="stat-card__value"><?php echo $total_ventas; ?></div>
            <a href="pedidos.php" class="btn btn-outline-success btn-sm w-100">Gestionar envíos</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card stat-card--info">
            <i class="fas fa-comments stat-card__icon text-info" aria-hidden="true"></i>
            <div class="stat-card__label text-info">Preguntas nuevas</div>
            <div class="stat-card__value"><?php echo $total_preg; ?></div>
            <a href="mis_preguntas.php" class="btn btn-outline-info btn-sm w-100">Responder</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card stat-card--warning">
            <i class="fas fa-tags stat-card__icon text-warning" aria-hidden="true"></i>
            <div class="stat-card__label text-warning">Mis productos</div>
            <div class="stat-card__value"><?php echo $total_prod; ?></div>
            <a href="mis_productos.php" class="btn btn-outline-warning btn-sm w-100">Ver inventario</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card stat-card--muted">
            <i class="fas fa-star stat-card__icon text-secondary" aria-hidden="true"></i>
            <div class="stat-card__label text-secondary">Calificación</div>
            <div class="stat-card__value"><?php echo $promedio; ?> <span class="fs-6 text-muted fw-normal">/ 5</span></div>
            <a href="mis_resenas.php" class="btn btn-outline-secondary btn-sm w-100">Ver opiniones</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
