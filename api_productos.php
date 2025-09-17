<?php
header("Content-Type: application/json");
$conexion = new mysqli("localhost", "root", "", "ds6#2");
$resultado = $conexion->query("SELECT * FROM productos");
$productos = array();

while ($fila = $resultado->fetch_assoc()) {
    $productos[] = $fila;
}
echo json_encode($productos);
?>
