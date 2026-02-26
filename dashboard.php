<?php
session_start();
include 'config.php';

if (!isset($_SESSION['voter_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['voted']) {
    header("Location: results.php");
    exit();
}

// Get all candidates grouped by position
$sql = "SELECT * FROM candidates ORDER BY position, name";
$result = $conn->query($sql);
$candidates = [];
while ($row = $result->fetch_assoc()) {
    $candidates[$row['position']][] = $row;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $voter_id = $_SESSION['voter_id'];
    
    foreach ($_POST as $key => $candidate_id) {
        if (strpos($key, 'vote_') === 0) {
            // Record the vote
            $sql = "INSERT INTO votes (voter_id, candidate_id) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $voter_id, $candidate_id);
            $stmt->execute();
            
            // Update candidate vote count
            $sql = "UPDATE candidates SET votes = votes + 1 WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $candidate_id);
            $stmt->execute();
        }
    }
    
    // Mark voter as voted
    $sql = "UPDATE voters SET voted = TRUE WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $voter_id);
    $stmt->execute();
    
    $_SESSION['voted'] = true;
    header("Location: results.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Voting Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .position { margin-bottom: 30px; border-bottom: 1px solid #ddd; padding-bottom: 20px; }
        .candidates { display: flex; flex-wrap: wrap; gap: 20px; margin-top: 15px; }
        .candidate { border: 1px solid #ddd; padding: 15px; width: 200px; text-align: center; }
        .candidate img { width: 100px; height: 100px; object-fit: cover; border-radius: 50%; }
        button { padding: 10px 15px; background-color: #4CAF50; color: white; border: none; cursor: pointer; }
        button:hover { background-color: #45a049; }
        .logout { float: right; }
    </style>
</head>
<body>
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['voter_name']); ?>! <a href="logout.php" class="logout">Logout</a></h2>
    <h3>Cast Your Vote</h3>
    
    <form method="post" action="">
        <?php foreach ($candidates as $position => $position_candidates): ?>
        <div class="position">
            <h4><?php echo htmlspecialchars($position); ?></h4>
            <p>Select one candidate:</p>
            <div class="candidates">
                <?php foreach ($position_candidates as $candidate): ?>
                <div class="candidate">
                    <?php if ($candidate['photo']): ?>
                    <img src="candidate_photos/<?php echo htmlspecialchars($candidate['photo']); ?>" alt="<?php echo htmlspecialchars($candidate['name']); ?>">
                    <?php else: ?>
                    <div style="width: 100px; height: 100px; background-color: #ddd; margin: 0 auto;"></div>
                    <?php endif; ?>
                    <h4><?php echo htmlspecialchars($candidate['name']); ?></h4>
                    <input type="radio" name="vote_<?php echo htmlspecialchars($position); ?>" value="<?php echo $candidate['id']; ?>" required>
                    <label>Vote</label>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <button type="submit">Submit Votes</button>
    </form>
</body>
</html>