<?php
require_once __DIR__ . '/../../middleware/user_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

$user_id = $_SESSION['user_id'];
$movie_id = $_GET['movie_id'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Subscription | Movie House</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
.loader {
    border: 4px solid rgba(255, 255, 255, 0.1);
    border-left-color: var(--accent-color);
    border-radius: 50%;
    width: 40px;
    height: 40px;
    animation: spin 1s linear infinite;
    margin: 0 auto;
}
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

/* Payment Selection Styles */
.payment-method-label {
    transition: all 0.2s;
    border: 1px solid var(--bs-secondary);
}
.payment-method-label.active {
    background-color: rgba(0, 219, 179, 0.1) !important;
    border-color: var(--accent-color) !important;
}
</style>
</head>
<body class="bg-dark text-light">

<div class="container py-5 text-center">
    <h2 class="fw-bold text-light mb-2">Choose Your Plan</h2>
    <p class="text-muted mb-4">Unlock unlimited access to all premium movies and series.</p>
    
    <!-- Current Subscription Header -->
    <div id="currentSubHeader" class="alert alert-info mx-auto d-none text-start mb-5" style="max-width: 800px; background-color: rgba(13, 110, 253, 0.1); border-color: rgba(13, 110, 253, 0.3);">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="mb-1 text-primary"><i class="fas fa-crown me-2"></i>Active Subscription: <span id="activePlanName" class="fw-bold"></span></h5>
                <p class="mb-0 small text-light">Valid until: <span id="activePlanExpiry" class="text-warning fw-semibold"></span></p>
            </div>
            <div>
                <span class="badge bg-primary fs-6">Active</span>
            </div>
        </div>
    </div>
    
    <div id="errorContainer" class="alert alert-danger mx-auto d-none" style="max-width: 600px;"></div>
    
    <!-- Loading State -->
    <div id="loadingState" class="py-5">
        <div class="loader mb-3"></div>
        <p class="text-muted">Loading available plans...</p>
    </div>

    <!-- Empty State -->
    <div id="emptyState" class="py-5 d-none">
        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
        <p class="text-muted">No subscription plans are currently available. Please check back later.</p>
    </div>

    <!-- Plans Container -->
    <div id="plansContainer" class="row justify-content-center gap-4 mb-4 d-none">
        <!-- Rendered via JS -->
    </div>
</div>

<!-- Modern Checkout Modal -->
<div class="modal fade" id="checkoutModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-dark border-secondary shadow-lg">
      <div class="modal-header border-bottom border-secondary">
        <h5 class="modal-title text-light fw-bold"><i class="fas fa-lock text-success me-2"></i> Confirm Subscription</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        
        <div class="row">
            <!-- Left Side: Summary -->
            <div class="col-md-5 border-end border-secondary mb-4 mb-md-0 pe-md-4">
                <h6 class="text-muted mb-3">Subscription Summary</h6>
                
                <div class="card bg-black border-secondary mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Plan:</span>
                            <span class="fw-bold text-light fs-5" id="confirmPlanName"></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Duration:</span>
                            <span class="text-light" id="confirmPlanDuration"></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 border-bottom border-secondary pb-3">
                            <span class="text-muted">Price:</span>
                            <span class="text-light" id="confirmPlanBasePrice"></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total Payable:</span>
                            <h4 class="text-accent mb-0 fw-bold" id="checkoutModalPrice" style="color: var(--accent-color);">₹0</h4>
                        </div>
                    </div>
                </div>

                <div id="upgradeWarning" class="alert alert-warning small d-none p-2 border-0" style="background-color: rgba(255, 193, 7, 0.1); color: #ffc107;">
                    <i class="fas fa-exclamation-triangle"></i> Replaces your current active plan immediately.
                </div>
            </div>

            <!-- Right Side: Payment Methods -->
            <div class="col-md-7 ps-md-4 position-relative">
                
                <!-- Payment Processing Overlay -->
                <div id="processingOverlay" class="position-absolute top-0 start-0 w-100 h-100 bg-dark d-none flex-column justify-content-center align-items-center" style="z-index: 10;">
                    <div class="loader mb-3"></div>
                    <h5 class="text-light" id="processingStatusText">Initializing Payment...</h5>
                    <p class="text-muted small">Please do not close this window.</p>
                </div>
                
                <!-- Success Overlay -->
                <div id="successOverlay" class="position-absolute top-0 start-0 w-100 h-100 bg-dark d-none flex-column justify-content-center align-items-center text-center" style="z-index: 10;">
                    <i class="fas fa-check-circle text-success mb-3" style="font-size: 4rem;"></i>
                    <h4 class="text-light">Payment Successful!</h4>
                    <p class="text-muted">Your subscription is now active.</p>
                    <button type="button" class="btn btn-outline-success mt-2 px-4" onclick="closeAndRefresh()">Continue</button>
                </div>

                <h6 class="text-muted mb-3">Choose Payment Method</h6>
                
                <div class="d-flex flex-column gap-2 mb-4" id="paymentMethodSelector">
                    <label class="btn btn-dark text-start p-3 payment-method-label active d-flex align-items-center">
                        <input type="radio" name="paymentMethod" value="gpay" class="d-none" checked onchange="updatePaymentUI()">
                        <i class="fab fa-google-pay fs-2 text-light me-3"></i> 
                        <span class="text-light fw-bold fs-5">Google Pay</span>
                    </label>
                    <label class="btn btn-dark text-start p-3 payment-method-label d-flex align-items-center">
                        <input type="radio" name="paymentMethod" value="phonepe" class="d-none" onchange="updatePaymentUI()">
                        <span class="me-3" style="font-size:1.5rem; color:#5f259f;">Pay</span>
                        <span class="text-light fw-bold fs-5">PhonePe</span>
                    </label>
                </div>

                <!-- Dynamic Sub-Forms -->

                
                <div id="upiPaymentForm" class="mb-4">
                    <p class="text-muted small mb-0">You will be redirected to the secure UPI gateway to authorize this payment.</p>
                </div>

                <div id="paymentError" class="alert alert-danger small d-none"></div>

                <button type="button" id="confirmPaymentBtn" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow">
                    Pay <span id="btnPayAmount">₹0</span> & Subscribe <i class="fas fa-arrow-right ms-2"></i>
                </button>

            </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let selectedPlan = null;
let hasCurrentPlan = false;
let currentGatewayPaymentId = null;
const returnMovieId = "<?php echo htmlspecialchars($movie_id); ?>";
const checkoutModal = new bootstrap.Modal(document.getElementById('checkoutModal'));
const BASE_URL = "<?php echo BASE_URL; ?>";

document.addEventListener('DOMContentLoaded', function() {
    fetchPlans();
    
    // Add event listeners for payment method visual selection
    document.querySelectorAll('.payment-method-label').forEach(label => {
        label.addEventListener('click', function() {
            document.querySelectorAll('.payment-method-label').forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });
});

function fetchPlans() {
    document.getElementById('loadingState').classList.remove('d-none');
    document.getElementById('plansContainer').classList.add('d-none');
    
    fetch(BASE_URL + '/services/api_subscriptions.php?action=get_plans')
        .then(res => res.json())
        .then(result => {
            document.getElementById('loadingState').classList.add('d-none');
            if (result.success) {
                renderPlans(result.data.plans, result.data.current_subscription);
            } else {
                showError(result.message);
            }
        }).catch(err => {
            document.getElementById('loadingState').classList.add('d-none');
            showError('Network error loading plans.');
        });
}

function renderPlans(plans, currentSub) {
    const plansContainer = document.getElementById('plansContainer');
    plansContainer.innerHTML = '';
    
    hasCurrentPlan = !!currentSub;
    if (hasCurrentPlan) {
        document.getElementById('currentSubHeader').classList.remove('d-none');
        document.getElementById('activePlanName').textContent = currentSub.plan_name || 'Custom Plan';
        document.getElementById('activePlanExpiry').textContent = new Date(currentSub.end_date).toLocaleString();
    }
    
    if (plans.length === 0) {
        document.getElementById('emptyState').classList.remove('d-none');
        return;
    }
    plansContainer.classList.remove('d-none');
    
    plans.forEach(plan => {
        const isCurrent = (currentSub && currentSub.plan_id == plan.id);
        const col = document.createElement('div');
        col.className = 'col-md-3';
        
        let btnHtml = isCurrent ? 
            `<button class="btn btn-secondary w-100 fw-bold" disabled>Current Plan</button>` :
            `<button class="btn btn-outline-primary w-100 fw-bold pay-btn" data-plan='${JSON.stringify(plan)}'>${hasCurrentPlan ? 'Switch Plan' : 'Select Plan'}</button>`;
        
        let featuresHtml = plan.features ? plan.features.map(f => `<li class="mb-2">✔️ ${f}</li>`).join('') : '';
        
        let priceHtml = '';
        if (plan.discount_price && parseFloat(plan.discount_price) > 0) {
            priceHtml = `
                <div class="text-center mb-4">
                    <span class="text-decoration-line-through text-light opacity-75 fs-5">₹${plan.price}</span>
                    <h2 class="text-accent fw-bold mb-0 d-inline-block ms-2" style="color: var(--accent-color);">₹${plan.discount_price}</h2>
                </div>
            `;
        } else {
            priceHtml = `<h2 class="text-accent fw-bold mb-4 text-center" style="color: var(--accent-color);">₹${plan.price}</h2>`;
        }
        
        col.innerHTML = `
            <div class="card h-100 bg-dark border-secondary shadow-lg pricing-card ${isCurrent ? 'border-primary' : ''}">
                <div class="card-body p-4 d-flex flex-column text-start">
                    <h4 class="card-title text-light fw-bold text-center">${plan.name}</h4>
                    <h5 class="text-muted mb-2 text-center">${plan.duration_days} Days</h5>
                    <p class="text-info small mb-3 text-center">Valid for ${plan.duration_days} Days</p>
                    ${priceHtml}
                    <ul class="list-unstyled text-light mb-4 flex-grow-1">${featuresHtml}</ul>
                    ${btnHtml}
                </div>
            </div>`;
        plansContainer.appendChild(col);
    });
    
    document.querySelectorAll('.pay-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            openCheckout(JSON.parse(this.getAttribute('data-plan')));
        });
    });
}

function openCheckout(plan) {
    selectedPlan = plan;
    const finalPrice = (plan.discount_price && parseFloat(plan.discount_price) > 0) ? plan.discount_price : plan.price;
    
    document.getElementById('confirmPlanName').textContent = plan.name;
    document.getElementById('confirmPlanDuration').textContent = plan.duration_days + ' Days';
    
    if (plan.discount_price && parseFloat(plan.discount_price) > 0) {
        document.getElementById('confirmPlanBasePrice').innerHTML = `<span class="text-decoration-line-through text-light opacity-75 me-2">₹${plan.price}</span>₹${plan.discount_price}`;
    } else {
        document.getElementById('confirmPlanBasePrice').textContent = '₹' + plan.price;
    }
    
    document.getElementById('checkoutModalPrice').textContent = '₹' + finalPrice;
    document.getElementById('btnPayAmount').textContent = '₹' + finalPrice;
    
    document.getElementById('upgradeWarning').classList.toggle('d-none', !hasCurrentPlan);
    
    // Reset overlays
    document.getElementById('processingOverlay').classList.add('d-none');
    document.getElementById('successOverlay').classList.add('d-none');
    document.getElementById('paymentError').classList.add('d-none');
    
    // Reset inputs
    document.querySelectorAll('input[type="text"], input[type="password"]').forEach(i => i.value = '');
    
    checkoutModal.show();
}

function updatePaymentUI() {
    const method = document.querySelector('input[name="paymentMethod"]:checked').value;
    // We only have UPI methods now, so just show the upi form
    document.getElementById('upiPaymentForm').classList.remove('d-none');
}

function updateProcessingState(statusText) {
    const overlay = document.getElementById('processingOverlay');
    overlay.classList.remove('d-none');
    document.getElementById('processingStatusText').textContent = statusText;
}

document.getElementById('confirmPaymentBtn').addEventListener('click', function() {
    if (!selectedPlan) return;
    
    const method = document.querySelector('input[name="paymentMethod"]:checked').value;
    
    // 1. Initiate Payment Order
    updateProcessingState('Initiating Order...');
    document.getElementById('paymentError').classList.add('d-none');
    
    fetch(BASE_URL + '/services/api_payments.php?action=create_order', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ plan_id: selectedPlan.id, payment_method: method })
    })
    .then(res => res.json())
    .then(result => {
        if (!result.success) throw new Error(result.message);
        
        currentGatewayPaymentId = result.data.payment_id;
        
        // 2. Simulate Gateway Redirect & Processing
        updateProcessingState('Redirecting to Secure Gateway...');
        
        setTimeout(() => {
            updateProcessingState('Processing Payment...');
            
            // 3. Verify Payment
            setTimeout(() => {
                updateProcessingState('Verifying Payment...');
                
                fetch(BASE_URL + '/services/api_payments.php?action=verify_payment', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ payment_id: currentGatewayPaymentId })
                })
                .then(res => res.json())
                .then(verifyResult => {
                    if (verifyResult.success) {
                        // 4. Success State
                        document.getElementById('processingOverlay').classList.add('d-none');
                        document.getElementById('successOverlay').classList.remove('d-none');
                    } else {
                        throw new Error(verifyResult.message);
                    }
                }).catch(handlePaymentError);
                
            }, 1500);
        }, 1500);
        
    }).catch(handlePaymentError);
});

function handlePaymentError(error) {
    document.getElementById('processingOverlay').classList.add('d-none');
    const errDiv = document.getElementById('paymentError');
    errDiv.textContent = 'Payment Failed: ' + error.message;
    errDiv.classList.remove('d-none');
}

function closeAndRefresh() {
    checkoutModal.hide();
    if (returnMovieId) {
        window.location = 'movie_details.php?id=' + encodeURIComponent(returnMovieId);
    } else {
        fetchPlans();
    }
}

function showError(msg) {
    const err = document.getElementById('errorContainer');
    err.textContent = msg;
    err.classList.remove('d-none');
}
</script>
</body>
</html>
