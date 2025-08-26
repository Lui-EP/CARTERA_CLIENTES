<?php
// Configuración del servicio SOAP
$wsdl_url = "http://clientesws.somee.com/clienteswebservice.asmx?wsdl";

// Variables para manejar mensajes
$mensaje = "";
$error = "";

// Función para crear cliente SOAP
function crearClienteSOAP() {
    global $wsdl_url;
    try {
        $options = array(
            'soap_version' => SOAP_1_1,
            'exceptions' => true,
            'trace' => 1,
            'cache_wsdl' => WSDL_CACHE_NONE
        );
        return new SoapClient($wsdl_url, $options);
    } catch (Exception $e) {
        return null;
    }
}

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cliente_soap = crearClienteSOAP();
    
    if (!$cliente_soap) {
        $error = "Error: No se pudo conectar al servicio SOAP";
    } else {
        try {
            // Guardar cliente
            if (isset($_POST['guardar_cliente'])) {
                // Probamos diferentes estructuras de parámetros con los nombres correctos
                try {
                    $params = new stdClass();
                    $params->nombre = $_POST['nombre'];
                    $params->telefono = $_POST['telefono'];
                    $params->direccion = $_POST['direccion'];
                    $params->CodigoPostal = $_POST['codigo_postal'];
                    $params->fechaNacimiento = $_POST['fecha_nacimiento'];
                    
                    $resultado = $cliente_soap->GuardarCliente($params);
                    $mensaje = "Cliente guardado exitosamente";
                } catch (Exception $e1) {
                    // Si falla, probamos con array simple
                    try {
                        $params = array(
                            'nombre' => $_POST['nombre'],
                            'telefono' => $_POST['telefono'],
                            'direccion' => $_POST['direccion'],
                            'CodigoPostal' => $_POST['codigo_postal'],
                            'fechaNacimiento' => $_POST['fecha_nacimiento']
                        );
                        $resultado = $cliente_soap->GuardarCliente($params);
                        $mensaje = "Cliente guardado exitosamente";
                    } catch (Exception $e2) {
                        throw new Exception("Error al guardar: " . $e2->getMessage());
                    }
                }
            }
            
            // Modificar cliente
            if (isset($_POST['modificar_cliente'])) {
                try {
                    $params = new stdClass();
                    $params->id = $_POST['id_cliente'];
                    $params->nombre = $_POST['nombre'];
                    $params->telefono = $_POST['telefono'];
                    $params->direccion = $_POST['direccion'];
                    $params->CodigoPostal = $_POST['codigo_postal'];
                    $params->fechaNacimiento = $_POST['fecha_nacimiento'];
                    
                    $resultado = $cliente_soap->ModificarCliente($params);
                    $mensaje = "Cliente modificado exitosamente";
                } catch (Exception $e1) {
                    try {
                        $params = array(
                            'id' => $_POST['id_cliente'],
                            'nombre' => $_POST['nombre'],
                            'telefono' => $_POST['telefono'],
                            'direccion' => $_POST['direccion'],
                            'CodigoPostal' => $_POST['codigo_postal'],
                            'fechaNacimiento' => $_POST['fecha_nacimiento']
                        );
                        $resultado = $cliente_soap->ModificarCliente($params);
                        $mensaje = "Cliente modificado exitosamente";
                    } catch (Exception $e2) {
                        throw new Exception("Error al modificar: " . $e2->getMessage());
                    }
                }
            }
            
            // Eliminar cliente
            if (isset($_POST['eliminar_cliente'])) {
                try {
                    $params = new stdClass();
                    $params->id = $_POST['id_eliminar'];
                    $resultado = $cliente_soap->EliminarCliente($params);
                    $mensaje = "Cliente eliminado exitosamente";
                } catch (Exception $e1) {
                    try {
                        $params = array('id' => $_POST['id_eliminar']);
                        $resultado = $cliente_soap->EliminarCliente($params);
                        $mensaje = "Cliente eliminado exitosamente";
                    } catch (Exception $e2) {
                        throw new Exception("Error al eliminar: " . $e2->getMessage());
                    }
                }
            }
            
        } catch (Exception $e) {
            $error = "Error en la operación: " . $e->getMessage();
        }
    }
}

// Obtener lista de clientes
$clientes = array();
$cliente_soap = crearClienteSOAP();
if ($cliente_soap) {
    try {
        // Intentamos diferentes formas de llamar al método
        $resultado = null;
        
        // Primer intento: sin parámetros
        try {
            $resultado = $cliente_soap->ObtenerClientes();
        } catch (Exception $e1) {
            // Segundo intento: con objeto vacío
            try {
                $params = new stdClass();
                $resultado = $cliente_soap->ObtenerClientes($params);
            } catch (Exception $e2) {
                // Tercer intento: con array vacío
                $params = array();
                $resultado = $cliente_soap->ObtenerClientes($params);
            }
        }
        
        
        // Procesamos diferentes estructuras de respuesta
        if (isset($resultado->ObtenerClientesResult)) {
            $clientes_data = $resultado->ObtenerClientesResult;
            
            // Si hay un array de clientes
            if (isset($clientes_data->Cliente)) {
                $clientes = $clientes_data->Cliente;
            } 
            // Si los clientes están directamente en el resultado
            elseif (is_array($clientes_data)) {
                $clientes = $clientes_data;
            }
            // Si es un solo cliente
            elseif (is_object($clientes_data)) {
                $clientes = array($clientes_data);
            }
        } 
        // Si la respuesta viene directamente
        elseif (isset($resultado) && !empty($resultado)) {
            if (is_array($resultado)) {
                $clientes = $resultado;
            } elseif (is_object($resultado)) {
                $clientes = array($resultado);
            }
        }
        
        // Asegurar que $clientes sea un array
        if (!is_array($clientes) && !empty($clientes)) {
            $clientes = array($clientes);
        }
        
    } catch (Exception $e) {
        $error = "Error al obtener clientes: " . $e->getMessage();
    }
}

// Filtrar clientes si se envió el formulario de filtro
$clientes_filtrados = $clientes;
if (isset($_GET['filtro']) && !empty($_GET['filtro'])) {
    $cliente_soap = crearClienteSOAP();
    if ($cliente_soap) {
        try {
            $params = new stdClass();
            $params->filtro = $_GET['filtro'];
            
            $resultado = $cliente_soap->FiltrarClientes($params);
            
            if (isset($resultado->FiltrarClientesResult)) {
                $clientes_filtrados = $resultado->FiltrarClientesResult;
            } elseif (isset($resultado)) {
                $clientes_filtrados = $resultado;
            }
            
            if (!is_array($clientes_filtrados) && !empty($clientes_filtrados)) {
                $clientes_filtrados = array($clientes_filtrados);
            }
        } catch (Exception $e) {
            // Si falla con stdClass, probamos con array
            try {
                $params = array('filtro' => $_GET['filtro']);
                $resultado = $cliente_soap->FiltrarClientes($params);
                
                if (isset($resultado->FiltrarClientesResult)) {
                    $clientes_filtrados = $resultado->FiltrarClientesResult;
                } elseif (isset($resultado)) {
                    $clientes_filtrados = $resultado;
                }
                
                if (!is_array($clientes_filtrados) && !empty($clientes_filtrados)) {
                    $clientes_filtrados = array($clientes_filtrados);
                }
            } catch (Exception $e2) {
                $error = "Error al filtrar: " . $e2->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Clientes</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f2f5;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .dashboard {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .panel {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e1e5e9;
        }
        
        .panel h2 {
            color: #4a5568;
            margin-bottom: 20px;
            font-size: 1.5rem;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #2d3748;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            transition: all 0.3s;
            margin-right: 10px;
            margin-bottom: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff5252 100%);
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #ffa726 0%, #ff9800 100%);
            color: white;
        }
        
        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 167, 38, 0.4);
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: bold;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .clientes-grid {
            display: grid;
            gap: 20px;
        }
        
        .cliente-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
            transition: transform 0.2s;
        }
        
        .cliente-card:hover {
            transform: translateX(5px);
        }
        
        .cliente-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .cliente-info strong {
            color: #4a5568;
        }
        
        .actions {
            text-align: right;
        }
        
        .search-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .search-form {
            display: flex;
            gap: 10px;
            align-items: end;
        }
        
        .search-form input {
            flex: 1;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
        }
        
        @media (max-width: 768px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
            
            .cliente-info {
                grid-template-columns: 1fr;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .search-form input {
                margin-bottom: 10px;
            }
        }
        
        .stats {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stats h3 {
            color: #667eea;
            font-size: 2rem;
            margin-bottom: 5px;
        }
        
        .tabs {
            display: flex;
            background: white;
            border-radius: 10px 10px 0 0;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .tab {
            padding: 15px 25px;
            background: #f8f9fa;
            border: none;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            flex: 1;
        }
        
        .tab.active {
            background: #667eea;
            color: white;
        }
        
        .tab:hover:not(.active) {
            background: #e9ecef;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>🏢 Sistema de Gestión de Clientes</h1>
            <p>Administra tu cartera de clientes de forma fácil y eficiente</p>
        </div>

        <!-- Mensajes -->
        <?php if ($mensaje): ?>
            <div class="alert alert-success">
                ✅ <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                ❌ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="stats">
            <h3><?= count($clientes) ?></h3>
            <p>Total de Clientes Registrados</p>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="showTab('agregar')">➕ Agregar Cliente</button>
            <button class="tab" onclick="showTab('modificar')">✏️ Modificar Cliente</button>
            <button class="tab" onclick="showTab('eliminar')">🗑️ Eliminar Cliente</button>
        </div>

        <!-- Dashboard -->
        <div class="dashboard">
            <!-- Panel de Formularios -->
            <div class="panel">
                <!-- Formulario Agregar Cliente -->
                <div id="agregar" class="tab-content active">
                    <h2>Agregar Nuevo Cliente</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label>Nombre Completo:</label>
                            <input type="text" name="nombre" required>
                        </div>
                        <div class="form-group">
                            <label>Teléfono:</label>
                            <input type="tel" name="telefono" required>
                        </div>
                        <div class="form-group">
                            <label>Dirección:</label>
                            <input type="text" name="direccion" required>
                        </div>
                        <div class="form-group">
                            <label>Código Postal:</label>
                            <input type="text" name="codigo_postal" required>
                        </div>
                        <div class="form-group">
                            <label>Fecha de Nacimiento:</label>
                            <input type="date" name="fecha_nacimiento" required>
                        </div>
                        <button type="submit" name="guardar_cliente" class="btn btn-primary">
                            💾 Guardar Cliente
                        </button>
                        <small style="display: block; margin-top: 10px; color: #666;">
                            💡 Después de guardar, haz clic en "Actualizar Lista" para ver el nuevo cliente
                        </small>
                    </form>
                </div>

                <!-- Formulario Modificar Cliente -->
                <div id="modificar" class="tab-content">
                    <h2>Modificar Cliente</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label>ID del Cliente:</label>
                            <input type="number" name="id_cliente" required>
                        </div>
                        <div class="form-group">
                            <label>Nombre Completo:</label>
                            <input type="text" name="nombre" required>
                        </div>
                        <div class="form-group">
                            <label>Teléfono:</label>
                            <input type="tel" name="telefono" required>
                        </div>
                        <div class="form-group">
                            <label>Dirección:</label>
                            <input type="text" name="direccion" required>
                        </div>
                        <div class="form-group">
                            <label>Código Postal:</label>
                            <input type="text" name="codigo_postal" required>
                        </div>
                        <div class="form-group">
                            <label>Fecha de Nacimiento:</label>
                            <input type="date" name="fecha_nacimiento" required>
                        </div>
                        <button type="submit" name="modificar_cliente" class="btn btn-warning">
                            ✏️ Modificar Cliente
                        </button>
                        <small style="display: block; margin-top: 10px; color: #666;">
                            💡 Después de modificar, haz clic en "Actualizar Lista" para ver los cambios
                        </small>
                    </form>
                </div>

                <!-- Formulario Eliminar Cliente -->
                <div id="eliminar" class="tab-content">
                    <h2>Eliminar Cliente</h2>
                    <form method="POST" onsubmit="return confirm('¿Estás seguro de eliminar este cliente?')">
                        <div class="form-group">
                            <label>ID del Cliente a Eliminar:</label>
                            <input type="number" name="id_eliminar" required>
                        </div>
                        <button type="submit" name="eliminar_cliente" class="btn btn-danger">
                            🗑️ Eliminar Cliente
                        </button>
                        <small style="display: block; margin-top: 10px; color: #666;">
                            💡 Después de eliminar, haz clic en "Actualizar Lista" para ver los cambios
                        </small>
                    </form>
                </div>
            </div>

            <!-- Panel de Lista de Clientes -->
            <div class="panel">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2 style="margin-bottom: 0;">Lista de Clientes</h2>
                    <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-primary">🔄 Actualizar Lista</a>
                </div>
                
                <!-- Filtro de búsqueda -->
                <div class="search-box">
                    <form method="GET" class="search-form">
                        <input type="text" name="filtro" placeholder="Buscar cliente por nombre..." 
                               value="<?= htmlspecialchars($_GET['filtro'] ?? '') ?>">
                        <button type="submit" class="btn btn-primary">🔍 Buscar</button>
                        <?php if (isset($_GET['filtro'])): ?>
                            <a href="?" class="btn btn-warning">🔄 Ver Todos</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="clientes-grid">
                    <?php if (empty($clientes)): ?>
                        <div style="text-align: center; padding: 40px; color: #666;">
                            <p>📋 No hay clientes registrados</p>
                            <p><small>Total encontrados: <?= count($clientes) ?> clientes</small></p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($clientes_filtrados as $cliente): ?>
                            <div class="cliente-card">
                                <div class="cliente-info">
                                    <div><strong>ID:</strong> <?= htmlspecialchars($cliente->id ?? $cliente->Id ?? 'N/A') ?></div>
                                    <div><strong>Nombre:</strong> <?= htmlspecialchars($cliente->nombre ?? $cliente->Nombre ?? 'N/A') ?></div>
                                    <div><strong>Teléfono:</strong> <?= htmlspecialchars($cliente->telefono ?? $cliente->Telefono ?? 'N/A') ?></div>
                                    <div><strong>Dirección:</strong> <?= htmlspecialchars($cliente->direccion ?? $cliente->Direccion ?? 'N/A') ?></div>
                                    <div><strong>Código Postal:</strong> <?= htmlspecialchars($cliente->CodigoPostal ?? $cliente->cp ?? 'N/A') ?></div>
                                    <div><strong>Fecha Nacimiento:</strong> <?= htmlspecialchars($cliente->fechaNacimiento ?? $cliente->FechaNacimiento ?? 'N/A') ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Ocultar todos los contenidos de tabs
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => content.classList.remove('active'));
            
            // Remover clase active de todos los tabs
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => tab.classList.remove('active'));
            
            // Mostrar el contenido seleccionado
            document.getElementById(tabName).classList.add('active');
            
            // Activar el tab seleccionado
            event.target.classList.add('active');
        }
    </script>
</body>
</html>