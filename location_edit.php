<?php
date_default_timezone_set('Australia/Sydney');
session_start();
require_once("classes/DB.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['type'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$db = DB::connect();
$editId = $_GET['edit'] ?? null;
$msg = "";

// Fetch existing record if editing
$editData = null;
if ($editId) {
    $stmt = $db->prepare("SELECT * FROM locations WHERE id = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $description = trim($_POST['description']);
    $stationCount = (int) $_POST['station_count'];
    $cost = (float) $_POST['cost'];

    if ($description === '' || $stationCount < 1 || $cost <= 0) {
        $msg = "❌ Please fill all fields with valid values.";
    } else {
        if (isset($_POST['location_id'])) {
            // Update existing
            $id = (int) $_POST['location_id'];
            $stmt = $db->prepare("UPDATE locations SET description=?, station_count=?, cost_per_hour=? WHERE id=?");
            $stmt->bind_param("sidi", $description, $stationCount, $cost, $id);
            $stmt->execute();
            $msg = "✅ Location updated!";
        } else {
            // Insert new
            $stmt = $db->prepare("INSERT INTO locations (description, station_count, cost_per_hour) VALUES (?, ?, ?)");
            $stmt->bind_param("sid", $description, $stationCount, $cost);
            $stmt->execute();
            $msg = "✅ New location added!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Add/Edit Charging Location</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f8fc;
      padding: 30px;
      margin: 0;
    }

    .container {
      max-width: 900px;
      margin: auto;
      background: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.06);
    }

    h2 {
      text-align: center;
      color: #3b3b98;
    }

    form {
      margin-bottom: 30px;
    }

    input[type="text"], input[type="number"] {
      width: 100%;
      padding: 10px;
      margin: 10px 0 20px;
      border-radius: 6px;
      border: 1px solid #ccc;
      font-size: 14px;
    }

    input[type="submit"] {
      background-color: #3b3b98;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }

    input[type="submit"]:hover {
      background-color: #2a2a75;
    }

    .msg {
      text-align: center;
      font-weight: bold;
      color: green;
      margin-bottom: 10px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      border: 1px solid #ccc;
      padding: 10px;
      text-align: center;
    }

    th {
      background-color: #3b3b98;
      color: white;
    }

    .edit-btn {
      text-decoration: none;
      background: #3b3b98;
      color: white;
      padding: 5px 10px;
      border-radius: 6px;
    }

    .top-link {
      text-align: right;
      margin-bottom: 20px;
    }

    .top-link a {
      text-decoration: none;
      color: #3b3b98;
      font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="top-link"><a href="dashboard_admin.php">← Back to Dashboard</a></div>

    <h2><?= $editData ? "Edit" : "Add" ?> Charging Location</h2>

    <?php if ($msg): ?>
      <p class="msg"><?= $msg ?></p>
    <?php endif; ?>

    <form method="POST">
      <input type="text" name="description" placeholder="Description"
             value="<?= htmlspecialchars($editData['description'] ?? '') ?>" required>
      <input type="number" name="station_count" placeholder="Number of Stations" min="1"
             value="<?= $editData['station_count'] ?? '' ?>" required>
      <input type="number" step="0.01" name="cost" placeholder="Cost per hour ($)"
             value="<?= $editData['cost_per_hour'] ?? '' ?>" required>

      <?php if ($editData): ?>
        <input type="hidden" name="location_id" value="<?= $editData['id'] ?>">
      <?php endif; ?>

      <input type="submit" value="<?= $editData ? "Update Location" : "Add Location" ?>">
    </form>

    <h3>📍 All Charging Locations</h3>
    <table>
      <tr><th>ID</th><th>Description</th><th>Stations</th><th>Cost/hr</th><th>Action</th></tr>
      <?php
      $res = $db->query("SELECT * FROM locations ORDER BY id DESC");
      while ($row = $res->fetch_assoc()) {
          echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['description']}</td>
            <td>{$row['station_count']}</td>
            <td>\${$row['cost_per_hour']}</td>
            <td><a class='edit-btn' href='location_edit.php?edit={$row['id']}'>Edit</a></td>
          </tr>";
      }
      ?>
    </table>
  </div>
</body>
</html>
