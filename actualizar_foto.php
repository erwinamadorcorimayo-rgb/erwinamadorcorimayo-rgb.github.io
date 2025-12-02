<?php
session_start();
include 'conexion.php';

// Verificar si el cliente ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'cliente') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verificar si se subió un archivo
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $archivo = $_FILES['foto'];
        $tipo = $archivo['type'];
        $tamano = $archivo['size'];
        $temp = $archivo['tmp_name'];
        
        // Validar tipo de archivo
        if (($tipo == 'image/jpeg' || $tipo == 'image/png') && $tamano < 2097152) {
            // Leer el contenido del archivo
            $fp = fopen($temp, 'r');
            $contenido = fread($fp, $tamano);
            $contenido = addslashes($contenido);
            fclose($fp);
            
            $conexion = new Conexion();
            $pdo = $conexion->getConexion();
            
            try {
                // Actualizar foto del cliente
                $stmt = $pdo->prepare("UPDATE lavadero_clientes SET foto = ? WHERE ci = ?");
                $stmt->execute([$contenido, $_SESSION['ci']]);
                
                $_SESSION['foto_actualizada'] = "Foto actualizada correctamente";
                header("Location: gestion_clientes.php");
                exit();
                
            } catch (PDOException $e) {
                $_SESSION['error_foto'] = "Error: " . $e->getMessage();
                header("Location: gestion_clientes.php");
                exit();
            }
        } else {
            $_SESSION['error_foto'] = "El archivo debe ser JPG o PNG y no superar 2MB";
            header("Location: gestion_clientes.php");
            exit();
        }
    } else {
        $_SESSION['error_foto'] = "Debe seleccionar una imagen";
        header("Location: gestion_clientes.php");
        exit();
    }
} else {
    header("Location: gestion_clientes.php");
    exit();
}
?>