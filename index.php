
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CCIS-EBIS | Equipment Borrowing and Inventory System</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #fff8f0;
    color: #333;
    min-height: 100vh;
}

header {
    background: #a3440c;
    color: white;
    padding: 22px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    letter-spacing: 1px;
}

.logo span {
    color: #ffd5ae;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 22px;
    font-weight: bold;
}

nav a:hover {
    color: #ffd5ae;
}

.hero {
    max-width: 1200px;
    margin: 65px auto;
    padding: 35px 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 40px;
    flex-wrap: wrap;
}

.hero-content {
    flex: 1 1 400px;
}

.tagline {
    display: inline-block;
    background: #f8e5d5;
    color: #a3440c;
    padding: 9px 16px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 22px;
}

h1 {
    color: #8d390b;
    font-size: clamp(32px, 5vw, 48px);
    line-height: 1.2;
    margin-bottom: 20px;
}

.hero-content p {
    font-size: 17px;
    line-height: 1.8;
    color: #666;
    margin-bottom: 30px;
}

.primary-btn {
    display: inline-block;
    background: #a3440c;
    color: white;
    padding: 15px 27px;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    transition: 0.3s;
}

.primary-btn:hover {
    background: #7d3308;
    transform: translateY(-2px);
}

.hero-card {
    flex: 1 1 300px;
    max-width: 450px;
    background: white;
    padding: 45px 30px;
    border-radius: 20px;
    text-align: center;
    border: 1px solid #eaded2;
    box-shadow: 0 12px 35px rgba(80, 45, 20, 0.08);
}

.hero-icon {
    font-size: 75px;
    margin-bottom: 20px;
}

.hero-card h2 {
    color: #a3440c;
    margin-bottom: 15px;
}

.hero-card p {
    color: #777;
    line-height: 1.7;
}

.features {
    max-width: 1200px;
    margin: 0 auto 65px;
    padding: 0 25px;
}

.features h2 {
    text-align: center;
    color: #8d390b;
    margin-bottom: 30px;
    font-size: 28px;
}

.feature-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 22px;
}

.feature {
    background: white;
    padding: 28px;
    border-radius: 14px;
    border: 1px solid #eaded2;
    text-align: center;
}

.feature-icon {
    font-size: 35px;
    margin-bottom: 15px;
}

.feature h3 {
    color: #a3440c;
    margin-bottom: 12px;
}

.feature p {
    color: #777;
    line-height: 1.6;
    font-size: 14px;
}

footer {
    background: #793309;
    color: white;
    padding: 25px;
    text-align: center;
    font-size: 13px;
    line-height: 1.8;
}

@media (max-width: 600px) {
    header {
        flex-direction: column;
        text-align: center;
    }

    nav a {
        margin: 0 8px;
    }

    .hero {
        margin-top: 30px;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">CCIS-<span>EBIS</span></div>

    <nav>
        <a href="index.php">Home</a>
        <a href="dashboard.php">Student Portal</a>
    </nav>
</header>

<section class="hero">

    <div class="hero-content">

        <span class="tagline">
            CCIS EQUIPMENT MANAGEMENT
        </span>

        <h1>
            EQUIPMENT BORROWING AND INVENTORY SYSTEM
        </h1>

        <p>
            Welcome to CCIS-EBIS! Your centralized platform
            for managing equipment borrowing requests and
            keeping track of available equipment inventory.
        </p>

        <a href="dashboard.php" class="primary-btn">
            Go to Student Portal →
        </a>

    </div>

    <div class="hero-card">

        <div class="hero-icon">📦</div>

        <h2>Welcome to CCIS-EBIS</h2>

        <p>
            Making equipment borrowing and inventory
            management more organized, accessible,
            and efficient.
        </p>

    </div>

</section>

<section class="features">

    <h2>Our System Features</h2>

    <div class="feature-grid">

        <div class="feature">
            <div class="feature-icon">📝</div>
            <h3>Borrow Equipment</h3>
            <p>
                Submit equipment borrowing requests
                through the student portal.
            </p>
        </div>

        <div class="feature">
            <div class="feature-icon">📋</div>
            <h3>Track Requests</h3>
            <p>
                Monitor the status of your borrowing
                requests and returns.
            </p>
        </div>

        <div class="feature">
            <div class="feature-icon">📦</div>
            <h3>Inventory Management</h3>
            <p>
                Support organized equipment inventory
                monitoring and management.
            </p>
        </div>

    </div>

</section>

<footer>
    <p><strong>CCIS-EBIS</strong></p>
    <p>Equipment Borrowing and Inventory System</p>
    <p>© 2026 CCIS. All Rights Reserved.</p>
</footer>

</body>
</html>
