
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Grants Application and Collaboration Management System | GrantConnect</title>

    <meta name="description" content="GrantConnect helps researchers discover grant opportunities, track applications and build research collaborations.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --navy: #102747;
            --navy-dark: #091a31;
            --blue: #1765ad;
            --gold: #d7ad58;
            --light: #f4f7fb;
            --text: #526176;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 85px;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--text);
            background: #fff;
        }

        .navbar {
            background: rgba(9, 26, 49, .98);
            padding: 15px 0;
        }

        .navbar-brand {
            color: #fff !important;
            font-weight: 750;
            font-size: 17px;
            letter-spacing: .2px;
        }

        .brand-icon {
            color: var(--gold);
            font-size: 27px;
            vertical-align: middle;
        }

        .navbar .nav-link {
            color: #dce5f0;
            font-weight: 500;
            margin: 0 7px;
        }

        .navbar .nav-link:hover {
            color: var(--gold);
        }

        .btn-gold {
            background: var(--gold);
            color: var(--navy-dark);
            border: 1px solid var(--gold);
            border-radius: 7px;
            padding: 11px 23px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            transition: .25s;
        }

        .btn-gold:hover {
            background: #e8c77e;
            color: var(--navy-dark);
            transform: translateY(-2px);
        }

        .btn-outline-light-custom {
            color: #fff;
            border: 1px solid rgba(255,255,255,.65);
            border-radius: 7px;
            padding: 10px 23px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: .25s;
        }

        .btn-outline-light-custom:hover {
            background: #fff;
            color: var(--navy);
        }

        .hero {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 85% 20%, rgba(215,173,88,.17), transparent 30%),
                linear-gradient(120deg, #091a31 0%, #102e53 65%, #16446e 100%);
            padding: 105px 0 100px;
            color: #fff;
        }

        .hero::after {
            content: "";
            position: absolute;
            width: 420px;
            height: 420px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 50%;
            right: -120px;
            bottom: -240px;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .eyebrow {
            color: var(--gold);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 750;
            margin-bottom: 20px;
        }

        .hero h1 {
            font-size: clamp(35px, 5vw, 57px);
            line-height: 1.15;
            font-weight: 800;
            letter-spacing: -1.5px;
        }

        .hero h1 span {
            color: var(--gold);
        }

        .hero-description {
            color: #d4dfeb;
            font-size: 17px;
            line-height: 1.85;
            max-width: 650px;
            margin: 23px 0 30px;
        }

        .hero-visual {
            position: relative;
            z-index: 1;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.13);
            border-radius: 22px;
            padding: 35px;
            text-align: center;
            backdrop-filter: blur(8px);
            box-shadow: 0 20px 55px rgba(0,0,0,.2);
        }

        .hero-visual .main-icon {
            font-size: 115px;
            color: var(--gold);
            line-height: 1.3;
        }

        .visual-caption {
            color: #e3eaf3;
            font-size: 15px;
            margin-top: 15px;
        }

        .visual-stat {
            background: rgba(255,255,255,.09);
            padding: 14px 10px;
            border-radius: 10px;
            margin-top: 25px;
            color: #fff;
            font-size: 13px;
        }

        .visual-stat i {
            color: var(--gold);
            font-size: 19px;
            display: block;
            margin-bottom: 7px;
        }

        .trust-strip {
            padding: 24px 0;
            background: #fff;
            border-bottom: 1px solid #e8edf4;
        }

        .trust-item {
            color: var(--navy);
            font-size: 14px;
            font-weight: 650;
            text-align: center;
        }

        .trust-item i {
            color: var(--blue);
            margin-right: 7px;
            font-size: 18px;
        }

        .section-padding {
            padding: 85px 0;
        }

        .section-label {
            color: var(--blue);
            font-weight: 750;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            font-size: 12px;
            margin-bottom: 12px;
        }

        .section-heading {
            color: var(--navy);
            font-size: clamp(27px, 4vw, 37px);
            font-weight: 800;
            margin-bottom: 15px;
        }

        .section-description {
            max-width: 680px;
            margin: 0 auto;
            line-height: 1.8;
            color: #718096;
        }

        .features-section {
            background: var(--light);
        }

        .feature-card {
            background: #fff;
            border: 1px solid #e9eef5;
            border-radius: 13px;
            padding: 32px 25px;
            height: 100%;
            transition: .3s;
            box-shadow: 0 5px 20px rgba(20,50,90,.035);
        }

        .feature-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 15px 35px rgba(20,50,90,.10);
            border-color: #cbd9eb;
        }

        .feature-icon {
            width: 62px;
            height: 62px;
            border-radius: 13px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #edf4fc;
            color: var(--blue);
            font-size: 29px;
            margin-bottom: 22px;
        }

        .feature-card h5 {
            color: var(--navy);
            font-weight: 750;
            margin-bottom: 13px;
        }

        .feature-card p {
            color: #748196;
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 0;
        }

        .about-section {
            background: #fff;
        }

        .about-panel {
            background: var(--navy);
            border-radius: 18px;
            padding: 40px;
            color: #fff;
            height: 100%;
        }

        .about-panel i {
            color: var(--gold);
            font-size: 36px;
        }

        .about-panel h3 {
            font-weight: 750;
            margin: 22px 0 15px;
        }

        .about-panel p {
            color: #d0dbe8;
            line-height: 1.9;
        }

        .about-list {
            list-style: none;
            padding: 0;
            margin-top: 25px;
        }

        .about-list li {
            margin-bottom: 15px;
            color: #526176;
        }

        .about-list i {
            color: #16835d;
            margin-right: 10px;
        }

        .steps-section {
            background: var(--light);
        }

        .step-card {
            background: #fff;
            border-radius: 12px;
            padding: 27px 20px;
            height: 100%;
            text-align: center;
            border: 1px solid #e8edf4;
        }

        .step-number {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 17px;
            background: var(--navy);
            color: var(--gold);
            font-weight: 800;
            font-size: 18px;
        }

        .step-card h6 {
            color: var(--navy);
            font-weight: 750;
        }

        .step-card p {
            color: #778499;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 0;
        }

        .cta-section {
            background:
                linear-gradient(110deg, #102747, #16446e);
            padding: 75px 0;
            color: #fff;
            text-align: center;
        }

        .cta-section h2 {
            font-weight: 800;
            font-size: clamp(27px, 4vw, 38px);
        }

        .cta-section p {
            color: #d6e0ed;
            margin: 17px auto 28px;
            max-width: 650px;
            line-height: 1.8;
        }

        footer {
            background: var(--navy-dark);
            color: #d0d9e5;
            padding: 45px 0 20px;
        }

        .footer-brand {
            color: #fff;
            font-size: 18px;
            font-weight: 750;
        }

        footer h6 {
            color: #fff;
            font-weight: 700;
            margin-bottom: 18px;
        }

        footer a {
            display: block;
            color: #bdc9d8;
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 11px;
        }

        footer a:hover {
            color: var(--gold);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,.12);
            margin-top: 30px;
            padding-top: 20px;
            font-size: 13px;
            color: #9eacbd;
        }

        @media(max-width: 991px) {
            .hero {
                padding: 75px 0;
                text-align: center;
            }

            .hero-description {
                margin-left: auto;
                margin-right: auto;
            }

            .hero-visual {
                margin-top: 45px;
            }

            .navbar .nav-link {
                margin: 5px 0;
            }
        }

        @media(max-width: 576px) {
            .hero {
                padding: 65px 15px;
            }

            .hero-visual {
                padding: 25px 15px;
            }

            .hero-visual .main-icon {
                font-size: 85px;
            }

            .section-padding {
                padding: 60px 0;
            }

            .about-panel {
                padding: 28px;
            }
        }
    </style>
</head>

<body>

<!-- NAVIGATION -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">

        <a class="navbar-brand" href="index.php">
            <i class="bi bi-mortarboard-fill brand-icon me-2"></i>
            GrantConnect
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link" href="#home">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#features">Features</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#about">About</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#how-it-works">How It Works</a>
                </li>

                <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                    <a href="login.php" class="btn-outline-light-custom">
                        Login
                    </a>
                </li>

                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                    <a href="register.php" class="btn-gold">
                        Register
                    </a>
                </li>
            </ul>

        </div>
    </div>
</nav>


<!-- HERO SECTION -->
<section class="hero" id="home">
    <div class="container">
        <div class="row align-items-center">

            <div class="col-lg-7 hero-content">

                <div class="eyebrow">
                    <i class="bi bi-stars me-2"></i>
                    Research Funding & Collaboration
                </div>

                <h1>
                    Empowering Research Through
                    <span>Funding and Collaboration.</span>
                </h1>

                <p class="hero-description">
                    The Grants Application and Collaboration Management System
                    provides a centralised platform where researchers can
                    discover funding opportunities, manage grant applications,
                    connect with fellow researchers and build meaningful
                    research partnerships.
                </p>

                <div class="d-flex gap-3 flex-wrap justify-content-center justify-content-lg-start">

                    <a href="register.php" class="btn-gold">
                        Get Started
                        <i class="bi bi-arrow-right ms-2"></i>
                    </a>

                    <a href="login.php" class="btn-outline-light-custom">
                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        Sign In
                    </a>

                </div>

            </div>

            <div class="col-lg-5">

                <div class="hero-visual">

                    <div class="main-icon">
                        <i class="bi bi-journal-check"></i>
                    </div>

                    <h4 class="fw-bold mt-3">
                        Research. Connect. Achieve.
                    </h4>

                    <p class="visual-caption">
                        One platform for grant management and research collaboration.
                    </p>

                    <div class="row g-2">

                        <div class="col-4">
                            <div class="visual-stat">
                                <i class="bi bi-cash-stack"></i>
                                Grants
                            </div>
                        </div>

                        <div class="col-4">
                            <div class="visual-stat">
                                <i class="bi bi-clipboard-check"></i>
                                Tracking
                            </div>
                        </div>

                        <div class="col-4">
                            <div class="visual-stat">
                                <i class="bi bi-people"></i>
                                Research
                            </div>
                        </div>

                    </div>

                </div>

            </div>

        </div>
    </div>
</section>


<!-- PLATFORM HIGHLIGHTS -->
<section class="trust-strip">
    <div class="container">
        <div class="row g-3">

            <div class="col-md-4">
                <div class="trust-item">
                    <i class="bi bi-diagram-3"></i>
                    Integrated Platform
                </div>
            </div>

            <div class="col-md-4">
                <div class="trust-item">
                    <i class="bi bi-kanban"></i>
                    Organised Application Management
                </div>
            </div>

            <div class="col-md-4">
                <div class="trust-item">
                    <i class="bi bi-person-workspace"></i>
                    Researcher Collaboration
                </div>
            </div>

        </div>
    </div>
</section>


<!-- FEATURES -->
<section class="section-padding features-section" id="features">
    <div class="container">

        <div class="text-center mb-5">

            <div class="section-label">Platform Features</div>

            <h2 class="section-heading">
                Everything You Need in One Platform
            </h2>

            <p class="section-description">
                GrantConnect brings essential research funding and
                collaboration activities together in one organised
                and accessible environment.
            </p>

        </div>

        <div class="row g-4">

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>

                    <h5>Grant Opportunities</h5>

                    <p>
                        Access available research funding opportunities
                        and explore grant information relevant to your
                        research interests.
                    </p>

                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="bi bi-file-earmark-check"></i>
                    </div>

                    <h5>Application Tracking</h5>

                    <p>
                        Submit grant applications and monitor their
                        progress, status and outcomes through a
                        centralised platform.
                    </p>

                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="bi bi-people"></i>
                    </div>

                    <h5>Research Collaboration</h5>

                    <p>
                        Create research collaboration calls and
                        connect with other researchers who share
                        relevant academic interests.
                    </p>

                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="bi bi-person-check"></i>
                    </div>

                    <h5>Member Shortlisting</h5>

                    <p>
                        Review collaboration applicants and shortlist
                        suitable members for research projects and
                        partnerships.
                    </p>

                </div>
            </div>

        </div>
    </div>
</section>


<!-- ABOUT -->
<section class="section-padding about-section" id="about">
    <div class="container">

        <div class="row align-items-center g-5">

            <div class="col-lg-6">

                <div class="section-label">About GrantConnect</div>

                <h2 class="section-heading">
                    Simplifying Research Funding and Collaboration
                </h2>

                <p class="mt-3" style="line-height:1.9;">
                    Managing research funding applications and finding
                    suitable research collaborators can involve multiple
                    activities and separate communication channels.
                </p>

                <p style="line-height:1.9;">
                    GrantConnect is designed to bring these activities
                    together through a web-based system that supports
                    grant opportunity management, application monitoring
                    and research collaboration.
                </p>

                <ul class="about-list">

                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        Centralised grant opportunity information
                    </li>

                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        Organised grant application monitoring
                    </li>

                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        Research collaboration opportunity management
                    </li>

                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        Applicant review and member shortlisting
                    </li>

                </ul>

            </div>

            <div class="col-lg-6">

                <div class="about-panel">

                    <i class="bi bi-lightbulb"></i>

                    <h3>Our Purpose</h3>

                    <p>
                        To provide researchers and administrators with
                        an integrated digital environment for managing
                        grant applications and facilitating research
                        collaboration.
                    </p>

                    <hr style="border-color:rgba(255,255,255,.2);">

                    <h5 class="fw-bold mt-4">
                        A Connected Research Environment
                    </h5>

                    <p class="mb-0">
                        By bringing funding management and collaboration
                        processes together, GrantConnect aims to make
                        research coordination more organised and accessible.
                    </p>

                </div>

            </div>

        </div>
    </div>
</section>


<!-- HOW IT WORKS -->
<section class="section-padding steps-section" id="how-it-works">
    <div class="container">

        <div class="text-center mb-5">

            <div class="section-label">Register</div>

            <h2 class="section-heading">
                How GrantConnect Works
            </h2>

            <p class="section-description">
                A straightforward process for accessing funding
                opportunities and building research partnerships.
            </p>

        </div>

        <div class="row g-4">

            <div class="col-md-6 col-lg-3">
                <div class="step-card">

                    <div class="step-number">01</div>

                    <h6>Create an Account</h6>

                    <p>
                        Register as a researcher and access the
                        platform using your account.
                    </p>

                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="step-card">

                    <div class="step-number">02</div>

                    <h6>Explore Grants</h6>

                    <p>
                        Browse available funding opportunities
                        and submit relevant applications.
                    </p>

                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="step-card">

                    <div class="step-number">03</div>

                    <h6>Connect and Collaborate</h6>

                    <p>
                        Create collaboration calls or apply
                        to existing research opportunities.
                    </p>

                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="step-card">

                    <div class="step-number">04</div>

                    <h6>Track Progress</h6>

                    <p>
                        Monitor application activities and
                        participate in collaboration selection.
                    </p>

                </div>
            </div>

        </div>
    </div>
</section>


<!-- CALL TO ACTION -->
<section class="cta-section">
    <div class="container">

        <h2>
            Take the Next Step in Your Research Journey
        </h2>

        <p>
            Access research funding opportunities, manage your
            applications and establish meaningful research
            collaborations through GrantConnect.
        </p>

        <div class="d-flex gap-3 justify-content-center flex-wrap">

            <a href="register.php" class="btn-gold">
                Create Your Account
                <i class="bi bi-arrow-right ms-2"></i>
            </a>

            <a href="login.php" class="btn-outline-light-custom">
                Existing User? Login
            </a>

        </div>

    </div>
</section>


<!-- FOOTER -->
<footer>
    <div class="container">

        <div class="row g-4">

            <div class="col-lg-6">

                <div class="footer-brand mb-3">
                    <i class="bi bi-mortarboard-fill me-2"
                       style="color:#d7ad58;"></i>
                    GrantConnect
                </div>

                <p style="max-width:440px; line-height:1.8; font-size:14px;">
                    Grants Application and Collaboration Management System.
                    Bringing research funding management and collaboration
                    activities together through one digital platform.
                </p>

            </div>

            <div class="col-6 col-lg-3">

                <h6>Quick Links</h6>

                <a href="#home">Home</a>
                <a href="#features">Features</a>
                <a href="#about">About Us</a>
                <a href="#how-it-works">How It Works</a>

            </div>

            <div class="col-6 col-lg-3">

                <h6>Account</h6>

                <a href="login.php">Login</a>
                <a href="register.php">Register</a>

            </div>

        </div>

        <div class="footer-bottom text-center">

            &copy; <?php echo date("Y"); ?>
            Grants Application and Collaboration Management System.
            All Rights Reserved.

        </div>

    </div>
</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
