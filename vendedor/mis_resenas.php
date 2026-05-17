<?php
// vendedor/mis_resenas.php
require_once __DIR__ . '/../includes/header.php';

if (!is_logged_in() || $_SESSION['user_rol'] !== 'vendedor') {
    redirect('index.php');
}

$id_vendedor = $_SESSION['user_id'];

// 1. Obtener reseñas
$sql = "SELECT r.*, p.nombre as producto_nombre, p.archivo, c.nombre as cliente_nombre 
        FROM resenas r
        JOIN productos p ON r.producto_id = p.id
        JOIN clientes c ON r.usuario_id = c.id
        WHERE p.vendedor_id = :vid
        ORDER BY r.fecha DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(['vid' => $id_vendedor]);
$resenas = $stmt->fetchAll();

// 2. Calcular promedio
$stmt_avg = $pdo->prepare("SELECT AVG(r.calificacion) FROM resenas r JOIN productos p ON r.producto_id = p.id WHERE p.vendedor_id = ?");
$stmt_avg->execute([$id_vendedor]);
$promedio = number_format((float)$stmt_avg->fetchColumn(), 1);
?>

<header class="page-hero page-hero--row mb-4 flex-wrap">
    <div>
        <h1 class="page-hero__title mb-0"><span class="text-gradient">Opiniones de clientes</span></h1>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm mt-2">Volver</a>
    </div>
    <div class="rating-badge">
        <span class="small text-muted fw-bold text-uppercase">Global</span>
        <span class="h4 fw-bold text-warning mb-0"><?php echo $promedio; ?></span>
        <i class="fas fa-star text-warning" aria-hidden="true"></i>
    </div>
</header>

<?php if (empty($resenas)): ?>
    <div class="empty-state card">
        <div class="empty-state__icon"><i class="fas fa-star" aria-hidden="true"></i></div>
        <h2 class="h5 text-muted">Aún no tienes reseñas</h2>
        <p class="text-muted mb-0">¡Realiza ventas y pide a tus clientes que te califiquen!</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($resenas as $r):
            $stars = str_repeat('★', (int)$r['calificacion']) . str_repeat('☆', 5 - (int)$r['calificacion']);
            $img = $r['archivo'] ? "../uploads/productos/".$r['archivo'] : "https://via.placeholder.com/60";
        ?>
        <div class="col-md-6">
            <article class="card review-card-vendor">
                <div class="d-flex gap-3">
                    <img src="<?php echo $img; ?>" class="rounded-3 flex-shrink-0" width="64" height="64" style="object-fit:cover" alt="">
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between gap-2 mb-1">
                            <h3 class="h6 fw-bold mb-0 text-truncate"><?php echo e($r['producto_nombre']); ?></h3>
                            <small class="text-muted flex-shrink-0"><?php echo date("d/m/y", strtotime($r['fecha'])); ?></small>
                        </div>
                        <p class="small text-muted mb-2"><?php echo e($r['cliente_nombre']); ?></p>
                        <div class="review-stars mb-2" aria-label="<?php echo (int)$r['calificacion']; ?> estrellas"><?php echo $stars; ?></div>
                        <p class="mb-0 small text-secondary fst-italic">"<?php echo e($r['comentario']); ?>"</p>
                    </div>
                </div>
            </article>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

