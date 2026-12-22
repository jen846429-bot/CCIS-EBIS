
<?php
session_start();
require_once "database.php";

// Protect borrowing history
if (!isset($_SESSION['student_number'])) {
    header("Location: login.php");
    exit;
}

// Get logged-in student information
$student_number = $_SESSION['student_number'];
$student_name = $_SESSION['student_name'] ?? "Student";

// Retrieve only this student's borrowing history
$sql = "
    SELECT br.*, e.equipment_name
    FROM borrow_requests br
    INNER JOIN equipment e
    ON br.equipment_id = e.id
    WHERE br.student_number = ?
    ORDER BY br.created_at DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to retrieve borrowing history.");
}

$stmt->bind_param("s", $student_number);
$stmt->execute();

$history = $stmt->get_result();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Borrowing History</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fff8f0;
            padding: 30px;
            color: #333;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
        }

        h1 {
            color: #a3440c;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th, td {
            padding: 14px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #a3440c;
            color: white;
        }

        .status {
            font-weight: bold;
        }

        a {
            color: #a3440c;
            text-decoration: none;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
        }
    </style>
</head>

<body>

<div class="container">

   <h1>My Borrowing History</h1>

<p>
    Student Name:
    <?php echo htmlspecialchars($student_name); ?>
</p>

<p>
    Student Number:
    <?php echo htmlspecialchars($student_number); ?>
</p>

    <p>View all your equipment borrowing transactions.</p>

    <table>

        <tr>
            <th>Equipment</th>
            <th>Quantity</th>
            <th>Borrow Date</th>
            <th>Return Date</th>
            <th>Purpose</th>
            <th>Status</th>
        </tr>

        <?php if ($history && $history->num_rows > 0): ?>

            <?php while ($row = $history->fetch_assoc()): ?>

                <tr>
                    <td>
                        <?php echo htmlspecialchars($row['equipment_name']); ?>
                    </td>

                    <td>
                        <?php echo (int)$row['quantity']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['borrow_date']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['return_date']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['purpose']); ?>
                    </td>

                    <td class="status">
                        <?php echo htmlspecialchars($row['status']); ?>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="6">
                    No borrowing history found.
                </td>
            </tr>

        <?php endif; ?>

    </table>

    <a class="back" href="dashboard.php">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>

<?php
$stmt->close();
?>
