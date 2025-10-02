<?php
require_once 'auth.php';

// Require login
$auth->requireLogin();

$user = $auth->getCurrentUser();
$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'checkin') {
        // Check if already checked in today
        $stmt = $pdo->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = CURDATE()");
        $stmt->execute([$user['employee_id']]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            $message = 'You have already checked in today. Use checkout to record your time out.';
        } else {
            // Record check-in
            $stmt = $pdo->prepare("
                INSERT INTO attendance (employee_id, date, time_in, status) 
                VALUES (?, CURDATE(), CURTIME(), 'Present')
            ");
            $stmt->execute([$user['employee_id']]);
            $message = 'Check-in recorded successfully!';
        }
    } elseif ($action === 'checkout') {
        // Check if checked in today
        $stmt = $pdo->prepare("SELECT id, time_in FROM attendance WHERE employee_id = ? AND date = CURDATE()");
        $stmt->execute([$user['employee_id']]);
        $existing = $stmt->fetch();
        
        if (!$existing) {
            $message = 'You need to check in first before checking out.';
        } elseif ($existing['time_in'] === null) {
            $message = 'You need to check in first before checking out.';
        } else {
            // Record check-out
            $stmt = $pdo->prepare("
                UPDATE attendance 
                SET time_out = CURTIME(), updated_at = CURRENT_TIMESTAMP
                WHERE employee_id = ? AND date = CURDATE()
            ");
            $stmt->execute([$user['employee_id']]);
            $message = 'Check-out recorded successfully!';
        }
    }
}

// Get today's attendance record
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = CURDATE()");
$stmt->execute([$user['employee_id']]);
$today_record = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Check In/Out</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .checkin-container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .status-card {
            background: white;
            padding: 30px;
            border: 2px solid #0066cc;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .status-card h2 {
            color: #333;
            margin-bottom: 20px;
        }
        
        .current-time {
            font-size: 2rem;
            font-weight: bold;
            color: #0066cc;
            margin-bottom: 20px;
        }
        
        .current-date {
            color: #666;
            margin-bottom: 30px;
        }
        
        .attendance-status {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .attendance-status.checked-in {
            background-color: #ffffff;
            color: #0066cc;
            border: 1px solid #0066cc;
        }
        
        .attendance-status.not-checked-in {
            background-color: #f0f8ff;
            color: #004499;
            border: 1px solid #0066cc;
        }
        
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 30px;
        }
        
        .btn-checkin {
            padding: 20px;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .btn-checkin-in {
            background: #0066cc;
            color: white;
            border: 2px solid #004499;
        }
        
        .btn-checkin-out {
            background: #004499;
            color: white;
            border: 2px solid #003366;
        }
        
        .btn-checkin:hover {
            opacity: 0.8;
        }
        
        .btn-checkin:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .time-display {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }
        
        .time-display strong {
            color: #333;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #0066cc;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 600px) {
            .action-buttons {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1><?php echo APP_NAME; ?></h1>
            <nav>
                <?php if ($auth->isAdmin()): ?>
                    <a href="admin_dashboard.php">Admin Dashboard</a>
                <?php else: ?>
                    <a href="dashboard.php">Dashboard</a>
                    <a href="attendance_form.php" class="active">Check In/Out</a>
                    <a href="my_attendance.php">My Attendance</a>
                <?php endif; ?>
            </nav>
        </header>

        <main>
            <div class="checkin-container">
                <a href="<?php echo $auth->isAdmin() ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="back-link">← Back</a>
                
                <div class="status-card">
                    <h2>Employee Check In/Out</h2>
                    <div class="current-time" id="currentTime"></div>
                    <div class="current-date" id="currentDate"></div>
                    
                    <?php if ($message): ?>
                        <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : 'success'; ?>">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="attendance-status <?php echo $today_record && $today_record['time_in'] ? 'checked-in' : 'not-checked-in'; ?>">
                        <?php if ($today_record && $today_record['time_in']): ?>
                            <h3>✅ Checked In</h3>
                            <div class="time-display">
                                <strong>Time In:</strong> <?php echo date('h:i A', strtotime($today_record['time_in'])); ?>
                                <?php if ($today_record['time_out']): ?>
                                    <br><strong>Time Out:</strong> <?php echo date('h:i A', strtotime($today_record['time_out'])); ?>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <h3>❌ Not Checked In</h3>
                            <p>You haven't checked in today yet.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="action-buttons">
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="action" value="checkin">
                            <button type="submit" class="btn-checkin btn-checkin-in" 
                                    <?php echo ($today_record && $today_record['time_in']) ? 'disabled' : ''; ?>>
                                Check In
                            </button>
                        </form>
                        
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="action" value="checkout">
                            <button type="submit" class="btn-checkin btn-checkin-out"
                                    <?php echo (!$today_record || !$today_record['time_in'] || $today_record['time_out']) ? 'disabled' : ''; ?>>
                                Check Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: true, 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit' 
            });
            const dateString = now.toLocaleDateString('en-US', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            
            document.getElementById('currentTime').textContent = timeString;
            document.getElementById('currentDate').textContent = dateString;
        }
        
        // Update time immediately and then every second
        updateTime();
        setInterval(updateTime, 1000);
    </script>
</body>
</html>
