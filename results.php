<?php
session_start();
include 'config.php';

if (!isset($_SESSION['voter_id'])) {
    header("Location: login.php");
    exit();
}

// Get all candidates with vote counts
$sql = "SELECT * FROM candidates ORDER BY position, votes DESC";
$result = $conn->query($sql);
$candidates = [];
while ($row = $result->fetch_assoc()) {
    $candidates[$row['position']][] = $row;
}

// Get total voters and voters who have voted
$total_voters = $conn->query("SELECT COUNT(*) FROM voters")->fetch_row()[0];
$voted_voters = $conn->query("SELECT COUNT(*) FROM voters WHERE voted = TRUE")->fetch_row()[0];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Voting Results</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .position { margin-bottom: 30px; border-bottom: 1px solid #ddd; padding-bottom: 20px; }
        .candidates { margin-top: 15px; }
        .candidate { display: flex; align-items: center; margin-bottom: 10px; padding: 10px; background-color: #f9f9f9; }
        .candidate img { width: 60px; height: 60px; object-fit: cover; border-radius: 50%; margin-right: 15px; }
        .vote-bar { height: 20px; background-color: #4CAF50; margin-left: 15px; }
        .vote-count { margin-left: 10px; font-weight: bold; }
        .stats { background-color: #f0f0f0; padding: 15px; margin-bottom: 20px; }
        .logout { float: right; }
    </style>
</head>
<body>
    <h2>Voting Results <a href="logout.php" class="logout">Logout</a></h2>
    
    <div class="stats">
        <h3>Voting Statistics</h3>
        <p>Total Voters: <?php echo $total_voters; ?></p>
        <p>Voters Who Have Voted: <?php echo $voted_voters; ?> (<?php echo round(($voted_voters/$total_voters)*100, 2); ?>%)</p>
    </div>
    
    <?php foreach ($candidates as $position => $position_candidates): ?>
    <div class="position">
        <h3><?php echo htmlspecialchars($position); ?></h3>
        <div class="candidates">
            <?php 
            // Find the maximum votes in this position to scale the bars
            $max_votes = max(array_column($position_candidates, 'votes'));
            foreach ($position_candidates as $candidate): 
            ?>
            <div class="candidate">
                <?php if ($candidate['photo']): ?>
                <img src="candidate_photos/<?php echo htmlspecialchars($candidate['photo']); ?>" alt="<?php echo htmlspecialchars($candidate['name']); ?>">
                <?php else: ?>
                <div style="width: 60px; height: 60px; background-color: #ddd;"></div>
                <?php endif; ?>
                <span><?php echo htmlspecialchars($candidate['name']); ?></span>
                <div class="vote-bar" style="width: <?php echo $max_votes > 0 ? ($candidate['votes']/$max_votes)*300 : 0; ?>px;"></div>
                <span class="vote-count"><?php echo $candidate['votes']; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php if (!$_SESSION['voted']): ?>
    <p><a href="dashboard.php">Go back to voting</a></p>
    <?php endif; ?>
</body>
</html>