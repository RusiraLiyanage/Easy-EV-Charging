<?php
date_default_timezone_set('Australia/Sydney');
session_start();
require_once("classes/DB.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['type'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$db = DB::connect();
$msg = "";
$search = $_GET['search'] ?? '';
$searchLike = '%' . $search . '%';
?>

<!DOCTYPE html>
<html>
<head>
  <title>Admin Dashboard</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f6f9;
      margin: 0;
      padding: 20px;
    }

    .container {
      max-width: 1100px;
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

    .logout {
      text-align: right;
      margin-top: -50px;
    }

    .section {
      margin-top: 40px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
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

    .search-box {
      text-align: right;
      margin-bottom: 15px;
    }

    .logout {
      text-align: right;
      margin-top: -50px;
    }

    input[type="text"] {
      padding: 8px;
      border-radius: 6px;
      border: 1px solid #ccc;
      width: 300px;
    }

    input[type="submit"], a.button, button {
      background-color: #3b3b98;
      color: white;
      padding: 6px 14px;
      border: none;
      border-radius: 6px;
      text-decoration: none;
      cursor: pointer;
    }

    input[type="submit"]:hover, a.button:hover {
      background-color: #2a2a75;
    }

    .button-row {
      margin-bottom: 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .subtitle {
      font-weight: bold;
      margin-bottom: 5px;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['user']['name']) ?> (Admin)</h2>
    <div class="logout">
      <a href="logout.php"><button>Logout</button></a>
    </div>
    <br/> <br/>
    <div class="button-row">
      <div><a href="location_edit.php" class="button">+ Add New Location</a></div>
      <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Search by ID or Description..." value="<?= htmlspecialchars($search) ?>">
        <input type="submit" value="Search">
      </form>
    </div>

    <div class="section">
      <div class="subtitle">📍 All Charging Locations</div>
      <table>
        <tr><th>ID</th><th>Description</th><th>Stations</th><th>Cost/hr</th><th>In Use</th><th>Available</th></tr>
        <?php
        $stmt = $db->prepare("
          SELECT l.id, l.description, l.station_count, l.cost_per_hour,
                 COUNT(cl.id) AS in_use,
                 (l.station_count - COUNT(cl.id)) AS available
          FROM locations l
          LEFT JOIN charging_logs cl ON cl.location_id = l.id AND cl.check_out IS NULL
          WHERE l.id LIKE ? OR l.description LIKE ?
          GROUP BY l.id
        ");
        $stmt->bind_param("ss", $searchLike, $searchLike);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            echo "<tr>
              <td>{$row['id']}</td>
              <td>{$row['description']}</td>
              <td>{$row['station_count']}</td>
              <td>\${$row['cost_per_hour']}</td>
              <td>{$row['in_use']}</td>
              <td>{$row['available']}</td>
            </tr>";
        }
        $stmt->close();
        ?>
      </table>
    </div>

    <div class="section">
      <div class="subtitle">✅ Locations with Available Stations</div>
      <table>
        <tr><th>ID</th><th>Description</th><th>Available</th></tr>
        <?php
        $result = $db->query("
          SELECT l.id, l.description, l.station_count - COUNT(cl.id) AS available
          FROM locations l
          LEFT JOIN charging_logs cl ON cl.location_id = l.id AND cl.check_out IS NULL
          GROUP BY l.id
          HAVING available > 0
        ");
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
              <td>{$row['id']}</td>
              <td>{$row['description']}</td>
              <td>{$row['available']}</td>
            </tr>";
        }
        ?>
      </table>
    </div>

    <div class="section">
      <div class="subtitle">❌ Locations that Are Full</div>
      <table>
        <tr><th>ID</th><th>Description</th></tr>
        <?php
        $result = $db->query("
          SELECT l.id, l.description
          FROM locations l
          LEFT JOIN (
            SELECT location_id, COUNT(*) AS in_use
            FROM charging_logs
            WHERE check_out IS NULL
            GROUP BY location_id
          ) AS active ON l.id = active.location_id
          WHERE COALESCE(active.in_use, 0) >= l.station_count
        ");

        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['id']}</td><td>{$row['description']}</td></tr>";
        }
        ?>
      </table>
    </div>

    <div class="section">
      <div class="subtitle">👥 All Users</div>
      <table>
        <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Type</th></tr>
        <?php
        $result = $db->query("SELECT id, name, email, phone, type FROM users ORDER BY id");
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
              <td>{$row['id']}</td>
              <td>{$row['name']}</td>
              <td>{$row['email']}</td>
              <td>{$row['phone']}</td>
              <td>{$row['type']}</td>
            </tr>";
        }
        ?>
      </table>
    </div>

    <div class="section">
      <div class="subtitle">🔌 Users Currently Checked-in</div>
      <table>
        <tr><th>User</th><th>Email</th><th>Location</th><th>Check-in Time</th></tr>
        <?php
        $result = $db->query("
          SELECT u.name, u.email, l.description, cl.check_in
          FROM charging_logs cl
          JOIN users u ON u.id = cl.user_id
          JOIN locations l ON l.id = cl.location_id
          WHERE cl.check_out IS NULL
          ORDER BY cl.check_in DESC
        ");
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
              <td>{$row['name']}</td>
              <td>{$row['email']}</td>
              <td>{$row['description']}</td>
              <td>{$row['check_in']}</td>
            </tr>";
        }
        ?>
      </table>
    </div>

  </div>
</body>
</html>
