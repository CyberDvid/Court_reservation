<?php
session_start();
include 'config.php';

// ✅ Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ✅ Session values used for autofill (Adjust if different)
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? '';
$contact = $_SESSION['contact'] ?? '';

// ✅ If form is submitted (Join Event logic)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_id'])) {
    $event_id = $_POST['event_id'];
    $category = $_POST['category'];

    // ✅ Check if already joined
    $check = $conn->prepare("SELECT id FROM event_participants WHERE event_id = ? AND user_id = ?");
    $check->bind_param("ii", $event_id, $user_id);
    $check->execute();
    $check_result = $check->get_result();

if ($check_result->num_rows === 0) {
    $contact_number = $_POST['contact_number'] ?? '';
    $play_type = $_POST['play_type'] ?? 'single';
    $team_name = ($play_type === 'doubles') ? ($_POST['team_name'] ?? '') : '';

    // ✅ Insert participant with all details
    $insert = $conn->prepare("
        INSERT INTO event_participants 
        (event_id, user_id, category, contact_number, play_type, team_name, status)
        VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ");
    $insert->bind_param("iissss", $event_id, $user_id, $category, $contact_number, $play_type, $team_name);
    $insert->execute();
}

    // ✅ Refresh page to update button state
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// ✅ Fetch events
$sql = "SELECT * FROM events ORDER BY event_date ASC";
$result = $conn->query($sql);

// ✅ Fetch events user already joined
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
        body {
            font-family: Arial, sans-serif;
            background: url('1.png');
            background-size: cover;
            padding: 0;
            margin: 0;
        }

        .page-header {
            background-color: #007D14;
            padding: 15px 0;
            text-align: center;
            font-weight: bold;
        }

        .page-header h2 {
            margin: 0;
            color: white;
            font-size: 22px;
            letter-spacing: 1px;
        }

        table {
            width: 90%;
            margin: 30px auto;
            border-collapse: collapse;
            background: rgba(255,255,255,0.9);
            border-radius: 10px;
            overflow: hidden;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #007D14;
            color: white;
            text-transform: uppercase;
        }

        button, select {
            background: #007D14;
            color: white;
            border: none;
            padding: 8px 12px;
            cursor: pointer;
            border-radius: 4px;
        }

        button:disabled {
            background: gray;
            cursor: not-allowed;
        }

        button:hover:not(:disabled) { background: #005a0a; }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            left: 0; top: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.6);
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .modal-content {
            background: white;
            padding: 25px;
            border-radius: 6px;
            width: 350px;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
        }

        .modal-content h3 {
            margin-bottom: 20px;
            color: #007D14;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .modal-content input, 
        .modal-content select {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }

        /* Update select styles in modal */
        .modal-content select {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
            background: white;    /* Change from green to white */
            color: #333;         /* Change text color to dark */
        }

        /* Update radio button and form group styles */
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
        }
    </style>
</head>
<body>

<div class="page-header">
    <h2>BADMINTON EVENTS</h2>
</div>

<table>
    <thead>
        <tr>
            <th>Event</th>
            <th>Date</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Type</th>
            <th>Description</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while($event = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($event['name']) ?></td>
                    <td><?= date('M d, Y', strtotime($event['event_date'])) ?></td>
                    <td><?= date('h:i A', strtotime($event['start_time'])) ?></td>
                    <td><?= date('h:i A', strtotime($event['end_time'])) ?></td>
                    <td><?= htmlspecialchars($event['type']) ?></td>
                    <td><?= htmlspecialchars($event['description']) ?></td>
                    <td>
                        <?php if (in_array($event['id'], $joined_events)): ?>
                            <button disabled>Joined</button>
                        <?php else: ?>
                            <button onclick="openModal(<?= $event['id'] ?>, '<?= htmlspecialchars(addslashes($event['name'])) ?>')">Join</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="7" style="text-align:center;">No upcoming events.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<!-- MODAL -->
<div id="joinModal" class="modal">
    <div class="modal-content">
        <h3 id="modalTitle">Join Event</h3>
        <form method="POST">
            <input type="hidden" name="event_id" id="event_id">
            
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?= htmlspecialchars($username) ?>">
            </div>

            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contact_number" value="<?= htmlspecialchars($contact) ?>">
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
                <button type="submit">Submit</button>
                <button type="button" onclick="closeModal()" style="background:#ccc;">Cancel</button>
            </div>
        </form>
    </div>
</div>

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
