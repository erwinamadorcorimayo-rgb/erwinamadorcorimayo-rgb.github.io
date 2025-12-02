<?php
session_start();
include 'conexion.php';

// Cerrar sesión
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Verificar si ya ha iniciado sesión
if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] == 'cliente') {
        header("Location: gestion_clientes.php");
    } elseif ($_SESSION['rol'] == 'administrador') {
        header("Location: gestion_administrador.php");
    } elseif ($_SESSION['rol'] == 'dueno') {
        header("Location: panel_dueno.php");
    }
    exit();
}

// Procesar formulario de inicio de sesión
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rol = $_POST['rol'];
    $username = $_POST['username'];
    $ci = $_POST['ci'];
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    $conexion = new Conexion();
    $pdo = $conexion->getConexion();

    try {
        if ($rol == 'cliente') {
            // Autenticación de cliente
            $stmt = $pdo->prepare("CALL autenticar_cliente(?)");
            $stmt->execute([$ci]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($resultado && $resultado['rol'] == 'cliente') {
                $_SESSION['id_cliente'] = $resultado['id_cliente'];
                $_SESSION['nombre'] = $resultado['nombre'];
                $_SESSION['ci'] = $ci;
                $_SESSION['rol'] = 'cliente';
                header("Location: gestion_clientes.php");
                exit();
            } else {
                $error = "CI no encontrado o no corresponde a un cliente";
            }
        } else {
            // Autenticación de dueño/administrador
            $stmt = $pdo->prepare("CALL autenticar_usuario_con_contrasena(?, ?)");
            $stmt->execute([$ci, $password]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($resultado && $resultado['rol'] == $rol) {
                $_SESSION['id_usuario'] = $resultado['id_usuario'];
                $_SESSION['ci'] = $ci;
                $_SESSION['rol'] = $rol;
                
                if ($rol == 'administrador') {
                    header("Location: gestion_administrador.php");
                } elseif ($rol == 'dueno') {
                    header("Location: panel_dueno.php");
                }
                exit();
            } else {
                $error = "Credenciales incorrectas";
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Lavadero - Inicio de Sesión</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #2ecc71;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --error-color: #e74c3c;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .login-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 400px;
            max-width: 90%;
        }
        
        .login-header {
            background-color: var(--primary-color);
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .login-header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .login-header p {
            font-size: 14px;
            opacity: 0.8;
        }
        
        .login-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: border 0.3s;
        }
        
        .form-group input:focus, .form-group select:focus {
            border-color: var(--secondary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }
        
        .btn {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        .btn-secondary {
            background-color: transparent;
            color: var(--secondary-color);
            border: 1px solid var(--secondary-color);
            margin-top: 15px;
        }
        
        .btn-secondary:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }
        
        .role-options {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .role-option {
            flex: 1;
            text-align: center;
            padding: 15px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin: 0 5px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .role-option:hover {
            background-color: #f8f9fa;
            border-color: var(--secondary-color);
        }
        
        .role-option.active {
            background-color: var(--secondary-color);
            color: white;
            border-color: var(--secondary-color);
        }
        
        .role-option i {
            font-size: 24px;
            margin-bottom: 8px;
            display: block;
        }
        
        .role-option span {
            font-size: 14px;
            font-weight: 600;
        }
        
        .notification {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .notification.error {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--error-color);
            border-left: 4px solid var(--error-color);
        }
        
        .notification.success {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            font-size: 14px;
            color: #777;
        }
        
        .hidden {
            display: none;
        }
        
        .password-group {
            margin-top: 10px;
        }
        
        .forgot-password {
            text-align: right;
            margin-top: 10px;
        }
        
        .forgot-password a {
            color: var(--secondary-color);
            text-decoration: none;
            font-size: 14px;
        }
        
        .forgot-password a:hover {
            text-decoration: underline;
        }
        
        .register-option {
            text-align: center;
            margin-top: 15px;
        }
        
        .register-option a {
            color: var(--secondary-color);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }
        
        .register-option a:hover {
            text-decoration: underline;
        }
        
        .validation-error {
            color: var(--error-color);
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-car"></i> Lavadero</h1>
            <p>Sistema de reserva de Lavadero</p>
        </div>
        
        <div class="login-body">
            <?php if (isset($error)): ?>
                <div class="notification error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['recuperacion_exitosa'])): ?>
                <div class="notification success"><?php echo $_SESSION['recuperacion_exitosa']; unset($_SESSION['recuperacion_exitosa']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['registro_exitoso'])): ?>
                <div class="notification success"><?php echo $_SESSION['registro_exitoso']; unset($_SESSION['registro_exitoso']); ?></div>
            <?php endif; ?>
            
            <form id="loginForm" method="post">
                <div class="role-options">
                    <div class="role-option active" data-role="cliente">
                        <i class="fas fa-user"></i>
                        <span>Cliente</span>
                    </div>
                    <div class="role-option" data-role="dueno">
                        <i class="fas fa-user-tie"></i>
                        <span>Dueño</span>
                    </div>
                    <div class="role-option" data-role="administrador">
                        <i class="fas fa-user-shield"></i>
                        <span>Administrador</span>
                    </div>
                </div>
                
                <input type="hidden" id="rol" name="rol" value="cliente">
                
                <div class="form-group">
                    <label for="username">Nombre</label>
                    <input type="text" id="username" name="username" placeholder="Ingrese su nombre" required maxlength="20">
                    <div id="usernameError" class="validation-error">Solo se permiten letras (máximo 20 caracteres)</div>
                </div>
                
                <div class="form-group">
                    <label for="ci">Cédula de Identidad (CI)</label>
                    <input type="text" id="ci" name="ci" placeholder="Ingrese su CI" required maxlength="12">
                    <div id="ciError" class="validation-error">Solo se permiten números (exactamente 12 dígitos)</div>
                </div>
                
                <div class="form-group password-group hidden" id="passwordGroup">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="Ingrese su contraseña" maxlength="20">
                    <div id="passwordError" class="validation-error">Solo se permiten letras y números (máximo 20 caracteres)</div>
                </div>
                
                <div class="forgot-password hidden" id="forgotPassword">
                    <a href="#" onclick="mostrarRecuperarContrasena()">Olvidé mi contraseña</a>
                </div>
                
                <button type="submit" class="btn">Iniciar Sesión</button>
            </form>
            
            <div id="registerSection">
                <!-- Botón para registro de clientes -->
                <button id="registerBtn" class="btn btn-secondary">Registrate aquí</button>
                
                <!-- Enlace para registro de administradores/dueños -->
                <div id="registerAdminOption" class="register-option hidden">
                    <a href="#" onclick="mostrarRegistro()">Registrarse aquí</a>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p>&copy; 2025 Sistema web de reserva para autolavado "la meta"</p>
        </div>
    </div>

    <!-- Modal de Registro de Cliente -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Registro de Nuevo Cliente</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="registerNotification" class="notification"></div>
                
                <form id="registerForm" method="post" action="registrar_cliente.php">
                    <div class="form-group">
                        <label for="regName">Nombre Completo</label>
                        <input type="text" id="regName" name="nombre" placeholder="Ingrese su nombre completo" required maxlength="20">
                        <div id="regNameError" class="validation-error">Solo se permiten letras (máximo 20 caracteres)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="regCI">Cédula de Identidad (CI)</label>
                        <input type="text" id="regCI" name="ci" placeholder="Ingrese su CI" required maxlength="12">
                        <div id="regCIError" class="validation-error">Solo se permiten números (exactamente 12 dígitos)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="regPhone">Teléfono</label>
                        <input type="text" id="regPhone" name="telefono" placeholder="Ingrese su teléfono">
                    </div>
                    
                    <div class="form-group">
                        <label for="regAddress">Dirección</label>
                        <input type="text" id="regAddress" name="direccion" placeholder="Ingrese su dirección" maxlength="20">
                        <div id="regAddressError" class="validation-error">Solo se permiten letras y números (máximo 20 caracteres)</div>
                    </div>
                    
                    <button type="submit" class="btn register-btn">Registrarse</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de Registro de Administrador/Dueño -->
    <div id="registerAdminModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Registro de Nuevo Usuario</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="registerAdminNotification" class="notification"></div>
                
                <form id="registerAdminForm" method="post" action="registrar_usuario.php">
                    <input type="hidden" id="regRol" name="rol" value="">
                    
                    <div class="form-group">
                        <label for="regAdminName">Nombre Completo</label>
                        <input type="text" id="regAdminName" name="nombre" placeholder="Ingrese su nombre completo" required maxlength="20">
                        <div id="regAdminNameError" class="validation-error">Solo se permiten letras (máximo 20 caracteres)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="regAdminCI">Cédula de Identidad (CI)</label>
                        <input type="text" id="regAdminCI" name="ci" placeholder="Ingrese su CI" required maxlength="12">
                        <div id="regAdminCIError" class="validation-error">Solo se permiten números (exactamente 12 dígitos)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="regAdminPassword">Contraseña</label>
                        <input type="password" id="regAdminPassword" name="password" placeholder="Ingrese su contraseña" required maxlength="20">
                        <div id="regAdminPasswordError" class="validation-error">Solo se permiten letras y números (máximo 20 caracteres)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="regAdminConfirmPassword">Confirmar Contraseña</label>
                        <input type="password" id="regAdminConfirmPassword" name="confirm_password" placeholder="Confirme su contraseña" required maxlength="20">
                        <div id="regAdminConfirmPasswordError" class="validation-error">Solo se permiten letras y números (máximo 20 caracteres)</div>
                    </div>
                    
                    <div id="adminLimitMessage" class="notification error hidden">
                        Solo se permiten 5 registros de administradores.
                    </div>
                    
                    <button type="submit" class="btn register-btn">Registrarse</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de Recuperación de Contraseña -->
    <div id="recoverModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Recuperar Contraseña</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="recoverNotification" class="notification"></div>
                
                <form id="recoverForm" method="post" action="recuperar_contrasena.php">
                    <div class="form-group">
                        <label for="recoverCI">Cédula de Identidad (CI)</label>
                        <input type="text" id="recoverCI" name="ci" placeholder="Ingrese su CI" required maxlength="12">
                        <div id="recoverCIError" class="validation-error">Solo se permiten números (exactamente 12 dígitos)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="newPassword">Nueva Contraseña</label>
                        <input type="password" id="newPassword" name="password" placeholder="Ingrese su nueva contraseña" required maxlength="20">
                        <div id="newPasswordError" class="validation-error">Solo se permiten letras y números (máximo 20 caracteres)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmPassword">Confirmar Contraseña</label>
                        <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirme su nueva contraseña" required maxlength="20">
                        <div id="confirmPasswordError" class="validation-error">Solo se permiten letras y números (máximo 20 caracteres)</div>
                    </div>
                    
                    <button type="submit" class="btn">Cambiar Contraseña</button>
                </form>
            </div>
        </div>
    </div>

    <style>
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 8px;
            width: 400px;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            margin: 0;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .close {
            font-size: 24px;
            cursor: pointer;
            color: #777;
        }
        
        .close:hover {
            color: var(--dark-color);
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const roleOptions = document.querySelectorAll('.role-option');
            const rolInput = document.getElementById('rol');
            const passwordGroup = document.getElementById('passwordGroup');
            const forgotPassword = document.getElementById('forgotPassword');
            const registerBtn = document.getElementById('registerBtn');
            const registerAdminOption = document.getElementById('registerAdminOption');
            const registerModal = document.getElementById('registerModal');
            const registerAdminModal = document.getElementById('registerAdminModal');
            const recoverModal = document.getElementById('recoverModal');
            const closeBtns = document.querySelectorAll('.close');
            
            // Validación para campos de nombre (solo letras y espacios, máximo 20)
            const nombreInputs = document.querySelectorAll('#username, #regName, #regAdminName');
            nombreInputs.forEach(input => {
                input.addEventListener('input', function() {
                    // Eliminar caracteres no permitidos
                    this.value = this.value.replace(/[^A-Za-z\s]/g, '');
                    // Limitar longitud
                    if (this.value.length > 20) {
                        this.value = this.value.substring(0, 20);
                    }
                    // Mostrar/ocultar mensaje de error
                    const errorElement = document.getElementById(this.id + 'Error');
                    if (this.value.length > 0 && !/^[A-Za-z\s]+$/.test(this.value)) {
                        errorElement.style.display = 'block';
                    } else {
                        errorElement.style.display = 'none';
                    }
                });
            });
            
            // Validación para campos de CI (solo números, exactamente 12)
            const ciInputs = document.querySelectorAll('#ci, #regCI, #regAdminCI, #recoverCI');
            ciInputs.forEach(input => {
                input.addEventListener('input', function() {
                    // Eliminar caracteres no numéricos
                    this.value = this.value.replace(/[^0-9]/g, '');
                    // Limitar a 12 dígitos
                    if (this.value.length > 12) {
                        this.value = this.value.substring(0, 12);
                    }
                    // Mostrar/ocultar mensaje de error
                    const errorElement = document.getElementById(this.id + 'Error');
                    if (this.value.length > 0 && this.value.length !== 12) {
                        errorElement.style.display = 'block';
                    } else {
                        errorElement.style.display = 'none';
                    }
                });
            });
            
            // Validación para campos de contraseña (solo letras y números, máximo 20)
            const passwordInputs = document.querySelectorAll('#password, #regAdminPassword, #newPassword, #confirmPassword, #regAdminConfirmPassword');
            passwordInputs.forEach(input => {
                input.addEventListener('input', function() {
                    // Eliminar caracteres no permitidos
                    this.value = this.value.replace(/[^A-Za-z0-9]/g, '');
                    // Limitar longitud
                    if (this.value.length > 20) {
                        this.value = this.value.substring(0, 20);
                    }
                    // Mostrar/ocultar mensaje de error
                    const errorElement = document.getElementById(this.id + 'Error');
                    if (this.value.length > 0 && !/^[A-Za-z0-9]+$/.test(this.value)) {
                        errorElement.style.display = 'block';
                    } else {
                        errorElement.style.display = 'none';
                    }
                });
            });
            
            // Validación para campo de dirección (solo letras, números y espacios, máximo 20)
            const direccionInput = document.querySelector('#regAddress');
            if (direccionInput) {
                direccionInput.addEventListener('input', function() {
                    // Eliminar caracteres no permitidos
                    this.value = this.value.replace(/[^A-Za-z0-9\s]/g, '');
                    // Limitar longitud
                    if (this.value.length > 20) {
                        this.value = this.value.substring(0, 20);
                    }
                    // Mostrar/ocultar mensaje de error
                    const errorElement = document.getElementById(this.id + 'Error');
                    if (this.value.length > 0 && !/^[A-Za-z0-9\s]+$/.test(this.value)) {
                        errorElement.style.display = 'block';
                    } else {
                        errorElement.style.display = 'none';
                    }
                });
            }
            
            // Selección de rol
            roleOptions.forEach(option => {
                option.addEventListener('click', function() {
                    roleOptions.forEach(opt => opt.classList.remove('active'));
                    this.classList.add('active');
                    rolInput.value = this.getAttribute('data-role');
                    
                    // Mostrar/ocultar campos según el rol
                    if (this.getAttribute('data-role') === 'cliente') {
                        passwordGroup.classList.add('hidden');
                        forgotPassword.classList.add('hidden');
                        registerBtn.classList.remove('hidden');
                        registerAdminOption.classList.add('hidden');
                    } else {
                        passwordGroup.classList.remove('hidden');
                        forgotPassword.classList.remove('hidden');
                        registerBtn.classList.add('hidden');
                        registerAdminOption.classList.remove('hidden');
                    }
                });
            });
            
            // Abrir modal de registro de cliente
            registerBtn.addEventListener('click', function() {
                registerModal.style.display = 'flex';
            });
            
            // Cerrar modales
            closeBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    this.closest('.modal').style.display = 'none';
                });
            });
            
            // Cerrar modal al hacer clic fuera del contenido
            window.addEventListener('click', function(event) {
                if (event.target.classList.contains('modal')) {
                    event.target.style.display = 'none';
                }
            });
        });
        
        // Función para mostrar el modal de registro de administrador/dueño
        function mostrarRegistro() {
            const rol = document.getElementById('rol').value;
            document.getElementById('regRol').value = rol;
            
            // Verificar si es administrador y ya se alcanzó el límite
            if (rol === 'administrador') {
                // Hacer una petición AJAX para verificar el contador
                fetch('verificar_registros_admin.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.limite_alcanzado) {
                            document.getElementById('adminLimitMessage').classList.remove('hidden');
                            document.querySelector('#registerAdminForm button[type="submit"]').disabled = true;
                        } else {
                            document.getElementById('adminLimitMessage').classList.add('hidden');
                            document.querySelector('#registerAdminForm button[type="submit"]').disabled = false;
                        }
                        document.getElementById('registerAdminModal').style.display = 'flex';
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        document.getElementById('registerAdminModal').style.display = 'flex';
                    });
            } else {
                document.getElementById('registerAdminModal').style.display = 'flex';
            }
        }
        
        // Función para mostrar el modal de recuperación de contraseña
        function mostrarRecuperarContrasena() {
            document.getElementById('recoverModal').style.display = 'flex';
        }
    </script>
</body>
</html>