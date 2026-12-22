

<?php
session_start();

if (
    !isset($_SESSION["officer_id"]) ||
    !isset($_SESSION["officer_role"]) ||
    $_SESSION["officer_role"] !== "Governor"
) {
    header("Location: officer_login.php");
    exit;
}

require_once "database.php";

$message = "";
// Process administrator actions
// Process officer actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $request_id = (int)($_POST["request_id"] ?? 0);
    $action = $_POST["action"] ?? "";
    $officer_remarks = trim($_POST["officer_remarks"] ?? "");

    $allowed_actions = [
        "approve",
        "reject",
        "correction",
        "return"
    ];

    if ($request_id <= 0 || !in_array($action, $allowed_actions, true)) {

        $message = "Invalid request or action.";

    } elseif ($action === "correction" && $officer_remarks === "") {

        $message = "Please provide remarks for correction.";

    } else {

        try {

            $conn->begin_transaction();

            // Lock borrowing request
            $check = $conn->prepare(
                "SELECT equipment_id, quantity, status
                 FROM borrow_requests
                 WHERE id = ?
                 FOR UPDATE"
            );

            $check->bind_param("i", $request_id);
            $check->execute();

            $request = $check->get_result()->fetch_assoc();
            $check->close();

            if (!$request) {
                throw new Exception("Borrowing request not found.");
            }

            $expected_status = "";
            $new_status = "";

            // APPROVE
            if ($action === "approve") {

                if ($request["status"] !== "Pending") {
                    throw new Exception("Only pending requests can be approved.");
                }

                $equipment_id = (int)$request["equipment_id"];
                $quantity = (int)$request["quantity"];

                $stock = $conn->prepare(
                    "UPDATE equipment
                     SET available_quantity = available_quantity - ?
                     WHERE id = ?
                     AND available_quantity >= ?"
                );

                $stock->bind_param(
                    "iii",
                    $quantity,
                    $equipment_id,
                    $quantity
                );

                $stock->execute();

                if ($stock->affected_rows !== 1) {
                    throw new Exception("Not enough equipment available.");
                }

                $stock->close();

                $expected_status = "Pending";
                $new_status = "Approved";
                $officer_remarks = "";

            }

            // REJECT
            elseif ($action === "reject") {

                if ($request["status"] !== "Pending") {
                    throw new Exception("Only pending requests can be rejected.");
                }

                $expected_status = "Pending";
                $new_status = "Rejected";
                $officer_remarks = "";

            }

            // RETURN FOR CORRECTION
            elseif ($action === "correction") {

                if ($request["status"] !== "Pending") {
                    throw new Exception("Only pending requests can be returned for correction.");
                }

                $expected_status = "Pending";
                $new_status = "Correction Required";

            }

            // MARK AS RETURNED
            elseif ($action === "return") {

                if ($request["status"] !== "Approved") {
                    throw new Exception("Only approved requests can be marked as returned.");
                }

                $equipment_id = (int)$request["equipment_id"];
                $quantity = (int)$request["quantity"];

                $restore = $conn->prepare(
                    "UPDATE equipment
                     SET available_quantity = available_quantity + ?
                     WHERE id = ?"
                );

                $restore->bind_param(
                    "ii",
                    $quantity,
                    $equipment_id
                );

                $restore->execute();

                if ($restore->affected_rows !== 1) {
                    throw new Exception("Unable to restore equipment quantity.");
                }

                $restore->close();

                $expected_status = "Approved";
                $new_status = "Returned";
                $officer_remarks = "";

            }

            // Save new status and remarks
            $update = $conn->prepare(
                "UPDATE borrow_requests
                 SET status = ?,
                     officer_remarks = ?
                 WHERE id = ?
                   AND status = ?"
            );

            $update->bind_param(
                "ssis",
                $new_status,
                $officer_remarks,
                $request_id,
                $expected_status
            );

            $update->execute();

            if ($update->affected_rows !== 1) {
                throw new Exception("Unable to update borrowing request.");
            }

            $update->close();

            $conn->commit();

            $message = "Request successfully updated to: " . $new_status;

        } catch (Throwable $e) {

            $conn->rollback();

            $message = $e->getMessage();

        }
    }
}

// Get all borrowing requests
$sql = "
    SELECT br.*, e.equipment_name
    FROM borrow_requests br
    INNER JOIN equipment e
    ON br.equipment_id = e.id
    ORDER BY br.created_at DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard</title>

<style>
.admin-menu {
    margin: 20px 0;
}

.menu-btn {
    display: inline-block;
    padding: 12px 20px;
    background: #a3440c;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    margin-right: 10px;
}

.menu-btn:hover {
    background: #7d3308;
}

body {
    font-family: Arial, sans-serif;
    background: #fff8f0;
    padding: 30px;
    color: #333;
}

.container {
    max-width: 1200px;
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

.pending {
    color: #b36b00;
}

.approved {
    color: green;
}

.rejected {
    color: red;
}

button {
    border-radius: 5px;
    margin: 3px;
    font-size: 13px;
}

</style>
</head>

<body>

<div class="container">

<h1>Governor Dashboard</h1>

<p>
    Welcome, Officer
    <?php echo htmlspecialchars($_SESSION["officer_name"]); ?>
</p>

<a href="officer_logout.php" class="menu-btn">
    Logout
</a>

<p>Manage student equipment borrowing requests.</p>

<div class="admin-menu">

    <a href="dashboard.php" class="menu-btn">
        Student Dashboard
    </a>

</div>

<h2>All Borrowing Requests</h2>
<?php if ($message !== ""): ?>
    <p style="padding:12px;background:#dff5e5;color:#17652d;">
        <?php echo htmlspecialchars($message); ?>
    </p>
<?php endif; ?>

<table>

<tr>
    <th>Student Name</th>
    <th>Student Number</th>
    <th>Equipment</th>
    <th>Quantity</th>
    <th>Borrow Date</th>
    <th>Return Date</th>
    <th>Purpose</th>
    <th>Status</th>
    <th>Officer Remarks</th>
    <th>Action</th>
</tr>

<?php if ($result && $result->num_rows > 0): ?>

    <?php while ($row = $result->fetch_assoc()): ?>

    <tr>

        <td><?php echo htmlspecialchars($row['student_name']); ?></td>

        <td><?php echo htmlspecialchars($row['student_number']); ?></td>

        <td><?php echo htmlspecialchars($row['equipment_name']); ?></td>

        <td><?php echo (int)$row['quantity']; ?></td>

        <td><?php echo htmlspecialchars($row['borrow_date']); ?></td>

        <td><?php echo htmlspecialchars($row['return_date']); ?></td>

        <td><?php echo htmlspecialchars($row['purpose']); ?></td>

        
<td class="status">
    <?php echo htmlspecialchars($row['status']); ?>
</td>


<td>

    <?php if ($row['status'] === 'Pending'): ?>

        <!-- Approve -->
        <form method="POST" style="margin-bottom:8px;">

            <input type="hidden" name="request_id"
                   value="<?php echo (int)$row['id']; ?>">

            <input type="hidden" name="action" value="approve">

            <button type="submit"
                    style="background:green;color:white;padding:8px;">
                Approve
            </button>

            
        </form>

        <!-- Reject -->
        <form method="POST" style="margin-bottom:8px;">

            <input type="hidden" name="request_id"
                   value="<?php echo (int)$row['id']; ?>">

            <input type="hidden" name="action" value="reject">

            <button type="submit"
                    style="background:red;color:white;padding:8px;">
                Reject
            </button>

        </form>

        <!-- Return for Correction -->
        <form method="POST">

            <input type="hidden" name="request_id"
                   value="<?php echo (int)$row['id']; ?>">

            <input type="hidden" name="action" value="correction">

            <textarea
                name="officer_remarks"
                placeholder="Explain what the student needs to correct"
                required
                style="width:180px;height:65px;"
            ></textarea>

            <br>

            <button type="submit"
                    style="background:#e6a700;color:white;padding:8px;">
                Return for Correction
            </button>

        </form>

    <?php elseif ($row['status'] === 'Approved'): ?>

        <form method="POST">

            <input type="hidden" name="request_id"
                   value="<?php echo (int)$row['id']; ?>">

            <input type="hidden" name="action" value="return">

            <button type="submit"
                    style="background:#a3440c;color:white;padding:8px;">
                Mark as Returned
            </button>

        </form>

    <?php else: ?>

        No action available

    <?php endif; ?>

</td>



    </tr>

    <?php endwhile; ?>

<?php else: ?>

    <tr>
       <td colspan="9">No borrowing requests found.</td>
    </tr>

<?php endif; ?>

</table>

</div>

</body>
</html>
