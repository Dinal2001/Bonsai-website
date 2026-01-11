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
$supplier_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_supplier'])) {
        $name = trim($_POST['supplier_name']);
        $contact = trim($_POST['contact_info']);
        $location = trim($_POST['location']);
        
        if (!empty($name)) {
            $stmt = $db->prepare("INSERT INTO suppliers (SupplierName, ContactInfo, Location) VALUES (?, ?, ?)");
            if ($stmt->execute([$name, $contact, $location])) {
                $message = 'Supplier added successfully!';
                $action = 'list';
            } else {
                $message = 'Error adding supplier.';
            }
        } else {
            $message = 'Supplier name is required.';
        }
    } elseif (isset($_POST['update_supplier'])) {
        $name = trim($_POST['supplier_name']);
        $contact = trim($_POST['contact_info']);
        $location = trim($_POST['location']);
        
        if (!empty($name)) {
            $stmt = $db->prepare("UPDATE suppliers SET SupplierName = ?, ContactInfo = ?, Location = ? WHERE SupplierID = ?");
            if ($stmt->execute([$name, $contact, $location, $supplier_id])) {
                $message = 'Supplier updated successfully!';
                $action = 'list';
            } else {
                $message = 'Error updating supplier.';
            }
        } else {
            $message = 'Supplier name is required.';
        }
    }
}

// Handle delete
if ($action === 'delete' && $supplier_id > 0) {
    $stmt = $db->prepare("DELETE FROM suppliers WHERE SupplierID = ?");
    if ($stmt->execute([$supplier_id])) {
        $message = 'Supplier deleted successfully!';
    } else {
        $message = 'Error deleting supplier.';
    }
    $action = 'list';
}

// Get supplier data for editing
$supplier_data = null;
if (($action === 'edit') && $supplier_id > 0) {
    $stmt = $db->prepare("SELECT * FROM suppliers WHERE SupplierID = ?");
    $stmt->execute([$supplier_id]);
    $supplier_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$supplier_data) {
        $message = 'Supplier not found.';
        $action = 'list';
    }
}

// Get all suppliers
$suppliers_stmt = $db->query("SELECT * FROM suppliers ORDER BY SupplierName");
$suppliers_list = $suppliers_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Suppliers - SL Bonsai</title>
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
                    <h2>Manage Suppliers</h2>
                    
                    <div style="margin-bottom: 2rem;">
                        <a href="?action=add" class="btn btn-primary">Add New Supplier</a>
                    </div>
                    
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Supplier Name</th>
                                <th>Contact Info</th>
                                <th>Location</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suppliers_list as $supplier): ?>
                            <tr>
                                <td><?php echo $supplier['SupplierID']; ?></td>
                                <td><strong><?php echo htmlspecialchars($supplier['SupplierName']); ?></strong></td>
                                <td><?php echo htmlspecialchars($supplier['ContactInfo'] ?: 'Not provided'); ?></td>
                                <td><?php echo htmlspecialchars($supplier['Location'] ?: 'Not specified'); ?></td>
                                <td><?php echo date('M j, Y', strtotime($supplier['CreatedAt'])); ?></td>
                                <td>
                                    <a href="?action=edit&id=<?php echo $supplier['SupplierID']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="?action=delete&id=<?php echo $supplier['SupplierID']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this supplier?')">Remove</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($action === 'add' || $action === 'edit'): ?>
                <div class="card">
                    <h2><?php echo $action === 'add' ? 'Add New Supplier' : 'Edit Supplier'; ?></h2>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="supplier_name">Supplier Name:</label>
                            <input type="text" id="supplier_name" name="supplier_name" class="form-control" 
                                   value="<?php echo $supplier_data ? htmlspecialchars($supplier_data['SupplierName']) : ''; ?>" 
                                   required maxlength="100">
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_info">Contact Information:</label>
                            <textarea id="contact_info" name="contact_info" class="form-control" rows="3" 
                                      placeholder="Email, phone number, website, etc."><?php echo $supplier_data ? htmlspecialchars($supplier_data['ContactInfo']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="location">Location:</label>
                            <input type="text" id="location" name="location" class="form-control" 
                                   value="<?php echo $supplier_data ? htmlspecialchars($supplier_data['Location']) : ''; ?>" 
                                   placeholder="City, State/Province, Country" maxlength="100">
                        </div>
                        
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" name="<?php echo $action === 'add' ? 'add_supplier' : 'update_supplier'; ?>" 
                                    class="btn btn-primary">
                                <?php echo $action === 'add' ? 'Add Supplier' : 'Update Supplier'; ?>
                            </button>
                            <a href="suppliers.php" class="btn">Cancel</a>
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