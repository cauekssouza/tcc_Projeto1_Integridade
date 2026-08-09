<?php
require_once "config.php";

/* ============================================================
   Funções utilitárias de segurança
   ============================================================ */

// Sanitiza texto simples (remove tags, normaliza espaços)
function sanitize_text($value) {
    $value = trim($value);
    $value = strip_tags($value);
    return preg_replace('/\s+/', ' ', $value);
}

// Sanitiza campos longos (ex: endereço)
function sanitize_longtext($value) {
    $value = trim($value);
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Valida ID numérico estrito
function validate_id($id) {
    return (ctype_digit($id) && (int)$id > 0) ? (int)$id : false;
}

// Valida nome (somente letras e espaços)
function validate_name($name) {
    return preg_match('/^[a-zA-ZÀ-ÿ\s]+$/u', $name);
}

// Valida salário (inteiro positivo)
function validate_salary($salary) {
    return ctype_digit($salary) && (int)$salary > 0;
}

/* ============================================================
   Inicialização
   ============================================================ */

$name = $address = $salary = "";
$name_err = $address_err = $salary_err = "";

/* ============================================================
   PROCESSAMENTO DO POST (UPDATE)
   ============================================================ */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Valida ID vindo do formulário
    $id = validate_id($_POST["id"] ?? "");
    if ($id === false) {
        die("ID inválido.");
    }

    // Validação do nome
    $input_name = sanitize_text($_POST["name"] ?? "");
    if (empty($input_name)) {
        $name_err = "Please enter a name.";
    } elseif (!validate_name($input_name)) {
        $name_err = "Please enter a valid name.";
    } else {
        $name = $input_name;
    }

    // Validação do endereço
    $input_address = sanitize_longtext($_POST["address"] ?? "");
    if (empty($input_address)) {
        $address_err = "Please enter an address.";
    } else {
        $address = $input_address;
    }

    // Validação do salário
    $input_salary = sanitize_text($_POST["salary"] ?? "");
    if (empty($input_salary)) {
        $salary_err = "Please enter the salary amount.";
    } elseif (!validate_salary($input_salary)) {
        $salary_err = "Please enter a positive integer value.";
    } else {
        $salary = (int)$input_salary;
    }

    // Se tudo válido → atualizar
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
    exit();
}

/* ============================================================
   PROCESSAMENTO DO GET (CARREGAR REGISTRO)
   ============================================================ */

if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $id = validate_id($_GET["id"] ?? "");
    if ($id === false) {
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

                // Sanitiza saída para exibição segura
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
