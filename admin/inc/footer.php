<style>
    /* Ensure footer integrates well with the page layout */
    body {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }
    
    .main-content {
        flex: 1;
    }
    
    .footer-section {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        color: rgba(255, 255, 255, 0.9) !important;
        padding: 20px 0 !important;
        margin-top: auto !important;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
    }
    
    .footer-section .container-fluid {
        padding-left: 15px;
        padding-right: 15px;
    }
    
    /* Footer element styles */
    .footer-icon {
        font-size: 1.2rem;
        color: white;
    }
    
    .footer-title {
        color: white !important;
        font-weight: 600;
    }
    
    .footer-subtitle {
        color: rgba(255, 255, 255, 0.7) !important;
    }
    
    .footer-text {
        color: rgba(255, 255, 255, 0.8) !important;
        font-size: 0.9rem;
    }
    
    .footer-separator {
        color: rgba(255, 255, 255, 0.5) !important;
    }
    
    .footer-campus {
        color: rgba(255, 255, 255, 0.7) !important;
        font-size: 0.85rem;
        margin-right: 15px;
    }
    
    .campus-indicator {
        width: 8px;
        height: 8px;
        background: rgba(255, 255, 255, 0.6);
        border-radius: 50%;
    }
    
    /* Responsive footer */
    @media (max-width: 768px) {
        .footer-section .row {
            text-align: center !important;
        }
        
        .footer-section .col-md-4 {
            margin-bottom: 10px;
        }
        
        .footer-section .text-end {
            text-align: center !important;
        }
    }
</style>

<!-- Footer -->
<footer class="footer-section">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-graduation-cap me-2 footer-icon"></i>
                    <div>
                        <h6 class="mb-0 footer-title">Unified Campus System</h6>
                        <small class="footer-subtitle">Multi-Campus Management Platform</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-center">
                <div class="d-flex justify-content-center align-items-center">
                    <i class="fas fa-shield-alt me-2 footer-text"></i>
                    <span class="footer-text">Secure Portal</span>
                    <span class="mx-2 footer-separator">|</span>
                    <i class="fas fa-calendar me-2 footer-text"></i>
                    <span class="footer-text">© <?php echo date('Y'); ?></span>
                </div>
            </div>
            <div class="col-md-4 text-end">
                <div class="d-flex justify-content-end align-items-center">
                    <span class="footer-campus">
                        <i class="fas fa-building me-1"></i>
                        <?php 
                        if(isset($campus_info) && $campus_info) {
                            echo $campus_info['name'];
                        } else {
                            echo "All Campuses";
                        }
                        ?>
                    </span>
                    <div class="campus-indicator"></div>
                </div>
            </div>
        </div>
    </div>
</footer>
