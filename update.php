<?php
require_once "config.php";

/* ============================================================
   FUNÇÕES DE VALIDAÇÃO E SANITIZAÇÃO
   ============================================================ */
function sanitize_string($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function validate_id($id) {
    if (!isset($id)) return false;
    if (!ctype_digit($id)) return false;
    return (int)$id;
}

function validate_name($name) {
    $name = sanitize_string($name);
    if (empty($name)) return [false, "Please enter a name."];
    if (!preg_match("/^[a-zA-ZÀ-ÿ\s]+$/u", $name)) {
        return [false, "Please enter a valid name."];
    }
    return [true, $name];
}

function validate_address($address) {
    $address = sanitize_string($address);
    if (empty($address)) return [false, "Please enter an address."];
    return [true, $address];
}

function validate_salary($salary) {
    $salary = sanitize_string($salary);
    if (!ctype_digit($salary)) {
        return [false, "Please enter a positive integer value."];
    }
    return [true, (int)$salary];
}

/* ============================================================
   INICIALIZAÇÃO
   ============================================================ */
$name = $address = $salary = "";
$name_err = $address_err = $salary_err = "";

/* ============================================================
   PROCESSAMENTO DO POST (UPDATE)
   ============================================================ */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Validação do ID
    $id = validate_id($_POST["id"] ?? null);
    if ($id === false) {
        header("location: error.php");
        exit();
    }

    // Validação dos campos
    list($valid, $name_or_err) = validate_name($_POST["name"] ?? "");
    if (!$valid) $name_err = $name_or_err; else $name = $name_or_err;

    list($valid, $address_or_err) = validate_address($_POST["address"] ?? "");
    if (!$valid) $address_err = $address_or_err; else $address = $address_or_err;

    list($valid, $salary_or_err) = validate_salary($_POST["salary"] ?? "");
    if (!$valid) $salary_err = $salary_or_err; else $salary = $salary_or_err;

    // Se tudo ok, atualizar
    if (empty($name_err) && empty($address_err) && empty($salary_err)) {

        $sql = "UPDATE employees SET name=?, address=?, salary=? WHERE id=?";
        if ($stmt = mysqli_prepare($link, $sql)) {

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

/* ============================================================
   PROCESSAMENTO DO GET (CARREGAR REGISTRO)
   ============================================================ */
else {

    $id = validate_id($_GET["id"] ?? null);
    if ($id === false) {
        header("location: error.php");
        exit();
    }

    $sql = "SELECT name, address, salary FROM employees WHERE id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {

            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) === 1) {
                $row = mysqli_fetch_assoc($result);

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
