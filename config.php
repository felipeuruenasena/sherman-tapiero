<?php
$host = 'localhost';       
$user = 'root';            
$pass = '';                
$dbname = 'billetera_app';  


$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Error de conexión a la base de datos: " . $conn->connect_error);
}

$conn->set_charset("utf8");

/**

 * @param string 
 * @return string 
 */
function limpiar_dato($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

/**
 * Función para validar formato de teléfono colombiano
 * @param string 
 * @return boolean 
 */
function validar_telefono($telefono) {
    // Validar que tenga 10 dígitos y empiece con 3
    return preg_match('/^3[0-9]{9}$/', $telefono);
}

