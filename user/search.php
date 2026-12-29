<?php
require_once '../db.php';

// Get search parameters
$destination = isset($_GET['destination']) ? sanitizeInput($_GET['destination']) : '';
$checkin = isset($_GET['checkin']) ? sanitizeInput($_GET['checkin']) : '';
$checkout = isset($_GET['checkout']) ? sanitizeInput($_GET['checkout']) : '';
$guests = isset($_GET['guests']) ? intval($_GET['guests']) : 2;
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 1000;
$amenities = isset($_GET['amenities']) ? $_GET['amenities'] : [];

// Build query
$query = "SELECT * FROM hotels WHERE 1=1";
$params = [];

if (!empty($destination)) {
    $query .= " AND (name LIKE ? OR location LIKE ?)";
    $params[] = "%$destination%";
    $params[] = "%$destination%";
}

if ($min_price > 0) {
    $query .= " AND price_per_night >= ?";
    $params[] = $min_price;
}

if ($max_price > 0 && $max_price > $min_price) {
    $query .= " AND price_per_night <= ?";
    $params[] = $max_price;
}

// Add amenities filter if any selected
if (!empty($amenities)) {
    foreach ($amenities as $amenity) {
        $query .= " AND amenities LIKE ?";
        $params[] = "%\"$amenity\"%";
    }
}

// Get all hotels for filter options
$all_hotels_stmt = $pdo->prepare("SELECT * FROM hotels");
$all_hotels_stmt->execute();
$all_hotels = $all_hotels_stmt->fetchAll();

// Get unique locations for filter
$locations = [];
foreach ($all_hotels as $hotel) {
    if (!in_array($hotel['location'], $locations)) {
        $locations[] = $hotel['location'];
    }
}

// Get all amenities for filter
$all_amenities = [];
foreach ($all_hotels as $hotel) {
    $hotel_amenities = json_decode($hotel['amenities'], true);
    if (is_array($hotel_amenities)) {
        foreach ($hotel_amenities as $amenity) {
            if (!in_array($amenity, $all_amenities)) {
                $all_amenities[] = $amenity;
            }
        }
    }
}
sort($all_amenities);

// Execute search query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$hotels = $stmt->fetchAll();

// Get min and max prices for filter range
$min_price_range = 0;
$max_price_range = 500;
if (!empty($all_hotels)) {
    $prices = array_column($all_hotels, 'price_per_night');
    $min_price_range = floor(min($prices) / 10) * 10;
    $max_price_range = ceil(max($prices) / 10) * 10;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Hotels - LuxStay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>

    <!-- Search Section -->
    <section class="py-4 bg-light">
        <div class="container">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h4 mb-4">Find Your Perfect Stay</h2>
                    <form action="" method="GET">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="destination" class="form-label">Destination</label>
                                <input type="text" class="form-control" id="destination" name="destination" placeholder="City, hotel, or region" value="<?= htmlspecialchars($destination) ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="checkin" class="form-label">Check-in</label>
                                <input type="date" class="form-control" id="checkin" name="checkin" value="<?= htmlspecialchars($checkin) ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="checkout" class="form-label">Check-out</label>
                                <input type="date" class="form-control" id="checkout" name="checkout" value="<?= htmlspecialchars($checkout) ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="guests" class="form-label">Guests</label>
                                <select class="form-select" id="guests" name="guests">
                                    <option value="1" <?= $guests == 1 ? 'selected' : '' ?>>1 Guest</option>
                                    <option value="2" <?= $guests == 2 ? 'selected' : '' ?>>2 Guests</option>
                                    <option value="3" <?= $guests == 3 ? 'selected' : '' ?>>3 Guests</option>
                                    <option value="4" <?= $guests == 4 ? 'selected' : '' ?>>4 Guests</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">Search</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Results Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Filters -->
                <div class="col-lg-3">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="h6 mb-0">Filters</h3>
                        </div>
                        <div class="card-body">
                            <form id="filter-form">
                                <!-- Price Range -->
                                <div class="mb-4">
                                    <label class="form-label">Price per night</label>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <input type="number" class="form-control" id="min_price" name="min_price" placeholder="Min" value="<?= $min_price ?>" min="0">
                                        </div>
                                        <div class="col-6">
                                            <input type="number" class="form-control" id="max_price" name="max_price" placeholder="Max" value="<?= $max_price ?>" min="0">
                                        </div>
                                    </div>
                                    <input type="range" class="form-range mt-2" id="price_range" min="<?= $min_price_range ?>" max="<?= $max_price_range ?>" step="10" value="<?= $max_price_range ?>">
                                </div>
                                
                                <!-- Amenities -->
                                <div class="mb-3">
                                    <label class="form-label">Amenities</label>
                                    <div class="amenities-list" style="max-height: 200px; overflow-y: auto;">
                                        <?php foreach ($all_amenities as $amenity): ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="amenities[]" value="<?= $amenity ?>" id="amenity_<?= md5($amenity) ?>"
                                                    <?= in_array($amenity, $amenities) ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="amenity_<?= md5($amenity) ?>">
                                                    <?= $amenity ?>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Search Tips -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h6 mb-0">Search Tips</h3>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><i class="fas fa-lightbulb text-warning me-2"></i> Use specific locations for better results</li>
                                <li class="mb-2"><i class="fas fa-lightbulb text-warning me-2"></i> Book in advance for better deals</li>
                                <li class="mb-0"><i class="fas fa-lightbulb text-warning me-2"></i> Filter by amenities to find perfect matches</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Results -->
                <div class="col-lg-9">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="h4 mb-0"><?= count($hotels) ?> Hotels Found</h2>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="sortDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                Sort by: Recommended
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="sortDropdown">
                                <li><a class="dropdown-item" href="#">Price: Low to High</a></li>
                                <li><a class="dropdown-item" href="#">Price: High to Low</a></li>
                                <li><a class="dropdown-item" href="#">Rating: High to Low</a></li>
                                <li><a class="dropdown-item" href="#">Name: A to Z</a></li>
                            </ul>
                        </div>
                    </div>
                    
                    <?php if (!empty($hotels)): ?>
                        <div class="row">
                            <?php foreach ($hotels as $hotel): 
                                $images = json_decode($hotel['images'], true);
                                $amenities_list = json_decode($hotel['amenities'], true);
                            ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100 shadow-sm">
                                        <div class="position-relative">
                                            <img src="../assets/images/<?= $images[0] ?>" class="card-img-top" alt="<?= $hotel['name'] ?>" style="height: 200px; object-fit: cover;">
                                            <div class="position-absolute top-0 end-0 bg-white m-2 px-2 py-1 rounded d-flex align-items-center">
                                                <i class="fas fa-star text-warning me-1"></i>
                                                <span><?= $hotel['rating'] ?: 'New' ?></span>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <h3 class="h5 card-title"><?= $hotel['name'] ?></h3>
                                            <p class="card-text text-muted mb-2"><i class="fas fa-map-marker-alt me-2"></i> <?= $hotel['location'] ?></p>
                                            
                                            <?php if (!empty($amenities_list)): ?>
                                                <div class="d-flex flex-wrap mb-3">
                                                    <?php foreach (array_slice($amenities_list, 0, 3) as $amenity): ?>
                                                        <span class="badge bg-light text-dark me-2 mb-1"><?= $amenity ?></span>
                                                    <?php endforeach; ?>
                                                    <?php if (count($amenities_list) > 3): ?>
                                                        <span class="badge bg-light text-dark mb-1">+<?= count($amenities_list) - 3 ?> more</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="d-flex justify-content-between align-items-center">
                                                <p class="h5 mb-0">₹<?= number_format($hotel['price_per_night'], 2) ?> <small class="text-muted">/night</small></p>
                                                <a href="hotel.php?id=<?= $hotel['id'] ?>" class="btn btn-sm btn-primary">View Details</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-search fa-3x text-muted mb-3"></i>
                            <h3 class="h4">No hotels found</h3>
                            <p class="text-muted">Try adjusting your search criteria or filters</p>
                            <a href="search.php" class="btn btn-primary">Clear Filters</a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Pagination -->
                    <?php if (!empty($hotels)): ?>
                        <nav aria-label="Search results pagination" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item disabled">
                                    <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Previous</a>
                                </li>
                                <li class="page-item active" aria-current="page">
                                    <a class="page-link" href="#">1</a>
                                </li>
                                <li class="page-item"><a class="page-link" href="#">2</a></li>
                                <li class="page-item"><a class="page-link" href="#">3</a></li>
                                <li class="page-item">
                                    <a class="page-link" href="#">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
    <script>
        // Price range slider functionality
        document.addEventListener('DOMContentLoaded', function() {
            const priceRange = document.getElementById('price_range');
            const minPriceInput = document.getElementById('min_price');
            const maxPriceInput = document.getElementById('max_price');
            
            if (priceRange && maxPriceInput) {
                priceRange.addEventListener('input', function() {
                    maxPriceInput.value = this.value;
                });
                
                maxPriceInput.addEventListener('change', function() {
                    if (this.value > priceRange.max) {
                        this.value = priceRange.max;
                    }
                    priceRange.value = this.value;
                });
            }
            
            // Set minimum dates for check-in and check-out
            const today = new Date();
            const tomorrow = new Date(today);
            tomorrow.setDate(tomorrow.getDate() + 1);
            
            const formatDate = (date) => {
                return date.toISOString().split('T')[0];
            };
            
            const checkInInput = document.getElementById('checkin');
            const checkOutInput = document.getElementById('checkout');
            
            if (checkInInput && !checkInInput.value) {
                checkInInput.min = formatDate(today);
            }
            
            if (checkOutInput && !checkOutInput.value) {
                checkOutInput.min = formatDate(tomorrow);
            }
            
            if (checkInInput && checkOutInput) {
                checkInInput.addEventListener('change', function() {
                    const checkInDate = new Date(this.value);
                    const minCheckOut = new Date(checkInDate);
                    minCheckOut.setDate(minCheckOut.getDate() + 1);
                    checkOutInput.min = formatDate(minCheckOut);
                    
                    if (new Date(checkOutInput.value) < minCheckOut) {
                        checkOutInput.value = formatDate(minCheckOut);
                    }
                });
            }
        });
    </script>
</body>
</html>