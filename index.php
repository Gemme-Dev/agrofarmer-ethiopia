
<?php
// Secure session configuration
ini_set("session.use_strict_mode", "1");

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

require_once __DIR__ . "/config/database.php";

// Contact form messages
$contact_success = "";
$contact_error = "";

// Generate CSRF token
if (empty($_SESSION["contact_csrf_token"])) {
    $_SESSION["contact_csrf_token"] = bin2hex(random_bytes(32));
}

// Handle contact form submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["send_message"])) {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");
    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION["contact_csrf_token"], $csrf_token)
    ) {
        $contact_error = "Invalid form submission. Please refresh the page and try again.";

    } elseif ($full_name === "" || $email === "" || $message === "") {
        $contact_error = "Please fill in all required fields.";

    } elseif (
        strlen($full_name) > 150 ||
        strlen($email) > 150 ||
        strlen($subject) > 200 ||
        strlen($message) > 5000
    ) {
        $contact_error = "One or more fields exceed the allowed length.";

    } elseif (strlen($message) < 5) {
        $contact_error = "Your message must contain at least 5 characters.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $contact_error = "Please enter a valid email address.";

    } elseif (
        isset($_SESSION["last_contact_submission"]) &&
        time() - $_SESSION["last_contact_submission"] < 30
    ) {
        $contact_error = "Please wait 30 seconds before sending another message.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO contact_messages (full_name, email, subject, message)
             VALUES (?, ?, ?, ?)"
        );

        if ($stmt) {

            $stmt->bind_param("ssss", $full_name, $email, $subject, $message);

            if ($stmt->execute()) {

                $contact_success = "Your message has been sent successfully!";

                $_SESSION["last_contact_submission"] = time();

                // Rotate CSRF token after successful submission
                $_SESSION["contact_csrf_token"] = bin2hex(random_bytes(32));

                // Clear submitted form values
                $_POST = [];

            } else {
                $contact_error = "Unable to send your message. Please try again.";
            }

            $stmt->close();

        } else {
            $contact_error = "A system error occurred. Please try again later.";
        }
    }
}

// Get latest crops
$crops = [];

$result = $conn->query(
    "SELECT id, crop_name, description, planting_season, harvest_season
     FROM crops ORDER BY id DESC LIMIT 6"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $crops[] = $row;
    }
}

// Get latest farming guides
$guides = [];

$guide_result = $conn->query(
    "SELECT id, title, category, content
     FROM farming_guides ORDER BY id DESC LIMIT 3"
);

if ($guide_result) {
    while ($row = $guide_result->fetch_assoc()) {
        $guides[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Agrofarmer Ethiopia connects Ethiopian farmers with crop information, farming guides and agricultural market opportunities.">

    <title>Agrofarmer Ethiopia | Empowering Ethiopian Farmers</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <style>

        body {
            font-family: 'DM Sans', sans-serif;
            margin: 0;
            color: #26352a;
        }

        h1, h2, h3, .logo {
            font-family: 'Outfit', sans-serif;
        }

        .navbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #fff;
            box-shadow: 0 2px 12px rgba(0,0,0,.07);
            padding: 15px 6%;
        }

        .nav-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .logo {
            text-decoration: none;
            font-size: 25px;
            font-weight: 800;
            color: #245b35;
        }

        .logo span {
            color: #e3a72f;
        }

        .navigation {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .navigation a {
            text-decoration: none;
            color: #26352a;
            font-weight: 600;
        }

        .navigation a:hover {
            color: #e3a72f;
        }

        .nav-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 700;
            text-align: center;
            cursor: pointer;
        }

        .btn-primary {
            background: #245b35;
            color: white !important;
        }

        .btn-primary:hover {
            background: #174326;
        }

        .btn-outline {
            border: 1px solid #245b35;
            color: #245b35 !important;
        }

        .btn-outline:hover {
            background: #245b35;
            color: white !important;
        }

        .hero {
            min-height: 540px;
            display: flex;
            align-items: center;
            padding: 70px 8%;
            background:
                linear-gradient(90deg, rgba(13,44,24,.88), rgba(13,44,24,.40)),
                url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=1800') center/cover;
            color: white;
        }

        .hero-content {
            max-width: 680px;
        }

        .hero h1 {
            font-size: clamp(38px, 5vw, 65px);
            line-height: 1.12;
            margin-bottom: 20px;
        }

        .hero p {
            font-size: 18px;
            line-height: 1.8;
            margin-bottom: 30px;
        }

        .section {
            padding: 75px 7%;
        }

        .section-heading {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 45px;
        }

        .section-heading h2 {
            color: #245b35;
            font-size: 36px;
            margin-bottom: 12px;
        }

        .section-heading p {
            color: #69756c;
            line-height: 1.7;
        }

        .features-grid,
        .crops-grid,
        .guides-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
        }

        .feature-card,
        .crop-card,
        .guide-card {
            padding: 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,.07);
        }

        .feature-icon {
            font-size: 35px;
        }

        .feature-card h3,
        .crop-card h3,
        .guide-card h3 {
            color: #245b35;
        }

        .crop-card p,
        .guide-card p,
        .feature-card p {
            color: #69756c;
            line-height: 1.7;
        }

        .crop-card small {
            display: block;
            margin-top: 10px;
            color: #245b35;
            font-weight: 600;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            background: #f4f7f2;
            border-radius: 10px;
            grid-column: 1 / -1;
        }

        .services-section {
            background: #f4f7f2;
        }

        .view-all {
            text-align: center;
            margin-top: 35px;
        }

        .cta-section {
            background: #245b35;
            color: white;
            text-align: center;
            padding: 70px 7%;
        }

        .cta-section h2 {
            font-size: 35px;
        }

        .cta-section p {
            line-height: 1.7;
        }

        /* CONTACT SECTION */

        .contact-section {
            background: #f4f7f2;
        }

        .contact-container {
            max-width: 750px;
            margin: auto;
            background: white;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,.06);
        }

        .contact-container label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            color: #245b35;
        }

        .contact-container input,
        .contact-container textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #dce4dc;
            border-radius: 7px;
            margin-bottom: 20px;
            font-family: inherit;
            font-size: 14px;
            box-sizing: border-box;
        }

        .contact-container input:focus,
        .contact-container textarea:focus {
            outline: none;
            border-color: #245b35;
            box-shadow: 0 0 0 2px rgba(36,91,53,.1);
        }

        .contact-container textarea {
            min-height: 140px;
            resize: vertical;
        }

        .contact-container button {
            border: none;
            width: 100%;
            font-size: 15px;
        }

        .contact-alert {
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 14px;
        }

        .contact-success {
            background: #e5f6e9;
            color: #1c6037;
        }

        .contact-error {
            background: #fde8e8;
            color: #a12626;
        }

        .footer {
            background: #172c1d;
            color: white;
            padding: 35px 7%;
            text-align: center;
        }

        .footer a {
            color: #e3a72f;
            text-decoration: none;
        }

        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 27px;
            cursor: pointer;
        }

        @media(max-width: 900px) {

            .navigation {
                display: none;
                position: absolute;
                top: 70px;
                left: 0;
                width: 100%;
                background: white;
                padding: 25px;
                flex-direction: column;
                align-items: flex-start;
                box-sizing: border-box;
            }

            .navigation.show {
                display: flex;
            }

            .menu-toggle {
                display: block;
            }

            .nav-buttons {
                flex-direction: column;
                width: 100%;
            }
        }

        @media(max-width: 600px) {

            .navbar {
                padding: 15px 5%;
            }

            .hero {
                padding: 65px 6%;
                min-height: 440px;
            }

            .hero h1 {
                font-size: 39px;
            }

            .section {
                padding: 55px 5%;
            }

            .section-heading h2 {
                font-size: 29px;
            }

            .contact-container {
                padding: 22px;
            }
        }

    </style>

</head>

<body>

<!-- NAVIGATION -->

<header class="navbar">

    <div class="nav-container">

        <a href="index.php" class="logo">
            Agrofarmer<span>.</span>
        </a>

        <button class="menu-toggle"
                id="menuToggle"
                aria-label="Open navigation"
                aria-expanded="false">
            ☰
        </button>

        <nav class="navigation" id="navigation">

            <a href="index.php">Home</a>
            <a href="#about">About</a>
            <a href="crops.php">Crops</a>
            <a href="#guides">Farming Guides</a>
            <a href="market.php">Market</a>
            <a href="#services">Services</a>
            <a href="#contact">Contact</a>

            <div class="nav-buttons">

                <a href="farmer/login.php" class="btn btn-primary">
                    Farmer Login
                </a>

                <a href="farmer/register.php" class="btn btn-outline">
                    Join as Farmer
                </a>

            </div>

        </nav>

    </div>

</header>

<!-- HERO -->

<section class="hero" id="home">

    <div class="hero-content">

        <h1>Growing a Better Future for Ethiopian Agriculture</h1>

        <p>
            Empowering Ethiopian farmers with agricultural knowledge,
            crop information, farming guidance and market opportunities.
        </p>

        <a href="farmer/register.php" class="btn btn-primary">
            Join Our Community
        </a>

        <a href="crops.php" class="btn btn-outline"
           style="background:white; margin-left:10px;">
            Explore Crops
        </a>

    </div>

</section>

<!-- ABOUT -->

<section class="section" id="about">

    <div class="section-heading">

        <h2>About Agrofarmer Ethiopia</h2>

        <p>
            Agrofarmer Ethiopia is a digital agricultural platform
            designed to support farmers through accessible information,
            technology and agricultural resources.
        </p>

    </div>

    <div class="features-grid">

        <div class="feature-card">
            <div class="feature-icon">🌱</div>
            <h3>Smart Agriculture</h3>
            <p>
                Discover better agricultural practices and improve
                farming productivity.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">📚</div>
            <h3>Knowledge Sharing</h3>
            <p>
                Access useful farming guides and agricultural knowledge.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">📈</div>
            <h3>Market Information</h3>
            <p>
                Learn about agricultural products and market opportunities.
            </p>
        </div>

    </div>

</section>

<!-- CROPS -->

<section class="section services-section" id="crops">

    <div class="section-heading">

        <h2>Popular Ethiopian Crops</h2>

        <p>
            Explore important crops cultivated across Ethiopia.
        </p>

    </div>

    <div class="crops-grid">

        <?php if (!empty($crops)): ?>

            <?php foreach ($crops as $crop): ?>

                <article class="crop-card">

                    <div class="feature-icon">🌾</div>

                    <h3>
                        <?= htmlspecialchars($crop["crop_name"], ENT_QUOTES, "UTF-8") ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($crop["description"] ?? "", ENT_QUOTES, "UTF-8") ?>
                    </p>

                    <small>
                        Planting:
                        <?= htmlspecialchars($crop["planting_season"] ?? "Not specified", ENT_QUOTES, "UTF-8") ?>
                    </small>

                    <small>
                        Harvest:
                        <?= htmlspecialchars($crop["harvest_season"] ?? "Not specified", ENT_QUOTES, "UTF-8") ?>
                    </small>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-message">
                <h3>Crop information coming soon</h3>
                <p>We are preparing agricultural information for farmers.</p>
            </div>

        <?php endif; ?>

    </div>

    <div class="view-all">

        <a href="crops.php" class="btn btn-primary">
            View All Crops →
        </a>

    </div>

</section>

<!-- FARMING GUIDES -->

<section class="section" id="guides">

    <div class="section-heading">

        <h2>Farming Guides</h2>

        <p>
            Learn practical farming techniques to improve crop production.
        </p>

    </div>

    <div class="guides-grid">

        <?php if (!empty($guides)): ?>

            <?php foreach ($guides as $guide): ?>

                <article class="guide-card">

                    <div class="feature-icon">📖</div>

                    <h3>
                        <?= htmlspecialchars($guide["title"], ENT_QUOTES, "UTF-8") ?>
                    </h3>

                    <small>
                        <?= htmlspecialchars($guide["category"] ?? "Agriculture", ENT_QUOTES, "UTF-8") ?>
                    </small>

                    <p>
                        <?= htmlspecialchars(
                            substr(strip_tags($guide["content"]), 0, 150),
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>...
                    </p>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-message">
                <h3>Farming guides coming soon</h3>
                <p>New farming resources will be available here.</p>
            </div>

        <?php endif; ?>

    </div>

    <div class="view-all">
        <a href="guides.php" class="btn btn-primary">
            Explore All Guides →
        </a>
    </div>

</section>

<!-- SERVICES -->

<section class="section services-section" id="services">

    <div class="section-heading">

        <h2>Our Agricultural Services</h2>

        <p>
            We aim to connect farmers with useful agricultural services.
        </p>

    </div>

    <div class="features-grid">

        <div class="feature-card">
            <div class="feature-icon">🌦️</div>
            <h3>Weather Information</h3>
            <p>
                A dedicated section for agricultural weather information
                and farming conditions.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">💰</div>
            <h3>Crop Market</h3>
            <p>
                Explore crop prices and market information.
            </p>
            <a href="market.php" class="view-all">Explore Market →</a>
        </div>

        <div class="feature-card">
            <div class="feature-icon">👨‍🌾</div>
            <h3>Farmer Community</h3>
            <p>
                Create an account and access your personal farmer dashboard.
            </p>
        </div>

    </div>

</section>

<!-- CALL TO ACTION -->

<section class="cta-section">

    <h2>Join Agrofarmer Ethiopia Today!</h2>

    <p>
        Become part of a growing agricultural community.
        Create your farmer account and explore our platform.
    </p>

    <a href="farmer/register.php"
       class="btn btn-outline"
       style="background:white;">
        Register Now
    </a>

    <a href="farmer/login.php" class="btn btn-primary">
        Login
    </a>

</section>

<!-- CONTACT FORM -->

<section class="section contact-section" id="contact">

    <div class="section-heading">

        <h2>Contact Us</h2>

        <p>
            Have questions or suggestions? We would love to hear from you.
            Send us a message using the form below.
        </p>

    </div>

    <div class="contact-container">

        <?php if ($contact_success !== ""): ?>

            <div class="contact-alert contact-success">
                <?= htmlspecialchars($contact_success, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>

        <?php if ($contact_error !== ""): ?>

            <div class="contact-alert contact-error">
                <?= htmlspecialchars($contact_error, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>

        <form action="#contact" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["contact_csrf_token"], ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="full_name">Your Full Name *</label>

            <input
                type="text"
                id="full_name"
                name="full_name"
                placeholder="Enter your full name"
                maxlength="150"
                required
                value="<?= htmlspecialchars($_POST["full_name"] ?? "", ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="email">Email Address *</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email address"
                maxlength="150"
                required
                value="<?= htmlspecialchars($_POST["email"] ?? "", ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="subject">Subject</label>

            <input
                type="text"
                id="subject"
                name="subject"
                placeholder="Enter message subject"
                maxlength="200"
                value="<?= htmlspecialchars($_POST["subject"] ?? "", ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="message">Your Message *</label>

            <textarea
                id="message"
                name="message"
                placeholder="Write your message here..."
                maxlength="5000"
                required
            ><?= htmlspecialchars($_POST["message"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>

            <button
                type="submit"
                name="send_message"
                value="1"
                class="btn btn-primary"
            >
                Send Message ✉️
            </button>

        </form>

        <p style="margin-top:25px; color:#69756c;">
            You can also contact us by email:
            <strong>info@agrofarmerethiopia.com</strong>
        </p>

    </div>

</section>

<!-- FOOTER -->

<footer class="footer">

    <h3>Agrofarmer Ethiopia</h3>

    <p>
        Empowering Ethiopian Farmers Through Digital Agriculture.
    </p>

    <p>
        &copy; <?= date("Y") ?> Agrofarmer Ethiopia.
        All Rights Reserved.
    </p>

</footer>

<!-- MOBILE NAVIGATION -->

<script>

    const menuToggle = document.getElementById("menuToggle");
    const navigation = document.getElementById("navigation");

    menuToggle.addEventListener("click", function () {

        navigation.classList.toggle("show");

        const isOpen = navigation.classList.contains("show");

        menuToggle.setAttribute("aria-expanded", isOpen);

        menuToggle.setAttribute(
            "aria-label",
            isOpen ? "Close navigation" : "Open navigation"
        );

    });

    document.querySelectorAll("#navigation a").forEach(function (link) {

        link.addEventListener("click", function () {

            navigation.classList.remove("show");
            menuToggle.setAttribute("aria-expanded", "false");

        });

    });

</script>

</body>
</html>

<?php
$conn->close();
?>
