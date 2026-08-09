<?php
require_once "config.php";

// Inicialização
$name = $address = $salary = "";
$name_err = $address_err = $salary_err = "";

// Função de validação
function validate_input($data) {
    return htmlspecialchars(trim($data));
}

// Verifica se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Valida ID
    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
    if (!$id) {
        header("location: error.php");
        exit();
    }

    // Valida nome
    $name = validate_input($_POST["name"]);
    if (empty($name)) {
        $name_err = "Please enter a name.";
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $name)) {
        $name_err = "Please enter a valid name.";
    }

    // Valida endereço
    $address = validate_input($_POST["address"]);
    if (empty($address)) {
        $address_err = "Please enter an address.";
    }

    // Valida salário
    $salary = validate_input($_POST["salary"]);
    if (!ctype_digit($salary)) {
        $salary_err = "Please enter a positive integer value.";
    }

    // Se não houver erros, atualiza
    if (!$name_err && !$address_err && !$salary_err) {

        $sql = "UPDATE employees SET name = ?, address = ?, salary = ? WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssii", $name, $address, $salary, $id);

            if (mysqli_stmt_execute($stmt)) {
                header("location: index.php");
                exit();
            } else {
                echo "Something went wrong. Please try again later.";
            }

            mysqli_stmt_close($stmt);
        }
    }

    mysqli_close($link);

} else {

    // Carrega dados para edição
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
            echo "Oops! Something went wrong. Please try again later.";
        }

        mysqli_stmt_close($stmt);
    }

    mysqli_close($link);
}
?>
