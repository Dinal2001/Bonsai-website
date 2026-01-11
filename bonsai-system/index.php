<?php
require_once 'config/database.php'; 

$database = new Database();
$db = $database->connect();


$species_filter = isset($_GET['species']) ? $_GET['species'] : '';
$search_term   = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT p.*, s.SpeciesName 
          FROM plants p 
          LEFT JOIN species s ON p.SpeciesID = s.SpeciesID 
          WHERE 1=1";

$params = [];

if (!empty($species_filter)) {
    $query .= " AND p.SpeciesID = ?";
    $params[] = $species_filter;
}

if (!empty($search_term)) {
    $query .= " AND (p.Name LIKE ? OR p.Description LIKE ?)";
    $params[] = '%' . $search_term . '%';
    $params[] = '%' . $search_term . '%';
}

$query .= " ORDER BY p.Name";

$stmt = $db->prepare($query);
$stmt->execute($params);
$plants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all species for filter dropdown
$species_stmt = $db->prepare("SELECT * FROM species ORDER BY SpeciesName");
$species_stmt->execute();
$species = $species_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bonsai Plants Store</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1>🌱  SL Bonsai</h1>
                </div>
                <nav>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <?php if (isLoggedIn()): ?>
                            <?php if (isAdmin()): ?>
                                <li><a href="admin/dashboard.php">Admin Dashboard</a></li>
                            <?php else: ?>
                                <li><a href="user_profile.php">Profile</a></li>
                            <?php endif; ?>
                            <li><a href="change_password.php">Change Password</a></li>
                            <li><a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                        <?php else: ?>
                            <li><a href="login.php">Login</a></li>
                            <li><a href="register.php">Register</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <!-- Welcome Section -->
            <div class="card">
                <h2>Welcome to SL Bonsai</h2>
                <p>Discover the beauty of living art with our unique bonsai collection – from sacred Bo and elegant Japanese Maple to tropical Coconut Bonsai. Each tree is carefully nurtured, carrying nature’s harmony and timeless charm.</p>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" action="">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="search">Search Plants:</label>
                            <input type="text" id="search" name="search" class="form-control" 
                                   placeholder="Search by name or description..." 
                                   value="<?php echo htmlspecialchars($search_term); ?>">
                        </div>
                        <div class="filter-group">
                            <label for="species">Filter by Species:</label>
                            <select id="species" name="species" class="form-control">
                                <option value="">All Species</option>
                                <?php foreach ($species as $spec): ?>
                                    <option value="<?php echo $spec['SpeciesID']; ?>" 
                                            <?php echo $species_filter == $spec['SpeciesID'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($spec['SpeciesName']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Plants Display -->
            <?php if (count($plants) > 0): ?>
                <div class="plants-grid">
                    <?php foreach ($plants as $plant): ?>
                        <div class="plant-card">
                            <?php if (!empty($plant['ImageURL'])): ?>
                                <div class="plant-image">
                                    <img src="<?php echo htmlspecialchars($plant['ImageURL']); ?>" 
                                         alt="<?php echo htmlspecialchars($plant['Name']); ?>"
                                         onerror="this.src='images/no-image.jpg'; this.onerror=null;">
                                </div>
                            <?php else: ?>
                                <div class="plant-image no-image">
                                    <div class="no-image-placeholder">
                                        <span>🌱</span>
                                        <p>No Image</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="plant-content">
                                <h3><?php echo htmlspecialchars($plant['Name']); ?></h3>
                                <p class="species"><strong>Species:</strong> <?php echo htmlspecialchars($plant['SpeciesName'] ?: 'Unknown'); ?></p>
                                <div class="price">$<?php echo number_format($plant['Price'], 2); ?></div>
                                <div class="stock <?php echo $plant['StockQty'] < 5 ? 'low' : ''; ?>">
                                    Stock: <?php echo $plant['StockQty']; ?> available
                                    <?php if ($plant['StockQty'] < 5): ?>
                                        (Low Stock!)
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($plant['Description'])): ?>
                                    <p class="description"><?php echo htmlspecialchars($plant['Description']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card">
                    <h2>No Plants Found</h2>
                    <p>Sorry, no plants match your search criteria. Please try different filters or search terms.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 SL Bonsai. All rights reserved.</p>
            <p>Contact - 0768498995</p>
            <p>Email - dinalvimukthi2001@gmail.com</p>

        </div>
    </footer>
</body>
</html>
