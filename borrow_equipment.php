

<?php
session_start();
require_once "database.php";

// Require student login
if (!isset($_SESSION['student_number'])) {
    header("Location: login.php");
    exit;
}

// Get student information from login session
$student_name = $_SESSION['student_name'];
$student_number = $_SESSION['student_number'];

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $equipment_id = (int)($_POST["equipment_id"] ?? 0);
    $quantity = (int)($_POST["quantity"] ?? 0);
    $borrow_date = $_POST["borrow_date"] ?? "";
    $return_date = $_POST["return_date"] ?? "";
    $purpose = trim($_POST["purpose"] ?? "");

    if (
        $equipment_id <= 0 ||
        $quantity <= 0 ||
        $borrow_date === "" ||
        $return_date === "" ||
        $purpose === ""
    ) {
        $message = "Please complete all fields.";
        $messageType = "error";

    } elseif ($return_date <= $borrow_date) {

        $message = "Return date must be after the borrowing date.";
        $messageType = "error";

    } else {

        $check = $conn->prepare(
            "SELECT available_quantity
             FROM equipment WHERE id = ?"
        );

        $check->bind_param("i", $equipment_id);
        $check->execute();

        $equipment = $check->get_result()->fetch_assoc();
        $check->close();

        if (!$equipment) {

            $message = "Equipment not found.";
            $messageType = "error";

        } elseif ($quantity > (int)$equipment["available_quantity"]) {

            $message = "Not enough equipment available.";
            $messageType = "error";

        } else {

            $sql = "INSERT INTO borrow_requests
                (student_name, student_number, equipment_id,
                 quantity, borrow_date, return_date, purpose)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "ssiisss",
                $student_name,
                $student_number,
                $equipment_id,
                $quantity,
                $borrow_date,
                $return_date,
                $purpose
            );

            if ($stmt->execute()) {

                $message = "Borrowing request submitted successfully!";
                $messageType = "success";

            } else {

                $message = "Unable to submit your request.";
                $messageType = "error";

            }

            $stmt->close();
        }
    }
}

$result = $conn->query(
    "SELECT id, equipment_name, available_quantity
     FROM equipment
     WHERE available_quantity > 0
     ORDER BY equipment_name ASC"
);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow Equipment</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #fff8f0;
            margin: 0;
            padding: 30px;
            color: #333;
        }

        .container {
            max-width: 650px;
            margin: 30px auto;
            background: white;
            padding: 35px;
            border-radius: 15px;
            border: 1px solid #eadfd2;
        }

        h1 {
            color: #a3440c;
        }

        label {
            display: block;
            margin-top: 18px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: #a3440c;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #843507;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin: 15px 0;
        }

        .success {
            background: #dff5e5;
            color: #17652d;
        }

        .error {
            background: #ffe2e2;
            color: #a00000;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #a3440c;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Borrow Equipment</h1>

    <p>Fill out the form to request school equipment.</p>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Student Name</label>
<input type="text"
       value="<?php echo htmlspecialchars($student_name); ?>"
       readonly>

<label>Student Number</label>
<input type="text"
       value="<?php echo htmlspecialchars($student_number); ?>"
       readonly>

        <label>Select Equipment</label>
        <select name="equipment_id" required>
            <option value="">Choose equipment</option>

            <?php while ($row = $result->fetch_assoc()): ?>
                <option value="<?php echo $row['id']; ?>"
                    <?php echo (($_POST['equipment_id'] ?? '') == $row['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($row['equipment_name']); ?>
                    (<?php echo $row['available_quantity']; ?> available)
                </option>
            <?php endwhile; ?>

        </select>

        <label>Quantity</label>
        <input type="number" name="quantity"
               min="1" required
               value="<?php echo htmlspecialchars($_POST['quantity'] ?? '1'); ?>">

        <label>Borrowing Date</label>
        <input type="date" name="borrow_date"
               value="<?php echo htmlspecialchars($_POST['borrow_date'] ?? ''); ?>"
               required>

        <label>Return Date</label>
        <input type="date" name="return_date"
               value="<?php echo htmlspecialchars($_POST['return_date'] ?? ''); ?>"
               required>

        <label>Purpose of Borrowing</label>
        <textarea name="purpose" rows="4"
                  placeholder="Explain why you need this equipment..."
                  required><?php echo htmlspecialchars($_POST['purpose'] ?? ''); ?></textarea>

        <button type="submit">Submit Borrowing Request</button>

    </form>

    <a class="back" href="dashboard.php">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>
