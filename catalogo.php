<?php
// catalogo.php
require_once __DIR__ . '/includes/header.php';

// --- CONSTRUCCIÓN DE FILTROS ---
$params = [];
$where_clauses = ["eliminado = 0", "stock > 0"];

$q = trim($_GET['q'] ?? '');
if (!empty($q)) {
    $where_clauses[] = "(nombre LIKE ? OR descripcion LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$min = isset($_GET['min']) && $_GET['min'] !== '' ? (float)$_GET['min'] : null;
$max = isset($_GET['max']) && $_GET['max'] !== '' ? (float)$_GET['max'] : null;

if ($min !== null) {
    $where_clauses[] = "precio >= ?";
    $params[] = $min;
}
if ($max !== null) {
    $where_clauses[] = "precio <= ?";
    $params[] = $max;
}

$sort_options = [
    'nuevo' => 'id DESC',
    'precio_asc' => 'precio ASC',
    'precio_desc' => 'precio DESC',
    'nombre_asc' => 'nombre ASC'
];
$orden = $_GET['orden'] ?? 'nuevo';
$order_sql = $sort_options[$orden] ?? 'id DESC';

$sql = "SELECT * FROM productos WHERE " . implode(" AND ", $where_clauses) . " ORDER BY " . $order_sql;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();
?>

<header class="page-hero text-center">
    <h1 class="page-hero__title"><span class="text-gradient">Catálogo</span></h1>
    <p class="page-hero__subtitle">Explora lo que la comunidad CUCEI tiene para ofrecer</p>
</header>

<div class="row g-4">
    <aside class="col-lg-3">
        <div class="card filter-panel card-flat d-lg-block">
            <h2 class="h6 fw-bold text-dark mb-3"><i class="fas fa-sliders-h text-primary me-2" aria-hidden="true"></i>Filtros</h2>
            <form action="catalogo.php" method="GET">
                <?php if(!empty($q)): ?>
                    <div class="alert alert-primary py-2 px-3 small rounded-3 mb-3 d-flex justify-content-between align-items-center">
                        <span class="text-truncate">"<?php echo e($q); ?>"</span>
                        <a href="catalogo.php" class="text-primary flex-shrink-0 ms-2" aria-label="Quitar búsqueda"><i class="fas fa-times"></i></a>
                    </div>
                    <input type="hidden" name="q" value="<?php echo e($q); ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Rango de precio</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">$</span>
                        <input type="number" name="min" class="form-control" placeholder="Mín" min="0" step="0.01" value="<?php echo $min !== null ? $min : ''; ?>">
                        <span class="input-group-text border-start-0 border-end-0 bg-transparent">—</span>
                        <input type="number" name="max" class="form-control" placeholder="Máx" min="0" step="0.01" value="<?php echo $max !== null ? $max : ''; ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="orden">Ordenar por</label>
                    <select name="orden" id="orden" class="form-select form-select-sm">
                        <option value="nuevo" <?php echo $orden == 'nuevo' ? 'selected' : ''; ?>>Más recientes</option>
                        <option value="precio_asc" <?php echo $orden == 'precio_asc' ? 'selected' : ''; ?>>Precio: menor a mayor</option>
                        <option value="precio_desc" <?php echo $orden == 'precio_desc' ? 'selected' : ''; ?>>Precio: mayor a menor</option>
                        <option value="nombre_asc" <?php echo $orden == 'nombre_asc' ? 'selected' : ''; ?>>Nombre (A-Z)</option>
                    </select>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">Aplicar filtros</button>
                    <a href="catalogo.php" class="btn btn-outline-secondary btn-sm">Limpiar</a>
                </div>
            </form>
        </div>
    </aside>

    <div class="col-lg-9">
        <form action="catalogo.php" method="GET" class="mb-4">
            <div class="input-group search-bar">
                <span class="input-group-text"><i class="fas fa-search text-muted" aria-hidden="true"></i></span>
                <input type="text" name="q" class="form-control" placeholder="¿Qué buscas hoy?" value="<?php echo e($q); ?>" aria-label="Buscar productos">
                <button class="btn btn-primary" type="submit">Buscar</button>
            </div>
        </form>

        <?php if (empty($productos)): ?>
            <div class="empty-state card">
                <div class="empty-state__icon"><i class="fas fa-search" aria-hidden="true"></i></div>
                <h2 class="h5 text-muted fw-bold">No se encontraron resultados</h2>
                <p class="text-muted mb-3">Prueba con otros términos o ajusta los filtros.</p>
                <a href="catalogo.php" class="btn btn-outline-primary btn-sm">Ver todo el catálogo</a>
            </div>
        <?php else: ?>
            <p class="small text-muted mb-3"><?php echo count($productos); ?> producto<?php echo count($productos) !== 1 ? 's' : ''; ?> encontrado<?php echo count($productos) !== 1 ? 's' : ''; ?></p>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4">
                <?php foreach ($productos as $p):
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
                                <span class="btn btn-outline-primary btn-sm w-100 mt-auto">Ver detalle</span>
                            </div>
                        </a>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
