<?php
session_start();
// Redirect to login if the user is not authenticated.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'db_connect.php';

$user_id = $_SESSION['user_id'];

// --- 1. Fetch user details for the navigation header ---
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// --- 2. Fetch all active FAQs from the database ---
$faqs = [];
$sql = "SELECT question, answer FROM faqs WHERE is_active = 1 ORDER BY sort_order";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $faqs[] = $row;
    }
}
$conn->close();

// Prepare user initial for the profile icon.
$profile_initial = strtoupper(substr($user['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - KindBite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }

        /* Navigation */
        nav {
            background: white;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
        }
        
        .profile-area { position: relative; }
        
        .profile-icon {
            width: 45px; height: 45px; border-radius: 50%;
            background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: white; cursor: pointer;
        }

        .profile-dropdown {
            display: none; position: absolute; top: 60px; right: 0;
            background: white; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 220px; overflow: hidden; z-index: 1001;
        }
        
        .profile-dropdown.active { display: block; }

        .dropdown-header { padding: 15px 20px; border-bottom: 1px solid #eee; }
        .dropdown-header h4, .dropdown-header p { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .profile-dropdown a { display: flex; align-items: center; gap: 10px; padding: 12px 20px; text-decoration: none; color: #333; font-size: 15px; }
        .profile-dropdown a:hover { background-color: #f5f5f5; }
        .logout-link { border-top: 1px solid #eee; }
        
        /* Main Content */
        main {
            padding: 120px 40px 40px;
            max-width: 900px;
            margin: 0 auto;
        }

        .faq-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.05);
            padding: 40px;
        }
        
        .faq-card h1 {
            font-size: 28px;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 700;
        }
        
        .faq-item {
            border-bottom: 1px solid #eee;
        }
        
        .faq-question {
            padding: 20px 0;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .faq-question h3 {
            font-size: 18px;
            font-weight: 600;
        }
        
        .faq-question span {
            font-size: 24px;
            color: #FF6B6B;
            transition: transform 0.3s ease;
        }

        .faq-item.active .faq-question span {
             transform: rotate(45deg);
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-in-out;
        }
        
        .faq-answer p {
            padding-bottom: 20px;
            line-height: 1.6;
            color: #555;
        }
        
        .faq-item.active .faq-answer {
            max-height: 200px; /* Adjust as needed */
        }
    </style>
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">🍽️ KindBite</a>
            <div class="profile-area">
                <div class="profile-icon" id="profileIcon"><?php echo htmlspecialchars($profile_initial); ?></div>
                <div class="profile-dropdown" id="profileDropdown">
                    <div class="dropdown-header">
                        <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    <a href="profile.php"><span>👤</span> Profile</a>
                    <a href="edit-profile.php"><span>✏️</span> Edit Profile</a>
                    <a href="settings.php"><span>⚙️</span> Settings</a>
                    <a href="logout.php" class="logout-link"><span>🚪</span> Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <main>
        <div class="faq-card">
            <h1>Frequently Asked Questions</h1>
            
            <?php if (!empty($faqs)): ?>
                <?php foreach ($faqs as $faq): ?>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3><?php echo htmlspecialchars($faq['question']); ?></h3>
                            <span>+</span>
                        </div>
                        <div class="faq-answer">
                            <p><?php echo htmlspecialchars($faq['answer']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No questions found.</p>
            <?php endif; ?>

        </div>
    </main>

    <script>
        const profileIcon = document.getElementById('profileIcon');
        const profileDropdown = document.getElementById('profileDropdown');

        profileIcon.addEventListener('click', (event) => {
            profileDropdown.classList.toggle('active');
            event.stopPropagation();
        });

        window.addEventListener('click', (event) => {
            if (profileDropdown && !profileDropdown.contains(event.target) && !profileIcon.contains(event.target)) {
                profileDropdown.classList.remove('active');
            }
        });
        
        const faqItems = document.querySelectorAll('.faq-item');
        faqItems.forEach(item => {
            const question = item.querySelector('.faq-question');
            question.addEventListener('click', () => {
                // Close other open items
                faqItems.forEach(otherItem => {
                    if (otherItem !== item && otherItem.classList.contains('active')) {
                        otherItem.classList.remove('active');
                    }
                });
                // Toggle the clicked item
                item.classList.toggle('active');
            });
        });
    </script>
</body>
</html>
