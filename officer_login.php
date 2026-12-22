
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);


session_start();
require_once "database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT id, officer_name, username, password, role
         FROM officers
         WHERE username = ?"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $officer = $result->fetch_assoc();
        $stored_password = $officer["password"];

        // Verify hashed password first
        $valid_password = password_verify(
            $password,
            $stored_password
        );

        // Support old plain-text Admin passwords
        if (
            !$valid_password &&
            password_get_info($stored_password)["algo"] === null &&
            hash_equals($stored_password, $password)
        ) {

            $valid_password = true;

            // Automatically convert old password to hash
            $new_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $update = $conn->prepare(
                "UPDATE officers SET password = ? WHERE id = ?"
            );

            $update->bind_param(
                "si",
                $new_hash,
                $officer["id"]
            );

            $update->execute();
            $update->close();
        }

        if ($valid_password) {
        

            session_regenerate_id(true);

            $_SESSION["officer_id"] = $officer["id"];
            $_SESSION["officer_name"] = $officer["officer_name"];
            $_SESSION["officer_role"] = $officer["role"];

            // Redirect according to user role
            if ($officer["role"] === "Admin") {

                header("Location: admin.php");
                exit;

            } elseif ($officer["role"] === "Governor") {

                header("Location: governor_dashboard.php");
                exit;

            } elseif ($officer["role"] === "Property Custodian") {

                header("Location: custodian_dashboard.php");
                exit;

            } else {

                $message = "Unauthorized account role.";
            }

        } else {

            $message = "Invalid username or password.";
        }

    } else {

        $message = "Invalid username or password.";
    }

    $stmt->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>LSG Officer Login</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #fff8f0;
    padding: 30px;
}

.container {
    max-width: 400px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 15px;
}

h1 {
    color: #a3440c;
}

input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    box-sizing: border-box;
}

button {
    width: 100%;
    padding: 12px;
    background: #a3440c;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.message {
    color: red;
}
</style>
</head>

<body>

<div class="container">

<h1>LSG Officer Login</h1>

<p>Login to manage equipment and borrowing requests.</p>

<p class="message">
<?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

<input type="text"
       name="username"
       placeholder="Username"
       required>

<input type="password"
       name="password"
       placeholder="Password"
       required>

<button type="submit">
Login
</button>

</form>

</div>

</body>
</html>
