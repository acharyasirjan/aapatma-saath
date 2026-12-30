<?php
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Aapatma Saath | Emergency Response System</title>

    <meta name="description" content="Aapatma Saath is an emergency reporting platform designed to connect people with emergency response services.">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: #f8fafc;
            color: #1e293b;
        }

        /* Navigation */

        nav {
            background: white;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #dc2626;
        }

        .logo span {
            color: #1e293b;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 28px;
        }

        .nav-links a {
            text-decoration: none;
            color: #334155;
            font-size: 14px;
            font-weight: 600;
        }

        .nav-links a:hover {
            color: #dc2626;
        }

        .nav-button {
            background: #dc2626;
            color: white !important;
            padding: 11px 20px;
            border-radius: 6px;
        }

        /* Hero Section */

        .hero {
            min-height: 570px;
            padding: 90px 7%;
            display: flex;
            align-items: center;
            background: linear-gradient(120deg, #fff1f2, #ffffff);
        }

        .hero-content {
            max-width: 700px;
        }

        .hero-label {
            color: #dc2626;
            font-weight: bold;
            font-size: 14px;
            letter-spacing: 1px;
            margin-bottom: 20px;
        }

        .hero h1 {
            font-size: 52px;
            line-height: 1.2;
            margin-bottom: 22px;
            color: #0f172a;
        }

        .hero h1 span {
            color: #dc2626;
        }

        .hero p {
            font-size: 17px;
            line-height: 1.8;
            color: #64748b;
            margin-bottom: 32px;
        }

        .hero-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .primary-button,
        .secondary-button {
            display: inline-block;
            padding: 15px 25px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .primary-button {
            background: #dc2626;
            color: white;
        }

        .primary-button:hover {
            background: #b91c1c;
        }

        .secondary-button {
            background: white;
            color: #1e293b;
            border: 1px solid #cbd5e1;
        }

        .secondary-button:hover {
            background: #f1f5f9;
        }

        /* Emergency Banner */

        .emergency-banner {
            background: #dc2626;
            color: white;
            padding: 22px 7%;
            text-align: center;
        }

        .emergency-banner h2 {
            font-size: 21px;
            margin-bottom: 7px;
        }

        .emergency-banner p {
            font-size: 14px;
            opacity: 0.95;
        }

        /* Common Sections */

        section {
            padding: 75px 7%;
        }

        .section-heading {
            text-align: center;
            margin-bottom: 45px;
        }

        .section-heading h2 {
            font-size: 34px;
            color: #0f172a;
            margin-bottom: 12px;
        }

        .section-heading p {
            color: #64748b;
            line-height: 1.7;
        }

        /* Features */

        .features {
            background: white;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 22px;
        }

        .feature-card {
            padding: 30px 22px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            text-align: center;
            transition: 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        }

        .feature-icon {
            font-size: 38px;
            margin-bottom: 18px;
        }

        .feature-card h3 {
            margin-bottom: 12px;
            color: #1e293b;
        }

        .feature-card p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
        }

        /* How it works */

        .steps {
            background: #f1f5f9;
        }

        .step-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .step-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
        }

        .step-number {
            width: 48px;
            height: 48px;
            background: #fee2e2;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 0 auto 20px;
            font-size: 21px;
            font-weight: bold;
        }

        .step-card h3 {
            margin-bottom: 12px;
        }

        .step-card p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
        }

        /* Call to Action */

        .cta {
            background: #0f172a;
            color: white;
            text-align: center;
        }

        .cta h2 {
            font-size: 34px;
            margin-bottom: 18px;
        }

        .cta p {
            color: #cbd5e1;
            margin-bottom: 28px;
            line-height: 1.7;
        }

        /* Footer */

        footer {
            background: #020617;
            color: white;
            padding: 35px 7%;
            text-align: center;
        }

        footer p {
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.8;
        }

        .footer-links {
            margin-bottom: 18px;
        }

        .footer-links a {
            color: white;
            text-decoration: none;
            margin: 0 12px;
            font-size: 14px;
        }

        .footer-links a:hover {
            color: #f87171;
        }

        /* Responsive Design */

        @media (max-width: 900px) {

            .feature-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .hero h1 {
                font-size: 42px;
            }
        }

        @media (max-width: 650px) {

            nav {
                flex-direction: column;
                gap: 18px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
            }

            .hero {
                padding: 65px 7%;
                min-height: auto;
            }

            .hero h1 {
                font-size: 36px;
            }

            .feature-grid,
            .step-grid {
                grid-template-columns: 1fr;
            }

            .section-heading h2,
            .cta h2 {
                font-size: 28px;
            }
        }

    </style>

</head>

<body>

<!-- Navigation -->

<nav>

    <div class="logo">
        Aapatma <span>Saath</span>
    </div>

    <div class="nav-links">

        <a href="index.php">Home</a>

        <a href="#features">Features</a>

        <a href="#how-it-works">How It Works</a>

        <a href="auth/login.php">Login</a>

        <a href="auth/register.php" class="nav-button">
            Register
        </a>

    </div>

</nav>


<!-- Hero Section -->

<section class="hero">

    <div class="hero-content">

        <div class="hero-label">
            YOUR SAFETY, OUR PRIORITY
        </div>

        <h1>
            Together We Can Make
            <span>Every Moment Safer.</span>
        </h1>

        <p>
            Aapatma Saath is an emergency reporting platform
            designed to help people report emergencies such as
            accidents, fires, snake bites and other critical incidents.
            Stay connected. Report emergencies. Support your community.
        </p>

        <div class="hero-buttons">

            <a href="auth/register.php" class="primary-button">
                Get Started
            </a>

            <a href="auth/login.php" class="secondary-button">
                User Login
            </a>

        </div>

    </div>

</section>


<!-- Emergency Banner -->

<div class="emergency-banner">

    <h2>Every Second Matters During an Emergency</h2>

    <p>
        Report emergency incidents through Aapatma Saath
        to help authorities receive important information.
    </p>

</div>


<!-- Features Section -->

<section class="features" id="features">

    <div class="section-heading">

        <h2>Our Key Features</h2>

        <p>
            Technology-driven features to support emergency reporting
            and incident management.
        </p>

    </div>


    <div class="feature-grid">

        <div class="feature-card">

            <div class="feature-icon">🚨</div>

            <h3>Emergency Reporting</h3>

            <p>
                Submit emergency reports for accidents, fires,
                snake bites and other incidents.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">📍</div>

            <h3>Location Information</h3>

            <p>
                Provide incident location details to help
                administrators understand where emergencies occur.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">🔔</div>

            <h3>Notifications</h3>

            <p>
                Receive notifications when administrators
                update the status of submitted reports.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">📋</div>

            <h3>Report Tracking</h3>

            <p>
                View submitted emergency reports and
                monitor their current processing status.
            </p>

        </div>

    </div>

</section>


<!-- How It Works -->

<section class="steps" id="how-it-works">

    <div class="section-heading">

        <h2>How Aapatma Saath Works</h2>

        <p>
            A simple process for reporting and managing emergency incidents.
        </p>

    </div>


    <div class="step-grid">

        <div class="step-card">

            <div class="step-number">1</div>

            <h3>Create an Account</h3>

            <p>
                Register on the platform and provide
                your basic information.
            </p>

        </div>


        <div class="step-card">

            <div class="step-number">2</div>

            <h3>Submit Emergency Report</h3>

            <p>
                Provide emergency details, location,
                description and an optional photograph.
            </p>

        </div>


        <div class="step-card">

            <div class="step-number">3</div>

            <h3>Track Report Status</h3>

            <p>
                View your report and receive notifications
                about administrative status updates.
            </p>

        </div>

    </div>

</section>


<!-- Call to Action -->

<section class="cta">

    <h2>Be Prepared. Stay Connected.</h2>

    <p>
        Join Aapatma Saath and become part of a safer
        and more responsive community.
    </p>

    <a href="auth/register.php" class="primary-button">
        Create Your Account
    </a>

</section>


<!-- Footer -->

<footer>

    <div class="footer-links">

        <a href="index.php">Home</a>

        <a href="#features">Features</a>

        <a href="#how-it-works">How It Works</a>

        <a href="auth/login.php">Login</a>

        <a href="admin/admin_login.php">Admin</a>

    </div>

    <p>
        © <?= date("Y") ?> Aapatma Saath.
        All Rights Reserved.
    </p>

    <p>
        Emergency Reporting and Management Platform
    </p>

</footer>

</body>
</html>