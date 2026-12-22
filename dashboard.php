
<?php
session_start();
require_once "database.php";

// Require student login
if (!isset($_SESSION['student_number'])) {
    header("Location: login.php");
    exit;
}

// Student information
$student_number = $_SESSION['student_number'];
$student_name = $_SESSION['student_name'] ?? "Student";

// Get equipment
$equipment_sql = "SELECT * FROM equipment ORDER BY id ASC";
$equipment_result = mysqli_query($conn, $equipment_sql);

if (!$equipment_result) {
    die("Unable to retrieve equipment.");
}

// Get borrowing requests
$request_sql = "
    SELECT br.*, e.equipment_name
    FROM borrow_requests br
    INNER JOIN equipment e ON br.equipment_id = e.id
    WHERE br.student_number = ?
    ORDER BY br.created_at DESC
";

$stmt = $conn->prepare($request_sql);

if (!$stmt) {
    die("Unable to retrieve borrowing history.");
}

$stmt->bind_param("s", $student_number);
$stmt->execute();

$request_result = $stmt->get_result();
$request_rows = $request_result->fetch_all(MYSQLI_ASSOC);

$stmt->close();

// Request counts
$total_requests = count($request_rows);
$correction_requests = 0;
$pending_requests = 0;

foreach ($request_rows as $request) {
    if ($request['status'] === 'Correction Required') {
        $correction_requests++;
    }

    if ($request['status'] === 'Pending') {
        $pending_requests++;
    }
}

// Status styling
function statusClass($status) {
    switch ($status) {
        case 'Pending':
            return 'pending';

        case 'Approved':
            return 'approved';

        case 'Returned':
            return 'returned';

        case 'Rejected':
            return 'rejected';

        case 'Correction Required':
            return 'correction';

        default:
            return 'default';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Portal | CCIS-EBIS</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #fff8f0;
    color: #333;
    min-height: 100vh;
}

/* HEADER */

.header {
    background: #a3440c;
    color: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    letter-spacing: 1px;
}

.logo span {
    color: #ffd5ae;
}

.header nav {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.header nav a {
    color: white;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
}

.header nav a:hover {
    color: #ffd5ae;
}

/* MAIN CONTAINER */

.container {
    max-width: 1250px;
    width: 92%;
    margin: 35px auto;
}

/* WELCOME */

.welcome {
    background: white;
    padding: 30px;
    border-radius: 16px;
    margin-bottom: 22px;
    border: 1px solid #eadfd2;
    box-shadow: 0 5px 18px rgba(80, 45, 20, 0.04);
}

.welcome h1 {
    color: #a3440c;
    font-size: 28px;
    margin-bottom: 15px;
}

.welcome p {
    color: #666;
    font-size: 14px;
    line-height: 1.8;
}

.student-info {
    display: inline-block;
    margin-top: 15px;
    padding: 9px 14px;
    background: #fff0db;
    color: #8a3d0b;
    border-radius: 7px;
    font-size: 13px;
}

/* SUMMARY CARDS */

.summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    border: 1px solid #eadfd2;
    border-radius: 14px;
    padding: 23px;
    box-shadow: 0 5px 18px rgba(80, 45, 20, 0.04);
}

.summary-card .icon {
    font-size: 28px;
    margin-bottom: 13px;
}

.summary-card p {
    color: #777;
    font-size: 13px;
    margin-bottom: 10px;
}

.summary-card strong {
    font-size: 30px;
    color: #a3440c;
}

/* SECTION GRID */

.cards {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    border: 1px solid #eadfd2;
    min-width: 0;
    box-shadow: 0 5px 18px rgba(80, 45, 20, 0.04);
}

.card h2,
.history-card h2,
.portal h2 {
    color: #a3440c;
    font-size: 20px;
    margin-bottom: 18px;
}

/* EQUIPMENT */

.equipment {
    padding: 16px 0;
    border-bottom: 1px solid #eee;
}

.equipment:last-child {
    border-bottom: none;
}

.equipment strong {
    color: #444;
}

.equipment p {
    color: #777;
    font-size: 13px;
    margin-top: 9px;
}

.available {
    color: #276749;
    background: #e1f5e8;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    float: right;
}

/* STATUS */

.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.pending {
    background: #fff3cd;
    color: #856404;
}

.approved {
    background: #d4edda;
    color: #155724;
}

.returned {
    background: #d1ecf1;
    color: #0c5460;
}

.rejected {
    background: #f8d7da;
    color: #721c24;
}

.correction {
    background: #ffe0cc;
    color: #a3440c;
}

.default {
    background: #eee;
    color: #555;
}

/* HISTORY */

.history-card {
    background: white;
    border: 1px solid #eadfd2;
    border-radius: 14px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 5px 18px rgba(80, 45, 20, 0.04);
}

.history-description {
    color: #777;
    font-size: 13px;
    margin-bottom: 20px;
    line-height: 1.6;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    background: #a3440c;
    color: white;
    text-align: left;
    padding: 15px;
    font-size: 13px;
}

td {
    padding: 15px;
    border-bottom: 1px solid #eee;
    font-size: 13px;
    vertical-align: middle;
}

tr:hover td {
    background: #fffaf5;
}

/* REMARKS */

.remarks {
    background: #fff7e8;
    border-left: 4px solid #d97706;
    padding: 12px;
    border-radius: 5px;
    min-width: 150px;
    max-width: 230px;
    line-height: 1.5;
    color: #76501e;
}

/* BUTTONS */

.btn {
    display: inline-block;
    background: #a3440c;
    color: white;
    padding: 11px 17px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: bold;
    text-decoration: none;
    transition: 0.2s;
}

.btn:hover {
    background: #813508;
    color: white;
    transform: translateY(-2px);
}

.btn-secondary {
    background: #f0eee9;
    color: #444;
}

.btn-secondary:hover {
    background: #ddd;
    color: #333;
}

.action-links {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

/* STUDENT PORTAL */

.portal {
    background: white;
    border: 1px solid #eadfd2;
    border-radius: 14px;
    padding: 27px;
    margin-bottom: 25px;
    box-shadow: 0 5px 18px rgba(80, 45, 20, 0.04);
}

.portal p {
    color: #666;
    margin-bottom: 20px;
    line-height: 1.6;
}

.portal-links {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

/* FOOTER */

footer {
    background: #793309;
    color: white;
    padding: 25px 15px;
    text-align: center;
    font-size: 13px;
    line-height: 1.8;
}

/* RESPONSIVE */

@media (max-width: 750px) {

    .header {
        flex-direction: column;
        text-align: center;
    }

    .header nav {
        justify-content: center;
    }

    .container {
        width: 94%;
        margin-top: 20px;
    }

    .summary {
        grid-template-columns: 1fr;
    }

    .cards {
        grid-template-columns: 1fr;
    }

    .welcome,
    .card,
    .history-card,
    .portal {
        padding: 19px;
    }

    .welcome h1 {
        font-size: 23px;
    }

    .available {
        float: none;
        display: inline-block;
        margin-left: 8px;
    }
}

</style>
</head>

<body>

<!-- HEADER -->

<header class="header">

    <div class="logo">
        CCIS-<span>EBIS</span>
    </div>

    <nav>
        <a href="index.php">Home</a>
        <a href="dashboard.php">Student Portal</a>
        <a href="borrow_equipment.php">Borrow Equipment</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<div class="container">

    <!-- WELCOME -->

    <section class="welcome">

        <h1>Student Dashboard</h1>

        <p>
            Welcome back,
            <strong>
                <?php echo htmlspecialchars($student_name); ?>
            </strong>!
        </p>

        <p>
            Manage your equipment borrowing activities
            and monitor your request status here.
        </p>

        <div class="student-info">
            Student Number:
            <strong>
                <?php echo htmlspecialchars($student_number); ?>
            </strong>
        </div>

    </section>

    <!-- SUMMARY -->

    <section class="summary">

        <div class="summary-card">

            <div class="icon">📋</div>

            <p>Total Borrowing Requests</p>

            <strong>
                <?php echo $total_requests; ?>
            </strong>

        </div>

        <div class="summary-card">

            <div class="icon">⏳</div>

            <p>Pending Requests</p>

            <strong>
                <?php echo $pending_requests; ?>
            </strong>

        </div>

        <div class="summary-card">

            <div class="icon">📝</div>

            <p>Needs Correction</p>

            <strong>
                <?php echo $correction_requests; ?>
            </strong>

        </div>

    </section>

    <!-- EQUIPMENT AND RECENT REQUESTS -->

    <section class="cards">

        <!-- AVAILABLE EQUIPMENT -->

        <div class="card">

            <h2>📦 Available Equipment</h2>

            <?php if (mysqli_num_rows($equipment_result) > 0): ?>

                <?php while ($equipment = mysqli_fetch_assoc($equipment_result)): ?>

                    <div class="equipment">

                        <strong>
                            <?php echo htmlspecialchars($equipment['equipment_name']); ?>
                        </strong>

                        <span class="available">
                            <?php echo (int)$equipment['available_quantity']; ?>
                            available
                        </span>

                        <p>
                            <?php echo htmlspecialchars($equipment['category']); ?>
                        </p>

                        <div style="clear:both;"></div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p>No equipment available.</p>

            <?php endif; ?>

        </div>

        <!-- RECENT REQUESTS -->

        <div class="card">

            <h2>📝 My Recent Requests</h2>

            <?php if (!empty($request_rows)): ?>

                <?php foreach (array_slice($request_rows, 0, 3) as $request): ?>

                    <div class="equipment">

                        <strong>
                            <?php echo htmlspecialchars($request['equipment_name']); ?>
                        </strong>

                        <p>
                            Quantity:
                            <?php echo (int)$request['quantity']; ?>
                        </p>

                        <p>
                            Borrow Date:
                            <?php echo htmlspecialchars($request['borrow_date']); ?>
                        </p>

                        <p>
                            Return Date:
                            <?php echo htmlspecialchars($request['return_date']); ?>
                        </p>

                        <br>

                        <span class="status <?php echo statusClass($request['status']); ?>">
                            <?php echo htmlspecialchars($request['status']); ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>You have not submitted any borrowing requests yet.</p>

            <?php endif; ?>

        </div>

    </section>

    <!-- BORROWING HISTORY -->

    <section class="history-card">

        <h2>📚 My Borrowing History</h2>

        <p class="history-description">
            View all your equipment borrowing requests,
            monitor their status, and check officer remarks.
        </p>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Equipment</th>
                        <th>Quantity</th>
                        <th>Borrow Date</th>
                        <th>Return Date</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Officer Remarks</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (!empty($request_rows)): ?>

                    <?php foreach ($request_rows as $row): ?>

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

                            <td>

                                <span class="status <?php echo statusClass($row['status']); ?>">
                                    <?php echo htmlspecialchars($row['status']); ?>
                                </span>

                            </td>

                            <td>

                                <?php if ($row['status'] === 'Correction Required'): ?>

                                    <div class="remarks">

                                        <?php
                                        echo htmlspecialchars(
                                            $row['officer_remarks'] ?? 'No remarks provided.'
                                        );
                                        ?>

                                    </div>

                                <?php else: ?>

                                    -

                                <?php endif; ?>

                            </td>

                            <td>

                                <?php if ($row['status'] === 'Correction Required'): ?>

                                    <a
                                        class="btn"
                                        href="edit_borrow_request.php?id=<?php echo (int)$row['id']; ?>"
                                    >
                                        Edit Request
                                    </a>

                                <?php else: ?>

                                    -

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8" style="text-align:center; padding:30px;">

                            You have no borrowing requests yet.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- STUDENT PORTAL -->

    <section class="portal">

        <h2>Student Portal</h2>

        <p>
            Manage your equipment borrowing requests here.
        </p>

        <div class="portal-links">

            <a class="btn" href="borrow_equipment.php">
                + Borrow Equipment
            </a>

            <a class="btn btn-secondary" href="index.php">
                Back to Home
            </a>

            <a class="btn btn-secondary" href="logout.php">
                Logout
            </a>

        </div>

    </section>

</div>

<!-- FOOTER -->

<footer>

    <strong>CCIS-EBIS</strong>

    <p>
        Equipment Borrowing and Inventory System
    </p>

    <p>
        © 2026 CCIS. All Rights Reserved.
    </p>

</footer>

</body>
</html>
