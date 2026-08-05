// ============================================
// CANVAS SIGNATURE - WORKING ON MOBILE
// ============================================

class SignatureCanvas {
    constructor(canvasId, options = {}) {
        this.canvas = document.getElementById(canvasId);
        if (!this.canvas) return;
        
        this.ctx = this.canvas.getContext('2d');
        this.drawing = false;
        this.hasSignature = false;
        this.lastX = 0;
        this.lastY = 0;
        this.touchId = null;
        this.isDrawing = false;
        
        // Options
        this.options = {
            lineColor: options.lineColor || '#436850',
            lineWidth: options.lineWidth || 2.5,
            backgroundColor: options.backgroundColor || '#FAFBFF',
            ...options
        };
        
        this.init();
    }
    
    init() {
        this.setupCanvas();
        this.bindEvents();
        this.resizeCanvas();
    }
    
    setupCanvas() {
        const rect = this.canvas.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        
        const width = rect.width || 500;
        const height = rect.height || 150;
        
        this.canvas.width = width * dpr;
        this.canvas.height = height * dpr;
        this.canvas.style.width = width + 'px';
        this.canvas.style.height = height + 'px';
        
        this.ctx.scale(dpr, dpr);
        this.clear();
        
        this.ctx.strokeStyle = this.options.lineColor;
        this.ctx.lineWidth = this.options.lineWidth;
        this.ctx.lineCap = 'round';
        this.ctx.lineJoin = 'round';
    }
    
    resizeCanvas() {
        const rect = this.canvas.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        const data = this.canvas.toDataURL();
        
        this.canvas.width = rect.width * dpr;
        this.canvas.height = rect.height * dpr;
        this.canvas.style.width = rect.width + 'px';
        this.canvas.style.height = rect.height + 'px';
        
        this.ctx.scale(dpr, dpr);
        
        if (this.hasSignature && data && data !== 'data:,') {
            const img = new Image();
            img.onload = () => {
                this.ctx.drawImage(img, 0, 0, rect.width, rect.height);
            };
            img.src = data;
        } else {
            this.clear();
        }
    }
    
    clear() {
        const rect = this.canvas.getBoundingClientRect();
        this.ctx.fillStyle = this.options.backgroundColor;
        this.ctx.fillRect(0, 0, rect.width, rect.height);
        this.hasSignature = false;
        this.updateSignatureData('');
        this.canvas.classList.remove('drawing-active');
    }
    
    bindEvents() {
        // Mouse events
        this.canvas.addEventListener('mousedown', this.onStart.bind(this));
        this.canvas.addEventListener('mousemove', this.onMove.bind(this));
        this.canvas.addEventListener('mouseup', this.onEnd.bind(this));
        this.canvas.addEventListener('mouseleave', this.onEnd.bind(this));
        
        // Touch events - dengan preventDefault yang tepat
        this.canvas.addEventListener('touchstart', this.onTouchStart.bind(this), { passive: false });
        this.canvas.addEventListener('touchmove', this.onTouchMove.bind(this), { passive: false });
        this.canvas.addEventListener('touchend', this.onTouchEnd.bind(this), { passive: false });
        this.canvas.addEventListener('touchcancel', this.onTouchCancel.bind(this), { passive: false });
        
        // Window resize
        window.addEventListener('resize', this.debounce(this.resizeCanvas.bind(this), 250));
    }
    
    // ===== TOUCH HANDLERS =====
    onTouchStart(e) {
        // HANYA prevent default jika touch di dalam canvas
        e.preventDefault();
        
        const touch = e.touches[0];
        if (!touch) return;
        
        this.touchId = touch.identifier;
        const pos = this.getTouchPos(touch);
        
        this.drawing = true;
        this.isDrawing = true;
        this.hasSignature = true;
        this.lastX = pos.x;
        this.lastY = pos.y;
        
        // Draw dot
        this.ctx.beginPath();
        this.ctx.arc(pos.x, pos.y, this.options.lineWidth / 2, 0, Math.PI * 2);
        this.ctx.fill();
        
        this.canvas.classList.add('drawing-active');
        this.lockBody();
    }
    
    onTouchMove(e) {
        // HANYA prevent default jika drawing aktif
        if (!this.drawing) {
            return;
        }
        e.preventDefault();
        
        let touch = null;
        for (let t of e.touches) {
            if (t.identifier === this.touchId) {
                touch = t;
                break;
            }
        }
        if (!touch) return;
        
        const pos = this.getTouchPos(touch);
        
        const dx = pos.x - this.lastX;
        const dy = pos.y - this.lastY;
        const distance = Math.sqrt(dx * dx + dy * dy);
        
        if (distance > 1) {
            this.ctx.lineTo(pos.x, pos.y);
            this.ctx.stroke();
            this.ctx.beginPath();
            this.ctx.moveTo(pos.x, pos.y);
            
            this.lastX = pos.x;
            this.lastY = pos.y;
        }
    }
    
    onTouchEnd(e) {
        e.preventDefault();
        
        if (this.drawing) {
            this.drawing = false;
            this.isDrawing = false;
            this.ctx.beginPath();
            this.updateSignatureData(this.canvas.toDataURL());
            this.canvas.classList.remove('drawing-active');
            this.unlockBody();
        }
        this.touchId = null;
    }
    
    onTouchCancel(e) {
        e.preventDefault();
        
        this.drawing = false;
        this.isDrawing = false;
        this.touchId = null;
        this.ctx.beginPath();
        this.canvas.classList.remove('drawing-active');
        this.unlockBody();
    }
    
    // ===== BODY LOCK =====
    lockBody() {
        document.body.classList.add('canvas-drawing');
        // Simpan scroll position
        this._scrollY = window.scrollY;
        this._scrollX = window.scrollX;
    }
    
    unlockBody() {
        document.body.classList.remove('canvas-drawing');
        // Restore scroll position
        if (this._scrollY !== undefined) {
            window.scrollTo(this._scrollX || 0, this._scrollY);
        }
    }
    
    // ===== MOUSE HANDLERS =====
    onStart(e) {
        const pos = this.getMousePos(e);
        this.drawing = true;
        this.hasSignature = true;
        this.lastX = pos.x;
        this.lastY = pos.y;
        
        this.ctx.beginPath();
        this.ctx.arc(pos.x, pos.y, this.options.lineWidth / 2, 0, Math.PI * 2);
        this.ctx.fill();
        
        this.canvas.classList.add('drawing-active');
    }
    
    onMove(e) {
        if (!this.drawing) return;
        const pos = this.getMousePos(e);
        
        const dx = pos.x - this.lastX;
        const dy = pos.y - this.lastY;
        const distance = Math.sqrt(dx * dx + dy * dy);
        
        if (distance > 0.5) {
            this.ctx.lineTo(pos.x, pos.y);
            this.ctx.stroke();
            this.ctx.beginPath();
            this.ctx.moveTo(pos.x, pos.y);
            
            this.lastX = pos.x;
            this.lastY = pos.y;
        }
    }
    
    onEnd(e) {
        if (this.drawing) {
            this.drawing = false;
            this.ctx.beginPath();
            this.updateSignatureData(this.canvas.toDataURL());
            this.canvas.classList.remove('drawing-active');
        }
    }
    
    // ===== POSITION HELPERS =====
    getMousePos(e) {
        const rect = this.canvas.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        return { 
            x: Math.max(0, Math.min(x, rect.width)), 
            y: Math.max(0, Math.min(y, rect.height)) 
        };
    }
    
    getTouchPos(touch) {
        const rect = this.canvas.getBoundingClientRect();
        const x = touch.clientX - rect.left;
        const y = touch.clientY - rect.top;
        return { 
            x: Math.max(0, Math.min(x, rect.width)), 
            y: Math.max(0, Math.min(y, rect.height)) 
        };
    }
    
    // ===== UTILITY =====
    updateSignatureData(data) {
        const input = document.getElementById('signatureData');
        if (input) {
            input.value = data;
        }
    }
    
    getSignatureData() {
        return this.canvas.toDataURL();
    }
    
    debounce(fn, delay) {
        let timer;
        return function(...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), delay);
        };
    }
}

// ============================================
// INITIALIZATION
// ============================================

let signatureCanvas = null;

document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('signatureCanvas');
    if (canvas) {
        signatureCanvas = new SignatureCanvas('signatureCanvas', {
            lineColor: '#436850',
            lineWidth: 2.5,
            backgroundColor: '#FAFBFF'
        });
        
        // Clear button
        const clearBtn = document.getElementById('clearCanvasBtn');
        if (clearBtn) {
            clearBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (signatureCanvas) {
                    signatureCanvas.clear();
                }
            });
        }
        
        // Form validation
        const createForm = document.getElementById('createInstructorForm');
        if (createForm) {
            createForm.addEventListener('submit', function(e) {
                const signatureData = document.getElementById('signatureData');
                if (!signatureData || !signatureData.value || 
                    signatureData.value === 'data:,' || 
                    !signatureCanvas || !signatureCanvas.hasSignature) {
                    e.preventDefault();
                    alert('Harap isi paraf digital terlebih dahulu!');
                    canvas.style.borderColor = '#c62828';
                    canvas.style.borderWidth = '3px';
                    setTimeout(() => {
                        canvas.style.borderColor = '#d4dec4';
                        canvas.style.borderWidth = '2px';
                    }, 3000);
                }
            });
        }
    }
    
    // Hide alerts after delay
    hideAlertsAfterDelay();
    attachStatusFormListeners();
});

// ============================================
// TOAST NOTIFICATION
// ============================================

function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toastMessage');
    
    if (!toast || !toastMessage) return;
    
    toastMessage.textContent = message;
    toast.className = 'toast-notification show';
    
    if (type === 'success') {
        toast.style.borderLeftColor = '#436850';
    } else if (type === 'error') {
        toast.style.borderLeftColor = '#c62828';
    }
    
    clearTimeout(toast._hideTimeout);
    toast._hideTimeout = setTimeout(() => {
        toast.classList.remove('show');
    }, 4000);
}

function hideAlertsAfterDelay() {
    document.querySelectorAll('.alert-success, .alert-error').forEach(alert => {
        if (alert.style.display !== 'none') {
            setTimeout(() => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.style.display = 'none';
                }, 500);
            }, 2000);
        }
    });
}

// ============================================
// LOGOUT
// ============================================

document.getElementById('logoutBtn')?.addEventListener('click', async () => {
    try {
        const response = await fetch('logout.php', { method: 'POST' });
        const data = await response.json();
        if (data.success) {
            showToast('Berhasil logout!');
            setTimeout(() => window.location.href = 'login.php', 1000);
        }
    } catch (error) {
        console.error('Logout error:', error);
        showToast('Terjadi kesalahan saat logout', 'error');
    }
});

// ============================================
// DELETE FUNCTION
// ============================================

window.deleteInstructor = function(id) {
    if (confirm('Apakah Anda yakin ingin menghapus instruktur ini?')) {
        window.location.href = `buat-akun.php?delete=${id}`;
    }
};

// ============================================
// STATUS FORM HANDLER
// ============================================

function attachStatusFormListeners() {
    document.querySelectorAll('.status-form').forEach(form => {
        form.removeEventListener('submit', handleStatusSubmit);
        form.addEventListener('submit', handleStatusSubmit);
    });
}

function handleStatusSubmit(e) {
    const button = this.querySelector('.status-badge');
    const isActive = button?.classList.contains('active');
    const action = isActive ? 'menonaktifkan' : 'mengaktifkan';
    if (!confirm(`Apakah Anda yakin ingin ${action} instruktur ini?`)) {
        e.preventDefault();
    }
}