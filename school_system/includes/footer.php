<footer class="footer mt-auto py-3">
    <div class="container-fluid">
        <div class="row text-muted align-items-center">
            <div class="col-6 text-start">
                <p class="mb-0">
                    <a href="#" class="text-white-50 fw-bold text-decoration-none">GC Edu ERP</a> 
                    <span class="text-white-50"> &copy; <?php echo date('Y'); ?> </span>
                </p>
            </div>
            <div class="col-6 text-end">
                <ul class="list-inline mb-0">
                    <li class="list-inline-item">
                        <a href="#" class="text-white-50 text-decoration-none small me-3" data-bs-toggle="modal" data-bs-target="#supportModal">
                            <i class="fas fa-headset me-1"></i> Support
                        </a>
                    </li>
                    <li class="list-inline-item">
                        <a href="#" class="text-white-50 text-decoration-none small me-3" data-bs-toggle="modal" data-bs-target="#helpCenterModal">
                            <i class="fas fa-question-circle me-1"></i> Help Center
                        </a>
                    </li>
                    <li class="list-inline-item">
                        <span class="text-white-50 small">Version 1.0.0</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</footer>

<div class="modal fade" id="supportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: #1e293b; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
            <div class="modal-header border-bottom border-secondary">
                <h5 class="modal-title fw-bold text-info"><i class="fas fa-headset me-2"></i> Contact Support</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-white-50 small">If you are facing technical issues, please contact the IT department.</p>
                
                <div class="card bg-dark border-secondary mb-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="bg-primary bg-opacity-25 p-3 rounded-circle text-primary me-3">
                            <i class="fas fa-phone-alt fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">Phone Support</h6>
                            <span class="text-white-50 small">+959 784 710 790</span>
                        </div>
                    </div>
                </div>

                <div class="card bg-dark border-secondary mb-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="bg-success bg-opacity-25 p-3 rounded-circle text-success me-3">
                            <i class="fas fa-envelope fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">Email Support</h6>
                            <span class="text-white-50 small">geniuscloud@gmail.com</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="helpCenterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: #1e293b; color: #fff; border: 1px solid rgba(255,255,255,0.1);">
            <div class="modal-header border-bottom border-secondary">
                <h5 class="modal-title fw-bold text-warning"><i class="fas fa-book-open me-2"></i> Help Center</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="list-group list-group-flush">
                    <a href="assets/manuals/user_manual.pdf" target="_blank" class="list-group-item list-group-item-action bg-transparent text-white border-secondary d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-file-pdf me-2 text-info"></i> User Manual (PDF)</span>
                        <i class="fas fa-download small text-white-50"></i>
                    </a>
                    
                    <a href="#" class="list-group-item list-group-item-action bg-transparent text-white border-secondary d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-video me-2 text-danger"></i> Video Tutorials</span>
                        <i class="fas fa-chevron-right small text-white-50"></i>
                    </a>
                    
                    <a href="#" class="list-group-item list-group-item-action bg-transparent text-white border-secondary d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-shield-alt me-2 text-success"></i> Privacy Policy</span>
                        <i class="fas fa-chevron-right small text-white-50"></i>
                    </a>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary justify-content-center">
                <small class="text-white-50">System maintained by IT Dept.</small>
            </div>
        </div>
    </div>
</div>

<?php 
    // ai_assistant.php ဖိုင်တည်နေရာကို အလိုအလျောက်ရှာပြီး ချိတ်ဆက်ပေးပါမည်
    if(file_exists('ai_assistant.php')) {
        include 'ai_assistant.php'; 
    } elseif(file_exists('../ai_assistant.php')) {
        include '../ai_assistant.php';
    }
?>