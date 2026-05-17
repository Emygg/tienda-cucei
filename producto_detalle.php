<?php
// producto_detalle.php

// 1. CARGA DEPENDENCIAS
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$id_producto = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_producto <= 0) redirect('catalogo.php');

// --- 2. PROCESAR FORMULARIOS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    if (isset($_POST['nueva_pregunta'])) {
        $pregunta = trim($_POST['pregunta']);
        if (!empty($pregunta)) {
            $stmt = $pdo->prepare("INSERT INTO preguntas (producto_id, usuario_id, pregunta, fecha) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$id_producto, $_SESSION['user_id'], $pregunta]);
            setMsg('success', 'Pregunta enviada.');
        }
        redirect("producto_detalle.php?id=$id_producto");
    }
    if (isset($_POST['nueva_resena'])) {
        $calif = (int)$_POST['calificacion'];
        $coment = trim($_POST['comentario']);
        if ($calif >= 1 && $calif <= 5 && !empty($coment)) {
            $stmt = $pdo->prepare("INSERT INTO resenas (producto_id, usuario_id, calificacion, comentario, fecha) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$id_producto, $_SESSION['user_id'], $calif, $coment]);
            setMsg('success', '¡Gracias por tu opinión!');
        }
        redirect("producto_detalle.php?id=$id_producto");
    }
}

// --- 3. CONSULTAS ---
$stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ? AND eliminado = 0");
$stmt->execute([$id_producto]);
$p = $stmt->fetch();
if (!$p) redirect('catalogo.php');

$soy_vendedor = is_logged_in() && ($_SESSION['user_id'] == $p['vendedor_id']);

$stmt_preg = $pdo->prepare("SELECT p.*, c.nombre FROM preguntas p JOIN clientes c ON p.usuario_id = c.id WHERE p.producto_id = ? ORDER BY p.fecha DESC");
$stmt_preg->execute([$id_producto]);
$preguntas = $stmt_preg->fetchAll();

$stmt_res = $pdo->prepare("SELECT r.*, c.nombre FROM resenas r JOIN clientes c ON r.usuario_id = c.id WHERE r.producto_id = ? ORDER BY r.fecha DESC");
$stmt_res->execute([$id_producto]);
$resenas = $stmt_res->fetchAll();

$img = $p['archivo'] ? "uploads/productos/".$p['archivo'] : "https://via.placeholder.com/500?text=Sin+Imagen";
if(!file_exists("uploads/productos/" . $p['archivo'])) $img = "https://via.placeholder.com/500?text=Sin+Imagen";

// --- 4. CARGAR VISTA ---
require_once __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="catalogo.php">Catálogo</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?php echo e($p['nombre']); ?></li>
    </ol>
</nav>

<div class="row g-4 g-lg-5 mb-5">
    <div class="col-lg-6">
        <div class="product-gallery">
            <img src="<?php echo $img; ?>" alt="<?php echo e($p['nombre']); ?>" class="w-100">
        </div>
    </div>
    <div class="col-lg-6">
        <h1 class="h2 fw-bold mb-2"><?php echo e($p['nombre']); ?></h1>
        <p class="text-muted small mb-3">Código: <?php echo e($p['codigo']); ?></p>
        <p class="product-price mb-3">$<?php echo number_format($p['precio'], 2); ?></p>
        <p class="text-secondary mb-4"><?php echo nl2br(e($p['descripcion'])); ?></p>
        <div class="mb-4">
                <?php if ($p['stock'] > 5): ?>
                    <span class="badge badge-status bg-success bg-opacity-10 text-success">Disponible (<?php echo $p['stock']; ?>)</span>
                <?php elseif ($p['stock'] > 0): ?>
                    <span class="badge badge-status bg-warning bg-opacity-10 text-warning">Últimas <?php echo $p['stock']; ?> unidades</span>
                <?php else: ?>
                    <span class="badge badge-status bg-danger bg-opacity-10 text-danger">Agotado</span>
                <?php endif; ?>
        </div>
        <hr class="my-4">
            <?php if ($soy_vendedor): ?>
                <div class="alert alert-info border-0">
                    Estás viendo tu producto. <a href="vendedor/mis_productos.php" class="alert-link fw-bold">Gestionar</a>
                </div>
            <?php elseif ($p['stock'] > 0): ?>
                <form action="carrito/api_carrito.php" method="POST" class="purchase-actions">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="producto_id" value="<?php echo $p['id']; ?>">
                    <div class="input-group qty-group">
                        <span class="input-group-text">Cant.</span>
                        <input type="number" name="cantidad" value="1" min="1" max="<?php echo $p['stock']; ?>" class="form-control text-center">
                    </div>
                    <button type="submit" name="redireccion" value="producto" class="btn btn-outline-primary flex-grow-1">Agregar al carrito</button>
                    <button type="submit" name="redireccion" value="checkout" class="btn btn-primary flex-grow-1">Comprar ahora</button>
                </form>
            <?php if (is_logged_in() && $_SESSION['user_rol'] === 'comprador' && !$soy_vendedor): ?>
                    <a href="reportar_producto.php?id=<?= $p['id']; ?>" class="btn btn-outline-danger w-100 mt-3">Reportar producto</a>
            <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-danger border-0 text-center">Producto agotado</div>
                <button class="btn btn-secondary w-100" disabled>No disponible</button>
            <?php endif; ?>
    </div>
</div>

<section class="mb-4" id="seccion-opiniones">
    <h2 class="h5 fw-bold mb-3"><i class="fas fa-comments text-primary me-2"></i>Comunidad</h2>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h3 class="h6 mb-0 fw-bold">Preguntas</h3></div>
                <div class="card-body d-flex flex-column">
                    <div class="flex-grow-1 mb-3 community-scroll">
                        <?php if(empty($preguntas)): ?><p class="text-muted small mb-0">Sin preguntas aún.</p>
                        <?php else: foreach($preguntas as $preg): ?>
                        <div class="thread-item">
                            <p class="fw-bold small mb-1"><?php echo e($preg['nombre']); ?></p>
                            <p class="mb-0 small text-secondary">"<?php echo e($preg['pregunta']); ?>"</p>
                            <?php if($preg['respuesta']): ?>
                            <div class="thread-reply"><strong>Vendedor:</strong> <?php echo e($preg['respuesta']); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                    <?php if(is_logged_in() && !$soy_vendedor): ?>
                    <form method="POST" class="mt-auto">
                        <input type="hidden" name="nueva_pregunta" value="1">
                        <div class="input-group">
                            <input type="text" name="pregunta" class="form-control" placeholder="Escribe tu duda..." required>
                            <button class="btn btn-primary" type="submit">Enviar</button>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h3 class="h6 mb-0 fw-bold">Opiniones</h3></div>
                <div class="card-body d-flex flex-column">
                    <div class="flex-grow-1 mb-3 community-scroll">
                        <?php if(empty($resenas)): ?><p class="text-muted small mb-0">Sin opiniones aún.</p>
                        <?php else: foreach($resenas as $res):
                            $stars = str_repeat('★', (int)$res['calificacion']) . str_repeat('☆', 5 - (int)$res['calificacion']);
                        ?>
                        <div class="thread-item">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="fw-bold small"><?php echo e($res['nombre']); ?></span>
                                <span class="review-stars"><?php echo $stars; ?></span>
                            </div>
                            <p class="mb-0 small text-muted">"<?php echo e($res['comentario']); ?>"</p>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                    <?php if(is_logged_in() && !$soy_vendedor): ?>
                    <form method="POST" class="mt-auto p-3 bg-light rounded-3">
                        <input type="hidden" name="nueva_resena" value="1">
                        <label class="form-label">Calificación</label>
                        <select name="calificacion" class="form-select form-select-sm mb-2">
                            <option value="5">Excelente</option><option value="4">Bueno</option><option value="3">Regular</option>
                        </select>
                        <textarea name="comentario" class="form-control form-control-sm mb-2" required placeholder="Tu opinión..."></textarea>
                        <button type="submit" class="btn btn-warning btn-sm w-100 text-dark fw-bold">Publicar opinión</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>


<?php require_once __DIR__ . '/includes/footer.php'; ?>