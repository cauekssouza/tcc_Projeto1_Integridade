<?php
require_once "config.php";

// Inicialização
$name = $address = $salary = "";
$name_err = $address_err = $salary_err = "";

/**
 * Função auxiliar para validar campos
 */
function validate_input($data) {
    return htmlspecialchars(trim($data));
}

/**
 * Se o formulário foi enviado (POST)
 */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Valida ID
    if (!isset($_POST["id"]) || !filter_var($_POST["id"], FILTER_VALIDATE_INT)) {
        header("location: error.php");
        exit();
    }

    $id = (int) $_POST["id"];

    // Valida nome
    $input_name = validate_input($_POST["name"]);
    if (empty($input_name)) {
        $name_err = "Please enter a name.";
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $input_name)) {
        $name_err = "Please enter a valid name.";
    } else {
        $name = $input_name;
    }

    // Valida endereço
    $input_address = validate_input($_POST["address"]);
    if (empty($input_address)) {
        $address_err = "Please enter an address.";
    } else {
        $address = $input_address;
    }

    // Valida salário
    $input_salary = validate_input($_POST["salary"]);
    if (empty($input_salary)) {
        $salary_err = "Please enter the salary amount.";
    } elseif (!ctype_digit($input_salary)) {
        $salary_err = "Please enter a positive integer value.";
    } else {
        $salary = $input_salary;
    }

    // Se não houver erros, atualiza
    if (empty($name_err) && empty($address_err) && empty($salary_err)) {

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
        } else {
            echo "Database error: could not prepare statement.";
        }
    }

} else {

    /**
     * Carrega dados do registro (GET)
     */
    if (!isset($_GET["id"]) || !filter_var($_GET["id"], FILTER_VALIDATE_INT)) {
        header("location: error.php");
        exit();
    }

    $id = (int) $_GET["id"];

    $sql = "SELECT name, address, salary FROM employees WHERE id = ?";
    $stmt = mysqli_prepare($link, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) === 1) {
                $row = mysqli_fetch_assoc($result);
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

    } else {
        echo "Database error: could not prepare statement.";
    }
}

mysqli_close($link);
?>
