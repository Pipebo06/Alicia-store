<?php
// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "ds6#2";

$conn = new mysqli($servername, $username, $password, $dbname);

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = $_POST["username"];
    $contrasena = $_POST["password"];

    // Verificar si el usuario ya existe
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE nombre = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $mensaje = "El nombre de usuario ya existe.";
    } else {
        // Insertar nuevo usuario
        $stmt = $conn->prepare("INSERT INTO usuarios (nombre, contrasena, rol) VALUES (?, ?, 'consulta')");
        $stmt->bind_param("ss", $usuario, $contrasena);
        if ($stmt->execute()) {
            $mensaje = "Usuario registrado exitosamente. <a href='login.php'>Iniciar sesión</a>";
        } else {
            $mensaje = "Error al registrar: " . $stmt->error;
        }
    }

    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registro de Usuario - AliciaStore507</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <!-- Google Fonts & FontAwesome -->
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
      margin: 0;
      background: linear-gradient(135deg, #0f2027 0%, #2c5364 50%, #00c6ff 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Roboto', Arial, sans-serif;
      overflow: hidden;
      position: relative;
    }
    .futuristic-bg {
      position: absolute;
      width: 100vw;
      height: 100vh;
      overflow: hidden;
      z-index: 0;
      top: 0; left: 0;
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
    .login-container {
      position: relative;
      z-index: 1;
      background: rgba(30,41,59,0.97);
      border-radius: 2rem;
      box-shadow: 0 8px 40px 0 rgba(99,102,241,0.18), 0 1.5px 0 0 #0ea5e9;
      padding: 2.7rem 2.2rem 2.2rem 2.2rem;
      max-width: 370px;
      width: 100%;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      align-items: center;
      border: 1.5px solid #6366f1;
      backdrop-filter: blur(2px);
    }
    .login-container h2 {
      font-family: 'Orbitron', Arial, sans-serif;
      text-align: center;
      color: #0ea5e9;
      font-size: 2.1rem;
      font-weight: 700;
      letter-spacing: 2px;
      margin-bottom: 1.2rem;
      text-shadow: 0 2px 16px #6366f1cc;
    }
    .login-container .icon {
      font-size: 2.7rem;
      color: #a21caf;
      margin-bottom: 0.7rem;
      text-shadow: 0 2px 12px #a21caf55;
    }
    .input-group {
      width: 100%;
      margin-bottom: 1.3rem;
      position: relative;
      display: flex;
      justify-content: center;
      align-items: center;
      flex-direction: row;
    }
    .input-group input {
      width: 100%;
      padding: 1rem 1.2rem 1rem 2.7rem;
      border: 1.5px solid #6366f1;
      border-radius: 1.1rem;
      background: #181e2a;
      color: #e0e7ff;
      font-size: 1.07rem;
      font-family: 'Roboto', Arial, sans-serif;
      transition: border 0.2s, box-shadow 0.2s;
      box-shadow: 0 2px 8px 0 #6366f122;
      outline: none;
      display: block;
      margin: 0 auto;
      text-align: center;
    }
    .input-group .fa-user, .input-group .fa-lock {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #6366f1;
      font-size: 1.1rem;
      opacity: 0.85;
    }
    button[type="submit"] {
      width: 100%;
      background: linear-gradient(90deg, #6366f1 0%, #0ea5e9 100%);
      color: #fff;
      border: none;
      border-radius: 1.1rem;
      padding: 0.95rem;
      font-size: 1.13rem;
      font-family: 'Orbitron', Arial, sans-serif;
      font-weight: 700;
      letter-spacing: 1.5px;
      box-shadow: 0 2px 16px 0 #6366f144;
      cursor: pointer;
      margin-top: 0.2rem;
      margin-bottom: 0.5rem;
      transition: background 0.2s, transform 0.1s;
    }
    button[type="submit"]:hover {
      background: linear-gradient(90deg, #a21caf 0%, #6366f1 100%);
      transform: translateY(-2px) scale(1.04);
      color: #fff;
    }
    .error {
      background: linear-gradient(90deg, #f43f5e 0%, #fbbf24 100%);
      color: #fff;
      border-radius: 0.7rem;
      padding: 0.8rem 1.1rem;
      margin-top: 1rem;
      text-align: center;
      font-size: 1.01rem;
      font-weight: 500;
      box-shadow: 0 2px 12px 0 #f43f5e33;
      border: 1.5px solid #f43f5e;
      letter-spacing: 0.5px;
    }
    .login-container a {
      color: #0ea5e9;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.2s;
      font-family: 'Roboto', Arial, sans-serif;
    }
    .login-container a:hover {
      color: #a21caf;
      text-decoration: underline;
    }
    .login-footer {
      margin-top: 1.5rem;
      text-align: center;
      color: #94a3b8;
      font-size: 0.97rem;
      letter-spacing: 0.3px;
    }
    @media (max-width: 480px) {
      .login-container { padding: 1.3rem 0.7rem; }
      .login-container h2 { font-size: 1.3rem; }
    }
  </style>
</head>
<body>
  <div class="futuristic-bg">
    <span></span>
    <span></span>
    <span></span>
  </div>
  <form action="registro.php" method="POST" class="login-container">
    <div class="icon"><i class="fas fa-user-plus"></i></div>
    <h2>Registro de Usuario</h2>
    <div class="input-group">
      <i class="fa fa-user"></i>
      <input type="text" name="username" placeholder="Nuevo Usuario" required>
    </div>
    <div class="input-group">
      <i class="fa fa-lock"></i>
      <input type="password" name="password" placeholder="Nueva Contraseña" required>
    </div>
    <button type="submit">Registrar</button>
    <?php if (!empty($mensaje)) echo "<div class='error'>$mensaje</div>"; ?>
    <div class="login-footer">
      ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
    </div>
  </form>
</body>
</html>
