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
$plant_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_plant'])) {
        $name = trim($_POST['name']);
        $species_id = $_POST['species_id'] ?: null;
        $price = (float)$_POST['price'];
        $stock = (int)$_POST['stock'];
        $description = trim($_POST['description']);
        $image_url = trim($_POST['image_url']);
        
        $stmt = $db->prepare("INSERT INTO plants (Name, SpeciesID, Price, StockQty, Description, ImageURL) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $species_id, $price, $stock, $description, $image_url])) {
            $message = 'Plant added successfully!';
            $action = 'list';
        } else {
            $message = 'Error adding plant.';
        }
    } elseif (isset($_POST['update_plant'])) {
        $name = trim($_POST['name']);
        $species_id = $_POST['species_id'] ?: null;
        $price = (float)$_POST['price'];
        $stock = (int)$_POST['stock'];
        $description = trim($_POST['description']);
        $image_url = trim($_POST['image_url']);
        
        $stmt = $db->prepare("UPDATE plants SET Name = ?, SpeciesID = ?, Price = ?, StockQty = ?, Description = ?, ImageURL = ? WHERE PlantID = ?");
        if ($stmt->execute([$name, $species_id, $price, $stock, $description, $image_url, $plant_id])) {
            $message = 'Plant updated successfully!';
            $action = 'list';
        } else {
            $message = 'Error updating plant.';
        }
    }
}

// Handle delete
if ($action === 'delete' && $plant_id > 0) {
    $stmt = $db->prepare("DELETE FROM plants WHERE PlantID = ?");
    if ($stmt->execute([$plant_id])) {
        $message = 'Plant deleted successfully!';
    } else {
        $message = 'Error deleting plant.';
    }
    $action = 'list';
}

// Get plant data for editing
$plant_data = null;
if (($action === 'edit' || $action === 'view') && $plant_id > 0) {
    $stmt = $db->prepare("SELECT * FROM plants WHERE PlantID = ?");
    $stmt->execute([$plant_id]);
    $plant_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plant_data) {
        $message = 'Plant not found.';
        $action = 'list';
    }
}

// Get all species for dropdown
$species_stmt = $db->query("SELECT * FROM species ORDER BY SpeciesName");
$species_list = $species_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get plants list with filters
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$plants_query = "SELECT p.*, s.SpeciesName 
                 FROM plants p 
                 LEFT JOIN species s ON p.SpeciesID = s.SpeciesID 
                 WHERE 1=1";
$params = [];

if ($filter === 'low_stock') {
    $plants_query .= " AND p.StockQty < 5";
} elseif (!empty($search)) {
    $plants_query .= " AND (p.Name LIKE ? OR p.Description LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$plants_query .= " ORDER BY p.Name";
$plants_stmt = $db->prepare($plants_query);
$plants_stmt->execute($params);
$plants = $plants_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Plants - SL Bonsai</title>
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
                <div class="alert <?php echo strpos($message, 'Error') !== false ? 'alert-error' : 'alert-success'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <div class="card">
                    <h2>Manage Plants</h2>
                    
                    <!-- Actions and Filters -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <a href="?action=add" class="btn btn-primary">Add New Plant</a>
                            <a href="?filter=low_stock" class="btn btn-warning">Low Stock Items</a>
                            <?php if (!empty($filter) || !empty($search)): ?>
                                <a href="plants.php" class="btn">Clear Filters</a>
                            <?php endif; ?>
                        </div>
                        
                        <form method="GET" style="display: flex; gap: 0.5rem;">
                            <input type="text" name="search" placeholder="Search plants..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-control" style="width: auto;">
                            <button type="submit" class="btn btn-primary">Search</button>
                        </form>
                    </div>
                    
                    <!-- Plants Table -->
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Species</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($plants as $plant): ?>
                            <tr>
                                <td><?php echo $plant['PlantID']; ?></td>
                                <td><?php echo htmlspecialchars($plant['Name']); ?></td>
                                <td><?php echo htmlspecialchars($plant['SpeciesName'] ?: 'Unknown'); ?></td>
                                <td>$<?php echo number_format($plant['Price'], 2); ?></td>
                                <td class="<?php echo $plant['StockQty'] < 5 ? 'stock low' : ''; ?>">
                                    <?php echo $plant['StockQty']; ?>
                                    <?php if ($plant['StockQty'] < 5): ?>
                                        <small>(Low!)</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="?action=edit&id=<?php echo $plant['PlantID']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="?action=delete&id=<?php echo $plant['PlantID']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this plant?')">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($action === 'add' || $action === 'edit'): ?>
                <div class="card">
                    <h2><?php echo $action === 'add' ? 'Add New Plant' : 'Edit Plant'; ?></h2>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="name">Plant Name:</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   value="<?php echo $plant_data ? htmlspecialchars($plant_data['Name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="species_id">Species:</label>
                            <select id="species_id" name="species_id" class="form-control">
                                <option value="">Select Species (Optional)</option>
                                <?php foreach ($species_list as $species): ?>
                                    <option value="<?php echo $species['SpeciesID']; ?>" 
                                            <?php echo ($plant_data && $plant_data['SpeciesID'] == $species['SpeciesID']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($species['SpeciesName']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Price ($):</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" class="form-control" 
                                   value="<?php echo $plant_data ? $plant_data['Price'] : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="stock">Stock Quantity:</label>
                            <input type="number" id="stock" name="stock" min="0" class="form-control" 
                                   value="<?php echo $plant_data ? $plant_data['StockQty'] : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description:</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?php echo $plant_data ? htmlspecialchars($plant_data['Description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="image_url">Image URL (Optional):</label>
                            <input type="url" id="image_url" name="image_url" class="form-control" 
                                   value="<?php echo $plant_data ? htmlspecialchars($plant_data['ImageURL']) : ''; ?>">
                        </div>
                        
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" name="<?php echo $action === 'add' ? 'add_plant' : 'update_plant'; ?>" 
                                    class="btn btn-primary">
                                <?php echo $action === 'add' ? 'Add Plant' : 'Update Plant'; ?>
                            </button>
                            <a href="plants.php" class="btn">Cancel</a>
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

    <script>
    // Image upload handling
    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('image_upload');
        const imageUrlInput = document.getElementById('image_url');
        const uploadStatus = document.getElementById('upload_status');
        const imagePreview = document.getElementById('image_preview');
        const previewImg = document.getElementById('preview_img');

        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    // Show preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        imagePreview.style.display = 'block';
                    };
                    reader.readAsDataURL(file);

                    // Upload file
                    const formData = new FormData();
                    formData.append('image', file);

                    uploadStatus.textContent = 'Uploading...';
                    uploadStatus.style.color = '#666';

                    fetch('upload_image.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            imageUrlInput.value = data.url;
                            uploadStatus.textContent = '✓ Upload successful!';
                            uploadStatus.style.color = '#28a745';
                        } else {
                            uploadStatus.textContent = '✗ Upload failed: ' + data.message;
                            uploadStatus.style.color = '#dc3545';
                            imagePreview.style.display = 'none';
                        }
                    })
                    .catch(error => {
                        uploadStatus.textContent = '✗ Upload error: ' + error.message;
                        uploadStatus.style.color = '#dc3545';
                        imagePreview.style.display = 'none';
                    });
                }
            });
        }

        // URL input change handler
        if (imageUrlInput) {
            imageUrlInput.addEventListener('change', function() {
                const url = this.value;
                if (url) {
                    previewImg.src = url;
                    imagePreview.style.display = 'block';
                    uploadStatus.textContent = '';
                } else {
                    imagePreview.style.display = 'none';
                }
            });
        }
    });
    </script>
</body>
</html>