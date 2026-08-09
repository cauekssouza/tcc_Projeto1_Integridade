<?php
require_once "config.php";

/* -------------------------------------------------------
   Funções auxiliares de segurança
------------------------------------------------------- */

// Sanitiza texto simples removendo tags e espaços extras
function sanitize_text($value) {
    return trim(strip_tags($value));
}

// Valida ID estritamente como inteiro positivo
function validate_id($id) {
    return filter_var($id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
}

// Valida nome (somente letras e espaços)
function validate_name($name) {
    return preg_match("/^[a-zA-ZÀ-ÿ\s]+$/u", $name);
}

// Valida salário como inteiro positivo
function validate_salary($salary) {
    return filter_var($salary, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
}

/* -------------------------------------------------------
   Inicialização
------------------------------------------------------- */

$name = $address = $salary = "";
$name_err = $address_err = $salary_err = "";

/* -------------------------------------------------------
   PROCESSAMENTO DO POST (UPDATE)
------------------------------------------------------- */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Valida ID vindo do formulário
    $id = sanitize_text($_POST["id"] ?? "");
    if (!validate_id($id)) {
        die("ID inválido.");
    }

    // Valida nome
    $input_name = sanitize_text($_POST["name"] ?? "");
    if (empty($input_name)) {
        $name_err = "Please enter a name.";
    } elseif (!validate_name($input_name)) {
        $name_err = "Please enter a valid name.";
    } else {
        $name = $input_name;
    }

    // Valida endereço
    $input_address = sanitize_text($_POST["address"] ?? "");
    if (empty($input_address)) {
        $address_err = "Please enter an address.";
    } else {
        $address = $input_address;
    }

    // Valida salário
    $input_salary = sanitize_text($_POST["salary"] ?? "");
    if (!validate_salary($input_salary)) {
        $salary_err = "Please enter a positive integer value.";
    } else {
        $salary = $input_salary;
    }

    // Se tudo válido, atualiza
    if (empty($name_err) && empty($address_err) && empty($salary_err)) {

        $sql = "UPDATE employees SET name=?, address=?, salary=? WHERE id=?";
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
}

/* -------------------------------------------------------
   PROCESSAMENTO DO GET (CARREGAR REGISTRO)
------------------------------------------------------- */

else {

    $id = sanitize_text($_GET["id"] ?? "");

    if (!validate_id($id)) {
        header("location: error.php");
        exit();
    }

    $sql = "SELECT name, address, salary FROM employees WHERE id = ?";
    $stmt = mysqli_prepare($link, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) === 1) {
                $row = mysqli_fetch_assoc($result);
                $name = htmlspecialchars($row["name"], ENT_QUOTES, 'UTF-8');
                $address = htmlspecialchars($row["address"], ENT_QUOTES, 'UTF-8');
                $salary = htmlspecialchars($row["salary"], ENT_QUOTES, 'UTF-8');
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
