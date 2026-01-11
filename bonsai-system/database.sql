-- Create Database
CREATE DATABASE bonsai_system;
USE bonsai_system;

-- Users Table
CREATE TABLE users (
    UserID INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(50) NOT NULL UNIQUE,
    Email VARCHAR(100) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL,
    Role ENUM('admin', 'user') DEFAULT 'user',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Species Table
CREATE TABLE species (
    SpeciesID INT AUTO_INCREMENT PRIMARY KEY,
    SpeciesName VARCHAR(100) NOT NULL UNIQUE,
    Description TEXT,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Suppliers Table
CREATE TABLE suppliers (
    SupplierID INT AUTO_INCREMENT PRIMARY KEY,
    SupplierName VARCHAR(100) NOT NULL,
    ContactInfo VARCHAR(255),
    Location VARCHAR(100),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Plants Table
CREATE TABLE plants (
    PlantID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(100) NOT NULL,
    SpeciesID INT,
    Price DECIMAL(10,2) NOT NULL,
    StockQty INT DEFAULT 0,
    Description TEXT,
    ImageURL VARCHAR(255),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (SpeciesID) REFERENCES species(SpeciesID) ON DELETE SET NULL
);

-- Insert Sample Data
-- Insert admin user (password: password)
INSERT INTO users (Username, Email, PasswordHash, Role) VALUES 
('admin', 'admin@bonsai.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('john_doe', 'john@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Insert sample species
INSERT INTO species (SpeciesName, Description) VALUES 
('Ficus', 'Popular indoor bonsai, easy to care for'),
('Juniper', 'Traditional outdoor bonsai, very hardy'),
('Maple', 'Beautiful autumn colors, deciduous'),
('Pine', 'Classic bonsai style, evergreen'),
('Cherry', 'Beautiful flowers in spring');

-- Insert sample suppliers
INSERT INTO suppliers (SupplierName, ContactInfo, Location) VALUES 
('Green Thumb Nursery', 'info@greenthumb.com | 555-0123', 'California, USA'),
('Bonsai Masters', 'contact@bonsaimasters.com | 555-0456', 'Tokyo, Japan'),
('Local Garden Center', 'orders@localgarden.com | 555-0789', 'New York, USA');


-- Insert plants data
INSERT INTO plants (Name, SpeciesID, Price, StockQty, Description, ImageURL) VALUES
('Ficus Benjamina Bonsai', 1, 45.99, 15, 'Beautiful indoor ficus bonsai. Graceful with drooping branches and glossy leaves, easy to shape., 3 years old', 'https://cdn.pixabay.com/photo/2024/01/31/21/21/ai-generated-8544835_640.jpg'),
('Bo bonsai', 4, 89.99, 8, 'Sacred tree in Buddhism, with heart-shaped leaves and spiritual value., 4 years old', 'https://i.pinimg.com/736x/10/bf/f4/10bff4d5b2e4ddd392033716eedeb8fe.jpg'),
('Japanese Maple Bonsai', 3, 200.00, 5, 'Famous for vibrant red-orange autumn leaves and delicate branching., 10 years old', 'https://cdn.pixabay.com/photo/2022/05/03/17/44/bonsai-7172335_640.jpg'),
('Scots Pine Bonsai', 4, 75.00, 12, 'Hardy pine with rugged bark, great for traditional bonsai styles., 6 years old', 'https://cdn.pixabay.com/photo/2022/06/19/07/44/bonsai-7271256_1280.jpg'),
('Siyabala Bonsai', 5, 150.00, 3, 'Fruit-bearing bonsai with compound leaves and strong trunk., 5 years old', 'https://i.pinimg.com/474x/8d/06/f8/8d06f862178a556d51a77b30e4b0d74e.jpg'),
('Ficus Retusa', 1, 35.99, 20, 'Classic bonsai with thick trunk and aerial roots, resilient and fast-growing. , 10 years old.', 'https://cdn.pixabay.com/photo/2021/03/22/11/41/bonsai-6114263_640.jpg'),
('Chinese Juniper', 2, 95.00, 6, 'Sacred tree in Buddhism, with heart-shaped leaves and spiritual value., 5 years old', 'https://cdn.pixabay.com/photo/2022/06/19/07/44/bonsai-7271256_640.jpg'),
('Kubuk Bonsai', 1, 100.00, 12, 'Local Sri Lankan species with broad green leaves, admired for shade-like crown. 8 years old.', 'https://cdn.pixabay.com/photo/2021/03/22/11/40/bonsai-6114254_640.jpg'),
('Coconut Bonsai', 3, 100.00, 10, 'Unique tropical bonsai grown from coconut seed, with elegant palm-like leaves., 4 years old', 'https://www.shutterstock.com/image-photo/coconut-bonsai-on-pot-beautiful-600nw-2232466245.jpg'),
('Coconut Bonsai', 2, 95.00, 10, 'Unique tropical bonsai grown from coconut seed, with elegant palm-like leaves., 8 Years old.', 'https://www.bonsaiempire.com/images/articles-blog/coconut-bonsai/coco-bonsai.jpg'),
('Ahetu Bonsai', 1, 60.00, 10, 'A hardy Sri Lankan native bonsai, known for dense foliage and natural curves, 3 years old.', 'https://thumbs.dreamstime.com/b/bonsai-15783100.jpg'),
('Nuga Bonsai', 2, 70.00, 10, 'Iconic banyan with spreading roots, symbolizes strength and longevity. 3 years old.', 'https://partnercentral.kapruka.com/kapruka-pc/assets/images/product/pc01334/home0v2985p00016/home0v2985p00016_1.jpg');

