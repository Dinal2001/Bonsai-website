<?php
require_once '../config/database.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

$database = new Database();
$db = $database->connect();

// Get statistics
$stats = [];

$stmt = $db->query("SELECT COUNT(*) as total_plants FROM plants");
$stats['total_plants'] = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) as total_species FROM species");
$stats['total_species'] = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) as total_users FROM users WHERE Role = 'user'");
$stats['total_users'] = $stmt->fetchColumn();

$stmt = $db->query("SELECT SUM(StockQty) as total_stock FROM plants");
$stats['total_stock'] = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) as low_stock FROM plants WHERE StockQty < 5");
$stats['low_stock'] = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SL Bonsai</title>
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
            <div class="card">
                <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
                <p>Manage your bonsai store from this dashboard. Use the navigation above to access different management sections.</p>
            </div>

            <!-- Statistics Cards -->
            <div class="plants-grid">
                <div class="plant-card">
                    <h3>Total Plants</h3>
                    <div class="price"><?php echo $stats['total_plants']; ?></div>
                    <p>Plants in database</p>
                </div>
                
                <div class="plant-card">
                    <h3>Total Species</h3>
                    <div class="price"><?php echo $stats['total_species']; ?></div>
                    <p>Different species available</p>
                </div>
                
                <div class="plant-card">
                    <h3>Registered Users</h3>
                    <div class="price"><?php echo $stats['total_users']; ?></div>
                    <p>Regular users registered</p>
                </div>
                
                <div class="plant-card">
                    <h3>Total Stock</h3>
                    <div class="price"><?php echo $stats['total_stock']; ?></div>
                    <p>Items in inventory</p>
                </div>
                
                <?php if ($stats['low_stock'] > 0): ?>
                <div class="plant-card" style="border-left: 4px solid #dc3545;">
                    <h3>Low Stock Alert</h3>
                    <div class="price" style="color: #dc3545;"><?php echo $stats['low_stock']; ?></div>
                    <p>Plants with less than 5 items</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <h2>Quick Actions</h2>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="plants.php?action=add" class="btn btn-primary">Add New Plant</a>
                    <a href="species.php?action=add" class="btn btn-primary">Add New Species</a>
                    <a href="suppliers.php?action=add" class="btn btn-primary">Add New Supplier</a>
                    <a href="plants.php?filter=low_stock" class="btn btn-warning">View Low Stock Items</a>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="card">
                <h2>Recent Plants</h2>
                <?php
                $recent_stmt = $db->prepare("SELECT p.*, s.SpeciesName 
                                           FROM plants p 
                                           LEFT JOIN species s ON p.SpeciesID = s.SpeciesID 
                                           ORDER BY p.CreatedAt DESC 
                                           LIMIT 5");
                $recent_stmt->execute();
                $recent_plants = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Species</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_plants as $plant): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($plant['Name']); ?></td>
                            <td><?php echo htmlspecialchars($plant['SpeciesName'] ?: 'Unknown'); ?></td>
                            <td>$<?php echo number_format($plant['Price'], 2); ?></td>
                            <td class="<?php echo $plant['StockQty'] < 5 ? 'stock low' : ''; ?>">
                                <?php echo $plant['StockQty']; ?>
                            </td>
                            <td>
                                <a href="plants.php?action=edit&id=<?php echo $plant['PlantID']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 SL Bonsai. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>