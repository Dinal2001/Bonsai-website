<?php
require_once '../config/database.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

$database = new Database();
$db = $database->connect();

$message = '';
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$species_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_species'])) {
        $name = trim($_POST['species_name']);
        $description = trim($_POST['description']);
        
        if (!empty($name)) {
            $stmt = $db->prepare("INSERT INTO species (SpeciesName, Description) VALUES (?, ?)");
            if ($stmt->execute([$name, $description])) {
                $message = 'Species added successfully!';
                $action = 'list';
            } else {
                $message = 'Error adding species. Name might already exist.';
            }
        } else {
            $message = 'Species name is required.';
        }
    } elseif (isset($_POST['update_species'])) {
        $name = trim($_POST['species_name']);
        $description = trim($_POST['description']);
        
        if (!empty($name)) {
            $stmt = $db->prepare("UPDATE species SET SpeciesName = ?, Description = ? WHERE SpeciesID = ?");
            if ($stmt->execute([$name, $description, $species_id])) {
                $message = 'Species updated successfully!';
                $action = 'list';
            } else {
                $message = 'Error updating species.';
            }
        } else {
            $message = 'Species name is required.';
        }
    }
}

// Handle delete
if ($action === 'delete' && $species_id > 0) {
    // Check if species is used in plants
    $check_stmt = $db->prepare("SELECT COUNT(*) FROM plants WHERE SpeciesID = ?");
    $check_stmt->execute([$species_id]);
    $plant_count = $check_stmt->fetchColumn();
    
    if ($plant_count > 0) {
        $message = "Cannot delete species. It is used by {$plant_count} plant(s). Please update or remove those plants first.";
    } else {
        $stmt = $db->prepare("DELETE FROM species WHERE SpeciesID = ?");
        if ($stmt->execute([$species_id])) {
            $message = 'Species deleted successfully!';
        } else {
            $message = 'Error deleting species.';
        }
    }
    $action = 'list';
}

// Get species data for editing
$species_data = null;
if (($action === 'edit') && $species_id > 0) {
    $stmt = $db->prepare("SELECT * FROM species WHERE SpeciesID = ?");
    $stmt->execute([$species_id]);
    $species_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$species_data) {
        $message = 'Species not found.';
        $action = 'list';
    }
}

// Get all species with plant count
$species_stmt = $db->query("
    SELECT s.*, COUNT(p.PlantID) as plant_count 
    FROM species s 
    LEFT JOIN plants p ON s.SpeciesID = p.SpeciesID 
    GROUP BY s.SpeciesID 
    ORDER BY s.SpeciesName
");
$species_list = $species_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Species - Bonsai Paradise</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1>🌱 SL Bonsai - Admin</h1>
                </div>
                <nav>
                    <ul>
                        <li><a href="../index.php">Home</a></li>
                        <li><a href="dashboard.php">Dashboard</a></li>
                        <li><a href="plants.php">Manage Plants</a></li>
                        <li><a href="species.php">Manage Species</a></li>
                        <li><a href="suppliers.php">Manage Suppliers</a></li>
                        <li><a href="../user_profile.php">Profile</a></li>
                        <li><a href="../change_password.php">Change Password</a></li>
                        <li><a href="../logout.php">Logout</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <?php if (!empty($message)): ?>
                <div class="alert <?php echo strpos($message, 'Error') !== false || strpos($message, 'Cannot') !== false ? 'alert-error' : 'alert-success'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <div class="card">
                    <h2>Manage Species</h2>
                    
                    <div style="margin-bottom: 2rem;">
                        <a href="?action=add" class="btn btn-primary">Add New Species</a>
                    </div>
                    
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Species Name</th>
                                <th>Description</th>
                                <th>Plants Count</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($species_list as $species): ?>
                            <tr>
                                <td><?php echo $species['SpeciesID']; ?></td>
                                <td><strong><?php echo htmlspecialchars($species['SpeciesName']); ?></strong></td>
                                <td><?php echo htmlspecialchars($species['Description'] ?: 'No description'); ?></td>
                                <td>
                                    <?php if ($species['plant_count'] > 0): ?>
                                        <a href="plants.php?species=<?php echo $species['SpeciesID']; ?>">
                                            <?php echo $species['plant_count']; ?> plants
                                        </a>
                                    <?php else: ?>
                                        0 plants
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($species['CreatedAt'])); ?></td>
                                <td>
                                    <a href="?action=edit&id=<?php echo $species['SpeciesID']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <?php if ($species['plant_count'] == 0): ?>
                                        <a href="?action=delete&id=<?php echo $species['SpeciesID']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this species?')">Delete</a>
                                    <?php else: ?>
                                        <span class="btn btn-sm" style="background: #ccc; cursor: not-allowed;" title="Cannot delete - has plants">Delete</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($action === 'add' || $action === 'edit'): ?>
                <div class="card">
                    <h2><?php echo $action === 'add' ? 'Add New Species' : 'Edit Species'; ?></h2>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="species_name">Species Name:</label>
                            <input type="text" id="species_name" name="species_name" class="form-control" 
                                   value="<?php echo $species_data ? htmlspecialchars($species_data['SpeciesName']) : ''; ?>" 
                                   required maxlength="100">
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description:</label>
                            <textarea id="description" name="description" class="form-control" rows="4" 
                                      placeholder="Enter description of this bonsai species..."><?php echo $species_data ? htmlspecialchars($species_data['Description']) : ''; ?></textarea>
                        </div>
                        
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" name="<?php echo $action === 'add' ? 'add_species' : 'update_species'; ?>" 
                                    class="btn btn-primary">
                                <?php echo $action === 'add' ? 'Add Species' : 'Update Species'; ?>
                            </button>
                            <a href="species.php" class="btn">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 SL Bonsai. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>