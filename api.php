<?php
header('Content-Type: application/json');

// 1. Configuración de conexión
$host = "localhost";
$db   = "pacos_gym";
$user = "root";
$pass = "";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode(["status" => "error", "msg" => "Error de conexión: " . $conn->connect_error]));
}

// 2. Obtener datos de la petición
$accion = $_GET['accion'] ?? '';
$input = json_decode(file_get_contents("php://input"), true);

// 3. Lógica del backend
switch ($accion) {
    case 'login':
        $usuario = $input['usuario'] ?? '';
        $password = $input['password'] ?? '';

        // Consulta SQL corregida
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

    case 'obtener_datos':
        $data = [
            "socios" => $conn->query("SELECT * FROM socios")->fetch_all(MYSQLI_ASSOC),
            "asistencias" => $conn->query("SELECT * FROM asistencia ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC),
            "ventas" => $conn->query("SELECT * FROM ventas ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC),
            "totalTienda" => (float)($conn->query("SELECT SUM(precio) as total FROM ventas")->fetch_assoc()['total'] ?? 0),
            "totalCaja" => (float)($conn->query("SELECT SUM(costo) as total FROM socios WHERE estado='Pagado'")->fetch_assoc()['total'] ?? 0)
        ];
        echo json_encode($data);
        break;

    case 'crear_socio':
        $stmt = $conn->prepare("INSERT INTO socios (id, nombre, plan, estado, costo) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssd", $input['id'], $input['nombre'], $input['plan'], $input['estado'], $input['costo']);
        $stmt->execute();
        break;

    case 'pagar_socio':
        $stmt = $conn->prepare("UPDATE socios SET estado='Pagado', costo=? WHERE id=?");
        $stmt->bind_param("ds", $input['costo'], $input['id']);
        $stmt->execute();
        break;

    case 'eliminar_socio':
        $stmt = $conn->prepare("DELETE FROM socios WHERE id=?");
        $stmt->bind_param("s", $input['id']);
        $stmt->execute();
        break;

    case 'crear_asistencia':
        $stmt = $conn->prepare("INSERT INTO asistencia (nombre, tipo, hora, fecha) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $input['nombre'], $input['tipo'], $input['hora'], $input['fecha']);
        $stmt->execute();
        break;

    case 'crear_venta':
        $stmt = $conn->prepare("INSERT INTO ventas (producto, precio, hora, fecha) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siss", $input['producto'], $input['precio'], $input['hora'], $input['fecha']);
        $stmt->execute();
        break;


    case 'eliminar_venta':
        $stmt = $conn->prepare("DELETE FROM ventas WHERE id=?");
        $stmt->bind_param("i", $input['id']);
        $stmt->execute();
        break;
    

    default:
        echo json_encode(["status" => "error", "msg" => "Acción no válida"]);
        break;
}

$conn->close();
?>