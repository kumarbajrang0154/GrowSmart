<?php
include 'db_connect.php'; // This connects to your database

// This checks the URL for what action to perform (e.g., ?action=get_all)
$action = $_GET['action'] ?? '';

// --- ACTION 1: Get all plants for the "My Garden" view ---
if ($action == 'get_all') {
    $sql = "SELECT * FROM planted_trees ORDER BY id DESC";
    $result = $conn->query($sql);
    $plants = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            // We also need to count the logs for each plant
            $log_count_sql = "SELECT COUNT(*) as log_count FROM growth_logs WHERE plant_id = " . $row['id'];
            $log_result = $conn->query($log_count_sql);
            $log_row = $log_result->fetch_assoc();
            
            $row['logs_count'] = $log_row['log_count']; // Add the count to the data
            $plants[] = $row;
        }
    }
    echo json_encode($plants); // Send the list of plants back to JavaScript
}

// --- ACTION 2: Plant a new tree ---
elseif ($action == 'plant') {
    // Get the data JavaScript sent
    $data = json_decode(file_get_contents('php://input'), true);

    // Prepare a safe SQL query to prevent errors
    $sql = $conn->prepare("INSERT INTO planted_trees (tree_id, tree_name, tree_image, planted_date) VALUES (?, ?, ?, ?)");
    $sql->bind_param("isss", $data['treeId'], $data['name'], $data['image'], $data['plantedDate']);
    
    if ($sql->execute()) {
        echo json_encode(['success' => true, 'id' => $conn->insert_id]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    $sql->close();
}

// --- ACTION 3: Get details for one specific tree ---
elseif ($action == 'get_detail') {
    $plant_id = intval($_GET['id']); // Get the ID from the URL (e.g., ?action=get_detail&id=5)
    
    // Get the tree info
    $plant_sql = "SELECT * FROM planted_trees WHERE id = $plant_id";
    $plant_result = $conn->query($plant_sql);
    $plant = $plant_result->fetch_assoc();
    
    // Get all the logs for that tree
    $logs_sql = "SELECT * FROM growth_logs WHERE plant_id = $plant_id ORDER BY log_id DESC";
    $logs_result = $conn->query($logs_sql);
    $logs = [];
    if ($logs_result->num_rows > 0) {
        while($row = $logs_result->fetch_assoc()) {
            $logs[] = $row;
        }
    }
    $plant['logs'] = $logs; // Add the logs array to the plant data
    echo json_encode($plant); // Send all the info back to JavaScript
}

// --- ACTION 4: Add a new growth log ---
elseif ($action == 'add_log') {
    // Get the log data JavaScript sent
    $data = json_decode(file_get_contents('php://input'), true);

    // Prepare a safe SQL query
    $sql = $conn->prepare("INSERT INTO growth_logs (plant_id, log_date, notes, photo) VALUES (?, ?, ?, ?)");
    $sql->bind_param("isss", $data['localId'], $data['date'], $data['notes'], $data['photo']);

    if ($sql->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    $sql->close();
}

// Close the database connection at the end
$conn->close();
?>