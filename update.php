<?php
require_once "config.php";

/**
 * Função utilitária para sanitização segura
 */
function sanitize_string($value) {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

/**
 * Valida ID vindo de GET ou POST
 */
function validate_id($id) {
    if (!isset($id)) {
        return false;
    }
    $id = trim($id);

    // ID deve ser estritamente inteiro positivo
    if (!ctype_digit($id) || (int)$id <= 0) {
        return false;
    }
    return (int)$id;
}

$name = $address = $salary = "";
$name_err = $address_err = $salary_err = "";

/* ============================================================
   PROCESSAMENTO DO POST (UPDATE)
   ============================================================ */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Valida ID
    $id = validate_id($_POST["id"]);
    if ($id === false) {
        die("ID inválido.");
    }

    /* ------------------ VALIDAR NOME ------------------ */
    $input_name = sanitize_string($_POST["name"]);
    if (empty($input_name)) {
        $name_err = "Please enter a name.";
    } elseif (!preg_match("/^[a-zA-ZÀ-ÿ\s]+$/u", $input_name)) {
        // Aceita acentos e espaços
        $name_err = "Please enter a valid name.";
    } else {
        $name = $input_name;
    }

    /* ------------------ VALIDAR ENDEREÇO ------------------ */
    $input_address = sanitize_string($_POST["address"]);
    if (empty($input_address)) {
        $address_err = "Please enter an address.";
    } else {
        $address = $input_address;
    }

    /* ------------------ VALIDAR SALÁRIO ------------------ */
    $input_salary = sanitize_string($_POST["salary"]);
    if (empty($input_salary)) {
        $salary_err = "Please enter the salary amount.";
    } elseif (!preg_match("/^[0-9]+$/", $input_salary)) {
        $salary_err = "Please enter a positive integer value.";
    } else {
        $salary = (int)$input_salary;
    }

    /* ------------------ SE TUDO OK, ATUALIZA ------------------ */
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
   PROCESSAMENTO DO GET (CARREGAR DADOS)
   ============================================================ */
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $id = validate_id($_GET["id"] ?? null);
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

            if (mysqli_num_rows($result) === 1) {
                $row = mysqli_fetch_assoc($result);

                // Sanitiza antes de exibir no HTML
                $name = sanitize_string($row["name"]);
                $address = sanitize_string($row["address"]);
                $salary = sanitize_string($row["salary"]);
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
