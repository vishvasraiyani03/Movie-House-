<?php
include "config/database.php";
$plans_query = mysqli_query($conn, "SELECT * FROM subscription_plans ORDER BY duration_days ASC");
$all_plans = [];
while($p = mysqli_fetch_assoc($plans_query)) {
    $p['features_list'] = json_decode($p['features'], true) ?? [];
    $all_plans[] = $p;
}

foreach($all_plans as $plan) {
    echo "Plan ID: " . $plan['id'] . "\n";
    echo "Features:\n";
    foreach($plan['features_list'] as $feat) {
        echo "- " . htmlspecialchars($feat) . "\n";
    }
    echo "HTML:\n";
    echo '<ul class="mb-0 ps-3 small text-muted">';
    foreach($plan['features_list'] as $feat) {
        echo '<li>'.htmlspecialchars($feat).'</li>';
    }
    echo "</ul>\n\n";
}
?>
