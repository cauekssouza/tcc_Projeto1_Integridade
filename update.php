<?php
require_once "config.php";

// Inicialização de variáveis
$id = $name = $address = $salary = "";
$errors = [
    "name" => "",
    "address" => "",
    "salary" => ""
];

// Função de validação
function validate_input($data) {
    return htmlspecialchars(trim($data));
}

// Se o formulário foi enviado (UPDATE)
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Valida ID
    if (!isset($_POST["id"]) || !ctype_digit($_POST["id"])) {
        header("location: error.php");
        exit();
    }
    $id = $_POST["id"];

    // Valida nome
    $name = validate_input($_POST["name"]);
    if ($name === "") {
        $errors["name"] = "Please enter a name.";
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $name)) {
        $errors["name"] = "Please enter a valid name.";
    }

    // Valida endereço
    $address = validate_input($_POST["address"]);
    if ($address === "") {
        $errors["address"] = "Please enter an address.";
    }

    // Valida salário
    $salary = validate_input($_POST["salary"]);
    if ($salary === "") {
        $errors["salary"] = "Please enter the salary amount.";
    } elseif (!ctype_digit($salary)) {
        $errors["salary"] = "Please enter a positive integer value.";
    }

    // Se não houver erros, atualiza
    if (!array_filter($errors)) {

        $sql = "UPDATE employees SET name=?, address=?, salary=? WHERE id=?";
        $stmt = mysqli_prepare($link, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sssi", $name, $address, $salary, $id);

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

    // Carrega dados para edição (SELECT)
    if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
        header("location: error.php");
        exit();
    }

    $id = $_GET["id"];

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
