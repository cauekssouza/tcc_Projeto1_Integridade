<?php
require_once "config.php";

/* -----------------------------
   Funções auxiliares
------------------------------*/

function abort($msg = "Erro inesperado.", $redirect = "error.php") {
    if ($redirect) {
        header("Location: {$redirect}");
        exit();
    }
    exit($msg);
}

function getEmployee(mysqli $db, int $id) {
    $sql = "SELECT name, address, salary FROM employees WHERE id = ?";
    $stmt = $db->prepare($sql);

    if (!$stmt) abort("Falha ao preparar consulta.");

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt->close();

    return $row ?: null;
}

function validateInput() {
    $errors = [];
    $data = [];

    // Nome
    $name = trim(filter_input(INPUT_POST, "name", FILTER_SANITIZE_STRING));
    if (!$name) {
        $errors["name"] = "Informe um nome.";
    } elseif (!preg_match("/^[a-zA-ZÀ-ÿ\s]+$/u", $name)) {
        $errors["name"] = "O nome contém caracteres inválidos.";
    } else {
        $data["name"] = $name;
    }

    // Endereço
    $address = trim(filter_input(INPUT_POST, "address", FILTER_SANITIZE_STRING));
    if (!$address) {
        $errors["address"] = "Informe um endereço.";
    } else {
        $data["address"] = $address;
    }

    // Salário
    $salary = filter_input(INPUT_POST, "salary", FILTER_VALIDATE_INT);
    if ($salary === false || $salary < 0) {
        $errors["salary"] = "Informe um valor inteiro positivo.";
    } else {
        $data["salary"] = $salary;
    }

    return [$data, $errors];
}

function updateEmployee(mysqli $db, int $id, array $data) {
    $sql = "UPDATE employees SET name = ?, address = ?, salary = ? WHERE id = ?";
    $stmt = $db->prepare($sql);

    if (!$stmt) abort("Falha ao preparar atualização.");

    $stmt->bind_param("ssii", $data["name"], $data["address"], $data["salary"], $id);

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

/* -----------------------------
   Fluxo principal
------------------------------*/

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if ($id) {
    // Atualização
    list($data, $errors) = validateInput();

    if (empty($errors)) {
        if (updateEmployee($link, $id, $data)) {
            header("Location: index.php");
            exit();
        }
        abort("Falha ao atualizar registro.");
    }

} else {
    // Carregar dados para edição
    $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
    if (!$id) abort("ID inválido.");

    $row = getEmployee($link, $id);
    if (!$row) abort("Registro não encontrado.");
    
    $data = $row;
    $errors = [];
}

mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Atualizar Registro</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.css">
    <style>.wrapper{ width:500px; margin:0 auto; }</style>
</head>
<body>
<div class="wrapper">
    <h2>Atualizar Registro</h2>
    <p>Edite os valores e envie para atualizar o registro.</p>

    <form action="<?= htmlspecialchars($_SERVER['REQUEST_URI']); ?>" method="post">

        <div class="form-group <?= !empty($errors["name"]) ? 'has-error' : ''; ?>">
            <label>Nome</label>
            <input type="text" name="name" class="form-control"
                   value="<?= htmlspecialchars($data["name"] ?? ""); ?>">
            <span class="help-block"><?= $errors["name"] ?? ""; ?></span>
        </div>

        <div class="form-group <?= !empty($errors["address"]) ? 'has-error' : ''; ?>">
            <label>Endereço</label>
            <textarea name="address" class="form-control"><?= htmlspecialchars($data["address"] ?? ""); ?></textarea>
            <span class="help-block"><?= $errors["address"] ?? ""; ?></span>
        </div>

        <div class="form-group <?= !empty($errors["salary"]) ? 'has-error' : ''; ?>">
            <label>Salário</label>
            <input type="text" name="salary" class="form-control"
                   value="<?= htmlspecialchars($data["salary"] ?? ""); ?>">
            <span class="help-block"><?= $errors["salary"] ?? ""; ?></span>
        </div>

        <input type="hidden" name="id" value="<?= htmlspecialchars($id); ?>"/>
        <input type="submit" class="btn btn-primary" value="Salvar">
        <a href="index.php" class="btn btn-default">Cancelar</a>
    </form>
</div>
</body>
</html>
