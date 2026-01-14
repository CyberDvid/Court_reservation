<?php
session_start();
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? '';
$contact = $_SESSION['contact'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_id'])) {
    $event_id = $_POST['event_id'];
    $category = $_POST['category'];

    $check = $conn->prepare("SELECT id FROM event_participants WHERE event_id = ? AND user_id = ?");
    $check->bind_param("ii", $event_id, $user_id);
    $check->execute();
    $check_result = $check->get_result();

if ($check_result->num_rows === 0) {
    $contact_number = $_POST['contact_number'] ?? '';
    $play_type = $_POST['play_type'] ?? 'single';
    $team_name = ($play_type === 'doubles') ? ($_POST['team_name'] ?? '') : '';
    $insert = $conn->prepare("
        INSERT INTO event_participants 
        (event_id, user_id, category, contact_number, play_type, team_name, status)
        VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ");
    $insert->bind_param("iissss", $event_id, $user_id, $category, $contact_number, $play_type, $team_name);
    $insert->execute();
}

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$sql = "SELECT * FROM events ORDER BY event_date ASC";
$result = $conn->query($sql);

$joined_events = [];
$joined_check = $conn->prepare("SELECT event_id FROM event_participants WHERE user_id = ?");
$joined_check->bind_param("i", $user_id);
$joined_check->execute();
$joined_res = $joined_check->get_result();
while ($row = $joined_res->fetch_assoc()) {
    $joined_events[] = $row['event_id'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Events - Badminton Court</title>
    <style>
        :root {
            --primary: #007D14;
            --primary-dark: #005a0a;
            --secondary: #FF6600;
            --bg: #0A1F1C;
            --card-bg: rgba(255,255,255,0.95);
            --text: #333;
            --shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: 20px;
        }

        .header {
            background: var(--primary);
            color: white;
            padding: 15px;
            text-align: center;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .event-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .event-card h3 {
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 20px;
        }

        .event-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 14px;
            color: #555;
        }

        .event-meta span {
            display: block;
            margin-bottom: 5px;
        }

        .event-desc {
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
        }

        .join-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            width: 100%;
            transition: all 0.3s;
        }

        .join-btn:hover:not(:disabled) {
            background: var(--primary-dark);
        }

        .join-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.6);
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .modal-content {
            background: white;
            padding: 25px;
            border-radius: 10px;
            width: 350px;
            max-width: 90%;
            box-shadow: 0 0 15px rgba(0,0,0,0.3);
        }

        .modal-content h3 {
            color: var(--primary);
            margin-bottom: 20px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }

        .modal-content input,
        .modal-content select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }

        .radio-group {
            display: flex;
            gap: 20px;
            margin: 10px 0;
        }

        .radio-group label {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            font-weight: normal;
        }

        .radio-group input[type="radio"] {
            width: auto;
            margin: 0;
            padding: 0;
        }

        .type-section {
            margin-bottom: 20px;
        }

        .type-section > label {
            display: block;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }

        .team-name-group {
            display: none;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .team-name-group.show {
            display: block;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .modal-buttons button {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .submit-btn {
            background: var(--primary);
            color: white;
        }

        .cancel-btn {
            background: #ccc;
        }

        @media (max-width: 768px) {
            .events-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <h2>EVENTS</h2>
</div>

<div class="events-grid">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while($event = $result->fetch_assoc()): ?>
            <div class="event-card">
                <h3><?= htmlspecialchars($event['name']) ?></h3>
                <div class="event-meta">
                    <span><i class="fas fa-calendar-day"></i> <?= date('M d, Y', strtotime($event['event_date'])) ?></span>
                    <span><i class="fas fa-clock"></i> <?= date('h:i A', strtotime($event['start_time'])) ?> - <?= date('h:i A', strtotime($event['end_time'])) ?></span>
                </div>
                <div class="event-meta">
                    <span><i class="fas fa-tag"></i> <?= htmlspecialchars($event['type']) ?></span>
                </div>
                <div class="event-desc">
                    <?= htmlspecialchars($event['description']) ?>
                </div>
                <button class="join-btn" 
                    <?= in_array($event['id'], $joined_events) ? 'disabled' : '' ?>
                    onclick="openModal(<?= $event['id'] ?>, '<?= htmlspecialchars(addslashes($event['name'])) ?>')">
                    <?= in_array($event['id'], $joined_events) ? 'Joined' : 'Join Event' ?>
                </button>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="event-card">
            <h3>No Events Found</h3>
            <p>There are no upcoming events at this time.</p>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL -->
<div id="joinModal" class="modal">
    <div class="modal-content">
        <h3 id="modalTitle">Join Event</h3>
        <form method="POST">
            <input type="hidden" name="event_id" id="event_id">
            
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" readonly>
            </div>

            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contact_number" value="<?= htmlspecialchars($contact) ?>" required>
            </div>

            <div class="form-group">
                <label>Category</label>
                <select name="category" required>
                    <option value="">Select Category</option>
                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>
                </select>
            </div>

            <div class="type-section">
                <label>Enter Type:</label>
                <div class="radio-group">
                    <label>
                        <input type="radio" name="play_type" value="single" onchange="toggleTeamName()" checked>
                        Single
                    </label>
                    <label>
                        <input type="radio" name="play_type" value="doubles" onchange="toggleTeamName()">
                        Doubles
                    </label>
                </div>
            </div>

            <div class="team-name-group" id="teamNameGroup">
                <div class="form-group">
                    <label>Team Name</label>
                    <input type="text" name="team_name" placeholder="Enter team name">
                </div>
            </div>

            <div class="modal-buttons">
                <button type="submit" class="submit-btn">Submit</button>
                <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>

<script>
function openModal(eventId, eventName) {
    document.getElementById('event_id').value = eventId;
    document.getElementById('modalTitle').innerText = "Joining: " + eventName;
    document.getElementById('joinModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('joinModal').style.display = 'none';
}

function toggleTeamName() {
    const teamNameGroup = document.getElementById('teamNameGroup');
    const playType = document.querySelector('input[name="play_type"]:checked').value;
    
    if (playType === 'doubles') {
        teamNameGroup.classList.add('show');
    } else {
        teamNameGroup.classList.remove('show');
    }
}
</script>

</body>
</html>