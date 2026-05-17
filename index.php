<?php
// index.php
require_once __DIR__ . '/includes/header.php';

$stmt_prod = $pdo->query("SELECT * FROM productos WHERE eliminado = 0 AND stock > 0 ORDER BY id DESC LIMIT 6");
$destacados = $stmt_prod->fetchAll();
?>

<section class="mb-5">
    <header class="page-hero page-hero--row">
        <div>
            <h1 class="page-hero__title mb-0"><span class="text-gradient">Novedades</span></h1>
            <p class="page-hero__subtitle">Lo último agregado por la comunidad</p>
        </div>
        <a href="catalogo.php" class="btn btn-outline-primary btn-sm">
            Ver catálogo completo <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i>
        </a>
    </header>

    <?php if (empty($destacados)): ?>
        <div class="empty-state card">
            <div class="empty-state__icon"><i class="fas fa-box-open" aria-hidden="true"></i></div>
            <h2 class="h5 text-muted">Aún no hay productos destacados</h2>
            <p class="text-muted">Vuelve pronto o explora el catálogo.</p>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
            <?php foreach ($destacados as $p):
                $img = $p['archivo'] ? "uploads/productos/".$p['archivo'] : "https://via.placeholder.com/400x300";
                if(!file_exists("uploads/productos/" . $p['archivo'])) $img = "https://via.placeholder.com/400x300?text=Sin+Imagen";
            ?>
            <div class="col">
                <article class="card product-card card-hover h-100">
                    <a href="producto_detalle.php?id=<?php echo $p['id']; ?>" class="text-decoration-none text-dark d-flex flex-column h-100">
                        <div class="product-card__img-wrap">
                            <img src="<?php echo $img; ?>" class="product-card__img" alt="<?php echo e($p['nombre']); ?>" loading="lazy" width="400" height="300">
                            <span class="product-card__price">$<?php echo number_format($p['precio'], 2); ?></span>
                        </div>
                        <div class="product-card__body">
                            <h3 class="product-card__title"><?php echo e($p['nombre']); ?></h3>
                            <p class="product-card__desc"><?php echo e(substr($p['descripcion'] ?? '', 0, 80)); ?></p>
                            <span class="btn btn-outline-primary btn-sm w-100 mt-auto">Ver detalles</span>
                        </div>
                    </a>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="features-strip">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="feature-item">
                <i class="fas fa-shield-alt text-primary" aria-hidden="true"></i>
                <h2 class="h6 fw-bold">Seguridad garantizada</h2>
                <p class="text-muted small mb-0">Comunidad exclusiva con correo institucional.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-item border-start border-end">
                <i class="fas fa-handshake text-success" aria-hidden="true"></i>
                <h2 class="h6 fw-bold">Trato directo</h2>
                <p class="text-muted small mb-0">Acuerda entregas fáciles dentro del campus.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-item">
                <i class="fas fa-tags text-warning" aria-hidden="true"></i>
                <h2 class="h6 fw-bold">Mejores precios</h2>
                <p class="text-muted small mb-0">Materiales de segunda mano accesibles.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
