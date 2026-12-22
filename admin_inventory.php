
<?php
session_start();

if (
    !isset($_SESSION["officer_id"]) ||
    !isset($_SESSION["officer_role"]) ||
    $_SESSION["officer_role"] !== "Property Custodian"
) {
    header("Location: officer_login.php");
    exit;
}

require_once "database.php";

$message = "";

// ADD EQUIPMENT
if (isset($_POST['add_equipment'])) {

    $name = trim($_POST['equipment_name']);
    $category = trim($_POST['category']);
    $quantity = (int)$_POST['quantity'];

    if ($name === "" || $category === "" || $quantity < 0) {
        $message = "Please enter valid equipment details.";
    } else {

        $sql = "INSERT INTO equipment
                (equipment_name, category, quantity, available_quantity)
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssii", $name, $category, $quantity, $quantity);

        if ($stmt->execute()) {
            $message = "Equipment added successfully!";
        } else {
            $message = "Failed to add equipment.";
        }

        $stmt->close();
    }
}

// UPDATE EQUIPMENT
$sql = "UPDATE equipment
        SET available_quantity =
                available_quantity + (? - quantity),
            equipment_name = ?,
            category = ?,
            quantity = ?
        WHERE id = ?
        AND available_quantity + (? - quantity) >= 0";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "issiii",
    $quantity,
    $name,
    $category,
    $quantity,
    $id,
    $quantity
);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $message = "Equipment updated successfully!";
} else {
    $message = "Update failed. Check the equipment ID and stock.";
}

$stmt->close();

// DELETE EQUIPMENT
if (isset($_POST['delete_equipment'])) {

    $id = (int)$_POST['id'];

    // Prevent deleting equipment referenced by borrowing records.
    $check = $conn->prepare(
        "SELECT id FROM borrow_requests WHERE equipment_id = ? LIMIT 1"
    );

    $check->bind_param("i", $id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $message = "Cannot delete equipment with borrowing records.";
    } else {

        $stmt = $conn->prepare("DELETE FROM equipment WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $message = "Equipment deleted successfully.";
        } else {
            $message = "Unable to delete equipment.";
        }

        $stmt->close();
    }

    $check->close();
}

// GET INVENTORY
$result = $conn->query(
    "SELECT * FROM equipment ORDER BY equipment_name ASC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Equipment Inventory</title>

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

h1, h2 {
    color: #a3440c;
}

input {
    padding: 10px;
    margin: 5px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button {
    padding: 10px 15px;
    background: #a3440c;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #7d3308;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 25px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #a3440c;
    color: white;
}

.message {
    color: green;
    font-weight: bold;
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

<h1>Equipment Inventory Management</h1>

<p class="message">
    <?php echo htmlspecialchars($message); ?>
</p>

<h2>Add New Equipment</h2>

<form method="POST">
    <input type="text" name="equipment_name"
           placeholder="Equipment Name" required>

    <input type="text" name="category"
           placeholder="Category" required>

    <input type="number" name="quantity"
           placeholder="Quantity" min="0" required>

    <button type="submit" name="add_equipment">
        Add Equipment
    </button>
</form>

<h2>Inventory List</h2>

<table>
<tr>
    <th>ID</th>
    <th>Equipment</th>
    <th>Category</th>
    <th>Total Stock</th>
    <th>Available</th>
    <th>Update</th>
    <th>Delete</th>
</tr>

<?php while ($row = $result->fetch_assoc()): ?>

<tr>
    <td><?php echo (int)$row['id']; ?></td>

    <td><?php echo htmlspecialchars($row['equipment_name']); ?></td>

    <td><?php echo htmlspecialchars($row['category']); ?></td>

    <td><?php echo (int)$row['quantity']; ?></td>

    <td><?php echo (int)$row['available_quantity']; ?></td>

    <td>
        <form method="POST">
            <input type="hidden" name="id"
                   value="<?php echo (int)$row['id']; ?>">

            <input type="text" name="equipment_name"
                   value="<?php echo htmlspecialchars($row['equipment_name']); ?>"
                   required>

            <input type="text" name="category"
                   value="<?php echo htmlspecialchars($row['category']); ?>"
                   required>

            <input type="number" name="quantity"
                   value="<?php echo (int)$row['quantity']; ?>"
                   min="0" required>

            <button type="submit" name="update_equipment">
                Save
            </button>
        </form>
    </td>

    <td>
        <form method="POST"
              onsubmit="return confirm('Delete this equipment?');">

            <input type="hidden" name="id"
                   value="<?php echo (int)$row['id']; ?>">

            <button type="submit" name="delete_equipment">
                Delete
            </button>
        </form>
    </td>
</tr>

<?php endwhile; ?>

</table>

<a class="back" href="custodian_dashboard.php">
    ← Back to Dashboard
</a>

</div>

</body>
</html>
