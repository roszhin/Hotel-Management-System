<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Booking - Bootstrap Version</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body class="bg-light text-dark">
    <!-- Header & Navigation -->
    <header>
        <nav class="navbar navbar-expand-lg bg-white py-3 shadow-sm">
            <div class="container">
                <a class="navbar-brand fw-bold text-primary" href="#">HotelBooking</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                  data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false"
                  aria-label="Toggle navigation">
                  <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                  <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="#">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Hotels</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Deals</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Contact</a></li>
                  </ul>
                  <div class="d-flex align-items-center gap-3">
                    <a href="#" class="text-dark"><i class="bi bi-bell fs-5"></i></a>
                    <a href="#" class="text-dark"><i class="bi bi-person fs-5"></i></a>
                    <a href="#" class="btn btn-primary rounded-pill px-4">Sign In</a>
                  </div>
                </div>
              </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="vh-100 d-flex align-items-center text-white text-center" 
      style="background:linear-gradient(rgba(0,0,0,.5),rgba(0,0,0,.5)),url('https://via.placeholder.com/1920x800') center/cover;">
      <div class="container mt-5 pt-5">
        <h1 class="display-4 fw-bold mb-4">Find Your Perfect Stay</h1>
        <p class="lead mb-5">Discover amazing hotels around the world with the best prices and exclusive deals</p>
        <a href="#" class="btn btn-primary btn-lg rounded-pill px-5">Explore Now</a>

        <!-- Search Box -->
        <div class="bg-white text-dark rounded-3 shadow p-4 mt-5 mx-auto" style="max-width:800px">
          <h2 class="mb-4">Search Hotels</h2>
          <form class="row g-3" id="hotel-search-form">
            <div class="col-md-3">
              <label class="form-label"><i class="bi bi-geo-alt"></i> Destination</label>
              <input type="text" class="form-control" placeholder="Where to?" required>
            </div>
            <div class="col-md-2">
              <label class="form-label"><i class="bi bi-calendar"></i> Check In</label>
              <input type="date" class="form-control" id="checkin" required>
            </div>
            <div class="col-md-2">
              <label class="form-label"><i class="bi bi-calendar"></i> Check Out</label>
              <input type="date" class="form-control" id="checkout" required>
            </div>
            <div class="col-md-2">
              <label class="form-label"><i class="bi bi-people"></i> Guests</label>
              <select class="form-select" required>
                <option>1 Guest</option>
                <option>2 Guests</option>
                <option>3 Guests</option>
                <option>4+ Guests</option>
              </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
              <button class="btn btn-primary w-100">Search Hotels</button>
            </div>
          </form>
        </div>
      </div>
    </section>

    <!-- Featured Hotels -->
    <section class="py-5 bg-white">
      <div class="container">
        <h2 class="text-center mb-5">Featured Hotels</h2>
        <div class="row">
          <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
              <div class="position-relative" style="height:200px; overflow:hidden;">
                <img src="https://via.placeholder.com/300x200" class="card-img-top h-100 object-fit-cover" alt="Hotel">
                <div class="position-absolute top-0 end-0 m-2 bg-white p-2 rounded-pill shadow-sm d-flex align-items-center">
                  <i class="bi bi-star-fill text-warning me-1"></i>4.8
                </div>
              </div>
              <div class="card-body">
                <h5 class="card-title">Luxury Resort & Spa</h5>
                <p class="text-muted"><i class="bi bi-geo-alt"></i> Bali, Indonesia</p>
                <div class="d-flex justify-content-between">
                  <span><i class="bi bi-wifi"></i> Free WiFi</span>
                  <span><i class="bi bi-cup-hot"></i> Breakfast</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                  <h4 class="text-primary mb-0">$199 <small class="text-muted">/night</small></h4>
                  <a href="#" class="text-primary">View Details</a>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
              <div class="position-relative" style="height:200px; overflow:hidden;">
                <img src="https://via.placeholder.com/300x200" class="card-img-top h-100 object-fit-cover" alt="Hotel">
                <div class="position-absolute top-0 end-0 m-2 bg-white p-2 rounded-pill shadow-sm d-flex align-items-center">
                  <i class="bi bi-star-fill text-warning me-1"></i>4.5
                </div>
              </div>
              <div class="card-body">
                <h5 class="card-title">Beachfront Paradise</h5>
                <p class="text-muted"><i class="bi bi-geo-alt"></i> Phuket, Thailand</p>
                <div class="d-flex justify-content-between">
                  <span><i class="bi bi-wifi"></i> Free WiFi</span>
                  <span><i class="bi bi-water"></i> Pool</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                  <h4 class="text-primary mb-0">$159 <small class="text-muted">/night</small></h4>
                  <a href="#" class="text-primary">View Details</a>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
              <div class="position-relative" style="height:200px; overflow:hidden;">
                <img src="https://via.placeholder.com/300x200" class="card-img-top h-100 object-fit-cover" alt="Hotel">
                <div class="position-absolute top-0 end-0 m-2 bg-white p-2 rounded-pill shadow-sm d-flex align-items-center">
                  <i class="bi bi-star-fill text-warning me-1"></i>4.9
                </div>
              </div>
              <div class="card-body">
                <h5 class="card-title">Mountain Retreat</h5>
                <p class="text-muted"><i class="bi bi-geo-alt"></i> Aspen, USA</p>
                <div class="d-flex justify-content-between">
                  <span><i class="bi bi-fire"></i> Fireplace</span>
                  <span><i class="bi bi-snow"></i> Ski-in/Ski-out</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                  <h4 class="text-primary mb-0">$289 <small class="text-muted">/night</small></h4>
                  <a href="#" class="text-primary">View Details</a>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="text-center mt-4">
          <a href="#" class="btn btn-outline-primary">View All Hotels</a>
        </div>
      </div>
    </section>

    <!-- How It Works -->
    <section class="py-5 bg-light">
      <div class="container text-center">
        <h2 class="mb-5">How It Works</h2>
        <div class="row g-4">
          <div class="col-md-4">
            <div class="card shadow-sm p-4">
              <i class="bi bi-search fs-1 text-primary mb-3"></i>
              <h4>Search</h4>
              <p class="text-muted">Find your perfect hotel by location, price, and amenities</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card shadow-sm p-4">
              <i class="bi bi-credit-card fs-1 text-primary mb-3"></i>
              <h4>Book</h4>
              <p class="text-muted">Secure your stay with our easy booking process</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card shadow-sm p-4">
              <i class="bi bi-house-check fs-1 text-primary mb-3"></i>
              <h4>Enjoy</h4>
              <p class="text-muted">Relax and enjoy your stay with peace of mind</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light pt-5">
      <div class="container">
        <div class="row">
          <div class="col-lg-4 mb-4">
            <h3>HotelBooking</h3>
            <p>Find the perfect hotel for your next trip. Compare prices, read reviews, and book with confidence.</p>
            <div class="d-flex gap-2">
              <a href="#" class="text-light"><i class="bi bi-facebook fs-5"></i></a>
              <a href="#" class="text-light"><i class="bi bi-twitter fs-5"></i></a>
              <a href="#" class="text-light"><i class="bi bi-instagram fs-5"></i></a>
              <a href="#" class="text-light"><i class="bi bi-linkedin fs-5"></i></a>
            </div>
          </div>
          <div class="col-lg-2 col-md-6 mb-4">
            <h5>Company</h5>
            <ul class="list-unstyled">
              <li><a href="#" class="text-light text-decoration-none">About Us</a></li>
              <li><a href="#" class="text-light text-decoration-none">Careers</a></li>
              <li><a href="#" class="text-light text-decoration-none">Blog</a></li>
              <li><a href="#" class="text-light text-decoration-none">Press</a></li>
            </ul>
          </div>
          <div class="col-lg-2 col-md-6 mb-4">
            <h5>Support</h5>
            <ul class="list-unstyled">
              <li><a href="#" class="text-light text-decoration-none">Help Center</a></li>
              <li><a href="#" class="text-light text-decoration-none">Contact Us</a></li>
              <li><a href="#" class="text-light text-decoration-none">Privacy Policy</a></li>
              <li><a href="#" class="text-light text-decoration-none">Terms of Service</a></li>
            </ul>
          </div>
          <div class="col-lg-4 mb-4">
            <h5>Newsletter</h5>
            <form class="input-group">
              <input type="email" class="form-control" placeholder="Your email" required>
              <button class="btn btn-primary">Subscribe</button>
            </form>
          </div>
        </div>
        <div class="text-center py-3 border-top border-secondary">
          <p class="mb-0">&copy; 2023 HotelBooking. All rights reserved.</p>
        </div>
      </div>
    </footer>

    <!-- Bootstrap Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JS (from style.js) -->
    <script>
      // Sticky navbar on scroll
      window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('shadow');
        } else {
            navbar.classList.remove('shadow');
        }
      });

      // Scroll animations for cards/titles/etc.
      document.addEventListener('DOMContentLoaded', function() {
        const animatedElements = document.querySelectorAll('.card, .section-title');
        const observer = new IntersectionObserver((entries) => {
          entries.forEach(entry => {
            if (entry.isIntersecting) {
              entry.target.style.opacity = 1;
              entry.target.style.transform = 'translateY(0)';
              observer.unobserve(entry.target);
            }
          });
        }, { threshold: 0.1 });
        animatedElements.forEach(el => {
          el.style.opacity = 0;
          el.style.transform = 'translateY(20px)';
          el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
          observer.observe(el);
        });
      });

      // Form validation (Bootstrap already provides feedback, but custom illustration from style.js)
      document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
          if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
            form.classList.add('was-validated');
          }
        });
      });

      // Date picker: set min dates and adjust checkout date logic
      document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T');
        const checkin = document.getElementById('checkin');
        const checkout = document.getElementById('checkout');
        if (checkin) checkin.min = today;
        if (checkout) checkout.min = today;
        if (checkin && checkout) {
          checkin.addEventListener('change', function() {
            checkout.min = this.value;
            if (checkout.value && checkout.value < this.value) {
              checkout.value = '';
            }
          });
        }
      });
    </script>
</body>
</html>
