<?php
require_once 'auth.php';

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .landing-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0066cc;
            padding: 20px;
        }
        
        .landing-card {
            background: #ffffff;
            padding: 40px;
            border: 3px solid #004499;
            text-align: center;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        .landing-card h1 {
            color: #333;
            margin-bottom: 20px;
            font-size: 2.5rem;
            font-weight: 700;
        }
        
        .landing-card p {
            color: #666;
            margin-bottom: 40px;
            font-size: 1.1rem;
            line-height: 1.6;
        }
        
        .landing-actions {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .btn-landing {
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .btn-primary {
            background: #0066cc;
            color: white;
            border: 2px solid #004499;
        }
        
        .btn-secondary {
            background: #ffffff;
            color: #0066cc;
            border: 2px solid #0066cc;
        }
        
        .btn-primary:hover {
            background: #004499;
        }
        
        .btn-secondary:hover {
            background: #f0f8ff;
        }
        
        .features {
            margin-top: 40px;
            text-align: left;
        }
        
        .features h3 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .feature-list {
            list-style: none;
            padding: 0;
        }
        
        .feature-list li {
            padding: 8px 0;
            color: #666;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .feature-list li::before {
            content: "✓";
            color: #0066cc;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        @media (max-width: 600px) {
            .landing-card {
                padding: 30px;
            }
            
            .landing-card h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="landing-container">
        <div class="landing-card">
            <h1><?php echo APP_NAME; ?></h1>
            <p>Streamline your employee attendance tracking with our modern, secure, and user-friendly system.</p>
            
            <div class="landing-actions">
                <a href="login.php" class="btn-landing btn-primary">Sign In</a>
                <a href="signup.php" class="btn-landing btn-secondary">Create Account</a>
            </div>
            
            <div class="features">
                <h3>Features</h3>
                <ul class="feature-list">
                    <li>Secure user authentication</li>
                    <li>Real-time check-in/check-out</li>
                    <li>Comprehensive attendance reports</li>
                    <li>Admin dashboard for management</li>
                    <li>Mobile-responsive design</li>
                    <li>Role-based access control</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>

