<?php
require_once "config.php";

// Inicialização
$name = $address = $salary = "";
$name_err = $address_err = $salary_err = "";

// Função auxiliar para validar entrada
function sanitize($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

// PROCESSAMENTO DO POST (atualização)
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

    if (!$id) {
        header("location: error.php");
        exit();
    }

    // Validação do nome
    $input_name = sanitize($_POST["name"]);
    if (empty($input_name)) {
        $name_err = "Please enter a name.";
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $input_name)) {
        $name_err = "Please enter a valid name.";
    } else {
        $name = $input_name;
    }

    // Validação do endereço
    $input_address = sanitize($_POST["address"]);
    if (empty($input_address)) {
        $address_err = "Please enter an address.";
    } else {
        $address = $input_address;
    }

    // Validação do salário
    $input_salary = sanitize($_POST["salary"]);
    if (!ctype_digit($input_salary)) {
        $salary_err = "Please enter a positive integer value.";
    } else {
        $salary = $input_salary;
    }

    // Se não houver erros, atualizar
    if (!$name_err && !$address_err && !$salary_err) {

        $sql = "UPDATE employees SET name = ?, address = ?, salary = ? WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssii", $name, $address, $salary, $id);

            if (mysqli_stmt_execute($stmt)) {
                header("location: index.php");
                exit();
            } else {
                echo "Error updating record.";
            }

            mysqli_stmt_close($stmt);
        }
    }

    mysqli_close($link);
    exit();
}

// PROCESSAMENTO DO GET (carregar dados)
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    header("location: error.php");
    exit();
}

$sql = "SELECT name, address, salary FROM employees WHERE id = ?";
$stmt = mysqli_prepare($link, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $name = $row["name"];
            $address = $row["address"];
            $salary = $row["salary"];
        } else {
            header("location: error.php");
            exit();
        }
    } else {
        echo "Error loading record.";
    }

    mysqli_stmt_close($stmt);
}

mysqli_close($link);
?>
