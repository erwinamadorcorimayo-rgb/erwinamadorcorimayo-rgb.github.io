<?php
session_start();

// Vaciar todas las variables de sesión
$_SESSION = [];

// Destruir completamente la sesión
session_destroy();

// Redirigir al login
header("Location: index.php");
exit();
?>