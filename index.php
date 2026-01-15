<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Child Vaccination Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://assets.medpagetoday.net/media/images/113xxx/113760.jpg');
            background-size: cover;
            background-position: center;
            height: 100vh;
            display: flex;
            align-items: center;
            color: white;
        }
        .navbar {
             background: linear-gradient(135deg, #213bafff 0%, #030005ff 100%);
        }
        .feature-card {
            transition: transform 0.3s ease;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .pricing-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-syringe me-2"></i>
                Vaccination System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="#services">Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="#pricing">Pricing</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-outline-light ms-2" href="register.php">Register</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container text-center">
            <h1 class="display-3 fw-bold mb-4">Protect Your Child's Future</h1>
            <p class="lead mb-4">Comprehensive vaccination management system for your child's health and safety</p>
            <div class="d-flex gap-3 justify-content-center">
                <a href="register.php" class="btn btn-primary btn-lg px-4">
                    <i class="fas fa-user-plus me-2"></i>Get Started
                </a>
                <a href="#services" class="btn btn-outline-light btn-lg px-4">
                    <i class="fas fa-info-circle me-2"></i>Learn More
                </a>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-4 fw-bold text-primary">About Our System</h2>
                <p class="lead">Revolutionizing child vaccination management</p>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <h3>Why Choose Us?</h3>
                    <p class="text-muted">Our system ensures that no child misses their vaccination due to manual processes. We provide a seamless digital platform for parents, hospitals, and administrators to manage vaccination schedules effectively.</p>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Automated vaccination reminders</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Hospital appointment booking</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Real-time vaccine availability</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Comprehensive reporting system</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <img src="https://images.unsplash.com/photo-1576091160550-2173dba999ef?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" 
                         alt="Vaccination" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-4 fw-bold text-primary">Our Services</h2>
                <p class="lead">Comprehensive vaccination management solutions</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card feature-card h-100 border-0 shadow">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-calendar-alt fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Vaccination Scheduling</h5>
                            <p class="card-text">Automated scheduling based on child's age and vaccination requirements</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100 border-0 shadow">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-hospital fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Hospital Management</h5>
                            <p class="card-text">Manage multiple hospitals and their vaccine inventory efficiently</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100 border-0 shadow">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-bell fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Smart Reminders</h5>
                            <p class="card-text">Get timely reminders for upcoming vaccinations via email and SMS</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing Section -->
    <section id="pricing" class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-4 fw-bold text-primary">Pricing Plans</h2>
                <p class="lead">Choose the plan that works best for you</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card pricing-card h-100">
                        <div class="card-header text-center py-4 bg-primary text-white">
                            <h4>Basic</h4>
                            <h2 class="display-4 fw-bold">Free</h2>
                            <p>For individual parents</p>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Child profile management</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Vaccination schedule</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Basic reminders</li>
                                <li class="mb-2"><i class="fas fa-times text-danger me-2"></i> Advanced reporting</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card pricing-card h-100">
                        <div class="card-header text-center py-4 bg-success text-white">
                            <h4>Premium</h4>
                            <h2 class="display-4 fw-bold">₹999/mo</h2>
                            <p>For hospitals</p>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> All Basic features</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Vaccine inventory management</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Appointment management</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Basic reporting</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card pricing-card h-100">
                        <div class="card-header text-center py-4 bg-warning text-dark">
                            <h4>Enterprise</h4>
                            <h2 class="display-4 fw-bold">Custom</h2>
                            <p>For large organizations</p>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> All Premium features</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Advanced analytics</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> API integration</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Dedicated support</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-4 fw-bold text-primary">Contact Us</h2>
                <p class="lead">Get in touch with us</p>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <form>
                        <div class="mb-3">
                            <input type="text" class="form-control" placeholder="Your Name" required>
                        </div>
                        <div class="mb-3">
                            <input type="email" class="form-control" placeholder="Your Email" required>
                        </div>
                        <div class="mb-3">
                            <textarea class="form-control" rows="5" placeholder="Your Message" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Send Message</button>
                    </form>
                </div>
                <div class="col-md-6">
                    <div class="card border-0 shadow">
                        <div class="card-body">
                            <h5 class="card-title">Contact Information</h5>
                            <p><i class="fas fa-map-marker-alt me-2 text-primary"></i> 123 Health Street, Medical City</p>
                            <p><i class="fas fa-phone me-2 text-primary"></i> +91 9876543210</p>
                            <p><i class="fas fa-envelope me-2 text-primary"></i> info@vaccinationsystem.com</p>
                            <p><i class="fas fa-clock me-2 text-primary"></i> Mon-Fri: 9AM-6PM</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p>&copy; 2024 Child Vaccination Management System. All rights reserved.</p>
            <div class="d-flex justify-content-center gap-3">
                <a href="#" class="text-white"><i class="fab fa-facebook fa-lg"></i></a>
                <a href="#" class="text-white"><i class="fab fa-twitter fa-lg"></i></a>
                <a href="#" class="text-white"><i class="fab fa-instagram fa-lg"></i></a>
                <a href="#" class="text-white"><i class="fab fa-linkedin fa-lg"></i></a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
