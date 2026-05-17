<?php
// vendedor/mis_preguntas.php

// 1. CARGAR DEPENDENCIAS MANUALMENTE (Sin HTML)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// 2. SEGURIDAD
if (!is_logged_in() || $_SESSION['user_rol'] !== 'vendedor') {
    redirect('index.php');
}

// 3. LÓGICA DE RESPONDER (Antes del Header)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pregunta_id'])) {
    $preg_id = (int)$_POST['pregunta_id'];
    $respuesta = trim($_POST['respuesta']);
    
    if (!empty($respuesta)) {
        $stmt = $pdo->prepare("UPDATE preguntas SET respuesta = :resp WHERE id = :pid");
        $stmt->execute(['resp' => $respuesta, 'pid' => $preg_id]);
        
        setMsg('success', 'Respuesta enviada.');
        // Ahora la redirección funcionará correctamente
        redirect('vendedor/mis_preguntas.php');
    }
}

// 4. CONSULTA DE PREGUNTAS (Antes del Header)
$sql = "SELECT preg.id as preg_id, preg.pregunta, preg.fecha, 
               prod.nombre as producto, prod.id as prod_id, prod.archivo,
               cli.nombre as cliente
        FROM preguntas preg
        JOIN productos prod ON preg.producto_id = prod.id
        JOIN clientes cli ON preg.usuario_id = cli.id
        WHERE prod.vendedor_id = :vid AND preg.respuesta IS NULL
        ORDER BY preg.fecha ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute(['vid' => $_SESSION['user_id']]);
$preguntas = $stmt->fetchAll();

// 5. AHORA SÍ: CARGAR LA VISTA
require_once __DIR__ . '/../includes/header.php';
?>

<header class="page-hero page-hero--row mb-4">
    <div>
        <h1 class="page-hero__title mb-0"><span class="text-gradient">Preguntas pendientes</span></h1>
        <p class="page-hero__subtitle">Responde a tus compradores a tiempo</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Volver al panel</a>
</header>

<?php if (empty($preguntas)): ?>
    <div class="empty-state card">
        <div class="empty-state__icon text-success"><i class="fas fa-check-circle" aria-hidden="true"></i></div>
        <h2 class="h5 text-muted fw-bold">¡Todo al día!</h2>
        <p class="text-muted mb-0">No tienes preguntas sin responder.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($preguntas as $row): 
            $img = $row['archivo'] ? "../uploads/productos/".$row['archivo'] : "https://via.placeholder.com/80";
            if(!file_exists(__DIR__ . "/../uploads/productos/" . $row['archivo'])) $img = "https://via.placeholder.com/80?text=Sin+Foto";
        ?>
        <div class="col-12">
            <div class="card p-3 p-md-4">
                <div class="d-flex flex-column flex-md-row gap-3">
                    <img src="<?php echo $img; ?>" class="rounded-3 flex-shrink-0 align-self-start" width="80" height="80" style="object-fit:cover" alt="">
                    <div class="flex-grow-1 min-w-0">
                        <h3 class="h6 fw-bold mb-2">
                            <a href="../producto_detalle.php?id=<?php echo $row['prod_id']; ?>" target="_blank" class="text-decoration-none text-primary">
                                <?php echo e($row['producto']); ?> <i class="fas fa-external-link-alt small ms-1" aria-hidden="true"></i>
                            </a>
                        </h3>
                        <div class="thread-item mb-3">
                            <p class="small text-muted mb-1"><strong><?php echo e($row['cliente']); ?></strong> · <?php echo date("d/m/Y H:i", strtotime($row['fecha'])); ?></p>
                            <p class="mb-0 fst-italic">"<?php echo e($row['pregunta']); ?>"</p>
                        </div>
                        <form method="POST" class="d-flex flex-column flex-sm-row gap-2">
                            <input type="hidden" name="pregunta_id" value="<?php echo $row['preg_id']; ?>">
                            <input type="text" name="respuesta" class="form-control" placeholder="Escribe tu respuesta..." required>
                            <button type="submit" class="btn btn-primary flex-shrink-0">
                                <i class="fas fa-paper-plane me-1" aria-hidden="true"></i> Enviar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>