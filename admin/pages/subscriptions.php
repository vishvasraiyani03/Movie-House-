<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/subscription_helper.php';

$message = "";

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'create_plan' || $action === 'edit_plan') {
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $price = (float)$_POST['price'];
            $duration_days = (int)$_POST['duration_days'];
            
            // Process features textarea into JSON array
            $features_raw = explode("\n", str_replace("\r", "", trim($_POST['features'])));
            $features = array_filter(array_map('trim', $features_raw));
            $features_json = mysqli_real_escape_string($conn, json_encode(array_values($features)));
            
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if ($action === 'create_plan') {
                $sql = "INSERT INTO subscription_plans (name, price, duration_days, features, is_active) 
                        VALUES ('$name', $price, $duration_days, '$features_json', $is_active)";
                if (mysqli_query($conn, $sql)) {
                    $message = "<div class='alert alert-success'>Plan created successfully.</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Error creating plan.</div>";
                }
            } else if ($action === 'edit_plan') {
                $plan_id = (int)$_POST['plan_id'];
                $sql = "UPDATE subscription_plans SET name='$name', price=$price, duration_days=$duration_days, 
                        features='$features_json', is_active=$is_active WHERE id=$plan_id";
                if (mysqli_query($conn, $sql)) {
                    $message = "<div class='alert alert-success'>Plan updated successfully.</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Error updating plan.</div>";
                }
            }
        } else if ($action === 'assign_plan') {
            $user_id = (int)$_POST['user_id'];
            $plan_id = (int)$_POST['plan_id'];
            $custom_end_date = !empty($_POST['custom_end_date']) ? mysqli_real_escape_string($conn, $_POST['custom_end_date']) : null;
            
            $admin_id = $_SESSION['user_id'];
            
            $overridden_features_json = null;
            if (!empty($_POST['custom_features'])) {
                $feat_raw = explode("\n", str_replace("\r", "", trim($_POST['custom_features'])));
                $feat = array_filter(array_map('trim', $feat_raw));
                if (count($feat) > 0) {
                    $overridden_features_json = json_encode(array_values($feat));
                }
            }
            
            $res = assignOrReplaceSubscription($conn, $user_id, $plan_id, $admin_id, $custom_end_date, $overridden_features_json);
            if ($res === true) {
                $message = "<div class='alert alert-success'>Subscription successfully assigned/replaced.</div>";
            } else {
                $message = "<div class='alert alert-danger'>Error assigning subscription: $res</div>";
            }
        }
    }
}

// Fetch all plans
$plans_query = mysqli_query($conn, "SELECT * FROM subscription_plans ORDER BY duration_days ASC");
$all_plans = [];
while($p = mysqli_fetch_assoc($plans_query)) {
    $p['features_list'] = json_decode($p['features'], true) ?? [];
    $all_plans[] = $p;
}

// Fetch all users with their active subscription if any
$users_query = mysqli_query($conn, "
    SELECT u.id, u.name as username, u.email, 
           us.id as sub_id, us.plan_id, us.end_date, us.status, p.name as plan_name
    FROM users u
    LEFT JOIN user_subscriptions us ON u.id = us.user_id AND us.status = 'active' AND us.end_date > NOW()
    LEFT JOIN subscription_plans p ON us.plan_id = p.id
    ORDER BY u.id DESC
");
$all_users = [];
while($u = mysqli_fetch_assoc($users_query)) {
    $all_users[] = $u;
}
?>

<?php include __DIR__ . '/../layouts/navbar.php'; ?>

<div class="container mt-5">
    <h2 class="mb-4 fw-bold">Subscription Management <span class="text-warning">Admin</span></h2>
    <?php echo $message; ?>

    <ul class="nav nav-tabs mb-4 border-secondary" id="adminTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active text-light bg-dark border-secondary" id="plans-tab" data-bs-toggle="tab" data-bs-target="#plans" type="button" role="tab">Manage Plans</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link text-light bg-dark border-secondary" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab">User Subscriptions</button>
        </li>
    </ul>

    <div class="tab-content" id="adminTabsContent">
        <!-- Plans Tab -->
        <div class="tab-pane fade show active" id="plans" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4>Subscription Plans</h4>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#planModal" onclick="resetPlanForm()">
                    <i class="fas fa-plus me-1"></i> Create New Plan
                </button>
            </div>
            
            <div class="table-responsive">
                <table class="table table-dark table-hover table-bordered border-secondary align-middle">
                    <thead class="table-active">
                        <tr>
                            <th>ID</th>
                            <th>Plan Name</th>
                            <th>Price (₹)</th>
                            <th>Duration (Days)</th>
                            <th>Features</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($all_plans as $plan): ?>
                        <tr>
                            <td><?php echo $plan['id']; ?></td>
                            <td class="fw-bold text-accent"><?php echo htmlspecialchars($plan['name']); ?></td>
                            <td>₹<?php echo $plan['price']; ?></td>
                            <td><?php echo $plan['duration_days']; ?></td>
                            <td>
                                <ul class="mb-0 ps-3 small text-light">
                                    <?php foreach($plan['features_list'] as $feat): ?>
                                    <li><?php echo htmlspecialchars($feat); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td>
                                <?php if($plan['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-warning" 
                                    onclick='editPlan(<?php echo json_encode($plan); ?>)' 
                                    data-bs-toggle="modal" data-bs-target="#planModal">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(count($all_plans) == 0): ?>
                        <tr><td colspan="7" class="text-center text-muted">No plans found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Users Tab -->
        <div class="tab-pane fade" id="users" role="tabpanel">
            <h4>User Subscriptions</h4>
            <div class="table-responsive">
                <table class="table table-dark table-hover table-bordered border-secondary align-middle">
                    <thead class="table-active">
                        <tr>
                            <th>User ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Current Plan</th>
                            <th>Expires At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($all_users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <?php if($user['sub_id']): ?>
                                    <span class="text-info"><?php echo htmlspecialchars($user['plan_name'] ?? 'Custom Plan'); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">No active plan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($user['sub_id']): ?>
                                    <span class="text-warning"><?php echo date('M j, Y H:i', strtotime($user['end_date'])); ?></span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-success" 
                                    onclick='openAssignModal(<?php echo json_encode($user); ?>)' 
                                    data-bs-toggle="modal" data-bs-target="#assignModal">
                                    <?php echo $user['sub_id'] ? '<i class="fas fa-sync-alt"></i> Replace Plan' : '<i class="fas fa-plus"></i> Assign Plan'; ?>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Plan Modal -->
<div class="modal fade" id="planModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content bg-dark border-secondary">
      <form method="POST">
          <div class="modal-header border-secondary">
            <h5 class="modal-title" id="planModalTitle">Create Plan</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="action" id="planAction" value="create_plan">
            <input type="hidden" name="plan_id" id="planId" value="">
            
            <div class="mb-3">
                <label class="form-label text-muted">Plan Name</label>
                <input type="text" name="name" id="planName" class="form-control bg-dark text-light border-secondary" required>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label text-muted">Price (₹)</label>
                    <input type="number" step="0.01" name="price" id="planPrice" class="form-control bg-dark text-light border-secondary" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label text-muted">Duration (Days)</label>
                    <input type="number" name="duration_days" id="planDuration" class="form-control bg-dark text-light border-secondary" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted">Features (One per line)</label>
                <textarea name="features" id="planFeatures" class="form-control bg-dark text-light border-secondary" rows="4"></textarea>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" id="planActive" checked>
                <label class="form-check-label text-muted" for="planActive">
                    Plan is active and visible to users
                </label>
            </div>
          </div>
          <div class="modal-footer border-secondary">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Save Plan</button>
          </div>
      </form>
    </div>
  </div>
</div>

<!-- Assign Modal -->
<div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content bg-dark border-secondary">
      <form method="POST">
          <div class="modal-header border-secondary">
            <h5 class="modal-title text-light" id="assignModalTitle">Assign Plan</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="action" value="assign_plan">
            <input type="hidden" name="user_id" id="assignUserId" value="">
            
            <p class="mb-3 text-light">User: <span id="assignUsername" class="fw-bold text-accent"></span></p>
            <div class="alert alert-warning d-none small" id="replaceWarning">
                <i class="fas fa-exclamation-triangle"></i> This user already has an active plan. Proceeding will replace their current plan.
            </div>
            
            <div class="mb-3">
                <label class="form-label text-muted">Select Plan</label>
                <select name="plan_id" class="form-select bg-dark text-light border-secondary" required>
                    <option value="">-- Choose Plan --</option>
                    <?php foreach($all_plans as $p): ?>
                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']) . " - ₹" . $p['price'] . " (" . $p['duration_days'] . " Days)"; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <hr class="border-secondary">
            <h6 class="text-muted mb-3"><i class="fas fa-cogs"></i> Overrides (Optional)</h6>
            <div class="mb-3">
                <label class="form-label text-muted small">Custom Expiration Date</label>
                <input type="datetime-local" name="custom_end_date" class="form-control bg-dark text-light border-secondary">
                <div class="form-text text-secondary">Leave blank to use the plan's default duration.</div>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small">Custom Features (One per line)</label>
                <textarea name="custom_features" class="form-control bg-dark text-light border-secondary" rows="3" placeholder="If provided, this overrides the plan's default features for this user only."></textarea>
            </div>
          </div>
          <div class="modal-footer border-secondary">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success" onclick="return confirm('Are you sure you want to assign this subscription?');">Assign Subscription</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function resetPlanForm() {
    document.getElementById('planModalTitle').innerText = 'Create Plan';
    document.getElementById('planAction').value = 'create_plan';
    document.getElementById('planId').value = '';
    document.getElementById('planName').value = '';
    document.getElementById('planPrice').value = '';
    document.getElementById('planDuration').value = '';
    document.getElementById('planFeatures').value = '';
    document.getElementById('planActive').checked = true;
}

function editPlan(plan) {
    document.getElementById('planModalTitle').innerText = 'Edit Plan: ' + plan.name;
    document.getElementById('planAction').value = 'edit_plan';
    document.getElementById('planId').value = plan.id;
    document.getElementById('planName').value = plan.name;
    document.getElementById('planPrice').value = plan.price;
    document.getElementById('planDuration').value = plan.duration_days;
    
    let featuresStr = '';
    if(plan.features_list && Array.isArray(plan.features_list)) {
        featuresStr = plan.features_list.join('\n');
    }
    document.getElementById('planFeatures').value = featuresStr;
    document.getElementById('planActive').checked = (plan.is_active == 1);
}

function openAssignModal(user) {
    document.getElementById('assignModalTitle').innerText = user.sub_id ? 'Replace Plan' : 'Assign Plan';
    document.getElementById('assignUserId').value = user.id;
    document.getElementById('assignUsername').innerText = user.username;
    
    if (user.sub_id) {
        document.getElementById('replaceWarning').classList.remove('d-none');
    } else {
        document.getElementById('replaceWarning').classList.add('d-none');
    }
}
</script>
</body>
</html>
