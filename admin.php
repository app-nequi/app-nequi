<?php
session_start();

// CONTRASEÑA DEL PANEL - ¡CAMBIA ESTA CONTRASEÑA!
$admin_password = "Napo0302";

// Verificar login
if (!isset($_SESSION['admin_logged_in'])) {
    if (isset($_POST['password'])) {
        if ($_POST['password'] === $admin_password) {
            $_SESSION['admin_logged_in'] = true;
            header('Location: admin.php');
            exit;
        } else {
            $error = "Contraseña incorrecta";
        }
    }
    
    // Mostrar formulario de login
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Panel de Administración - Nequi</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { 
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                background: linear-gradient(135deg, #b71f61 0%, #1F0020 100%);
                display: flex; 
                justify-content: center; 
                align-items: center; 
                height: 100vh; 
            }
            .login-container { 
                background: white; 
                padding: 40px; 
                border-radius: 15px; 
                box-shadow: 0 15px 35px rgba(0,0,0,0.3); 
                width: 100%;
                max-width: 400px; 
                text-align: center;
            }
            .login-container h2 { 
                color: #b71f61; 
                margin-bottom: 10px;
                font-size: 24px;
            }
            .login-container p {
                color: #666;
                margin-bottom: 30px;
            }
            .login-container input[type="password"] { 
                width: 100%; 
                padding: 15px; 
                margin: 10px 0; 
                border: 2px solid #e1e1e1; 
                border-radius: 8px; 
                font-size: 16px;
                transition: border-color 0.3s;
            }
            .login-container input[type="password"]:focus {
                border-color: #b71f61;
                outline: none;
            }
            .login-container button { 
                width: 100%; 
                padding: 15px; 
                background: #b71f61;
                color: white; 
                border: none; 
                border-radius: 8px; 
                cursor: pointer; 
                font-size: 16px;
                font-weight: bold;
                transition: transform 0.2s;
            }
            .login-container button:hover { 
                transform: translateY(-2px);
                background: #a21757;
            }
            .error { 
                color: #e74c3c; 
                text-align: center; 
                margin-bottom: 15px; 
                padding: 10px;
                background: #ffeaea;
                border-radius: 5px;
                border: 1px solid #ffcdd2;
            }
            .nequi-logo {
                width: 180px;
                margin-bottom: 20px;
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="logo">
                <img src="https://www.valoraanalitik.com/wp-content/uploads/2023/10/Nequi-3.jpg" alt="Nequi" class="nequi-logo">
            </div>
            <h2>Panel de Administración</h2>
            <p>Ingresa la contraseña para continuar</p>
            <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
            <form method="POST">
                <input type="password" name="password" placeholder="Contraseña de administración" required>
                <button type="submit">Entrar al Panel</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Cargar sesiones
$sessions_file = 'sessions.json';
$sessions = [];

if (file_exists($sessions_file)) {
    $sessions_data = file_get_contents($sessions_file);
    $sessions = json_decode($sessions_data, true) ?: [];
}

// Procesar acciones
if (isset($_POST['action'])) {
    $session_id = $_POST['session_id'] ?? '';
    
    if (isset($sessions[$session_id])) {
        switch ($_POST['action']) {
            case 'approve':
                $sessions[$session_id]['status'] = 'approved';
                $sessions[$session_id]['admin_action'] = 'approved';
                $sessions[$session_id]['admin_time'] = date('Y-m-d H:i:s');
                break;
                
            case 'reject':
                $sessions[$session_id]['status'] = 'rejected';
                $sessions[$session_id]['admin_action'] = 'rejected';
                $sessions[$session_id]['admin_time'] = date('Y-m-d H:i:s');
                break;
                
            case 'delete':
                unset($sessions[$session_id]);
                break;
        }
        
        file_put_contents($sessions_file, json_encode($sessions, JSON_PRETTY_PRINT));
    }
    
    if ($_POST['action'] === 'delete_all') {
        file_put_contents($sessions_file, json_encode([]));
        $sessions = [];
    }
    
    header('Location: admin.php');
    exit;
}

// Función para generar archivo TXT con todos los datos
if (isset($_GET['download'])) {
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="datos_nequi_' . date('Y-m-d_H-i-s') . '.txt"');
    
    foreach ($sessions as $session_id => $session) {
        echo "=== SESIÓN: " . substr($session_id, 0, 15) . "... ===\n";
        if (isset($session['datos_completos'])) {
            foreach ($session['datos_completos'] as $key => $value) {
                echo ucfirst(str_replace('_', ' ', $key)) . ": " . $value . "\n";
            }
        } else {
            echo "Teléfono: " . ($session['phone'] ?? 'N/A') . "\n";
            echo "IP: " . ($session['ip'] ?? 'N/A') . "\n";
            echo "Código: " . ($session['code'] ?? 'N/A') . "\n";
            echo "Hora Teléfono: " . ($session['timestamp'] ?? 'N/A') . "\n";
            echo "Dispositivo: " . ($session['device'] ?? 'N/A') . "\n";
        }
        echo "Estado: " . ($session['status'] ?? 'pending') . "\n";
        echo "Paso: " . ($session['step'] ?? 'phone') . "\n";
        echo "\n" . str_repeat("-", 50) . "\n\n";
    }
    exit;
}

// Estadísticas
$total_sessions = count($sessions);
$pending_sessions = count(array_filter($sessions, function($session) {
    return ($session['status'] ?? 'pending') === 'pending';
}));
$approved_sessions = count(array_filter($sessions, function($session) {
    return ($session['status'] ?? 'pending') === 'approved';
}));
$rejected_sessions = count(array_filter($sessions, function($session) {
    return ($session['status'] ?? 'pending') === 'rejected';
}));
?>
<!DOCTYPE html>
<html>
<head>
    <title>Panel de Control - Nequi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f8f9fa; 
            padding: 20px; 
            color: #333;
        }
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
            background: white; 
            padding: 30px; 
            border-radius: 15px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.08); 
        }
        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 30px; 
            padding-bottom: 20px;
            border-bottom: 2px solid #e9ecef;
        }
        .header h1 { 
            color: #b71f61; 
            margin: 0;
            font-size: 28px;
        }
        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }
        .stat-card.total { border-left-color: #3498db; }
        .stat-card.pending { border-left-color: #f39c12; }
        .stat-card.approved { border-left-color: #27ae60; }
        .stat-card.rejected { border-left-color: #b71f61; }
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            color: #7f8c8d;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .total .stat-number { color: #3498db; }
        .pending .stat-number { color: #f39c12; }
        .approved .stat-number { color: #27ae60; }
        .rejected .stat-number { color: #b71f61; }
        .sessions-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .sessions-table th,
        .sessions-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        .sessions-table th {
            background: #2c3e50;
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85em;
            letter-spacing: 1px;
        }
        .sessions-table tr:hover {
            background: #f8f9fa;
        }
        .session-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d1edff; color: #0c5460; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.85em;
            font-weight: bold;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-approve { background: #28a745; color: white; }
        .btn-approve:hover { background: #218838; }
        .btn-reject { background: #b71f61; color: white; }
        .btn-reject:hover { background: #a21757; }
        .btn-delete { background: #6c757d; color: white; }
        .btn-delete:hover { background: #5a6268; }
        .btn-danger { background: #b71f61; color: white; padding: 10px 20px; }
        .btn-danger:hover { background: #a21757; }
        .btn-logout { background: #6c757d; color: white; padding: 10px 20px; }
        .btn-logout:hover { background: #5a6268; }
        .btn-download { background: #17a2b8; color: white; padding: 10px 20px; }
        .btn-download:hover { background: #138496; }
        .no-data {
            text-align: center;
            padding: 40px;
            color: #6c757d;
            font-style: italic;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .timestamp {
            font-size: 0.8em;
            color: #6c757d;
        }
        .section-title {
            margin: 30px 0 15px 0;
            color: #2c3e50;
            font-size: 1.5em;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
        }
        .session-id {
            font-family: 'Courier New', monospace;
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 0.8em;
        }
        .data-highlight {
            background: #e3f2fd;
            padding: 4px 8px;
            border-radius: 3px;
            font-weight: bold;
            font-family: 'Courier New', monospace;
        }
        .nequi-logo-small {
            width: 120px;
            margin-right: 15px;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div style="display: flex; align-items: center;">
                <img src="https://www.valoraanalitik.com/wp-content/uploads/2023/10/Nequi-3.jpg" alt="Nequi" class="nequi-logo-small">
                <h1><i class="fas fa-shield-alt"></i> Panel de Control - Nequi</h1>
            </div>
            <div class="header-actions">
                <a href="?download=1" class="btn btn-download">
                    <i class="fas fa-download"></i> Descargar TXT
                </a>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="action" value="delete_all" class="btn btn-danger" 
                            onclick="return confirm('¿Estás seguro de que quieres eliminar TODAS las sesiones?')">
                        <i class="fas fa-trash"></i> Limpiar Todo
                    </button>
                </form>
                <a href="?logout=1" class="btn btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>

        <?php if ($total_sessions > 0): ?>
        <div class="stats-container">
            <div class="stat-card total">
                <div class="stat-number"><?php echo $total_sessions; ?></div>
                <div class="stat-label">Total Sesiones</div>
            </div>
            <div class="stat-card pending">
                <div class="stat-number"><?php echo $pending_sessions; ?></div>
                <div class="stat-label">Pendientes</div>
            </div>
            <div class="stat-card approved">
                <div class="stat-number"><?php echo $approved_sessions; ?></div>
                <div class="stat-label">Aprobadas</div>
            </div>
            <div class="stat-card rejected">
                <div class="stat-number"><?php echo $rejected_sessions; ?></div>
                <div class="stat-label">Rechazadas</div>
            </div>
        </div>
        <?php endif; ?>

        <h2 class="section-title"><i class="fas fa-list"></i> Sesiones Activas</h2>
        
        <?php if (empty($sessions)): ?>
            <div class="no-data">
                <i class="fas fa-inbox" style="font-size: 3em; margin-bottom: 15px;"></i>
                <p>No hay sesiones activas en este momento</p>
            </div>
        <?php else: ?>
            <table class="sessions-table">
                <thead>
                    <tr>
                        <th>ID Sesión</th>
                        <th>Teléfono</th>
                        <th>Código</th>
                        <th>IP</th>
                        <th>Dispositivo</th>
                        <th>Estado</th>
                        <th>Paso Actual</th>
                        <th>Última Actividad</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $session_id => $session): 
                        $status = $session['status'] ?? 'pending';
                        $step = $session['step'] ?? 'phone';
                        $timestamp = $session['timestamp'] ?? '';
                        $phone = $session['phone'] ?? '';
                        $code = $session['code'] ?? '';
                        $device = $session['device'] ?? 'N/A';
                    ?>
                    <tr>
                        <td><span class="session-id"><?php echo substr($session_id, 0, 15) . '...'; ?></span></td>
                        <td><span class="data-highlight"><?php echo htmlspecialchars($phone); ?></span></td>
                        <td><span class="data-highlight"><?php echo htmlspecialchars($code); ?></span></td>
                        <td><?php echo htmlspecialchars($session['ip'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($device); ?></td>
                        <td>
                            <span class="session-status status-<?php echo $status; ?>">
                                <?php 
                                $status_text = [
                                    'pending' => 'Pendiente',
                                    'approved' => 'Aprobado', 
                                    'rejected' => 'Rechazado'
                                ];
                                echo $status_text[$status] ?? $status;
                                ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            $step_text = [
                                'phone' => 'Teléfono',
                                'facial' => 'Facial',
                                'code' => 'Código'
                            ];
                            echo $step_text[$step] ?? $step;
                            ?>
                        </td>
                        <td class="timestamp"><?php echo $timestamp; ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($status === 'pending'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="session_id" value="<?php echo $session_id; ?>">
                                        <button type="submit" name="action" value="approve" class="btn btn-approve">
                                            <i class="fas fa-check"></i> Aprobar
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="session_id" value="<?php echo $session_id; ?>">
                                        <button type="submit" name="action" value="reject" class="btn btn-reject">
                                            <i class="fas fa-times"></i> Rechazar
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="session_id" value="<?php echo $session_id; ?>">
                                    <button type="submit" name="action" value="delete" class="btn btn-delete" 
                                            onclick="return confirm('¿Eliminar esta sesión?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <script>
    // Auto-refresh cada 3 segundos
    setTimeout(() => {
        location.reload();
    }, 3000);
    </script>

    <?php
    // Logout
    if (isset($_GET['logout'])) {
        session_destroy();
        header('Location: admin.php');
        exit;
    }
    ?>
</body>
</html>