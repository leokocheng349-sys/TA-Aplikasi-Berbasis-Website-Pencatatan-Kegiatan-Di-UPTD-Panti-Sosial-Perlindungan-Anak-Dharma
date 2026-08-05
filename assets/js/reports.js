// ============================================
// SOFT DELETE - Pindahkan ke Recycle Bin
// ============================================

window.softDeleteReport = function(id) {
    if (confirm('Apakah Anda yakin ingin memindahkan laporan ini ke Recycle Bin?')) {
        // Kirim request via fetch
        fetch(`api/soft-delete-report.php?id=${id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Laporan berhasil dipindahkan ke Recycle Bin!');
                // Refresh halaman untuk update data
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast('Gagal memindahkan laporan', true);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Terjadi kesalahan', true);
        });
    }
};

// ============================================
// RECYCLE BIN MODAL FUNCTIONS
// ============================================

let recycleBinData = [];

// Buka Modal Recycle Bin
window.openRecycleBinModal = function() {
    const modal = document.getElementById('recycleBinModal');
    if (!modal) return;
    
    // Tampilkan loading
    document.getElementById('recycleLoading').style.display = 'block';
    document.getElementById('recycleEmpty').style.display = 'none';
    document.getElementById('recycleContent').style.display = 'none';
    
    modal.classList.add('is-active');
    document.body.style.overflow = 'hidden';
    
    // Load data
    loadRecycleBinData();
};

// Tutup Modal Recycle Bin
window.closeRecycleBinModal = function() {
    const modal = document.getElementById('recycleBinModal');
    if (!modal) return;
    
    modal.classList.remove('is-active');
    document.body.style.overflow = '';
};

// Load data Recycle Bin via AJAX
function loadRecycleBinData() {
    fetch('api/get-recycle-bin.php')
        .then(response => response.json())
        .then(data => {
            document.getElementById('recycleLoading').style.display = 'none';
            
            if (data.success && data.data && data.data.length > 0) {
                recycleBinData = data.data;
                document.getElementById('recycleContent').style.display = 'block';
                document.getElementById('recycleEmpty').style.display = 'none';
                renderRecycleTable(data.data);
                document.getElementById('recycleCount').textContent = data.data.length + ' item';
            } else {
                document.getElementById('recycleEmpty').style.display = 'block';
                document.getElementById('recycleContent').style.display = 'none';
                document.getElementById('recycleCount').textContent = '0 item';
            }
        })
        .catch(error => {
            console.error('Error loading recycle bin:', error);
            document.getElementById('recycleLoading').style.display = 'none';
            document.getElementById('recycleEmpty').style.display = 'block';
            document.getElementById('recycleEmpty').querySelector('p').textContent = 'Gagal memuat data';
            showToast('Gagal memuat data Recycle Bin', true);
        });
}

// Render tabel Recycle Bin
function renderRecycleTable(data) {
    const tbody = document.getElementById('recycleTableBody');
    if (!tbody) return;
    
    let html = '';
    data.forEach((item, index) => {
        const deletedAt = new Date(item.deleted_at);
        const formattedDate = deletedAt.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        
        html += `
            <tr>
                <td>${index + 1}</td>
                <td><strong>${escapeHtml(item.nama_kegiatan)}</strong></td>
                <td>${escapeHtml(item.jenis_kegiatan_nama || '-')}</td>
                <td>${escapeHtml(item.instruktur_nama || '-')}</td>
                <td>${formatDate(item.tanggal_kegiatan)}</td>
                <td>${item.volume}</td>
                <td class="recycle-deleted-at">
                    <i class="fas fa-clock" style="margin-right: 4px;"></i>
                    ${formattedDate}
                </td>
                <td>
                    <div class="recycle-action-buttons">
                        <button class="recycle-btn-restore" onclick="restoreFromModal(${item.id})" title="Pulihkan">
                            <i class="fas fa-undo"></i>
                        </button>
                        <button class="recycle-btn-force-delete" onclick="forceDeleteFromModal(${item.id})" title="Hapus Permanen">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

// Restore dari Modal
window.restoreFromModal = function(id) {
    if (!confirm('Apakah Anda yakin ingin memulihkan laporan ini?')) return;
    
    fetch(`api/restore-report.php?id=${id}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Laporan berhasil dipulihkan!');
            loadRecycleBinData(); // Refresh data
            updateTrashCount(); // Update badge
        } else {
            showToast('Gagal memulihkan laporan', true);
        }
    })
    .catch(error => {
        console.error('Error restoring:', error);
        showToast('Terjadi kesalahan', true);
    });
};

// Force Delete dari Modal
window.forceDeleteFromModal = function(id) {
    if (!confirm('Apakah Anda yakin ingin menghapus laporan ini secara permanen? Tindakan ini tidak dapat dibatalkan!')) return;
    
    fetch(`api/force-delete-report.php?id=${id}`, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Laporan berhasil dihapus permanen!');
            loadRecycleBinData(); // Refresh data
            updateTrashCount(); // Update badge
        } else {
            showToast('Gagal menghapus laporan', true);
        }
    })
    .catch(error => {
        console.error('Error force deleting:', error);
        showToast('Terjadi kesalahan', true);
    });
};

// Restore All dari Modal
document.getElementById('restoreAllFromModal')?.addEventListener('click', function() {
    if (!confirm('Apakah Anda yakin ingin memulihkan SEMUA laporan di Recycle Bin?')) return;
    
    fetch('api/restore-all-reports.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Semua laporan berhasil dipulihkan!');
            loadRecycleBinData();
            updateTrashCount();
        } else {
            showToast('Gagal memulihkan semua laporan', true);
        }
    })
    .catch(error => {
        console.error('Error restoring all:', error);
        showToast('Terjadi kesalahan', true);
    });
});

// Empty Trash dari Modal
document.getElementById('emptyTrashFromModal')?.addEventListener('click', function() {
    if (!confirm('Apakah Anda yakin ingin menghapus SEMUA laporan di Recycle Bin secara permanen? Tindakan ini tidak dapat dibatalkan!')) return;
    
    fetch('api/empty-trash.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Recycle Bin berhasil dikosongkan!');
            loadRecycleBinData();
            updateTrashCount();
        } else {
            showToast('Gagal mengosongkan Recycle Bin', true);
        }
    })
    .catch(error => {
        console.error('Error emptying trash:', error);
        showToast('Terjadi kesalahan', true);
    });
});

// Refresh Recycle Bin
window.refreshRecycleBin = function() {
    loadRecycleBinData();
    showToast('Data berhasil diperbarui');
};

// Update badge di tombol trigger dan stat card
function updateTrashCount() {
    fetch('api/get-trash-count.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const count = data.count;
                
                // Update badge di header
                const badge = document.getElementById('trashBadgeHeader');
                const trashBtn = document.querySelector('.btn-trash');
                if (badge) {
                    if (count > 0) {
                        badge.textContent = count;
                        badge.style.display = 'inline';
                        if (trashBtn) trashBtn.classList.add('has-items');
                    } else {
                        badge.style.display = 'none';
                        if (trashBtn) trashBtn.classList.remove('has-items');
                    }
                }
                
                // Update stat card
                const statNumber = document.querySelector('.stat-card.trash-stat .stat-number.trash-count');
                const statCard = document.querySelector('.stat-card.trash-stat');
                if (statNumber) {
                    statNumber.textContent = count;
                }
                if (statCard) {
                    if (count > 0) {
                        statCard.classList.add('has-items');
                    } else {
                        statCard.classList.remove('has-items');
                    }
                }
            }
        })
        .catch(error => console.error('Error updating trash count:', error));
}

// ============================================
// TOAST NOTIFICATION
// ============================================

function showToast(message, isError = false) {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toastMessage');
    const toastIcon = toast ? toast.querySelector('i') : null;
    
    if (!toast || !toastMessage) {
        alert(message);
        return;
    }
    
    toastMessage.textContent = message;
    if (isError) {
        if (toastIcon) toastIcon.className = 'fas fa-exclamation-circle';
        toast.style.borderLeftColor = '#c62828';
    } else {
        if (toastIcon) toastIcon.className = 'fas fa-check-circle';
        toast.style.borderLeftColor = '#436850';
    }
    toast.classList.add('show');
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function formatDate(dateStr) {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('id-ID', { 
        day: '2-digit', 
        month: 'short', 
        year: 'numeric' 
    });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ============================================
// MODAL MULTI-FILE HANDLER
// ============================================

function initMultiFileModal() {
    const modal = document.getElementById('docModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalSubtitle = document.getElementById('modalSubtitle');
    const singleFileView = document.getElementById('singleFileView');
    const multiFileView = document.getElementById('multiFileView');
    const singlePreviewImage = document.getElementById('singlePreviewImage');
    const multiPreviewImage = document.getElementById('multiPreviewImage');
    const fileListContainer = document.getElementById('fileListContainer');
    const singleDownloadBtn = document.getElementById('singleDownloadBtn');
    const downloadAllBtn = document.getElementById('downloadAllBtn');

    if (!modal) return;

    let currentFiles = [];
    let currentKegiatan = '';

    window.openMultiFileModal = function(filesArray, kegiatanTitle) {
        if (!filesArray || !Array.isArray(filesArray) || filesArray.length === 0) {
            showToast('Tidak ada file untuk ditampilkan', true);
            return;
        }
        
        currentFiles = filesArray;
        currentKegiatan = kegiatanTitle;
        
        modalTitle.textContent = 'Dokumentasi Kegiatan';
        modalSubtitle.textContent = kegiatanTitle + ' (' + currentFiles.length + ' berkas)';
        
        if (currentFiles.length === 1) {
            singleFileView.style.display = 'block';
            multiFileView.style.display = 'none';
            singleDownloadBtn.style.display = 'inline-flex';
            downloadAllBtn.style.display = 'none';
            
            const filePath = 'uploads/' + currentFiles[0];
            const fileExtension = currentFiles[0].split('.').pop().toLowerCase();
            const isVideo = ['mp4', 'webm', 'ogg', 'mov'].includes(fileExtension);
            const previewArea = document.querySelector('#singleFileView .preview-area');
            
            if (isVideo) {
                singlePreviewImage.style.display = 'none';
                const videoEl = document.createElement('video');
                videoEl.controls = true;
                videoEl.style.maxWidth = '100%';
                videoEl.style.maxHeight = '350px';
                videoEl.style.borderRadius = '16px';
                const source = document.createElement('source');
                source.src = filePath;
                source.type = 'video/' + fileExtension;
                videoEl.appendChild(source);
                previewArea.innerHTML = '';
                previewArea.appendChild(videoEl);
            } else {
                const existingVideo = previewArea.querySelector('video');
                if (existingVideo) existingVideo.remove();
                singlePreviewImage.style.display = 'block';
                singlePreviewImage.src = filePath;
            }
            
            singleDownloadBtn.href = filePath;
            singleDownloadBtn.setAttribute('download', currentFiles[0]);
        } else {
            singleFileView.style.display = 'none';
            multiFileView.style.display = 'block';
            singleDownloadBtn.style.display = 'none';
            downloadAllBtn.style.display = 'inline-flex';
            
            const firstFile = currentFiles[0];
            const firstFilePath = 'uploads/' + firstFile;
            const firstExt = firstFile.split('.').pop().toLowerCase();
            const isFirstVideo = ['mp4', 'webm', 'ogg', 'mov'].includes(firstExt);
            const previewArea = document.getElementById('multiPreviewArea');
            
            if (isFirstVideo) {
                multiPreviewImage.style.display = 'none';
                const videoEl = document.createElement('video');
                videoEl.controls = true;
                videoEl.style.maxWidth = '100%';
                videoEl.style.maxHeight = '350px';
                videoEl.style.borderRadius = '16px';
                const source = document.createElement('source');
                source.src = firstFilePath;
                source.type = 'video/' + firstExt;
                videoEl.appendChild(source);
                previewArea.innerHTML = '';
                previewArea.appendChild(videoEl);
            } else {
                const existingVideo = previewArea.querySelector('video');
                if (existingVideo) existingVideo.remove();
                multiPreviewImage.style.display = 'block';
                multiPreviewImage.src = firstFilePath;
            }
            
            fileListContainer.innerHTML = '';
            currentFiles.forEach((file, idx) => {
                const filePath = 'uploads/' + file;
                const fileExtension = file.split('.').pop().toLowerCase();
                const isVideo = ['mp4', 'webm', 'ogg', 'mov'].includes(fileExtension);
                const fileIcon = isVideo ? 'fa-video' : 'fa-file-image';
                
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                fileItem.innerHTML = `
                    <div class="file-info">
                        <div class="file-thumb">
                            <i class="fas ${fileIcon}"></i>
                        </div>
                        <div class="file-name">${escapeHtml(file)}</div>
                    </div>
                    <div class="file-actions">
                        <button class="file-action-btn" data-index="${idx}" title="Lihat Pratinjau">
                            <i class="fas fa-eye"></i>
                        </button>
                        <a href="${filePath}" download="${file}" class="file-action-btn" style="text-decoration: none;" title="Unduh">
                            <i class="fas fa-download"></i>
                        </a>
                    </div>
                `;
                
                const previewBtn = fileItem.querySelector('.file-action-btn[data-index]');
                previewBtn.addEventListener('click', (function(i) {
                    return function() { previewFile(i); };
                })(idx));
                
                fileListContainer.appendChild(fileItem);
            });
        }
        
        modal.classList.add('is-active');
        document.body.style.overflow = 'hidden';
    };

    function previewFile(index) {
        if (!currentFiles[index]) {
            showToast('File tidak ditemukan!', true);
            return;
        }
        
        const file = currentFiles[index];
        const filePath = 'uploads/' + file;
        const fileExtension = file.split('.').pop().toLowerCase();
        const isVideo = ['mp4', 'webm', 'ogg', 'mov'].includes(fileExtension);
        const previewArea = document.getElementById('multiPreviewArea');
        
        if (isVideo) {
            const videoEl = document.createElement('video');
            videoEl.controls = true;
            videoEl.style.maxWidth = '100%';
            videoEl.style.maxHeight = '350px';
            videoEl.style.borderRadius = '16px';
            const source = document.createElement('source');
            source.src = filePath;
            source.type = 'video/' + fileExtension;
            videoEl.appendChild(source);
            previewArea.innerHTML = '';
            previewArea.appendChild(videoEl);
        } else {
            const img = document.createElement('img');
            img.src = filePath;
            img.style.maxWidth = '100%';
            img.style.maxHeight = '350px';
            img.style.objectFit = 'contain';
            img.style.borderRadius = '16px';
            img.alt = 'Preview dokumentasi';
            previewArea.innerHTML = '';
            previewArea.appendChild(img);
        }
    }

    window.closeModal = function() {
        if (!modal) return;
        modal.classList.remove('is-active');
        document.body.style.overflow = '';
        singleFileView.style.display = 'none';
        multiFileView.style.display = 'none';
        
        if (singleDownloadBtn) singleDownloadBtn.style.display = 'none';
        if (downloadAllBtn) downloadAllBtn.style.display = 'none';
        
        const multiPreviewArea = document.getElementById('multiPreviewArea');
        if (multiPreviewArea) {
            multiPreviewArea.innerHTML = '<img id="multiPreviewImage" src="" alt="Preview" style="max-width: 100%; max-height: 350px; object-fit: contain;">';
        }
        
        if (fileListContainer) fileListContainer.innerHTML = '';
    };

    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            window.closeModal();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (modal.classList.contains('is-active')) {
                window.closeModal();
            }
            const recycleModal = document.getElementById('recycleBinModal');
            if (recycleModal && recycleModal.classList.contains('is-active')) {
                closeRecycleBinModal();
            }
        }
    });

    if (downloadAllBtn) {
        downloadAllBtn.addEventListener('click', function() {
            if (currentFiles.length === 1) {
                window.open('uploads/' + currentFiles[0], '_blank');
            } else {
                showToast('Untuk multiple file, silakan unduh satu per satu');
            }
        });
    }
}

// ============================================
// DOMContentLoaded - INISIALISASI
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    // Init modal multi-file
    initMultiFileModal();

    // ============================================
    // EXPORT BUTTON
    // ============================================
    const exportBtn = document.getElementById('exportBtn');
    if (exportBtn) {
        exportBtn.addEventListener('click', function() {
            const tanggal = document.getElementById('filterTanggal')?.value || '';
            const jenis = document.getElementById('filterJenis')?.value || '';
            const instrukturId = document.getElementById('filterInstruktur')?.value || '';
            
            let url = 'ekspor-pdf.php?';
            if (tanggal) url += 'tanggal=' + encodeURIComponent(tanggal) + '&';
            if (jenis) url += 'jenis_kegiatan=' + encodeURIComponent(jenis) + '&';
            if (instrukturId && instrukturId !== '') url += 'instruktur_id=' + encodeURIComponent(instrukturId) + '&';
            
            window.open(url, '_blank');
        });
    }

    // ============================================
    // LOGOUT BUTTON
    // ============================================
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', async function() {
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
    // READ MORE BUTTON
    // ============================================
    const readmoreBtn = document.getElementById('readmoreBtn');
    if (readmoreBtn) {
        readmoreBtn.addEventListener('click', function() {
            window.location.href = 'reports.php';
        });
    }

    // ============================================
    // CHECK URL PARAMETERS FOR TOAST
    // ============================================
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('moved_to_trash')) {
        setTimeout(() => showToast('Laporan berhasil dipindahkan ke Recycle Bin!'), 100);
    }
    if (urlParams.has('restored')) {
        setTimeout(() => showToast('Laporan berhasil dipulihkan!'), 100);
    }
    if (urlParams.has('restored_all')) {
        setTimeout(() => showToast('Semua laporan berhasil dipulihkan!'), 100);
    }
    if (urlParams.has('permanently_deleted')) {
        setTimeout(() => showToast('Laporan berhasil dihapus permanen!'), 100);
    }
    if (urlParams.has('trash_emptied')) {
        setTimeout(() => showToast('Recycle Bin berhasil dikosongkan!'), 100);
    }
});