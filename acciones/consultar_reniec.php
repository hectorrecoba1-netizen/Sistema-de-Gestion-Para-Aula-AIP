<?php
// ===================================================================
// ARCHIVO: consultar_reniec.php 
// ===================================================================

session_start();
header('Content-Type: application/json');

// Verificar autenticación
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] !== 'admin') {
    echo json_encode([
        'success' => false,
        'message' => 'No autorizado'
    ]);
    exit();
}

// Verificar que se recibió el DNI
if (!isset($_POST['dni']) || empty($_POST['dni'])) {
    echo json_encode([
        'success' => false,
        'message' => 'DNI no proporcionado'
    ]);
    exit();
}

$dni = trim($_POST['dni']);

// Validar formato de DNI (8 dígitos)
if (!preg_match('/^\d{8}$/', $dni)) {
    echo json_encode([
        'success' => false,
        'message' => 'DNI inválido. Debe tener 8 dígitos'
    ]);
    exit();
}

// ===================================================================
// CONFIGURACIÓN API DE RENIEC - MIAPI CLOUD
// ===================================================================
$API_TOKEN = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJ1c2VyX2lkIjo0MTgsImV4cCI6MTc2MTc1OTg1MH0.NKtt6zkFOvuUREI-cSemzVyrqY47OiUKpIScqnN44Tk';

// ===================================================================
// LLAMADA A LA API - MIAPI CLOUD
// ===================================================================
try {
    $ch = curl_init();
    
    // URL de MiAPI Cloud 
    $url = 'https://miapi.cloud/v1/dni/' . $dni;
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $API_TOKEN,
            'Accept: application/json'
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    
    curl_close($ch);
    
    // Verificar errores de CURL
    if ($curl_error) {
        echo json_encode([
            'success' => false,
            'message' => 'Error de conexión: ' . $curl_error,
            'debug' => [
                'url' => $url,
                'curl_error' => $curl_error
            ]
        ]);
        exit();
    }
    
    // Decodificar respuesta para ver el mensaje de error
    $data = json_decode($response, true);
    
    // Verificar código HTTP
    if ($http_code !== 200) {
        $error_message = 'Error en la API (Código: ' . $http_code . ')';
        
        // Mensajes específicos según el código
        if ($http_code == 401) {
            $error_message = 'Token de API inválido o expirado. Verifica tu token en miapi.cloud';
        } elseif ($http_code == 403) {
            $error_message = 'Acceso denegado. Verifica que tu cuenta tenga créditos disponibles';
        } elseif ($http_code == 404) {
            $error_message = 'DNI no encontrado en RENIEC';
        } elseif ($http_code == 429) {
            $error_message = 'Límite de consultas excedido. Espera unos minutos';
        }
        
        echo json_encode([
            'success' => false,
            'message' => $error_message,
            'debug' => [
                'http_code' => $http_code,
                'response' => $data,
                'url' => $url
            ]
        ]);
        exit();
    }
    
    // MiAPI Cloud devuelve la respuesta 
    // Verificar si la respuesta es válida
    if (!$data) {
        echo json_encode([
            'success' => false,
            'message' => 'Respuesta inválida de la API',
            'debug' => [
                'response' => $response
            ]
        ]);
        exit();
    }
    
    // Verificar que la respuesta tenga el formato correcto de MiAPI Cloud
    if (!isset($data['datos'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Formato de respuesta inválido de la API',
            'debug' => [
                'response' => $data
            ]
        ]);
        exit();
    }
    
    // Extraer datos del formato MiAPI Cloud: response.datos
    $nombres = $data['datos']['nombres'] ?? '';
    $apellido_paterno = $data['datos']['ape_paterno'] ?? '';
    $apellido_materno = $data['datos']['ape_materno'] ?? '';
    
    // Verificar que tengamos nombres y apellido paterno
    if (empty($nombres) || empty($apellido_paterno)) {
        echo json_encode([
            'success' => false,
            'message' => 'DNI no encontrado en RENIEC o datos incompletos',
            'debug' => [
                'response' => $data
            ]
        ]);
        exit();
    }
    
    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'data' => [
            'dni' => $dni,
            'nombres' => $nombres,
            'apellido_paterno' => $apellido_paterno,
            'apellido_materno' => $apellido_materno,
            'nombre_completo' => trim($nombres . ' ' . $apellido_paterno . ' ' . $apellido_materno)
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error del servidor: ' . $e->getMessage()
    ]);
}
?>

