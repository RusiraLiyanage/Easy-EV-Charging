<?php
date_default_timezone_set('Australia/Sydney');
session_start();
require_once("classes/DB.php");


if (!isset($_SESSION['user']) || $_SESSION['user']['type'] !== 'user') {
    header("Location: index.php");
    exit;
}

$db = DB::connect();
$userId = $_SESSION['user']['id'];
$msg = "";

// Handle check-in
if (isset($_POST['checkin_id'])) {
    $locationId = (int) $_POST['checkin_id'];

    // Check availability
    $stmt = $db->prepare("
        SELECT station_count - COUNT(cl.id) AS available
        FROM locations l
        LEFT JOIN charging_logs cl ON l.id = cl.location_id AND cl.check_out IS NULL
        WHERE l.id = ?
        GROUP BY l.station_count
    ");
    $stmt->bind_param("i", $locationId);
    $stmt->execute();
    $stmt->bind_result($available);
    $stmt->fetch();
    $stmt->close();

    if ($available > 0) {
        $stmt = $db->prepare("INSERT INTO charging_logs (user_id, location_id, check_in) VALUES (?, ?, NOW())");
        $stmt->bind_param("ii", $userId, $locationId);
        $stmt->execute();
        $stmt->close();
        $msg = "✅ Charging started successfully.";
    } else {
        $msg = "❌ No available station at that location.";
    }
}

// Handle check-out
if (isset($_POST['checkout_id'])) {
    $logId = (int) $_POST['checkout_id'];

    $stmt = $db->prepare("
        SELECT cl.check_in, l.cost_per_hour
        FROM charging_logs cl
        JOIN locations l ON l.id = cl.location_id
        WHERE cl.id = ? AND cl.user_id = ? AND cl.check_out IS NULL
    ");
    $stmt->bind_param("ii", $logId, $userId);
    $stmt->execute();
    $stmt->bind_result($checkIn, $rate);
    if ($stmt->fetch()) {
        $stmt->close();
        $checkOut = date('Y-m-d H:i:s');
        $durationHours = max(1, ceil((strtotime($checkOut) - strtotime($checkIn)) / 3600));
        $totalCost = $durationHours * $rate;

        $stmt = $db->prepare("UPDATE charging_logs SET check_out = ?, total_cost = ? WHERE id = ?");
        $stmt->bind_param("sdi", $checkOut, $totalCost, $logId);
        $stmt->execute();
        $stmt->close();
        $msg = "✅ Charging completed. Total cost: \${$totalCost}";
    } else {
        $msg = "❌ Invalid check-out attempt.";
    }
}

// Handle search
$searchTerm = $_GET['search'] ?? '';
$searchTermLike = "%" . $searchTerm . "%";
?>

<!DOCTYPE html>
<html>
<head>
  <title>User Dashboard</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f1f5f9;
      margin: 0;
      padding: 20px;
    }

    .container {
      max-width: 1000px;
      margin: auto;
      background: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }

    h2 {
      text-align: center;
      color: #3b3b98;
    }

    .msg {
      text-align: center;
      font-weight: bold;
      margin: 15px 0;
      color: green;
    }

    .section {
      margin-bottom: 35px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
    }

    table, th, td {
      border: 1px solid #ddd;
    }

    th {
      background-color: #3b3b98;
      color: white;
      padding: 10px;
    }

    td {
      padding: 10px;
      text-align: center;
    }

    form.inline {
      display: inline;
    }

    .logout {
      text-align: right;
      margin-top: -50px;
    }

    input[type="submit"], button {
      background-color: #3b3b98;
      color: white;
      padding: 6px 12px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }

    input[type="submit"]:hover, button:hover {
      background-color: #2a2a75;
    }

    .search-box {
      margin-bottom: 10px;
      text-align: right;
    }

    input[type="text"] {
      padding: 6px;
      border-radius: 6px;
      border: 1px solid #ccc;
      width: 250px;
    }
  </style>
</head>
<script>
  // Automatically hide flash message after 4 seconds
  setTimeout(() => {
    const flashMsg = document.getElementById("flash-msg");
    if (flashMsg) {
      flashMsg.style.transition = "opacity 0.5s ease-out";
      flashMsg.style.opacity = "0";
      setTimeout(() => flashMsg.remove(), 400); // fully remove after fade-out
    }
  }, 1500); // 4000 ms = 4 seconds
</script>
<body>
  <div class="container">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['user']['name']) ?> (User)</h2>
    <div class="logout">
      <a href="logout.php"><button>Logout</button></a>
    </div>

    <?php if ($msg): ?>
      <p class="msg" id="flash-msg"><?= $msg ?></p>
    <?php endif; ?>

    <div class="section">
      <h3>🔎 Search Charging Locations</h3>
      <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Search by ID or Description" value="<?= htmlspecialchars($searchTerm) ?>">
        <input type="submit" value="Search">
      </form>

      <table>
        <tr><th>ID</th><th>Description</th><th>Cost/hr</th><th>Available</th><th>Action</th></tr>
        <?php
        $stmt = $db->prepare("
          SELECT l.id, l.description, l.cost_per_hour, l.station_count - COUNT(cl.id) AS available
          FROM locations l
          LEFT JOIN charging_logs cl ON l.id = cl.location_id AND cl.check_out IS NULL
          WHERE l.id LIKE ? OR l.description LIKE ?
          GROUP BY l.id
        ");
        $stmt->bind_param("ss", $searchTermLike, $searchTermLike);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            echo "<tr>
              <td>{$row['id']}</td>
              <td>{$row['description']}</td>
              <td>\${$row['cost_per_hour']}</td>
              <td>{$row['available']}</td>
              <td>";
            if ($row['available'] > 0) {
                echo "<form method='POST' class='inline'>
                        <input type='hidden' name='checkin_id' value='{$row['id']}'>
                        <input type='submit' value='Check-in'>
                      </form>";
            } else {
                echo "Full";
            }
            echo "</td></tr>";
        }
        $stmt->close();
        ?>
      </table>
    </div>

    <div class="section">
      <h3>⚡ Currently Charging</h3>
      <table>
        <tr><th>Location</th><th>Check-in Time</th><th>Action</th></tr>
        <?php
        $stmt = $db->prepare("
          SELECT cl.id, l.description, cl.check_in
          FROM charging_logs cl
          JOIN locations l ON l.id = cl.location_id
          WHERE cl.user_id = ? AND cl.check_out IS NULL
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
              <td>{$row['description']}</td>
              <td>{$row['check_in']}</td>
              <td>
                <form method='POST' class='inline'>
                  <input type='hidden' name='checkout_id' value='{$row['id']}'>
                  <input type='submit' value='Check-out'>
                </form>
              </td>
            </tr>";
        }
        $stmt->close();
        ?>
      </table>
    </div>

    <div class="section">
      <h3>📜 Charging History</h3>
      <table>
        <tr><th>Location</th><th>Start</th><th>End</th><th>Total Cost</th></tr>
        <?php
        $stmt = $db->prepare("
          SELECT l.description, cl.check_in, cl.check_out, cl.total_cost
          FROM charging_logs cl
          JOIN locations l ON l.id = cl.location_id
          WHERE cl.user_id = ? AND cl.check_out IS NOT NULL
          ORDER BY cl.check_out DESC
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
              <td>{$row['description']}</td>
              <td>{$row['check_in']}</td>
              <td>{$row['check_out']}</td>
              <td>\${$row['total_cost']}</td>
            </tr>";
        }
        $stmt->close();
        ?>
      </table>
    </div>
  </div>
</body>
</html>
