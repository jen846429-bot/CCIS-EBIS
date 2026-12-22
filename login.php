
<?php
session_start();
require_once "database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_number = trim($_POST["student_number"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($student_number === "" || $password === "") {
        $message = "Please enter your student number and password.";
    } else {

        $stmt = $conn->prepare(
            "SELECT id, student_name, student_number, password
             FROM students
             WHERE student_number = ?"
        );

        $stmt->bind_param("s", $student_number);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($student = $result->fetch_assoc()) {

            if (password_verify($password, $student["password"])) {

                session_regenerate_id(true);

                $_SESSION["student_id"] = $student["id"];
                $_SESSION["student_name"] = $student["student_name"];
                $_SESSION["student_number"] = $student["student_number"];

                header("Location: dashboard.php");
                exit;

            } else {
                $message = "Incorrect student number or password.";
            }

        } else {
            $message = "Incorrect student number or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Login</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #fff8f0;
    padding: 30px;
}
.container {
    max-width: 420px;
    margin: 50px auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
}
h1 {
    color: #a3440c;
}
input {
    width: 100%;
    padding: 12px;
    margin: 10px 0 18px;
    box-sizing: border-box;
}
button {
    background: #a3440c;
    color: white;
    padding: 12px;
    border: none;
    width: 100%;
    cursor: pointer;
}
a {
    color: #a3440c;
}
</style>
</head>
<body>

<div class="container">

<h1>Student Login</h1>

<?php if ($message !== ""): ?>
<p><?php echo htmlspecialchars($message); ?></p>
<?php endif; ?>

<?php if (isset($_GET["registered"])): ?>
<p>Registration successful! Please log in.</p>
<?php endif; ?>

<?php if (isset($_GET["logout"])): ?>
<p>You have successfully logged out.</p>
<?php endif; ?>
<form method="POST">

<label>Student Number</label>
<input type="text" name="student_number" required>

<label>Password</label>
<input type="password" name="password" required>

<button type="submit">Login</button>

</form>

<p>Don't have an account?
<a href="student_register.php">Register here</a></p>

</div>

</body>
</html>
