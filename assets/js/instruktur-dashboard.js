// Chart.js
const ctx = document.getElementById('activityChart').getContext('2d');
let chartInstance = null;

function renderChart() {
    const labels = window.chartLabels || ['Pelatihan', 'Konseling', 'Kunjungan'];
    const data = window.chartData || [0, 0, 0];
    
    if (chartInstance) {
        chartInstance.destroy();
    }
    
    const gradient = ctx.createLinearGradient(0, 0, 0, 200);
    gradient.addColorStop(0, '#8a9a7a');
    gradient.addColorStop(1, '#436850');
    
    chartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Jumlah Kegiatan',
                data: data,
                backgroundColor: gradient,
                borderRadius: 8,
                barPercentage: 0.7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#12372a',
                    titleColor: '#fbfada',
                    bodyColor: '#adbc9f',
                    padding: 10,
                    cornerRadius: 8
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#e8eddf' },
                    ticks: { font: { size: 10, color: '#5a6e4a' } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 10, weight: '500', color: '#5a6e4a' } }
                }
            }
        }
    });
}

// Initialize chart when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    renderChart();
});

// Calendar functionality
let month = new Date().getMonth();
let year = new Date().getFullYear();

function renderCalendar() {
    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const monthYearElement = document.getElementById('currentMonthYear');
    const calendarGrid = document.getElementById('calendarGrid');
    
    if (!monthYearElement || !calendarGrid) return;
    
    monthYearElement.innerHTML = `${months[month]}, ${year}`;
    
    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    
    let html = '';
    const weekdays = ['MIN', 'SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB'];
    weekdays.forEach(day => {
        html += `<div class="cal-weekday">${day}</div>`;
    });
    
    for (let i = 0; i < firstDay; i++) {
        html += `<div class="cal-date"></div>`;
    }
    
    const today = new Date();
    for (let i = 1; i <= daysInMonth; i++) {
        const isToday = (today.getDate() === i && today.getMonth() === month && today.getFullYear() === year);
        html += `<div class="cal-date ${isToday ? 'today' : ''}">${i}</div>`;
    }
    
    calendarGrid.innerHTML = html;
}

// Calendar navigation
const prevMonthBtn = document.getElementById('prevMonth');
const nextMonthBtn = document.getElementById('nextMonth');

if (prevMonthBtn) {
    prevMonthBtn.addEventListener('click', () => {
        month--;
        if (month < 0) {
            month = 11;
            year--;
        }
        renderCalendar();
    });
}

if (nextMonthBtn) {
    nextMonthBtn.addEventListener('click', () => {
        month++;
        if (month > 11) {
            month = 0;
            year++;
        }
        renderCalendar();
    });
}

renderCalendar();

// ============================================
// FILE PREVIEW WITH DYNAMIC MODAL SIZING
// ============================================

const uploadArea = document.getElementById('uploadArea');
const fileInput = document.getElementById('fileInput');
const previewContainer = document.getElementById('previewContainer');
let filesArray = [];
let fileObjectURLs = {};

// Allowed file types
const ALLOWED_TYPES = {
    'image/jpeg': 'Foto',
    'image/jpg': 'Foto',
    'image/png': 'Foto',
    'video/mp4': 'Video'
};

const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10MB

// ========== MODAL ELEMENTS ==========
const previewModal = document.getElementById('previewModal');
const previewModalOverlay = document.getElementById('previewModalOverlay');
const previewModalClose = document.getElementById('previewModalClose');
const previewModalBtnClose = document.getElementById('previewModalBtnClose');
const previewModalTitle = document.getElementById('previewModalTitle');
const previewModalBody = document.getElementById('previewModalBody');
const previewModalContent = document.getElementById('previewModalContent');
const fileInfoName = document.getElementById('fileInfoName');
const fileInfoSize = document.getElementById('fileInfoSize');
const fileInfoResolution = document.getElementById('fileInfoResolution');
let currentPreviewFile = null;

if (uploadArea && fileInput) {
    // Click to upload
    uploadArea.addEventListener('click', () => fileInput.click());
    
    // Drag and drop
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.style.borderColor = '#436850';
        uploadArea.style.background = '#f4f7ef';
    });
    
    uploadArea.addEventListener('dragleave', () => {
        uploadArea.style.borderColor = '#d4dec4';
        uploadArea.style.background = '#f8f9f5';
    });
    
    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.style.borderColor = '#d4dec4';
        uploadArea.style.background = '#f8f9f5';
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFiles(files);
        }
    });
    
    // File input change
    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            handleFiles(e.target.files);
        }
    });
}

function handleFiles(files) {
    for (let i = 0; i < files.length; i++) {
        const file = files[i];
        
        if (!ALLOWED_TYPES[file.type]) {
            showToast('Format file tidak didukung! Gunakan JPG, PNG, atau MP4', true);
            continue;
        }
        
        if (file.size > MAX_FILE_SIZE) {
            showToast('Ukuran file terlalu besar! Maksimal 10MB per file', true);
            continue;
        }
        
        const isDuplicate = filesArray.some(f => f.name === file.name && f.size === file.size);
        if (isDuplicate) {
            showToast('File sudah ditambahkan!', true);
            continue;
        }
        
        filesArray.push(file);
        addPreview(file);
    }
    
    updateFileInput();
}

function addPreview(file) {
    if (!previewContainer) return;
    
    const fileType = ALLOWED_TYPES[file.type] || 'File';
    const objectURL = URL.createObjectURL(file);
    fileObjectURLs[file.name] = objectURL;
    
    const previewItem = document.createElement('div');
    previewItem.className = 'preview-item';
    previewItem.setAttribute('data-filename', file.name);
    previewItem.setAttribute('data-filetype', file.type);
    
    previewItem.addEventListener('click', function(e) {
        if (e.target.closest('.remove-preview')) return;
        openPreviewModal(file);
    });
    
    const badge = document.createElement('div');
    badge.className = 'preview-type-badge';
    badge.textContent = fileType;
    previewItem.appendChild(badge);
    
    if (file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = objectURL;
        img.alt = file.name;
        img.loading = 'lazy';
        previewItem.appendChild(img);
    } else if (file.type.startsWith('video/')) {
        const video = document.createElement('video');
        video.src = objectURL;
        video.preload = 'metadata';
        video.muted = true;
        previewItem.appendChild(video);
        const playIcon = document.createElement('div');
        playIcon.style.cssText = `
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0,0,0,0.6);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            pointer-events: none;
            z-index: 2;
            border: 2px solid rgba(255,255,255,0.5);
        `;
        playIcon.innerHTML = '<i class="fas fa-play" style="margin-left: 3px;"></i>';
        previewItem.appendChild(playIcon);
    }
    
    const clickHint = document.createElement('div');
    clickHint.className = 'click-hint';
    clickHint.textContent = 'Klik untuk pratinjau';
    previewItem.appendChild(clickHint);
    
    const fileName = document.createElement('div');
    fileName.className = 'file-name';
    fileName.textContent = file.name.length > 20 ? file.name.substring(0, 18) + '...' : file.name;
    previewItem.appendChild(fileName);
    
    const removeBtn = document.createElement('button');
    removeBtn.className = 'remove-preview';
    removeBtn.innerHTML = '<i class="fas fa-times"></i>';
    removeBtn.type = 'button';
    removeBtn.onclick = function(e) {
        e.stopPropagation();
        removeFile(file.name);
    };
    previewItem.appendChild(removeBtn);
    
    previewContainer.appendChild(previewItem);
    previewContainer.style.display = 'flex';
}

function removeFile(filename) {
    if (fileObjectURLs[filename]) {
        URL.revokeObjectURL(fileObjectURLs[filename]);
        delete fileObjectURLs[filename];
    }
    
    filesArray = filesArray.filter(f => f.name !== filename);
    updateFileInput();
    refreshPreview();
    
    if (filesArray.length === 0) {
        previewContainer.style.display = 'none';
    }
}

function refreshPreview() {
    if (!previewContainer) return;
    previewContainer.innerHTML = '';
    
    filesArray.forEach(file => {
        const fileType = ALLOWED_TYPES[file.type] || 'File';
        const objectURL = URL.createObjectURL(file);
        fileObjectURLs[file.name] = objectURL;
        
        const previewItem = document.createElement('div');
        previewItem.className = 'preview-item';
        previewItem.setAttribute('data-filename', file.name);
        previewItem.setAttribute('data-filetype', file.type);
        
        previewItem.addEventListener('click', function(e) {
            if (e.target.closest('.remove-preview')) return;
            openPreviewModal(file);
        });
        
        const badge = document.createElement('div');
        badge.className = 'preview-type-badge';
        badge.textContent = fileType;
        previewItem.appendChild(badge);
        
        if (file.type.startsWith('image/')) {
            const img = document.createElement('img');
            img.src = objectURL;
            img.alt = file.name;
            img.loading = 'lazy';
            previewItem.appendChild(img);
        } else if (file.type.startsWith('video/')) {
            const video = document.createElement('video');
            video.src = objectURL;
            video.preload = 'metadata';
            video.muted = true;
            previewItem.appendChild(video);
            const playIcon = document.createElement('div');
            playIcon.style.cssText = `
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: rgba(0,0,0,0.6);
                color: white;
                width: 40px;
                height: 40px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 18px;
                pointer-events: none;
                z-index: 2;
                border: 2px solid rgba(255,255,255,0.5);
            `;
            playIcon.innerHTML = '<i class="fas fa-play" style="margin-left: 3px;"></i>';
            previewItem.appendChild(playIcon);
        }
        
        const clickHint = document.createElement('div');
        clickHint.className = 'click-hint';
        clickHint.textContent = 'Klik untuk pratinjau';
        previewItem.appendChild(clickHint);
        
        const fileName = document.createElement('div');
        fileName.className = 'file-name';
        fileName.textContent = file.name.length > 20 ? file.name.substring(0, 18) + '...' : file.name;
        previewItem.appendChild(fileName);
        
        const removeBtn = document.createElement('button');
        removeBtn.className = 'remove-preview';
        removeBtn.innerHTML = '<i class="fas fa-times"></i>';
        removeBtn.type = 'button';
        removeBtn.onclick = function(e) {
            e.stopPropagation();
            removeFile(file.name);
        };
        previewItem.appendChild(removeBtn);
        
        previewContainer.appendChild(previewItem);
    });
    
    if (filesArray.length > 0) {
        previewContainer.style.display = 'flex';
    }
}

function updateFileInput() {
    if (!fileInput) return;
    const dataTransfer = new DataTransfer();
    filesArray.forEach(file => {
        dataTransfer.items.add(file);
    });
    fileInput.files = dataTransfer.files;
}

// ============================================
// DYNAMIC MODAL PREVIEW WITH ASPECT RATIO
// ============================================

function openPreviewModal(file) {
    if (!file) return;
    currentPreviewFile = file;
    
    const fileType = ALLOWED_TYPES[file.type] || 'File';
    const fileIcon = file.type.startsWith('image/') ? 'fa-image' : 'fa-video';
    
    // Set title
    previewModalTitle.innerHTML = `
        <i class="fas ${fileIcon} file-type-icon"></i>
        <span>Pratinjau: ${file.name.length > 40 ? file.name.substring(0, 38) + '...' : file.name}</span>
    `;
    
    // Get file info
    const fileSize = formatFileSize(file.size);
    fileInfoName.textContent = file.name;
    fileInfoSize.textContent = fileSize;
    
    // Set content
    const objectURL = fileObjectURLs[file.name] || URL.createObjectURL(file);
    
    // Remove previous content classes
    previewModalContent.className = 'preview-modal-content';
    
    let contentHTML = '';
    let isImage = false;
    let isVideo = false;
    
    if (file.type.startsWith('image/')) {
        isImage = true;
        previewModalContent.classList.add('image-preview');
        contentHTML = `
            <img src="${objectURL}" alt="${file.name}" loading="lazy" id="previewImage">
        `;
    } else if (file.type.startsWith('video/')) {
        isVideo = true;
        previewModalContent.classList.add('video-preview');
        contentHTML = `
            <video controls autoplay preload="metadata" id="previewVideo">
                <source src="${objectURL}" type="${file.type}">
                Browser Anda tidak mendukung pemutar video.
            </video>
        `;
    } else {
        contentHTML = `
            <div class="preview-error">
                <i class="fas fa-file"></i>
                <p>Tipe file tidak didukung untuk pratinjau</p>
                <p style="font-size: 0.8rem; opacity: 0.7;">${file.type || 'Tidak diketahui'}</p>
            </div>
        `;
    }
    
    previewModalBody.innerHTML = contentHTML;
    
    // Get image/video dimensions after load
    if (isImage) {
        const img = document.getElementById('previewImage');
        if (img) {
            img.onload = function() {
                const width = this.naturalWidth;
                const height = this.naturalHeight;
                fileInfoResolution.textContent = `${width} x ${height} px`;
                adjustModalSize(width, height, 'image');
            };
            // If already loaded
            if (img.complete) {
                const width = img.naturalWidth;
                const height = img.naturalHeight;
                fileInfoResolution.textContent = `${width} x ${height} px`;
                adjustModalSize(width, height, 'image');
            }
        }
    } else if (isVideo) {
        const video = document.getElementById('previewVideo');
        if (video) {
            video.onloadedmetadata = function() {
                const width = this.videoWidth;
                const height = this.videoHeight;
                fileInfoResolution.textContent = `${width} x ${height} px`;
                adjustModalSize(width, height, 'video');
            };
            // If metadata already loaded
            if (video.readyState >= 1) {
                const width = video.videoWidth;
                const height = video.videoHeight;
                fileInfoResolution.textContent = `${width} x ${height} px`;
                adjustModalSize(width, height, 'video');
            }
        }
    } else {
        fileInfoResolution.textContent = '-';
    }
    
    // Show modal
    previewModal.classList.add('active');
    document.body.style.overflow = 'hidden';
    
    // Focus trap
    setTimeout(() => {
        previewModalClose.focus();
    }, 100);
}

function adjustModalSize(width, height, type) {
    if (!width || !height) return;
    
    // Max dimensions
    const maxWidth = Math.min(window.innerWidth * 0.9, 1200);
    const maxHeight = window.innerHeight * 0.75; // 75% of viewport height for content
    
    // Calculate ideal dimensions maintaining aspect ratio
    let idealWidth = width;
    let idealHeight = height;
    
    // Scale down if too large
    if (idealWidth > maxWidth) {
        const ratio = maxWidth / idealWidth;
        idealWidth = maxWidth;
        idealHeight = idealHeight * ratio;
    }
    
    if (idealHeight > maxHeight) {
        const ratio = maxHeight / idealHeight;
        idealHeight = maxHeight;
        idealWidth = idealWidth * ratio;
    }
    
    // Apply to modal content
    if (previewModalContent) {
        // Set min width for very small images
        const minWidth = Math.min(idealWidth, 320);
        const minHeight = Math.min(idealHeight, 200);
        
        previewModalContent.style.width = Math.max(idealWidth, minWidth) + 'px';
        previewModalContent.style.height = 'auto';
        previewModalContent.style.maxWidth = Math.min(idealWidth + 40, maxWidth) + 'px';
        previewModalContent.style.maxHeight = (idealHeight + 80) + 'px';
        
        // Set body size
        const body = previewModalBody;
        if (body) {
            body.style.width = idealWidth + 'px';
            body.style.height = idealHeight + 'px';
            body.style.minWidth = Math.min(idealWidth, 280) + 'px';
            body.style.minHeight = Math.min(idealHeight, 150) + 'px';
        }
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function closePreviewModal() {
    previewModal.classList.remove('active');
    document.body.style.overflow = '';
    
    // Reset modal size
    if (previewModalContent) {
        previewModalContent.style.width = '';
        previewModalContent.style.height = '';
        previewModalContent.style.maxWidth = '';
        previewModalContent.style.maxHeight = '';
    }
    
    if (previewModalBody) {
        previewModalBody.style.width = '';
        previewModalBody.style.height = '';
        previewModalBody.style.minWidth = '';
        previewModalBody.style.minHeight = '';
    }
    
    // Cleanup video/audio
    const video = previewModalBody ? previewModalBody.querySelector('video') : null;
    if (video) {
        video.pause();
        video.removeAttribute('src');
        video.load();
    }
    
    // Clear content after animation
    setTimeout(() => {
        if (!previewModal.classList.contains('active')) {
            if (previewModalBody) {
                previewModalBody.innerHTML = `
                    <div class="preview-loading">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Memuat pratinjau...</p>
                    </div>
                `;
            }
        }
    }, 300);
}

// Handle window resize untuk update modal size
let resizeTimeout;
window.addEventListener('resize', function() {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(() => {
        if (previewModal.classList.contains('active') && currentPreviewFile) {
            // Re-open modal to recalculate size
            const file = currentPreviewFile;
            // Get current dimensions from the media element
            const img = document.getElementById('previewImage');
            const video = document.getElementById('previewVideo');
            
            if (img && img.complete) {
                adjustModalSize(img.naturalWidth, img.naturalHeight, 'image');
            } else if (video && video.readyState >= 1) {
                adjustModalSize(video.videoWidth, video.videoHeight, 'video');
            }
        }
    }, 250);
});

// Modal event listeners
if (previewModalClose) {
    previewModalClose.addEventListener('click', closePreviewModal);
}

if (previewModalBtnClose) {
    previewModalBtnClose.addEventListener('click', closePreviewModal);
}

if (previewModalOverlay) {
    previewModalOverlay.addEventListener('click', closePreviewModal);
}

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && previewModal.classList.contains('active')) {
        closePreviewModal();
    }
});

// ============================================
// RESET FORM
// ============================================

const resetBtn = document.getElementById('resetBtn');
if (resetBtn) {
    resetBtn.addEventListener('click', (e) => {
        e.preventDefault();
        const form = document.getElementById('kegiatanForm');
        if (form) {
            form.reset();
            if (fileInput) {
                fileInput.value = '';
            }
            Object.values(fileObjectURLs).forEach(url => URL.revokeObjectURL(url));
            fileObjectURLs = {};
            if (previewContainer) {
                previewContainer.innerHTML = '';
                previewContainer.style.display = 'none';
            }
            filesArray = [];
            
            document.querySelectorAll('.form-group input, .form-group select, .form-group textarea').forEach(el => {
                el.style.borderColor = '#d4dec4';
            });
            
            if (previewModal.classList.contains('active')) {
                closePreviewModal();
            }
        }
    });
}

// ============================================
// TOAST NOTIFICATION
// ============================================

function showToast(message, isError = false) {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toastMessage');
    const toastIcon = toast ? toast.querySelector('i') : null;
    
    if (!toast || !toastMessage) {
        console.log('Toast elements not found:', message);
        alert(message);
        return;
    }
    
    toastMessage.textContent = message;
    if (isError) {
        if (toastIcon) {
            toastIcon.className = 'fas fa-exclamation-circle';
            toastIcon.style.color = '#c62828';
        }
        toast.style.borderLeftColor = '#c62828';
    } else {
        if (toastIcon) {
            toastIcon.className = 'fas fa-check-circle';
            toastIcon.style.color = '#2BA24C';
        }
        toast.style.borderLeftColor = '#436850';
    }
    toast.classList.add('show');
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

// ============================================
// LOGOUT
// ============================================

const logoutBtn = document.getElementById('logoutBtn');
if (logoutBtn) {
    logoutBtn.addEventListener('click', async () => {
        try {
            const response = await fetch('logout.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' }
            });
            const data = await response.json();
            if (data.success) {
                showToast('Berhasil logout!');
                setTimeout(() => {
                    window.location.href = 'login.php';
                }, 1000);
            } else {
                showToast('Gagal logout', true);
            }
        } catch (error) {
            console.error('Logout error:', error);
            showToast('Terjadi kesalahan saat logout', true);
        }
    });
}

// ============================================
// FORM SUBMIT VALIDATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('kegiatanForm');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            const namaKegiatan = document.querySelector('input[name="nama_kegiatan"]');
            const jenisKegiatan = document.querySelector('select[name="jenis_kegiatan"]');
            const volume = document.querySelector('input[name="volume"]');
            const tanggal = document.querySelector('input[name="tanggal_kegiatan"]');
            const keterangan = document.querySelector('textarea[name="keterangan"]');
            
            let errors = [];
            
            [namaKegiatan, jenisKegiatan, volume, tanggal, keterangan].forEach(el => {
                if (el) el.style.borderColor = '#d4dec4';
            });
            
            if (namaKegiatan && namaKegiatan.value.trim() === '') {
                errors.push('Nama kegiatan wajib diisi');
                namaKegiatan.style.borderColor = '#c62828';
            }
            
            if (jenisKegiatan && jenisKegiatan.value === '') {
                errors.push('Jenis kegiatan wajib dipilih');
                jenisKegiatan.style.borderColor = '#c62828';
            }
            
            if (volume && volume.value.trim() === '') {
                errors.push('Volume/durasi kegiatan wajib diisi');
                volume.style.borderColor = '#c62828';
            }
            
            if (tanggal && tanggal.value === '') {
                errors.push('Tanggal kegiatan wajib diisi');
                tanggal.style.borderColor = '#c62828';
            }
            
            if (keterangan && keterangan.value.trim() === '') {
                errors.push('Keterangan wajib diisi');
                keterangan.style.borderColor = '#c62828';
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                showToast(errors.join(', '), true);
                return false;
            }
            
            return true;
        });
    }
});

// ============================================
// AUTO HIDE SUCCESS ALERT
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    const alertSuccess = document.querySelector('.alert-success');
    
    if (alertSuccess) {
        setTimeout(function() {
            alertSuccess.classList.add('fade-out');
            setTimeout(function() {
                alertSuccess.style.display = 'none';
            }, 500);
        }, 3000);
    }
});

// ============================================
// FILTER FORM
// ============================================

const filterForm = document.getElementById('filterBulanForm');
if (filterForm) {
    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const bulan = document.getElementById('bulanSelect').value;
        const tahun = document.getElementById('tahunSelect').value;
        window.location.href = `instruktur_dashboard.php?bulan=${bulan}&tahun=${tahun}`;
    });
}

// ============================================
// AUTO REFRESH CHART
// ============================================

setInterval(() => {
    fetch('api/get-dashboard-data.php')
        .then(res => res.json())
        .then(data => {
            if (data.success && data.chartLabels) {
                window.chartLabels = data.chartLabels;
                window.chartData = data.chartData;
                renderChart();
            }
        })
        .catch(err => console.error('Chart refresh error:', err));
}, 30000);