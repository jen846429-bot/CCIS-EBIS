<?php
session_start();

if (
    !isset($_SESSION["officer_id"]) ||
    !isset($_SESSION["officer_role"]) ||
    $_SESSION["officer_role"] !== "Admin"
) {
    header("Location: officer_login.php");
    exit;
}

require_once "database.php";
?>

<h1>Admin Dashboard</h1>

<p>
Welcome,
<?php echo htmlspecialchars($_SESSION["officer_name"]); ?>
</p>

<a href="officer_logout.php" class="menu-btn">
    Logout
</a>