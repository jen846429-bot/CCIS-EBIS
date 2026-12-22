
<?php
require_once "database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_name = trim($_POST["student_name"] ?? "");
    $student_number = trim($_POST["student_number"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if (
        $student_name === "" ||
        $student_number === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {
        $message = "Please complete all fields.";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";

    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM students WHERE student_number = ?"
        );

        $check->bind_param("s", $student_number);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {

            $message = "Student number already registered.";

        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO students
                (student_name, student_number, password)
                VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "sss",
                $student_name,
                $student_number,
                $hashed_password
            );

            if ($stmt->execute()) {
               header("Location: student_register.php?registered=1");
exit;
            } else {
                $message = "Registration failed.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Registration</title>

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

<h1>Student Registration</h1>

<?php if ($message !== ""): ?>
<p><?php echo htmlspecialchars($message); ?></p>
<?php endif; ?>

<form method="POST">

<label>Student Name</label>
<input type="text" name="student_name" required>

<label>Student Number</label>
<input type="text" name="student_number" required>

<label>Password</label>
<input type="password" name="password" required>

<label>Confirm Password</label>
<input type="password" name="confirm_password" required>

<button type="submit">Register Account</button>

</form>

<p>Already registered? <a href="login.php">Login here</a></p>

</div>

</body>
</html>
