// ============================================
// CHART DISTRIBUSI KEGIATAN
// ============================================
const chartLabels = window.chartLabels || [];
const chartData = window.chartData || [];
const ctx = document.getElementById('activityChart').getContext('2d');

const gradient = ctx.createLinearGradient(0, 0, 0, 200);
gradient.addColorStop(0, '#8a9a7a');
gradient.addColorStop(1, '#436850');

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: chartLabels,
        datasets: [{
            label: 'Jumlah Kegiatan',
            data: chartData,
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

// ============================================
// CALENDAR FUNCTIONALITY
// ============================================
let currentMonth = new Date().getMonth();
let currentYear = new Date().getFullYear();
const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function renderCalendar() {
    document.getElementById('currentMonthYear').innerHTML = `${monthNames[currentMonth]}, ${currentYear}`;
    const firstDay = new Date(currentYear, currentMonth, 1).getDay();
    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
    let html = '';
    const weekdays = ['MIN', 'SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB'];
    weekdays.forEach(day => { html += `<div class="cal-weekday">${day}</div>`; });
    for (let i = 0; i < firstDay; i++) { html += `<div class="cal-date"></div>`; }
    const today = new Date();
    for (let i = 1; i <= daysInMonth; i++) {
        const isToday = (today.getDate() === i && today.getMonth() === currentMonth && today.getFullYear() === currentYear);
        html += `<div class="cal-date ${isToday ? 'today' : ''}">${i}</div>`;
    }
    document.getElementById('calendarGrid').innerHTML = html;
}

document.getElementById('prevMonth')?.addEventListener('click', () => {
    currentMonth--;
    if (currentMonth < 0) { currentMonth = 11; currentYear--; }
    renderCalendar();
});
document.getElementById('nextMonth')?.addEventListener('click', () => {
    currentMonth++;
    if (currentMonth > 11) { currentMonth = 0; currentYear++; }
    renderCalendar();
});
renderCalendar();

// ============================================
// PROFILE PHOTO PREVIEW & UPLOAD
// ============================================
const uploadBtn = document.getElementById('uploadPhotoBtn');
const photoInput = document.getElementById('profilePhotoInput');
const previewImg = document.getElementById('profilePhotoPreview');
const placeholder = document.getElementById('profilePhotoPlaceholder');

if (uploadBtn) {
    uploadBtn.addEventListener('click', () => photoInput.click());
    photoInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                if (previewImg) {
                    previewImg.src = event.target.result;
                    previewImg.style.display = 'block';
                    if (placeholder) placeholder.style.display = 'none';
                }
                // Auto submit upload form
                const formData = new FormData();
                formData.append('profile_photo', file);
                formData.append('action', 'upload_photo');
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                }).then(response => response.text()).then(() => {
                    showToast('Foto profil berhasil diupload!');
                    setTimeout(() => location.reload(), 1000);
                }).catch(() => showToast('Gagal upload foto', true));
            };
            reader.readAsDataURL(file);
        }
    });
}

// ============================================
// TOAST NOTIFICATION FUNCTION
// ============================================
function showToast(message, isError = false) {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toastMessage');
    const toastIcon = toast.querySelector('i');
    toastMessage.textContent = message;
    if (isError) {
        toastIcon.className = 'fas fa-exclamation-circle';
        toastIcon.style.color = '#c62828';
        toast.style.borderLeftColor = '#c62828';
    } else {
        toastIcon.className = 'fas fa-check-circle';
        toastIcon.style.color = '#2e7d32';
        toast.style.borderLeftColor = '#436850';
    }
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 3000);
}

// ============================================
// LOGOUT FUNCTIONALITY
// ============================================
document.getElementById('logoutBtn')?.addEventListener('click', async () => {
    try {
        const response = await fetch('logout.php', { method: 'POST', headers: { 'Content-Type': 'application/json' } });
        const data = await response.json();
        if (data.success) {
            showToast('Berhasil logout!');
            setTimeout(() => location.href = 'login.php', 1000);
        } else {
            showToast('Gagal logout', true);
        }
    } catch (error) {
        showToast('Terjadi kesalahan saat logout', true);
    }
});

// ============================================
// HILANGKAN ALERT SUCCESS HIJAU OTOMATIS SETELAH 2 DETIK
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const alertSuccess = document.querySelector('.alert-success');
    
    if (alertSuccess) {
        // Set timeout 2 detik
        setTimeout(function() {
            // Tambahkan efek fade out
            alertSuccess.style.transition = 'opacity 0.5s ease';
            alertSuccess.style.opacity = '0';
            
            // Setelah fade out, sembunyikan element
            setTimeout(function() {
                alertSuccess.style.display = 'none';
            }, 500);
        }, 2000); // 2 detik
    }
});
// ============================================
// REAL-TIME PROFILE UPDATE (TAMBAHKAN)
// ============================================

async function refreshProfileData() {
    try {
        const response = await fetch('api/get-profile-data.php');
        const data = await response.json();
        
        if (data.success) {
            // Update sidebar user name
            const sidebarUserName = document.querySelector('.sidebar-user-name');
            const topUserName = document.querySelector('.user-name');
            
            if (sidebarUserName) sidebarUserName.textContent = data.data.nama_lengkap;
            if (topUserName) topUserName.textContent = data.data.nama_lengkap;
            
            // Update welcome banner
            const welcomeTitle = document.querySelector('.welcome-text h2');
            if (welcomeTitle) {
                welcomeTitle.innerHTML = `Selamat Datang, ${escapeHtml(data.data.nama_lengkap)}`;
            }
        }
    } catch (error) {
        console.error('Refresh profile error:', error);
    }
}

// Panggil refresh profile setelah update
const originalSubmitHandler = document.querySelector('#profileDataForm')?.onsubmit;
if (document.querySelector('#profileDataForm')) {
    document.querySelector('#profileDataForm').addEventListener('submit', async (e) => {
        // Biarkan submit berjalan normal
        setTimeout(() => {
            refreshProfileData();
        }, 1000);
    });
}