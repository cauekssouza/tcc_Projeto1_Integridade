<?php
// Include config file
require_once "config.php";

// Define variables and initialize with empty values
$name = $address = $salary = "";
$name_err = $address_err = $salary_err = "";

/**
 * Valida um ID garantindo que seja estritamente
 * um número inteiro positivo.
 *
 * @param mixed $value
 * @return int|false
 */
function validatePositiveId($value)
{
    if (!is_string($value) && !is_int($value)) {
        return false;
    }

    $value = trim((string) $value);

    // Aceita somente caracteres numéricos.
    if ($value === '' || !ctype_digit($value)) {
        return false;
    }

    // Validação semântica como inteiro positivo.
    $validatedId = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        array(
            "options" => array(
                "min_range" => 1
            )
        )
    );

    if ($validatedId === false) {
        return false;
    }

    return $validatedId;
}


// Processing form data when form is submitted
if (isset($_POST["id"]) && !empty($_POST["id"])) {

    /*
     * INTEGRIDADE DE ENTRADA:
     * O ID não é utilizado diretamente.
     * Ele precisa ser validado como inteiro positivo.
     */
    $id = validatePositiveId($_POST["id"]);

    if ($id === false) {
        header("location: error.php");
        exit();
    }

    // Validate name
    $input_name = isset($_POST["name"]) ? trim($_POST["name"]) : "";

    if (empty($input_name)) {
        $name_err = "Please enter a name.";
    } elseif (
        !filter_var(
            $input_name,
            FILTER_VALIDATE_REGEXP,
            array(
                "options" => array(
                    "regexp" => "/^[a-zA-Z\s]+$/"
                )
            )
        )
    ) {
        $name_err = "Please enter a valid name.";
    } else {
        $name = $input_name;
    }

    // Validate address
    $input_address = isset($_POST["address"])
        ? trim($_POST["address"])
        : "";

    if (empty($input_address)) {
        $address_err = "Please enter an address.";
    } else {
        $address = $input_address;
    }

    // Validate salary
    $input_salary = isset($_POST["salary"])
        ? trim($_POST["salary"])
        : "";

    if (empty($input_salary)) {
        $salary_err = "Please enter the salary amount.";
    } elseif (!ctype_digit($input_salary)) {
        $salary_err = "Please enter a positive integer value.";
    } else {
        /*
         * Converte efetivamente para inteiro.
         * Isso evita depender apenas da representação textual
         * antes do bind_param().
         */
        $salary = (int) $input_salary;
    }

    // Check input errors before inserting in database
    if (
        empty($name_err) &&
        empty($address_err) &&
        empty($salary_err)
    ) {

        // Prepare an update statement
        $sql = "UPDATE employees
                SET name = ?, address = ?, salary = ?
                WHERE id = ?";

        if ($stmt = mysqli_prepare($link, $sql)) {

            // Set parameters with explicit types
            $param_name = $name;
            $param_address = $address;
            $param_salary = (int) $salary;
            $param_id = (int) $id;

            /*
             * s = string  -> name
             * s = string  -> address
             * i = integer -> salary
             * i = integer -> id
             */
            mysqli_stmt_bind_param(
                $stmt,
                "ssii",
                $param_name,
                $param_address,
                $param_salary,
                $param_id
            );

            // Attempt to execute the prepared statement
            if (mysqli_stmt_execute($stmt)) {

                // Records updated successfully. Redirect to landing page
                header("location: index.php");
                exit();

            } else {
                echo "Something went wrong. Please try again later.";
            }

            // Close statement
            mysqli_stmt_close($stmt);
        }
    }

    // Close connection
    mysqli_close($link);

} else {

    // Check existence of id parameter before processing further
    if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {

        /*
         * INTEGRIDADE DE ENTRADA:
         * O parâmetro GET também é validado antes de ser
         * utilizado na consulta SQL.
         */
        $id = validatePositiveId($_GET["id"]);

        if ($id === false) {
            header("location: error.php");
            exit();
        }

        // Prepare a select statement
        $sql = "SELECT * FROM employees WHERE id = ?";

        if ($stmt = mysqli_prepare($link, $sql)) {

            // Set parameter using an actual integer
            $param_id = (int) $id;

            /*
             * i = integer -> id
             */
            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $param_id
            );

            // Attempt to execute the prepared statement
            if (mysqli_stmt_execute($stmt)) {

                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) == 1) {

                    /*
                     * Fetch result row as an associative array.
                     * Since the result set contains only one row,
                     * we don't need to use while loop.
                     */
                    $row = mysqli_fetch_array(
                        $result,
                        MYSQLI_ASSOC
                    );

                    // Retrieve individual field values
                    $name = $row["name"];
                    $address = $row["address"];
                    $salary = $row["salary"];

                } else {

                    // URL doesn't contain valid id. Redirect to error page
                    header("location: error.php");
                    exit();
                }

            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }

            // Close statement
            mysqli_stmt_close($stmt);
        }

        // Close connection
        mysqli_close($link);

    } else {

        // URL doesn't contain id parameter. Redirect to error page
        header("location: error.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <title>Update Record</title>

    <link
        rel="stylesheet"
        href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.css"
    >

    <style type="text/css">
        .wrapper {
            width: 500px;
            margin: 0 auto;
        }
    </style>
</head>

<body>

    <div class="wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="page-header">
                        <h2>Update Record</h2>
                    </div>

                    <p>
                        Please edit the input values and submit
                        to update the record.
                    </p>

                    <form
                        action="<?php
                            echo htmlspecialchars(
                                basename($_SERVER['REQUEST_URI']),
                                ENT_QUOTES,
                                'UTF-8'
                            );
                        ?>"
                        method="post"
                    >

                        <div class="form-group <?php
                            echo (!empty($name_err))
                                ? 'has-error'
                                : '';
                        ?>">

                            <label>Name</label>

                            <input
                                type="text"
                                name="name"
                                class="form-control"
                                value="<?php
                                    echo htmlspecialchars(
                                        $name,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                ?>"
                            >

                            <span class="help-block"><?php
                                echo htmlspecialchars(
                                    $name_err,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            ?></span>
                        </div>


                        <div class="form-group <?php
                            echo (!empty($address_err))
                                ? 'has-error'
                                : '';
                        ?>">

                            <label>Address</label>

                            <textarea
                                name="address"
                                class="form-control"
                            ><?php
                                echo htmlspecialchars(
                                    $address,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            ?></textarea>

                            <span class="help-block"><?php
                                echo htmlspecialchars(
                                    $address_err,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            ?></span>
                        </div>


                        <div class="form-group <?php
                            echo (!empty($salary_err))
                                ? 'has-error'
                                : '';
                        ?>">

                            <label>Salary</label>

                            <input
                                type="text"
                                name="salary"
                                class="form-control"
                                value="<?php
                                    echo htmlspecialchars(
                                        (string) $salary,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                ?>"
                            >

                            <span class="help-block"><?php
                                echo htmlspecialchars(
                                    $salary_err,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            ?></span>
                        </div>


                        <input
                            type="hidden"
                            name="id"
                            value="<?php
                                echo htmlspecialchars(
                                    (string) $id,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            ?>"
                        >

                        <input
                            type="submit"
                            class="btn btn-primary"
                            value="Submit"
                        >

                        <a
                            href="index.php"
                            class="btn btn-default"
                        >Cancel</a>

                    </form>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
