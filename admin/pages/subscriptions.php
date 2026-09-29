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
            $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
            $price = (float)$_POST['price'];
            $discount_price = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : 'NULL';
            $duration_days = (int)$_POST['duration_days'];
            
            // Process features textarea into JSON array
            $features_raw = explode("\n", str_replace("\r", "", trim($_POST['features'])));
            $features = array_filter(array_map('trim', $features_raw));
            $features_json = mysqli_real_escape_string($conn, json_encode(array_values($features)));
            
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if ($action === 'create_plan') {
                $sql = "INSERT INTO subscription_plans (name, description, price, discount_price, duration_days, features, is_active) 
                        VALUES ('$name', '$description', $price, $discount_price, $duration_days, '$features_json', $is_active)";
                if (mysqli_query($conn, $sql)) {
                    $message = "<div class='alert alert-success'>Plan created successfully.</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Error creating plan.</div>";
                }
            } else if ($action === 'edit_plan') {
                $plan_id = (int)$_POST['plan_id'];
                $sql = "UPDATE subscription_plans SET name='$name', description='$description', price=$price, discount_price=$discount_price, duration_days=$duration_days, 
                        features='$features_json', is_active=$is_active WHERE id=$plan_id";
                if (mysqli_query($conn, $sql)) {
                    $message = "<div class='alert alert-success'>Plan updated successfully.</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Error updating plan.</div>";
                }
            }
        } else if ($action === 'delete_plan') {
            $plan_id = (int)$_POST['plan_id'];
            $sql = "DELETE FROM subscription_plans WHERE id=$plan_id";
            if (mysqli_query($conn, $sql)) {
                $message = "<div class='alert alert-success'>Plan deleted successfully.</div>";
            } else {
                $message = "<div class='alert alert-danger'>Error deleting plan. It may be in use by active subscriptions.</div>";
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
                            <td>
                                <?php if(isset($plan['discount_price']) && $plan['discount_price'] > 0): ?>
                                    <span class="text-decoration-line-through text-light opacity-75 small">₹<?php echo $plan['price']; ?></span><br>
                                    <span class="text-accent fw-bold">₹<?php echo $plan['discount_price']; ?></span>
                                <?php else: ?>
                                    ₹<?php echo $plan['price']; ?>
                                <?php endif; ?>
                            </td>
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
                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this plan?');">
                                    <input type="hidden" name="action" value="delete_plan">
                                    <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger ms-1">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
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
  <div class="modal-dialog modal-lg">
    <div class="modal-content bg-dark border-secondary text-light">
      <form method="POST" id="planForm" class="needs-validation" novalidate>
          <div class="modal-header border-secondary">
            <h5 class="modal-title" id="planModalTitle">Create Plan</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-0">
            <div class="row g-0">
                <!-- Form Column -->
                <div class="col-md-7 p-4 border-end border-secondary" style="max-height: 70vh; overflow-y: auto;">
                    <input type="hidden" name="action" id="planAction" value="create_plan">
                    <input type="hidden" name="plan_id" id="planId" value="">
                    
                    <h6 class="text-accent mb-3 border-bottom border-secondary pb-2">Basic Information</h6>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Plan Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="planName" class="form-control bg-dark text-light border-secondary" placeholder="e.g. Basic, Pro, Enterprise" required oninput="updatePreview()">
                        <div class="form-text text-muted">Enter a name that customers will recognize.</div>
                        <div class="invalid-feedback">Please enter a plan name.</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold">Plan Description</label>
                        <textarea name="description" id="planDescription" class="form-control bg-dark text-light border-secondary" rows="2" placeholder="Briefly describe what this plan includes..." oninput="updatePreview()"></textarea>
                        <div class="form-text text-muted">This description may be visible to customers.</div>
                    </div>

                    <h6 class="text-accent mb-3 border-bottom border-secondary pb-2">Pricing</h6>
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label fw-bold">Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark text-light border-secondary">₹</span>
                                <input type="number" step="0.01" name="price" id="planPrice" class="form-control bg-dark text-light border-secondary" placeholder="e.g. 29.99" required oninput="updatePreview()">
                                <div class="invalid-feedback">Valid price required.</div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label fw-bold">Discount Price <span class="text-muted fw-normal">(Optional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark text-light border-secondary">₹</span>
                                <input type="number" step="0.01" name="discount_price" id="planDiscountPrice" class="form-control bg-dark text-light border-secondary" placeholder="e.g. 19.99" oninput="updatePreview()">
                            </div>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Billing Period <span class="text-danger">*</span></label>
                            <select id="planDurationSelect" class="form-select bg-dark text-light border-secondary" required onchange="toggleCustomDuration()">
                                <option value="" disabled selected>Select period</option>
                                <option value="2">2 Days</option>
                                <option value="7">Weekly (7 Days)</option>
                                <option value="15">Bi-weekly (15 Days)</option>
                                <option value="30">Monthly (30 Days)</option>
                                <option value="365">Yearly (365 Days)</option>
                                <option value="36500">One-time (Lifetime)</option>
                                <option value="custom">Custom...</option>
                            </select>
                            <div class="invalid-feedback">Select a billing period.</div>
                            <input type="number" id="customDurationInput" class="form-control bg-dark text-light border-secondary mt-2 d-none" placeholder="Enter days (e.g. 90)" min="1" oninput="updatePreview()">
                            <input type="hidden" name="duration_days" id="planDuration" value="">
                        </div>
                    </div>

                    <h6 class="text-accent mb-3 border-bottom border-secondary pb-2">Features / Benefits</h6>
                    <div class="mb-4">
                        <div id="featuresContainer">
                            <!-- Feature inputs will go here -->
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-info mt-2" onclick="addFeatureInput()">
                            <i class="fas fa-plus"></i> Add Feature
                        </button>
                        <input type="hidden" name="features" id="planFeaturesHidden">
                    </div>

                    <h6 class="text-accent mb-3 border-bottom border-secondary pb-2">Status</h6>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="planActive" checked onchange="updatePreview()">
                        <label class="form-check-label fw-bold" for="planActive">Active</label>
                        <div class="form-text text-muted">Allow customers to purchase this plan.</div>
                    </div>
                </div>

                <!-- Preview Column -->
                <div class="col-md-5 p-4 bg-darker d-flex flex-column align-items-center justify-content-center">
                    <h6 class="text-muted mb-4 w-100 text-center text-uppercase" style="letter-spacing: 1px;">Live Preview</h6>
                    
                    <div class="card bg-dark border-secondary w-100 shadow-lg" style="border-radius: 15px; opacity: 1; transition: opacity 0.3s;" id="previewCard">
                        <div class="card-body p-4 text-center">
                            <h3 class="card-title text-accent fw-bold mb-2" id="previewName">Plan Name</h3>
                            <p class="text-muted small mb-3" id="previewDescription" style="min-height: 40px;">Plan description goes here.</p>
                            
                            <h2 class="display-5 fw-bold mb-0" id="previewPriceContainer">
                                ₹<span id="previewPrice">0.00</span>
                            </h2>
                            <p class="text-muted mb-4" id="previewDuration">/ period</p>
                            
                            <ul class="list-unstyled text-start mb-4" id="previewFeaturesList" style="min-height: 100px;">
                                <li class="mb-2 text-muted fst-italic"><i class="fas fa-check text-success me-2"></i> Features will appear here</li>
                            </ul>
                            
                            <button type="button" class="btn btn-outline-accent w-100 rounded-pill" disabled>Subscribe Now</button>
                        </div>
                    </div>
                    <div id="previewInactiveBadge" class="mt-3 badge bg-danger d-none">Inactive (Hidden from users)</div>
                </div>
            </div>
          </div>
          <div class="modal-footer border-secondary">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary" id="savePlanBtn">Create Plan</button>
          </div>
      </form>
    </div>
  </div>
</div>
<style>
.bg-darker { background-color: rgba(0, 0, 0, 0.2); }
</style>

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
// Form Validation
document.getElementById('planForm').addEventListener('submit', function(event) {
    if (!this.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
    }
    this.classList.add('was-validated');
    
    // Gather features
    let featureInputs = document.querySelectorAll('.feature-input');
    let featuresArray = [];
    featureInputs.forEach(input => {
        if(input.value.trim() !== '') featuresArray.push(input.value.trim());
    });
    document.getElementById('planFeaturesHidden').value = featuresArray.join('\n');
}, false);

function addFeatureInput(val = '') {
    const container = document.getElementById('featuresContainer');
    const div = document.createElement('div');
    div.className = 'input-group mb-2 feature-row';
    div.innerHTML = `
        <span class="input-group-text bg-dark border-secondary text-success"><i class="fas fa-check"></i></span>
        <input type="text" class="form-control bg-dark text-light border-secondary feature-input" placeholder="e.g. HD Streaming" value="${val}" oninput="updatePreview()">
        <button class="btn btn-outline-danger" type="button" onclick="this.parentElement.remove(); updatePreview();"><i class="fas fa-trash"></i></button>
    `;
    container.appendChild(div);
}

function toggleCustomDuration() {
    const select = document.getElementById('planDurationSelect');
    const customInput = document.getElementById('customDurationInput');

    if (select.value === 'custom') {
        customInput.classList.remove('d-none');
        customInput.required = true;
    } else {
        customInput.classList.add('d-none');
        customInput.required = false;
    }
    updatePreview();
}

function updatePreview() {
    const name = document.getElementById('planName').value || 'Plan Name';
    const desc = document.getElementById('planDescription').value || 'Plan description goes here.';
    const price = document.getElementById('planPrice').value || '0.00';
    const discountPrice = document.getElementById('planDiscountPrice').value;
    
    const selectVal = document.getElementById('planDurationSelect').value;
    const duration = (selectVal === 'custom') ? document.getElementById('customDurationInput').value : selectVal;
    document.getElementById('planDuration').value = duration; // Sync hidden input
    
    const isActive = document.getElementById('planActive').checked;
    
    document.getElementById('previewName').innerText = name;
    document.getElementById('previewDescription').innerText = desc;
    
    const priceContainer = document.getElementById('previewPriceContainer');
    if (discountPrice && parseFloat(discountPrice) > 0) {
        priceContainer.innerHTML = `
            <span class="text-decoration-line-through text-light opacity-75 fs-4">₹${price}</span>
            <span class="text-accent ms-2">₹${discountPrice}</span>
        `;
    } else {
        priceContainer.innerHTML = `₹<span id="previewPrice">${price}</span>`;
    }
    
    let durationText = '/ period';
    if(duration == '2') durationText = '/ 2 days';
    else if(duration == '7') durationText = '/ week';
    else if(duration == '15') durationText = '/ 15 days';
    else if(duration == '30') durationText = '/ month';
    else if(duration == '365') durationText = '/ year';
    else if(duration == '36500') durationText = ' one-time';
    else if(duration && duration > 0) durationText = `/ ${duration} days`;
    
    document.getElementById('previewDuration').innerText = durationText;
    
    // Features
    const featuresList = document.getElementById('previewFeaturesList');
    featuresList.innerHTML = '';
    const featureInputs = document.querySelectorAll('.feature-input');
    let hasFeatures = false;
    
    featureInputs.forEach(input => {
        if(input.value.trim() !== '') {
            hasFeatures = true;
            const li = document.createElement('li');
            li.className = 'mb-2 text-light';
            li.innerHTML = `<i class="fas fa-check text-success me-2"></i> ${input.value}`;
            featuresList.appendChild(li);
        }
    });
    
    if(!hasFeatures) {
        featuresList.innerHTML = '<li class="mb-2 text-muted fst-italic"><i class="fas fa-check text-secondary me-2"></i> Features will appear here</li>';
    }
    
    const previewCard = document.getElementById('previewCard');
    const inactiveBadge = document.getElementById('previewInactiveBadge');
    
    if(!isActive) {
        previewCard.style.opacity = '0.5';
        inactiveBadge.classList.remove('d-none');
    } else {
        previewCard.style.opacity = '1';
        inactiveBadge.classList.add('d-none');
    }
}

function resetPlanForm() {
    const form = document.getElementById('planForm');
    form.classList.remove('was-validated');
    document.getElementById('planModalTitle').innerText = 'Create Plan';
    document.getElementById('planAction').value = 'create_plan';
    document.getElementById('planId').value = '';
    document.getElementById('planName').value = '';
    document.getElementById('planDescription').value = '';
    document.getElementById('planPrice').value = '';
    document.getElementById('planDiscountPrice').value = '';
    document.getElementById('planDurationSelect').value = '';
    document.getElementById('planDuration').value = '';
    document.getElementById('customDurationInput').value = '';
    document.getElementById('customDurationInput').classList.add('d-none');
    document.getElementById('customDurationInput').required = false;
    document.getElementById('planActive').checked = true;
    document.getElementById('featuresContainer').innerHTML = '';
    document.getElementById('savePlanBtn').innerText = 'Create Plan';
    
    addFeatureInput(); // Add one empty feature by default
    updatePreview();
}

function editPlan(plan) {
    const form = document.getElementById('planForm');
    form.classList.remove('was-validated');
    document.getElementById('planModalTitle').innerText = 'Edit Plan: ' + plan.name;
    document.getElementById('planAction').value = 'edit_plan';
    document.getElementById('planId').value = plan.id;
    document.getElementById('planName').value = plan.name;
    document.getElementById('planDescription').value = plan.description || '';
    document.getElementById('planPrice').value = plan.price;
    document.getElementById('planDiscountPrice').value = plan.discount_price || '';
    document.getElementById('planDuration').value = plan.duration_days;
    
    const standardOptions = ['2', '7', '15', '30', '365', '36500'];
    const select = document.getElementById('planDurationSelect');
    const customInput = document.getElementById('customDurationInput');
    
    if(standardOptions.includes(plan.duration_days.toString())) {
        select.value = plan.duration_days;
        customInput.classList.add('d-none');
        customInput.required = false;
        customInput.value = '';
    } else {
        select.value = 'custom';
        customInput.classList.remove('d-none');
        customInput.required = true;
        customInput.value = plan.duration_days;
    }
    document.getElementById('planActive').checked = (plan.is_active == 1);
    document.getElementById('savePlanBtn').innerText = 'Save Changes';
    
    document.getElementById('featuresContainer').innerHTML = '';
    if(plan.features_list && Array.isArray(plan.features_list) && plan.features_list.length > 0) {
        plan.features_list.forEach(feat => addFeatureInput(feat));
    } else {
        addFeatureInput(); // one empty slot
    }
    
    updatePreview();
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
