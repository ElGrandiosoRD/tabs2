<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

require "database.php";

$method = $_SERVER["REQUEST_METHOD"];

$input = json_decode(file_get_contents("php://input"), true);

function responder($ok, $msg, $extra = []) {
    echo json_encode(array_merge(["ok" => $ok, "msg" => $msg], $extra));
    exit;
}

if ($method === "GET" && !isset($_GET["id"])) {
    global $conn;

    $registros = [];
    $sql = "SELECT * FROM registros";
    $rs = $conn->query($sql);

    while ($row = $rs->fetch_assoc()) {
        $id = $row["id"];

        // familiares
        $fams = $conn->query("SELECT * FROM familiares WHERE registro_id=$id")
                      ->fetch_all(MYSQLI_ASSOC);

        // condiciones
        $conds = $conn->query("SELECT * FROM condiciones WHERE registro_id=$id")
                      ->fetch_all(MYSQLI_ASSOC);

        // internamientos
        $ints = $conn->query("SELECT * FROM internamientos WHERE registro_id=$id")
                      ->fetch_all(MYSQLI_ASSOC);

        $row["familiares"]    = $fams;
        $row["condiciones"]   = $conds;
        $row["internamientos"] = $ints;

        $registros[] = $row;
    }

    responder(true, "Lista cargada", ["data" => $registros]);
}

if ($method === "GET" && isset($_GET["id"])) {
    $id = intval($_GET["id"]);

    $r = $conn->query("SELECT * FROM registros WHERE id=$id")->fetch_assoc();
    if (!$r) responder(false, "Registro no encontrado");

    $r["familiares"]    = $conn->query("SELECT * FROM familiares WHERE registro_id=$id")->fetch_all(MYSQLI_ASSOC);
    $r["condiciones"]   = $conn->query("SELECT * FROM condiciones WHERE registro_id=$id")->fetch_all(MYSQLI_ASSOC);
    $r["internamientos"] = $conn->query("SELECT * FROM internamientos WHERE registro_id=$id")->fetch_all(MYSQLI_ASSOC);

    responder(true, "OK", ["data" => $r]);
}

if ($method === "POST") {
    $d = $input;

    // Insertar datos personales
    $stmt = $conn->prepare("INSERT INTO registros (nombre, apellido, edad, telefono) VALUES (?,?,?,?)");
    $stmt->bind_param("ssis", $d["nombre"], $d["apellido"], $d["edad"], $d["telefono"]);
    $stmt->execute();
    $id = $stmt->insert_id;

    // familiares
    foreach ($d["familiares"] as $f) {
        $conn->query("INSERT INTO familiares (registro_id,nombre,parentesco,edad)
                      VALUES ($id,'{$f["nombre"]}','{$f["parentesco"]}',{$f["edad"]})");
    }

    // condiciones
    foreach ($d["condiciones"] as $c) {
        $conn->query("INSERT INTO condiciones (registro_id,enfermedad,inicio,tiempo)
                      VALUES ($id,'{$c["enfermedad"]}','{$c["inicio"]}','{$c["tiempo"]}')");
    }

    // internamientos
    foreach ($d["internamientos"] as $i) {
        $conn->query("INSERT INTO internamientos (registro_id,inicio,fin,centro,diagnostico)
                      VALUES ($id,'{$i["inicio"]}','{$i["fin"]}','{$i["centro"]}','{$i["diagnostico"]}')");
    }

    responder(true, "Registro guardado");
}

if ($method === "PUT") {
    $id = intval($_GET["id"]);
    $d = $input;

    $conn->query("UPDATE registros SET 
        nombre='{$d["nombre"]}',
        apellido='{$d["apellido"]}',
        edad={$d["edad"]},
        telefono='{$d["telefono"]}'
        WHERE id=$id");

    $conn->query("DELETE FROM familiares WHERE registro_id=$id");
    $conn->query("DELETE FROM condiciones WHERE registro_id=$id");
    $conn->query("DELETE FROM internamientos WHERE registro_id=$id");

    foreach ($d["familiares"] as $f) {
        $conn->query("INSERT INTO familiares (registro_id,nombre,parentesco,edad)
                      VALUES ($id,'{$f["nombre"]}','{$f["parentesco"]}',{$f["edad"]})");
    }

    foreach ($d["condiciones"] as $c) {
        $conn->query("INSERT INTO condiciones (registro_id,enfermedad,inicio,tiempo)
                      VALUES ($id,'{$c["enfermedad"]}','{$c["inicio"]}','{$c["tiempo"]}')");
    }

    foreach ($d["internamientos"] as $i) {
        $conn->query("INSERT INTO internamientos (registro_id,inicio,fin,centro,diagnostico)
                      VALUES ($id,'{$i["inicio"]}','{$i["fin"]}','{$i["centro"]}','{$i["diagnostico"]}')");
    }

    responder(true, "Registro actualizado");
}

if ($method === "DELETE") {
    $id = intval($_GET["id"]);
    $conn->query("DELETE FROM registros WHERE id=$id");
    responder(true, "Registro eliminado");
}

?>
