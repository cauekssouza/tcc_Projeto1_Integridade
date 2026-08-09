<?php
require_once "config.php";

/* -----------------------------
   Funções de segurança
------------------------------*/

// Sanitiza strings removendo tags, espaços extras e caracteres inválidos
function sanitize_string($value) {
    $value = trim($value);
    $value = strip_tags($value);
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Valida ID estritamente como inteiro positivo
function validate_id($id) {
    if (!isset($id)) return false;
    if (!ctype_digit($id)) return false;
    return (int)$id;
}

// Valida nome apenas com letras e espaços
function validate_name($name) {
    $name = sanitize_string($name);
    if (empty($name)) return [false, "Nome não pode estar vazio."];
    if (!preg_match("/^[a-zA-ZÀ-ÿ\s]+$/u", $name)) {
        return [false, "Nome contém caracteres inválidos."];
    }
    return [true, $name];
}

// Valida endereço como texto sanitizado
function validate_address($address) {
    $address = sanitize_string($address);
    if (empty($address)) return [false, "Endereço não pode estar vazio."];
    return [true, $address];
}

// Valida salário como inteiro positivo
function validate_salary($salary) {
    $salary = trim($salary);
    if (!ctype_digit($salary)) {
        return [false, "Salário deve ser um número inteiro positivo."];
    }
    return [true, (int)$salary];
}

/* -----------------------------
   Inicialização
------------------------------*/

$name = $address = $salary = "";
$name_err = $address_err = $salary_err = "";

/* -----------------------------
   PROCESSAMENTO DO POST
------------------------------*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Valida ID vindo do formulário
    $id = validate_id($_POST["id"]);
    if ($id === false) {
        die("ID inválido.");
    }

    // Valida nome
    list($valid, $result) = validate_name($_POST["name"]);
    if (!$valid) $name_err = $result; else $name = $result;

    // Valida endereço
    list($valid, $result) = validate_address($_POST["address"]);
    if (!$valid) $address_err = $result; else $address = $result;

    // Valida salário
    list($valid, $result) = validate_salary($_POST["salary"]);
    if (!$valid) $salary_err = $result; else $salary = $result;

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
                echo "Erro ao atualizar. Tente novamente.";
            }

            mysqli_stmt_close($stmt);
        }
    }

    mysqli_close($link);

/* -----------------------------
   PROCESSAMENTO DO GET
------------------------------*/

} else {

    // Valida ID vindo da URL
    $id = validate_id($_GET["id"] ?? null);
    if ($id === false) {
        header("location: error.php");
        exit();
    }

    // Busca registro
    $sql = "SELECT name, address, salary FROM employees WHERE id = ?";
    $stmt = mysqli_prepare($link, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) === 1) {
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
            echo "Erro ao consultar. Tente novamente.";
        }

        mysqli_stmt_close($stmt);
    }

    mysqli_close($link);
}
?>
