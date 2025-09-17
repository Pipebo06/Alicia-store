<?php
session_start();
// Conexión a la base de datos (ajustar credenciales y nombre base)
$host = 'localhost';
$usuario = 'root';
$contrasena = '';
$bd = 'ds6#2'; // Tu nombre de base de datos

$conectar = new mysqli($host, $usuario, $contrasena, $bd);

if ($conectar->connect_error) {
    die('Error de conexión: ' . $conectar->connect_error);
}

$busqueda = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';
$categoria_seleccionada = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;

// Obtener categorías
$categorias = [];
$sqlCategorias = "SELECT id, nombre_categoria, descripcion_categoria, imagen_url FROM categorias";
$resultCategorias = $conectar->query($sqlCategorias);

if ($resultCategorias && $resultCategorias->num_rows > 0) {
    while ($fila = $resultCategorias->fetch_assoc()) {
        $categorias[] = $fila;
    }
}

// Obtener productos según búsqueda o categoría
$productos = [];

if ($busqueda) {
    $busqueda_esc = $conectar->real_escape_string($busqueda);
    $sqlProductos = "
        SELECT p.*, c.nombre_categoria AS categoria_nombre
        FROM productos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        WHERE p.nombre_producto LIKE '%$busqueda_esc%' OR p.descripcion_producto LIKE '%$busqueda_esc%'
    ";
} elseif ($categoria_seleccionada) {
    $sqlProductos = "
        SELECT p.*, c.nombre_categoria AS categoria_nombre
        FROM productos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        WHERE p.categoria_id = $categoria_seleccionada
    ";
} else {
    $sqlProductos = "
        SELECT p.*, c.nombre_categoria AS categoria_nombre
        FROM productos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
    ";
}

$resultProductos = $conectar->query($sqlProductos);

if ($resultProductos && $resultProductos->num_rows > 0) {
    while ($fila = $resultProductos->fetch_assoc()) {
        $productos[] = $fila;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>AliciaStore507 - Tienda de Informática</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f2027 0%, #2c5364 50%, #00c6ff 100%);
            font-family: 'Roboto', Arial, sans-serif;
            overflow-x: hidden;
            position: relative;
        }
        .futuristic-bg {
            position: fixed;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            z-index: 0;
            top: 0; left: 0;
            pointer-events: none;
        }
        .futuristic-bg span {
            position: absolute;
            border-radius: 50%;
            opacity: 0.18;
            filter: blur(8px);
            animation: float 12s infinite alternate;
        }
        .futuristic-bg span:nth-child(1) {
            width: 400px; height: 400px; background: #6366f1;
            left: -120px; top: -80px; animation-delay: 0s;
        }
        .futuristic-bg span:nth-child(2) {
            width: 300px; height: 300px; background: #0ea5e9;
            right: -100px; top: 60px; animation-delay: 2s;
        }
        .futuristic-bg span:nth-child(3) {
            width: 220px; height: 220px; background: #a21caf;
            left: 60vw; bottom: -80px; animation-delay: 4s;
        }
        @keyframes float {
            0% { transform: translateY(0) scale(1);}
            100% { transform: translateY(-40px) scale(1.08);}
        }
        .categoria-card, .producto-card {
            cursor: pointer;
            transition: transform 0.3s cubic-bezier(.4,2,.3,1), box-shadow 0.3s;
            border-radius: 1.2rem;
            overflow: hidden;
            box-shadow: 0 2px 16px 0 rgba(99,102,241,0.13), 0 1.5px 0 0 #0ea5e9;
            border: 2px solid #6366f1;
            background: rgba(30,41,59,0.97);
        }
        .categoria-card:hover, .producto-card:hover {
            transform: translateY(-6px) scale(1.04);
            box-shadow: 0 8px 32px 0 #6366f1cc, 0 0 0 4px #6366f133;
            border-color: #a21caf;
        }
        .categoria-imagen, .producto-imagen {
            background: #181e2a;
            border-radius: 1.2rem 1.2rem 0 0;
            box-shadow: 0 2px 8px 0 #6366f122;
        }
        .categoria-imagen {
            width: 100%;
            height: 120px;
            object-fit: contain;
            margin: 0 auto 10px auto;
            display: block;
            background: #181e2a;
            border-radius: 1.2rem 1.2rem 0 0;
            box-shadow: 0 2px 8px 0 #6366f122;
        }
        .producto-imagen {
            width: 100%;
            height: 220px;
            object-fit: cover;
            margin: 0 auto;
            display: block;
            background: #181e2a;
            border-radius: 1.2rem 1.2rem 0 0;
            box-shadow: 0 2px 8px 0 #6366f122;
        }
        .categoria-overlay {
            position: static;
            background: none;
            color: #e0e7ff;
            padding: 0;
            border-radius: 0;
            opacity: 1;
            visibility: visible;
            text-align: center;
            transition: none;
        }
        .categoria-overlay h5 {
            margin-bottom: 0.2rem;
            font-size: 1.08rem;
            font-weight: bold;
            font-family: 'Orbitron', Arial, sans-serif;
            color: #0ea5e9;
            letter-spacing: 1px;
        }
        .categoria-overlay p {
            display: none;
        }
        .categoria-card:hover .categoria-overlay p {
            display: block;
            color: #a5b4fc;
            font-size: 0.97rem;
            margin-top: 0.2rem;
        }
        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-weight: 600;
            font-family: 'Orbitron', Arial, sans-serif;
        }
        .precio {
            font-size: 1.2rem;
            font-weight: bold;
            color: #0ea5e9;
            font-family: 'Orbitron', Arial, sans-serif;
        }
        .welcome-panel {
            background: linear-gradient(90deg, #4f46e5 0%, #6366f1 40%, #0ea5e9 100%);
            border-radius: 1.5rem;
            color: #fff;
            box-shadow: 0 8px 32px 0 #6366f1cc;
            font-family: 'Orbitron', Arial, sans-serif;
        }
        .welcome-panel i {
            color: #fff;
        }
        .welcome-panel p {
            color: #e0e7ff;
            font-size: 1.1rem;
        }
        .welcome-panel span {
            color: #a5b4fc;
        }
        .btn-gradient-catalogo {
            background: linear-gradient(90deg, #0ea5e9 0%, #a21caf 100%);
            color: #fff;
            border: none;
            border-radius: 1rem;
            padding: 0.8rem 1.5rem;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.7rem;
            font-family: 'Orbitron', Arial, sans-serif;
            box-shadow: 0 2px 16px 0 #a21caf44;
        }
        .btn-gradient-catalogo:hover {
            background: linear-gradient(90deg, #a21caf 0%, #0ea5e9 100%);
            color: #fff;
        }
        .card-title, .card-text, .text-primary, .text-muted, .text-success, .text-danger {
            font-family: 'Roboto', Arial, sans-serif;
        }
        .modal-content {
            background: #181e2a;
            color: #e0e7ff;
            border-radius: 1.2rem;
        }
        .modal-header.bg-primary {
            background: linear-gradient(90deg, #6366f1 0%, #0ea5e9 100%);
            color: #fff;
            border-radius: 1.2rem 1.2rem 0 0;
        }
        .categoria-carrusel {
            display: flex;
            flex-wrap: nowrap;
            overflow-x: auto;
            gap: 0.5rem;
            padding-bottom: 6px;
            scrollbar-width: none;
            -ms-overflow-style: none;
            position: relative;
        }
        .categoria-carrusel::-webkit-scrollbar {
            display: none;
        }
        .carrusel-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
            background: rgba(30,41,59,0.85);
            border: none;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1rem;
            box-shadow: 0 2px 8px 0 #6366f122;
            transition: background 0.2s;
            opacity: 0.85;
        }
        .carrusel-btn:hover {
            background: #6366f1;
            color: #fff;
            opacity: 1;
        }
        .carrusel-btn.carrusel-prev { left: -10px; }
        .carrusel-btn.carrusel-next { right: -10px; }
        .carrusel-hover-zone {
            position: absolute;
            top: 0; bottom: 0;
            width: 28px;
            z-index: 1;
        }
        .carrusel-hover-zone.left { left: 0; }
        .carrusel-hover-zone.right { right: 0; }
        .categoria-carrusel-wrapper {
            position: relative;
        }
        .categoria-card.carrusel {
            min-width: 70px;
            max-width: 80px;
            width: 100%;
            flex: 0 0 auto;
            padding: 0.3rem 0.2rem 0.4rem 0.2rem;
            border-radius: 0.7rem;
            box-shadow: 0 2px 8px 0 #6366f122;
        }
        .categoria-imagen.carrusel {
            width: 32px;
            height: 32px;
            margin: 6px auto 4px auto;
        }
        .categoria-overlay.carrusel h5 {
            font-size: 0.70rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 0;
            padding: 0 2px;
        }
        .categoria-overlay.carrusel p {
            display: none !important;
        }
        @media (max-width: 600px) {
            .categoria-card.carrusel {
                min-width: 54px;
                max-width: 60px;
                padding: 0.15rem 0.1rem 0.2rem 0.1rem;
            }
            .categoria-imagen.carrusel {
                width: 22px;
                height: 22px;
            }
            .categoria-overlay.carrusel h5 {
                font-size: 0.56rem;
            }
        }

        /* Cambia el color de las letras principales a blanco */
        body, .card-title, .card-text, .text-primary, .text-muted, .text-success, .text-danger, .table, .table th, .table td, .modal-content, .modal-title, .form-label, .form-control, .form-select {
            color: #fff !important;
        }
    </style>
</head>
<body>
<div class="futuristic-bg">
    <span></span>
    <span></span>
    <span></span>
</div>
<!-- Cambia el container para que use el ancho completo y elimina márgenes fijos -->
<div class="container-fluid mt-4" style="position:relative; z-index:1;">
    <!-- Panel de bienvenida mejorado -->
    <div class="welcome-panel d-flex align-items-center mb-4 p-4 shadow-lg w-100" 
         style="background: linear-gradient(90deg, #4f46e5 0%, #6366f1 40%, #0ea5e9 100%);
                border-radius: 1.5rem; color: #fff;">
        <div class="me-4 d-flex align-items-center justify-content-center" style="background: rgba(255,255,255,0.12); border-radius: 50%; width: 70px; height: 70px;">
            <i class="fas fa-store fa-2x" style="color: #fff;"></i>
        </div>
        <div class="flex-grow-1">
            <h2 class="mb-1 fw-bold" style="color: #fff; letter-spacing: 1px;">¡Bienvenido a AliciaStore507!</h2>
            <p class="mb-0" style="color: #e0e7ff; font-size: 1.1rem;">
            <?php if (isset($_SESSION['nombre'])): ?>
                Hola, <span style="color: #a5b4fc;"><?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
                <?php if (isset($_SESSION['rol'])): ?>
                    (Rol: <span style="color: #a5b4fc;"><?php echo htmlspecialchars($_SESSION['rol']); ?></span>)
                <?php endif; ?>
                <a href="logout.php" class="btn btn-sm btn-light ms-2">Cerrar sesión</a>
            <?php else: ?>
                Explora nuestra tienda de informática y encuentra los mejores productos para ti.<br>
                <span style="color: #a5b4fc;">Disfruta de una experiencia moderna y colorida.</span>
            <?php endif; ?>
            </p>
        </div>
        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
        <div class="ms-4">
            <a href="dashboard.php" class="btn btn-lg btn-gradient-catalogo shadow-lg" style="background: linear-gradient(90deg, #0ea5e9 0%, #a21caf 100%); color: #fff; border: none; border-radius: 1rem; padding: 0.8rem 1.5rem; font-size: 1.1rem; display: flex; align-items: center; gap: 0.7rem;">
                <i class="fas fa-tools fa-lg"></i>
                Edición de Catálogo
            </a>
        </div>
        <?php endif; ?>
    </div>
    <!-- Barra de búsqueda -->
    <div class="row mb-4 w-100 mx-0">
        <div class="col-12">
            <form method="GET" action="index.php">
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-primary text-white">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" class="form-control" name="busqueda" 
                           placeholder="Buscar productos de informática..." 
                           value="<?php echo htmlspecialchars($busqueda); ?>">
                    <button class="btn btn-primary" type="submit">Buscar</button>
                    <?php if ($busqueda || $categoria_seleccionada): ?>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$busqueda && !$categoria_seleccionada): ?>
    <!-- Categorías Carrusel -->
    <div class="mb-4 w-100">
        <h2 class="mb-3 text-center" style="font-size:1.1rem;">
            <i class="fas fa-th-large me-2 text-primary"></i>
            Categorías de Productos
        </h2>
        <div class="d-flex justify-content-center w-100">
            <div class="categoria-carrusel-wrapper w-100" style="display:inline-block; position:relative; min-width:320px; max-width:1000px;">
                <button type="button" class="carrusel-btn carrusel-prev" id="catCarruselPrev" aria-label="Anterior" style="width:38px;height:38px;font-size:1.3rem;">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button type="button" class="carrusel-btn carrusel-next" id="catCarruselNext" aria-label="Siguiente" style="width:38px;height:38px;font-size:1.3rem;">
                    <i class="fas fa-chevron-right"></i>
                </button>
                <div class="carrusel-hover-zone left" id="catCarruselHoverLeft" style="width:38px;"></div>
                <div class="carrusel-hover-zone right" id="catCarruselHoverRight" style="width:38px;"></div>
                <div class="categoria-carrusel px-2 w-100" id="catCarrusel" style="margin:0 auto;">
                    <?php foreach ($categorias as $categoria): ?>
                        <div class="card categoria-card carrusel text-center" 
                             onclick="window.location.href='index.php?categoria=<?php echo $categoria['id']; ?>'" 
                             style="cursor:pointer; min-width:110px; max-width:130px; padding:0.5rem 0.3rem 0.7rem 0.3rem;">
                            <img src="<?php echo htmlspecialchars($categoria['imagen_url']); ?>" 
                                 class="categoria-imagen carrusel" 
                                 alt="<?php echo htmlspecialchars($categoria['nombre_categoria']); ?>" 
                                 style="width:38px;height:38px;margin:10px auto 8px auto;">
                            <div class="categoria-overlay carrusel">
                                <h5 class="card-title mb-0" title="<?php echo htmlspecialchars($categoria['nombre_categoria']); ?>" 
                                    style="font-size:0.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    <?php echo htmlspecialchars($categoria['nombre_categoria']); ?>
                                </h5>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Productos -->
    <div class="row">
        <div class="col-12">
            <?php if ($busqueda): ?>
                <h2 class="mb-4">
                    <i class="fas fa-search me-2 text-primary"></i>
                    Resultados para: "<span class="text-primary"><?php echo htmlspecialchars($busqueda); ?></span>"
                    <small class="text-muted">(<?php echo count($productos); ?> productos encontrados)</small>
                </h2>
            <?php elseif ($categoria_seleccionada): ?>
                <?php
                $nombre_cat = '';
                foreach ($categorias as $c) {
                    if ($c['id'] == $categoria_seleccionada) {
                        $nombre_cat = $c['nombre_categoria'];
                        break;
                    }
                }
                ?>
                <h2 class="mb-4" style="color:#fff;">
                    <i class="fas fa-box me-2 text-primary"></i>
                    <?php echo htmlspecialchars($nombre_cat); ?>
                    <small class="text-muted">(<?php echo count($productos); ?> productos)</small>
                </h2>
            <?php else: ?>
                <h2 class="mb-4 text-center" style="color:#fff;">
                    <i class="fas fa-star me-2 text-warning"></i>
                    Todos los Productos
                </h2>
            <?php endif; ?>

            <?php if (empty($productos)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-search fa-4x text-muted mb-4"></i>
                    <h4 class="text-muted">No se encontraron productos</h4>
                    <p class="text-muted">Intenta con otra búsqueda o selecciona una categoría diferente.</p>
                    <a href="index.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-home me-2"></i>Ver todas las categorías
                    </a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($productos as $producto): ?>
                    <div class="col-md-6 col-lg-4 col-xl-3">
                        <div class="card producto-card h-100 position-relative text-center">
                            <?php if ($producto['stock'] <= 5 && $producto['stock'] > 0): ?>
                                <span class="badge bg-warning stock-badge">¡Últimas unidades!</span>
                            <?php elseif ($producto['stock'] == 0): ?>
                                <span class="badge bg-danger stock-badge">Sin stock</span>
                            <?php endif; ?>

                            <img src="<?php echo htmlspecialchars($producto['imagen_url']); ?>" 
                                 class="producto-imagen" 
                                 alt="<?php echo htmlspecialchars($producto['nombre_producto']); ?>">

                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($producto['nombre_producto']); ?></h5>

                                <?php if (isset($producto['categoria_nombre'])): ?>
                                    <small class="text-primary mb-2">
                                        <i class="fas fa-tag me-1"></i>
                                        <?php echo htmlspecialchars($producto['categoria_nombre']); ?>
                                    </small>
                                <?php endif; ?>

                                <p class="card-text flex-grow-1 text-muted">
                                    <?php echo htmlspecialchars(substr($producto['descripcion_producto'], 0, 80)); ?>
                                    <?php if (strlen($producto['descripcion_producto']) > 80): ?>...<?php endif; ?>
                                </p>

                                <div class="mt-auto">
                                    <div class="precio mb-3">
                                        $<?php echo number_format($producto['precio'], 2); ?>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <?php if ($producto['stock'] > 0): ?>
                                            <small class="text-success">
                                                <i class="fas fa-check-circle me-1"></i>
                                                Stock: <?php echo $producto['stock']; ?>
                                            </small>
                                        <?php else: ?>
                                            <small class="text-danger">
                                                <i class="fas fa-times-circle me-1"></i>
                                                Agotado
                                            </small>
                                        <?php endif; ?>

                                        <button class="btn btn-outline-primary btn-sm" onclick='verDetalleProducto(<?php echo json_encode($producto, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>)'>
                                            <i class="fas fa-eye me-1"></i>Ver detalles
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Detalle Producto -->
<div class="modal fade" id="modalDetalleProducto" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="detalleProductoTitle">Detalle del Producto</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="detalleProductoBody">
        <!-- Aquí se llenará dinámicamente -->
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function verDetalleProducto(producto) {
    let html = `
    <div class='row'>
      <div class='col-md-5 text-center mb-3 mb-md-0'>
        <img src='${producto.imagen_url ? producto.imagen_url : ""}' alt='${producto.nombre_producto}' class='img-fluid rounded shadow' style='max-height:260px; background:#f3f4f6;'>
      </div>
      <div class='col-md-7'>
        <h4 class='fw-bold mb-2'>${producto.nombre_producto}</h4>
        <p class='mb-2'><span class='badge bg-info'>${producto.categoria_nombre ? producto.categoria_nombre : ''}</span></p>
        <p class='mb-3 text-muted'>${producto.descripcion_producto}</p>
        <div class='mb-3'><span class='fw-bold precio'>$${parseFloat(producto.precio).toFixed(2)}</span></div>
        <div class='mb-3'>
          ${producto.stock > 0 ? `<span class='badge bg-success'>Stock: ${producto.stock}</span>` : `<span class='badge bg-danger'>Agotado</span>`}
        </div>
      </div>
    </div>`;
    document.getElementById('detalleProductoBody').innerHTML = html;
    document.getElementById('detalleProductoTitle').textContent = producto.nombre_producto;
    let modal = new bootstrap.Modal(document.getElementById('modalDetalleProducto'));
    modal.show();
}

// Carrusel de categorías con botones y hover, con efecto infinito
(function() {
    const carrusel = document.getElementById('catCarrusel');
    const btnPrev = document.getElementById('catCarruselPrev');
    const btnNext = document.getElementById('catCarruselNext');
    const hoverLeft = document.getElementById('catCarruselHoverLeft');
    const hoverRight = document.getElementById('catCarruselHoverRight');
    let hoverScrollInterval = null;

    // Duplicar elementos para efecto infinito visual
    function duplicateForInfiniteScroll() {
        if (!carrusel) return;
        if (carrusel.dataset.infinite === "1") return;
        const items = Array.from(carrusel.children);
        items.forEach(item => {
            const clone = item.cloneNode(true);
            clone.classList.add('cloned');
            carrusel.appendChild(clone);
        });
        carrusel.dataset.infinite = "1";
    }

    function scrollCarrusel(dir) {
        if (!carrusel) return;
        const scrollAmount = 70; // ancho de tarjeta aprox
        carrusel.scrollBy({ left: dir * scrollAmount, behavior: 'smooth' });
        setTimeout(checkInfiniteScroll, 350);
    }

    function checkInfiniteScroll() {
        // Si llegamos al final, saltar al inicio real (o viceversa)
        if (!carrusel) return;
        const scrollLeft = carrusel.scrollLeft;
        const scrollWidth = carrusel.scrollWidth;
        const visibleWidth = carrusel.offsetWidth;
        const items = carrusel.querySelectorAll('.categoria-card.carrusel');
        const itemWidth = items[0] ? items[0].offsetWidth : 70;
        const totalItems = items.length / 2; // la mitad son clones

        // Si estamos cerca del final de los clones, saltar al inicio real
        if (scrollLeft + visibleWidth >= scrollWidth - itemWidth * 2) {
            carrusel.scrollLeft = itemWidth * 1;
        }
        // Si estamos cerca del inicio, saltar al final real
        if (scrollLeft <= 0) {
            carrusel.scrollLeft = itemWidth * totalItems;
        }
    }

    btnPrev.addEventListener('click', () => scrollCarrusel(-1));
    btnNext.addEventListener('click', () => scrollCarrusel(1));

    function startHoverScroll(dir) {
        if (hoverScrollInterval) return;
        hoverScrollInterval = setInterval(() => {
            carrusel.scrollBy({ left: dir * 12, behavior: 'auto' });
            checkInfiniteScroll();
        }, 16);
    }
    function stopHoverScroll() {
        if (hoverScrollInterval) {
            clearInterval(hoverScrollInterval);
            hoverScrollInterval = null;
        }
    }
    hoverLeft.addEventListener('mouseenter', () => startHoverScroll(-1));
    hoverLeft.addEventListener('mouseleave', stopHoverScroll);
    hoverRight.addEventListener('mouseenter', () => startHoverScroll(1));
    hoverRight.addEventListener('mouseleave', stopHoverScroll);

    // Inicializar infinito al cargar
    window.addEventListener('DOMContentLoaded', function() {
        duplicateForInfiniteScroll();
        // Centrar el scroll en el primer elemento real
        const items = carrusel.querySelectorAll('.categoria-card.carrusel');
        if (items[0]) {
            carrusel.scrollLeft = items[0].offsetWidth * 1;
        }
    });
})();
</script>
</body>
</html>

<?php
$conectar->close();
?>
