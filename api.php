<?php
header('Content-Type: application/json; charset=utf-8');

$host = "sql301.infinityfree.com";
$db   = "if0_42491905_pacos_gym";
$user = "if0_42491905";
$pass = "VDtBgeZK5kL"; 

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "msg" => "Error de conexión: " . $conn->connect_error]);
    exit();
}

$conn->set_charset("utf8");

$accion = $_GET['accion'] ?? '';
$input = json_decode(file_get_contents("php://input"), true);

switch ($accion) {
    case 'login':
        $usuario = $input['usuario'] ?? '';
        $password = $input['password'] ?? '';

        $stmt = $conn->prepare("SELECT password_hash FROM administradores WHERE usuario = ?");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($row = $res->fetch_assoc()) {
            if (password_verify($password, $row['password_hash'])) {
                echo json_encode(["status" => "ok"]);
            } else {
                echo json_encode(["status" => "error", "msg" => "Contraseña incorrecta"]);
            }
        } else {
            echo json_encode(["status" => "error", "msg" => "Usuario no encontrado"]);
        }
        break;

    case 'cambiar_password':
        $usuario = $input['usuario'] ?? '';
        $password_actual = $input['password_actual'] ?? '';
        $password_nueva = $input['password_nueva'] ?? '';

        $stmt = $conn->prepare("SELECT id, password_hash FROM administradores WHERE usuario = ?");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($row = $res->fetch_assoc()) {
            if (password_verify($password_actual, $row['password_hash'])) {
                $nuevo_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
                $stmt_update = $conn->prepare("UPDATE administradores SET password_hash = ? WHERE id = ?");
                $stmt_update->bind_param("si", $nuevo_hash, $row['id']);
                
                if ($stmt_update->execute()) {
                    echo json_encode(["status" => "ok", "msg" => "Contraseña actualizada con éxito"]);
                } else {
                    echo json_encode(["status" => "error", "msg" => "Error interno al guardar en BD"]);
                }
            } else {
                echo json_encode(["status" => "error", "msg" => "La contraseña actual es incorrecta"]);
            }
        } else {
            echo json_encode(["status" => "error", "msg" => "Usuario administrador no encontrado"]);
        }
        break;

    case 'obtener_datos':
        $resConfig = $conn->query("SELECT * FROM configuracion");
        $configs = [];
        if ($resConfig) {
            while($row = $resConfig->fetch_assoc()) {
                $configs[$row['clave']] = $row['valor'];
            }
        }

        $data = [
            "colores" => $configs,
            "socios" => $conn->query("SELECT * FROM socios")->fetch_all(MYSQLI_ASSOC),
            "asistencias" => $conn->query("SELECT * FROM asistencia ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC),
            "ventas" => $conn->query("SELECT * FROM ventas ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC),
            "totalTienda" => (float)($conn->query("SELECT SUM(precio) as total FROM ventas")->fetch_assoc()['total'] ?? 0),
            "totalCaja" => (float)($conn->query("SELECT SUM(costo) as total FROM socios WHERE estado='Pagado'")->fetch_assoc()['total'] ?? 0)
        ];
        echo json_encode($data);
        break;

    case 'guardar_color':
        $clave = $input['clave'] ?? '';
        $valor = $input['valor'] ?? '';

        if (!empty($clave) && !empty($valor)) {
            $stmt = $conn->prepare("UPDATE configuracion SET valor = ? WHERE clave = ?");
            $stmt->bind_param("ss", $valor, $clave);
            if ($stmt->execute()) {
                echo json_encode(["status" => "ok"]);
            } else {
                echo json_encode(["status" => "error", "msg" => "No se pudo actualizar el color"]);
            }
        } else {
            echo json_encode(["status" => "error", "msg" => "Datos incompletos"]);
        }
        break;

    case 'crear_socio':
        $stmt = $conn->prepare("INSERT INTO socios (id, nombre, plan, estado, costo) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssd", $input['id'], $input['nombre'], $input['plan'], $input['estado'], $input['costo']);
        if ($stmt->execute()) {
            echo json_encode(["status" => "ok"]);
        } else {
            echo json_encode(["status" => "error", "msg" => $stmt->error]);
        }
        break;

    case 'pagar_socio':
        $stmt = $conn->prepare("UPDATE socios SET estado='Pagado', costo=? WHERE id=?");
        $stmt->bind_param("ds", $input['costo'], $input['id']);
        if ($stmt->execute()) {
            echo json_encode(["status" => "ok"]);
        } else {
            echo json_encode(["status" => "error", "msg" => $stmt->error]);
        }
        break;

    case 'eliminar_socio':
        $stmt = $conn->prepare("DELETE FROM socios WHERE id=?");
        $stmt->bind_param("s", $input['id']);
        if ($stmt->execute()) {
            echo json_encode(["status" => "ok"]);
        } else {
            echo json_encode(["status" => "error", "msg" => $stmt->error]);
        }
        break;

    case 'crear_asistencia':
        $stmt = $conn->prepare("INSERT INTO asistencia (nombre, tipo, hora, fecha) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $input['nombre'], $input['tipo'], $input['hora'], $input['fecha']);
        if ($stmt->execute()) {
            echo json_encode(["status" => "ok"]);
        } else {
            echo json_encode(["status" => "error", "msg" => $stmt->error]);
        }
        break;

    case 'crear_venta':
        $stmt = $conn->prepare("INSERT INTO ventas (producto, precio, hora, fecha) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siss", $input['producto'], $input['precio'], $input['hora'], $input['fecha']);
        if ($stmt->execute()) {
            echo json_encode(["status" => "ok"]);
        } else {
            echo json_encode(["status" => "error", "msg" => $stmt->error]);
        }
        break;

    case 'eliminar_venta':
        $stmt = $conn->prepare("DELETE FROM ventas WHERE id=?");
        $stmt->bind_param("i", $input['id']);
        if ($stmt->execute()) {
            echo json_encode(["status" => "ok"]);
        } else {
            echo json_encode(["status" => "error", "msg" => $stmt->error]);
        }
        break;
    
    default:
        echo json_encode(["status" => "error", "msg" => "Acción no válida"]);
        break;
}

$conn->close();
?>