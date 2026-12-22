
<?php
session_start();
require_once "database.php";

// Require student login
if (!isset($_SESSION["student_number"])) {
    header("Location: login.php");
    exit;
}

$student_number = $_SESSION["student_number"];

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_token"];

// Validate request ID
if (!isset($_GET["id"]) || !ctype_digit((string)$_GET["id"])) {
    die("Invalid borrowing request.");
}

$request_id = (int)$_GET["id"];

// Retrieve only this student's request awaiting correction
$stmt = $conn->prepare(
    "SELECT equipment_id, quantity, borrow_date, return_date,
            purpose, officer_remarks
     FROM borrow_requests
     WHERE id = ?
       AND student_number = ?
       AND status = 'Correction Required'"
);

if (!$stmt) {
    die("Unable to retrieve borrowing request.");
}

$stmt->bind_param("is", $request_id, $student_number);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $stmt->close();
    die("Request not found or it is not awaiting correction.");
}

$request = $result->fetch_assoc();
$stmt->close();

$message = "";
$success = false;

// Process corrected request
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    $submitted_token = $_POST["csrf_token"] ?? "";

    if (!is_string($submitted_token) ||
        !hash_equals($csrf_token, $submitted_token)) {

        $message = "Invalid form submission. Please refresh the page.";

    } else {

        $equipment_id = (int)($_POST["equipment_id"] ?? 0);
        $quantity = (int)($_POST["quantity"] ?? 0);

        $borrow_date = trim($_POST["borrow_date"] ?? "");
        $return_date = trim($_POST["return_date"] ?? "");
        $purpose = trim($_POST["purpose"] ?? "");

        // Validate dates
        $valid_borrow_date = false;
        $valid_return_date = false;

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $borrow_date)) {
            $parts = explode("-", $borrow_date);
            $valid_borrow_date = checkdate(
                (int)$parts[1],
                (int)$parts[2],
                (int)$parts[0]
            );
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $return_date)) {
            $parts = explode("-", $return_date);
            $valid_return_date = checkdate(
                (int)$parts[1],
                (int)$parts[2],
                (int)$parts[0]
            );
        }

        if (
            $equipment_id <= 0 ||
            $quantity <= 0 ||
            !$valid_borrow_date ||
            !$valid_return_date ||
            $purpose === ""
        ) {
            $message = "Please complete all fields correctly.";

        } elseif ($return_date < $borrow_date) {

            $message = "Return date must not be earlier than borrow date.";

        } else {

            // Check whether equipment exists
            $check = $conn->prepare(
                "SELECT id FROM equipment WHERE id = ?"
            );

            if (!$check) {
                die("Unable to validate equipment.");
            }

            $check->bind_param("i", $equipment_id);
            $check->execute();

            $equipment_result = $check->get_result();
            $equipment_exists = $equipment_result->num_rows === 1;

            $check->close();

            if (!$equipment_exists) {

                $message = "Selected equipment does not exist.";

            } else {

                // Update and resubmit request
                $update = $conn->prepare(
                    "UPDATE borrow_requests
                     SET equipment_id = ?,
                         quantity = ?,
                         borrow_date = ?,
                         return_date = ?,
                         purpose = ?,
                         status = 'Pending',
                         officer_remarks = NULL,
                         correction_count = correction_count + 1
                     WHERE id = ?
                       AND student_number = ?
                       AND status = 'Correction Required'"
                );

                if (!$update) {
                    die("Unable to prepare request update.");
                }

                $update->bind_param(
                    "iisssis",
                    $equipment_id,
                    $quantity,
                    $borrow_date,
                    $return_date,
                    $purpose,
                    $request_id,
                    $student_number
                );

                if ($update->execute() && $update->affected_rows === 1) {

                    $update->close();

                    // Prevent reuse of the previous form token
                    unset($_SESSION["csrf_token"]);

                    header("Location: dashboard.php");
                    exit;

                } else {

                    $message = "Unable to resubmit. The request may have already been updated. Please return to your dashboard and check its status.";

                }

                $update->close();
            }
        }

        // Preserve submitted values when validation fails
        $request["equipment_id"] = $equipment_id;
        $request["quantity"] = $quantity;
        $request["borrow_date"] = $borrow_date;
        $request["return_date"] = $return_date;
        $request["purpose"] = $purpose;
    }
}

// Load equipment choices
$equipment_list = $conn->query(
    "SELECT id, equipment_name
     FROM equipment
     ORDER BY equipment_name ASC"
);

if (!$equipment_list) {
    die("Unable to retrieve equipment list.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Borrowing Request</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #fff8f0;
    color: #333;
    margin: 0;
    padding: 30px 15px;
}

.container {
    max-width: 650px;
    margin: auto;
}

.card {
    background: white;
    padding: 30px;
    border: 1px solid #eadfd2;
    border-radius: 12px;
}

h2 {
    color: #a3440c;
    margin-top: 0;
}

.description {
    color: #777;
    font-size: 14px;
    line-height: 1.5;
}

.remarks {
    background: #fff3cd;
    border-left: 4px solid #d97706;
    padding: 15px;
    border-radius: 6px;
    margin: 20px 0;
    line-height: 1.6;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
    font-size: 14px;
}

input, select, textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-family: Arial, sans-serif;
    font-size: 14px;
    margin-bottom: 18px;
}

textarea {
    min-height: 100px;
    resize: vertical;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #a3440c;
}

.message {
    background: #f8d7da;
    color: #721c24;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 18px;
    font-size: 14px;
}

.buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    padding: 11px 18px;
    border: none;
    border-radius: 6px;
    background: #a3440c;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

.btn:hover {
    background: #813508;
}

.cancel {
    background: #eee;
    color: #333;
}

.cancel:hover {
    background: #ddd;
}

@media(max-width: 500px) {
    .card {
        padding: 20px;
    }

    .buttons {
        flex-direction: column;
    }

    .btn {
        text-align: center;
    }
}

</style>

</head>

<body>

<div class="container">

    <div class="card">

        <h2>Edit Borrowing Request</h2>

        <p class="description">
            Please review the officer's remarks and correct
            the necessary information before resubmitting.
        </p>

        <div class="remarks">

            <strong>Officer's Remarks:</strong>

            <p>
                <?php
                echo nl2br(htmlspecialchars(
                    $request["officer_remarks"] ?? "",
                    ENT_QUOTES,
                    "UTF-8"
                ));
                ?>
            </p>

        </div>

        <?php if ($message !== ""): ?>

            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($csrf_token); ?>"
            >

            <label>Equipment</label>

            <select name="equipment_id" required>

                <?php while ($equipment = $equipment_list->fetch_assoc()): ?>

                    <option
                        value="<?php echo (int)$equipment["id"]; ?>"
                        <?php
                        echo (
                            $request["equipment_id"] == $equipment["id"]
                        ) ? "selected" : "";
                        ?>
                    >

                        <?php echo htmlspecialchars($equipment["equipment_name"]); ?>

                    </option>

                <?php endwhile; ?>

            </select>

            <label>Quantity</label>

            <input
                type="number"
                name="quantity"
                min="1"
                value="<?php echo (int)$request["quantity"]; ?>"
                required
            >

            <label>Borrow Date</label>

            <input
                type="date"
                name="borrow_date"
                value="<?php echo htmlspecialchars($request["borrow_date"]); ?>"
                required
            >

            <label>Return Date</label>

            <input
                type="date"
                name="return_date"
                value="<?php echo htmlspecialchars($request["return_date"]); ?>"
                required
            >

            <label>Purpose</label>

            <textarea
                name="purpose"
                required
            ><?php echo htmlspecialchars($request["purpose"]); ?></textarea>

            <div class="buttons">

                <button type="submit" class="btn">
                    Resubmit Request
                </button>

                <a href="dashboard.php" class="btn cancel">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
