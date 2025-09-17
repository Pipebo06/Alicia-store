<?php
session_start();

// Verificar si el usuario está logueado y tiene rol de admin
if (!isset($_SESSION['nombre']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Configuración de la base de datos
$host = 'localhost';
$dbname = 'ds6#2';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Procesar acciones CRUD
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $imagen_url = $_POST['imagen_url'] ?? '';
    if (isset($_FILES['imagen_file']) && $_FILES['imagen_file']['error'] === UPLOAD_ERR_OK) {
        $nombreArchivo = uniqid('cat_') . '_' . basename($_FILES['imagen_file']['name']);
        $rutaDestino = 'uploads/' . $nombreArchivo;
        if (move_uploaded_file($_FILES['imagen_file']['tmp_name'], $rutaDestino)) {
            $imagen_url = $rutaDestino;
        }
    }
    try {
        switch ($accion) {
            case 'crear_categoria':
                $stmt = $pdo->prepare("INSERT INTO categorias (descripcion_categoria, imagen_url) VALUES (?, ?)");
                $stmt->execute([$_POST['descripcion'], $imagen_url]);
                $mensaje = "Categoría creada exitosamente";
                $tipo_mensaje = "success";
                break;

            case 'editar_categoria':
                $stmt = $pdo->prepare("UPDATE categorias SET descripcion_categoria = ?, imagen_url = ? WHERE id = ?");
                $stmt->execute([$_POST['descripcion'], $imagen_url, $_POST['id']]);
                $mensaje = "Categoría actualizada exitosamente";
                $tipo_mensaje = "success";
                break;

            case 'eliminar_categoria':
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM productos WHERE categoria_nombre = ?");
                $stmt->execute([$_POST['id']]);
                $count = $stmt->fetchColumn();

                if ($count > 0) {
                    $mensaje = "No se puede eliminar la categoría porque tiene productos asociados";
                    $tipo_mensaje = "danger";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM categorias WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $mensaje = "Categoría eliminada exitosamente";
                    $tipo_mensaje = "success";
                }
                break;

            case 'crear_producto':
                $stmt = $pdo->prepare("INSERT INTO productos (nombre_producto, descripcion_producto, precio, stock, imagen_url, categoria_nombre) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['nombre'],
                    $_POST['descripcion'],
                    $_POST['precio'],
                    $_POST['stock'],
                    $_POST['imagen'],
                    $_POST['categoria_id']
                ]);
                $mensaje = "Producto creado exitosamente";
                $tipo_mensaje = "success";
                break;

            case 'editar_producto':
                $stmt = $pdo->prepare("UPDATE productos SET nombre_producto = ?, descripcion_producto = ?, precio = ?, stock = ?, imagen_url = ?, categoria_nombre = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['nombre'],
                    $_POST['descripcion'],
                    $_POST['precio'],
                    $_POST['stock'],
                    $_POST['imagen'],
                    $_POST['categoria_id'],
                    $_POST['id']
                ]);
                $mensaje = "Producto actualizado exitosamente";
                $tipo_mensaje = "success";
                break;

            case 'eliminar_producto':
                $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $mensaje = "Producto eliminado exitosamente";
                $tipo_mensaje = "success";
                break;
        }
    } catch (PDOException $e) {
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "danger";
    }
}

// Obtener datos para el dashboard
$stmt_categorias = $pdo->query("SELECT id, descripcion_categoria, imagen_url FROM categorias ORDER BY id");
$categorias = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);

$stmt_productos = $pdo->query("
    SELECT 
        p.*, 
        c.descripcion_categoria as categoria_nombre_mostrar 
    FROM productos p 
    LEFT JOIN categorias c ON p.categoria_nombre = c.id 
    ORDER BY p.nombre_producto
");
$productos = $stmt_productos->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$total_categorias = count($categorias);
$total_productos = count($productos);
$productos_sin_stock = count(array_filter($productos, function($p) { return $p['stock'] == 0; }));
$valor_inventario = array_sum(array_map(function($p) { return $p['precio'] * $p['stock']; }, $productos));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AliciaStore507 Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: #f8f9fa;
            font-family: Arial, sans-serif;
            color: #212529;
        }
        .content-wrapper {
            background-color: #fff;
            min-height: 100vh;
            color: #212529;
        }
        .sidebar {
            min-height: 100vh;
            background: #e9ecef;
            color: #212529;
            font-family: Arial, sans-serif;
        }
        .sidebar .nav-link {
            color: #212529;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #0d6efd;
            background-color: #dee2e6;
            border-radius: 8px;
        }
        .card-stats {
            background: #fff;
            color: #212529;
            border: 1px solid #dee2e6;
            font-family: Arial, sans-serif;
        }
        .card-stats .card-body {
            padding: 1.5rem;
        }
        .card-stats .card-title,
        .card-stats .h2,
        .card-stats .font-weight-bold,
        .card-stats .stats-icon {
            color: #212529 !important;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .btn-action {
            margin: 2px;
        }
        .modal-header {
            background: #0d6efd;
            color: #fff;
            border-radius: 1.2rem 1.2rem 0 0;
        }
        .navbar-admin {
            background: #0d6efd;
        }
        .stats-icon {
            font-size: 2rem;
            opacity: 0.8;
            color: #0d6efd !important;
        }
        .badge.bg-warning {
            background: #ffc107 !important;
            color: #212529;
        }
        .btn-warning {
            background: #ffc107;
            color: #212529;
            border: none;
        }
        .btn-warning:hover {
            background: #e0a800;
            color: #fff;
        }
        .card, .modal-content {
            background: #fff;
            color: #212529;
            border-radius: 1.2rem;
            border: 1px solid #dee2e6;
        }
        .table-dark th {
            background: #0d6efd;
            color: #fff;
            font-family: Arial, sans-serif;
        }
        .btn-primary, .btn-primary:focus {
            background: #0d6efd;
            border: none;
            font-family: Arial, sans-serif;
            color: #fff;
        }
        .btn-primary:hover {
            background: #0b5ed7;
            color: #fff;
        }
        .form-label, .form-control, .form-select {
            font-family: Arial, sans-serif;
            color: #212529;
        }
        .form-control, .form-select {
            background: #fff;
            color: #212529;
            border: 1px solid #dee2e6;
            border-radius: 0.7rem;
        }
        .form-control:focus, .form-select:focus {
            border: 2px solid #0d6efd;
            background: #fff;
            color: #212529;
        }
        .img-thumbnail {
            background: #fff;
            border: 1px solid #dee2e6;
        }
        /* CORREGIDO: Texto negro para productos con stock bajo */
        .low-stock-card {
            background: #fff !important;
            color: #212529 !important;
        }
        .low-stock-card .card-header {
            background: #f8f9fa !important;
            color: #212529 !important;
            border-bottom: 1px solid #dee2e6;
        }
        .low-stock-card .card-body {
            color: #212529 !important;
        }
        .low-stock-card .table {
            color: #212529 !important;
        }
        .low-stock-card .table th,
        .low-stock-card .table td {
            color: #212529 !important;
        }
        @media (max-width: 480px) {
            .content-wrapper { padding: 0.5rem !important; }
            .card, .modal-content { border-radius: 0.7rem; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-microchip fa-3x mb-2"></i>
                        <h4>AliciaStore507</h4>
                        <small>Panel de Administración</small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#dashboard" data-bs-toggle="pill">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#categorias" data-bs-toggle="pill">
                                <i class="fas fa-tags me-2"></i>Categorías
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#productos" data-bs-toggle="pill">
                                <i class="fas fa-box me-2"></i>Productos
                            </a>
                        </li>
                        <li class="nav-item mt-4">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-store me-2"></i>Ir a AliciaStore507
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content-wrapper">
                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-user-shield me-2 text-primary"></i>
                        Panel de Administración
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <span class="badge bg-primary fs-6">
                            <i class="fas fa-user me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['nombre']); ?>
                        </span>
                    </div>
                </div>

                <!-- Mensajes -->
                <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-<?php echo $tipo_mensaje === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                    <?php echo htmlspecialchars($mensaje); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Dashboard Tab -->
                    <div class="tab-pane fade show active" id="dashboard">
                        <div class="row mb-4">
                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card card-stats" style="background: linear-gradient(135deg, #6366f1 0%, #0ea5e9 100%); color: #fff;">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col">
                                                <h5 class="card-title text-uppercase mb-0" style="color: #fff;">Categorías</h5>
                                                <span class="h2 font-weight-bold mb-0" style="color: #fff;"><?php echo $total_categorias; ?></span>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-tags stats-icon" style="color: #fff;"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card card-stats" style="background: linear-gradient(135deg, #6366f1 0%, #0ea5e9 100%); color: #fff;">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col">
                                                <h5 class="card-title text-uppercase mb-0" style="color: #fff;">Productos</h5>
                                                <span class="h2 font-weight-bold mb-0" style="color: #fff;"><?php echo $total_productos; ?></span>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-box stats-icon" style="color: #fff;"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card card-stats" style="background: linear-gradient(135deg, #6366f1 0%, #0ea5e9 100%); color: #fff;">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col">
                                                <h5 class="card-title text-uppercase mb-0" style="color: #fff;">Sin Stock</h5>
                                                <span class="h2 font-weight-bold mb-0" style="color: #fff;"><?php echo $productos_sin_stock; ?></span>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-exclamation-triangle stats-icon" style="color: #fff;"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card card-stats" style="background: linear-gradient(135deg, #6366f1 0%, #0ea5e9 100%); color: #fff;">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col">
                                                <h5 class="card-title text-uppercase mb-0" style="color: #fff;">Valor Inventario</h5>
                                                <span class="h2 font-weight-bold mb-0" style="color: #fff;">$<?php echo number_format($valor_inventario, 0); ?></span>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-dollar-sign stats-icon" style="color: #fff;"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CORREGIDO: Productos con bajo stock con texto negro -->
                        <div class="card low-stock-card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                    Productos con Stock Bajo (≤ 5 unidades)
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php 
                                $productos_bajo_stock = array_filter($productos, function($p) { return $p['stock'] <= 5; });
                                if (empty($productos_bajo_stock)): 
                                ?>
                                    <p class="mb-0">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        Todos los productos tienen stock suficiente
                                    </p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Producto</th>
                                                    <th>Categoría</th>
                                                    <th>Stock</th>
                                                    <th>Precio</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($productos_bajo_stock as $producto): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars(isset($producto['nombre_producto']) ? $producto['nombre_producto'] : ''); ?></td>
                                                    <td><?php echo htmlspecialchars(isset($producto['categoria_nombre_mostrar']) ? $producto['categoria_nombre_mostrar'] : ''); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo (isset($producto['stock']) && $producto['stock'] == 0) ? 'danger' : 'warning'; ?>">
                                                            <?php echo isset($producto['stock']) ? $producto['stock'] : 0; ?>
                                                        </span>
                                                    </td>
                                                    <td>$<?php echo number_format(isset($producto['precio']) ? $producto['precio'] : 0, 2); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Categorías Tab -->
                    <div class="tab-pane fade" id="categorias">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h3>
                                <i class="fas fa-tags me-2 text-primary"></i>
                                Gestión de Categorías
                            </h3>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCategoria">
                                <i class="fas fa-plus me-2"></i>Nueva Categoría
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Imagen</th>
                                        <th>Nombre</th>
                                        <th>Descripción</th>
                                        <th>Productos</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categorias as $categoria): ?>
                                    <?php 
                                    $productos_en_categoria = array_filter($productos, function($p) use ($categoria) { 
                                        return isset($p['categoria_nombre']) && $p['categoria_nombre'] == $categoria['id']; 
                                    });
                                    $nombre_categoria = $categoria['descripcion_categoria'];
                                    ?>
                                    <tr>
                                        <td><?php echo $categoria['id']; ?></td>
                                        <td>
                                            <img src="<?php echo htmlspecialchars($categoria['imagen_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($nombre_categoria); ?>" 
                                                 class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($nombre_categoria); ?></strong></td>
                                        <td><?php echo htmlspecialchars($nombre_categoria); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo count($productos_en_categoria); ?> productos</span>
                                            <button class="btn btn-sm btn-outline-primary ms-1" onclick="verProductosCategoria(<?php echo htmlspecialchars(json_encode(array_values($productos_en_categoria)), ENT_QUOTES, 'UTF-8'); ?>, '<?php echo htmlspecialchars($nombre_categoria, ENT_QUOTES, 'UTF-8'); ?>')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-warning btn-action" 
                                                    onclick="editarCategoria(<?php echo htmlspecialchars(json_encode($categoria), ENT_QUOTES, 'UTF-8'); ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger btn-action" 
                                                    onclick="eliminarCategoria(<?php echo $categoria['id']; ?>, '<?php echo htmlspecialchars($nombre_categoria, ENT_QUOTES, 'UTF-8'); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Productos Tab -->
                    <div class="tab-pane fade" id="productos">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h3>
                                <i class="fas fa-box me-2 text-primary"></i>
                                Gestión de Productos
                            </h3>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalProducto">
                                <i class="fas fa-plus me-2"></i>Nuevo Producto
                            </button>
                        </div>

                        <!-- Buscador de productos -->
                        <div class="mb-3">
                            <input type="text" class="form-control" id="busquedaProducto" placeholder="Buscar producto por nombre, categoría o descripción...">
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="tablaProductos">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Imagen</th>
                                        <th>Nombre</th>
                                        <th>Categoría</th>
                                        <th>Precio</th>
                                        <th>Stock</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($productos as $producto): ?>
                                    <tr>
                                        <td><?php echo $producto['id']; ?></td>
                                        <td>
                                            <img src="<?php echo htmlspecialchars($producto['imagen_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($producto['nombre_producto']); ?>" 
                                                 class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($producto['nombre_producto']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($producto['categoria_nombre_mostrar']); ?></td>
                                        <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo ($producto['stock'] == 0 ? 'danger' : ($producto['stock'] <= 5 ? 'warning' : 'success')); ?>">
                                                <?php echo $producto['stock']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-warning btn-action" 
                                                    onclick='editarProducto(<?php echo htmlspecialchars(json_encode($producto), ENT_QUOTES, "UTF-8"); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger btn-action" 
                                                    onclick="eliminarProducto(<?php echo $producto['id']; ?>, '<?php echo htmlspecialchars($producto['nombre_producto'], ENT_QUOTES, 'UTF-8'); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal Categoría -->
    <div class="modal fade" id="modalCategoria" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalCategoriaTitle">Nueva Categoría</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formCategoria" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="accion" id="accionCategoria" value="crear_categoria">
                        <input type="hidden" name="id" id="idCategoria">
                        <div class="mb-3">
                            <label for="descripcionCategoria" class="form-label">Descripción</label>
                            <textarea class="form-control" name="descripcion" id="descripcionCategoria" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Imagen de la Categoría</label>
                            <div id="drop-area-categoria" class="border border-primary rounded p-3 text-center mb-2" style="background: #f3f4f6; cursor: pointer;">
                                <i class="fas fa-cloud-upload-alt fa-2x mb-2 text-primary"></i>
                                <p class="mb-1">Arrastra una imagen aquí o haz clic para buscar en tu computador</p>
                                <input type="file" name="imagen_file" id="imagenCategoriaFile" accept="image/*" style="display:none;">
                                <img id="previewCategoria" src="/placeholder.svg" alt="Vista previa" style="max-width:100%; max-height:120px; display:none; margin: 10px auto; border-radius: 0.5rem;" />
                            </div>
                            <input type="url" class="form-control mt-2" name="imagen_url" id="imagenCategoria" placeholder="O pega una URL de imagen">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Producto -->
    <div class="modal fade" id="modalProducto" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalProductoTitle">Nuevo Producto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formProducto" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="accion" id="accionProducto" value="crear_producto">
                        <input type="hidden" name="id" id="idProducto">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nombreProducto" class="form-label">Nombre</label>
                                    <input type="text" class="form-control" name="nombre" id="nombreProducto" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="categoriaProducto" class="form-label">Categoría</label>
                                    <select class="form-select" name="categoria_id" id="categoriaProducto" required>
                                        <option value="">Seleccionar categoría</option>
                                        <?php foreach ($categorias as $categoria): ?>
                                        <option value="<?php echo $categoria['id']; ?>">
                                            <?php echo htmlspecialchars($categoria['descripcion_categoria']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcionProducto" class="form-label">Descripción</label>
                            <textarea class="form-control" name="descripcion" id="descripcionProducto" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="precioProducto" class="form-label">Precio</label>
                                    <input type="number" step="0.01" class="form-control" name="precio" id="precioProducto" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="stockProducto" class="form-label">Stock</label>
                                    <input type="number" class="form-control" name="stock" id="stockProducto" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="imagenProducto" class="form-label">URL de Imagen</label>
                            <input type="url" class="form-control" name="imagen" id="imagenProducto" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Confirmación Eliminar -->
    <div class="modal fade" id="modalEliminar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirmar Eliminación</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="mensajeEliminar"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form id="formEliminar" method="POST" style="display: inline;">
                        <input type="hidden" name="accion" id="accionEliminar">
                        <input type="hidden" name="id" id="idEliminar">
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver productos de una categoría -->
    <div class="modal fade" id="modalProductosCategoria" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalProductosCategoriaTitle">Productos de la Categoría</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalProductosCategoriaBody">
                    <!-- Aquí se llenará dinámicamente -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // CORREGIDO: Funciones para manejar categorías
        function editarCategoria(categoria) {
            // Si categoria es string, parsear a objeto
            if (typeof categoria === 'string') {
                categoria = JSON.parse(categoria);
            }
            document.getElementById('modalCategoriaTitle').textContent = 'Editar Categoría';
            document.getElementById('accionCategoria').value = 'editar_categoria';
            document.getElementById('idCategoria').value = categoria.id;
            document.getElementById('descripcionCategoria').value = categoria.descripcion_categoria;
            document.getElementById('imagenCategoria').value = categoria.imagen_url;
            // Mostrar vista previa de la imagen al editar
            const previewCat = document.getElementById('previewCategoria');
            if (categoria.imagen_url && categoria.imagen_url.trim() !== '') {
                previewCat.src = categoria.imagen_url;
                previewCat.style.display = 'block';
            } else {
                previewCat.style.display = 'none';
            }
            var modal = new bootstrap.Modal(document.getElementById('modalCategoria'));
            modal.show();
        }

        function eliminarCategoria(id, nombre) {
            document.getElementById('mensajeEliminar').textContent = `¿Está seguro de que desea eliminar la categoría "${nombre}"?`;
            document.getElementById('accionEliminar').value = 'eliminar_categoria';
            document.getElementById('idEliminar').value = id;
            var modal = new bootstrap.Modal(document.getElementById('modalEliminar'));
            modal.show();
        }

        // CORREGIDO: Funciones para manejar productos
        function editarProducto(producto) {
            // Si producto es string, parsear a objeto
            if (typeof producto === 'string') {
                producto = JSON.parse(producto);
            }
            document.getElementById('modalProductoTitle').textContent = 'Editar Producto';
            document.getElementById('accionProducto').value = 'editar_producto';
            document.getElementById('idProducto').value = producto.id;
            document.getElementById('nombreProducto').value = producto.nombre_producto;
            document.getElementById('descripcionProducto').value = producto.descripcion_producto;
            document.getElementById('precioProducto').value = producto.precio;
            document.getElementById('stockProducto').value = producto.stock;
            document.getElementById('categoriaProducto').value = producto.categoria_nombre;
            document.getElementById('imagenProducto').value = producto.imagen_url;
            var modal = new bootstrap.Modal(document.getElementById('modalProducto'));
            modal.show();
        }

        function eliminarProducto(id, nombre) {
            document.getElementById('mensajeEliminar').textContent = `¿Está seguro de que desea eliminar el producto "${nombre}"?`;
            document.getElementById('accionEliminar').value = 'eliminar_producto';
            document.getElementById('idEliminar').value = id;
            var modal = new bootstrap.Modal(document.getElementById('modalEliminar'));
            modal.show();
        }

        // Drag & drop y vista previa para imagen de categoría
        const dropAreaCat = document.getElementById('drop-area-categoria');
        const fileInputCat = document.getElementById('imagenCategoriaFile');
        const urlInputCat = document.getElementById('imagenCategoria');
        const previewCat = document.getElementById('previewCategoria');

        dropAreaCat.addEventListener('click', () => fileInputCat.click());
        dropAreaCat.addEventListener('dragover', e => { e.preventDefault(); dropAreaCat.classList.add('bg-primary', 'bg-opacity-10'); });
        dropAreaCat.addEventListener('dragleave', e => { e.preventDefault(); dropAreaCat.classList.remove('bg-primary', 'bg-opacity-10'); });
        dropAreaCat.addEventListener('drop', e => {
            e.preventDefault();
            dropAreaCat.classList.remove('bg-primary', 'bg-opacity-10');
            if (e.dataTransfer.files.length) {
                fileInputCat.files = e.dataTransfer.files;
                mostrarPreviewCat(fileInputCat.files[0]);
            }
        });
        fileInputCat.addEventListener('change', () => {
            if (fileInputCat.files.length) mostrarPreviewCat(fileInputCat.files[0]);
        });
        urlInputCat.addEventListener('input', () => {
            if (urlInputCat.value && urlInputCat.value.trim() !== '') {
                previewCat.src = urlInputCat.value;
                previewCat.style.display = 'block';
            } else {
                previewCat.style.display = 'none';
            }
        });
        function mostrarPreviewCat(file) {
            const reader = new FileReader();
            reader.onload = e => {
                previewCat.src = e.target.result;
                previewCat.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }

        // Al abrir el modal para nueva categoría, limpiar id y acción
        const btnNuevaCategoria = document.querySelector('button[data-bs-target="#modalCategoria"]');
        if (btnNuevaCategoria) {
            btnNuevaCategoria.addEventListener('click', function() {
                document.getElementById('formCategoria').reset();
                document.getElementById('modalCategoriaTitle').textContent = 'Nueva Categoría';
                document.getElementById('accionCategoria').value = 'crear_categoria';
                document.getElementById('idCategoria').value = '';
                previewCat.style.display = 'none';
            });
        }

        // Limpiar formularios al cerrar modales
        document.getElementById('modalCategoria').addEventListener('hidden.bs.modal', function () {
            document.getElementById('formCategoria').reset();
            document.getElementById('modalCategoriaTitle').textContent = 'Nueva Categoría';
            document.getElementById('accionCategoria').value = 'crear_categoria';
            document.getElementById('idCategoria').value = '';
            previewCat.style.display = 'none';
        });

        document.getElementById('modalProducto').addEventListener('hidden.bs.modal', function () {
            document.getElementById('formProducto').reset();
            document.getElementById('modalProductoTitle').textContent = 'Nuevo Producto';
            document.getElementById('accionProducto').value = 'crear_producto';
            document.getElementById('idProducto').value = '';
        });

        // Mostrar productos de una categoría en modal
        function verProductosCategoria(productos, nombreCategoria) {
            if (typeof productos === 'string') {
                productos = JSON.parse(productos);
            }
            let html = '';
            if (!productos.length) {
                html = `<div class="text-center py-3"><i class="fas fa-box-open fa-2x text-muted mb-2"></i><br><span class="text-muted">No hay productos en esta categoría.</span></div>`;
            } else {
                html = `<div class="table-responsive"><table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Imagen</th>
                            <th>Nombre</th>
                            <th>Precio</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>`;
                productos.forEach(function(p) {
                    html += `<tr>
                        <td>${p.id}</td>
                        <td><img src="${p.imagen_url ? p.imagen_url : ''}" alt="${p.nombre_producto}" style="width:40px;height:40px;object-fit:cover;border-radius:0.3rem;"></td>
                        <td>${p.nombre_producto}</td>
                        <td>$${parseFloat(p.precio).toFixed(2)}</td>
                        <td>${p.stock}</td>
                    </tr>`;
                });
                html += `</tbody></table></div>`;
            }
            document.getElementById('modalProductosCategoriaTitle').textContent = `Productos de la categoría: ${nombreCategoria}`;
            document.getElementById('modalProductosCategoriaBody').innerHTML = html;
            var modal = new bootstrap.Modal(document.getElementById('modalProductosCategoria'));
            modal.show();
        }

        // Buscador de productos en la tabla
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('busquedaProducto');
            if (!input) return;
            input.addEventListener('keyup', function() {
                const filtro = input.value.toLowerCase();
                const tabla = document.getElementById('tablaProductos');
                const filas = tabla.getElementsByTagName('tr');
                for (let i = 1; i < filas.length; i++) { // i=1 para saltar encabezado
                    const celdas = filas[i].getElementsByTagName('td');
                    let mostrar = false;
                    for (let j = 0; j < celdas.length - 1; j++) { // -1 para no buscar en acciones
                        if (celdas[j].textContent.toLowerCase().indexOf(filtro) > -1) {
                            mostrar = true;
                            break;
                        }
                    }
                    filas[i].style.display = mostrar ? '' : 'none';
                }
            });
        });
    </script>
</body>
</html>