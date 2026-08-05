// CHART.JS dengan gradient custom - Earthy Sage Theme
const ctx = document.getElementById('activityBarChart').getContext('2d');
const gradientBar = ctx.createLinearGradient(0, 0, 0, 200);
gradientBar.addColorStop(0, '#8a9a7a');
gradientBar.addColorStop(1, '#436850');

const chartLabels = window.chartLabels || [];
const chartData = window.chartData || [];

let barChart;

if (chartLabels.length > 0 && chartData.some(v => v > 0)) {
    barChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Jumlah Kegiatan',
                data: chartData,
                backgroundColor: gradientBar,
                borderRadius: 6,
                barPercentage: 0.7,
                categoryPercentage: 0.85,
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
                    padding: 8,
                    cornerRadius: 6,
                    titleFont: { size: 11 },
                    bodyFont: { size: 10 }
                }
            },
            scales: {
                y: {
                    grid: { color: '#e8ede0', drawBorder: false },
                    beginAtZero: true,
                    ticks: { 
                        stepSize: Math.ceil(Math.max(...chartData, 5) / 5),
                        font: { size: 9, color: '#5a6e4a' }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 9, weight: '500', color: '#5a6e4a' } }
                }
            },
            layout: {
                padding: { top: 4, bottom: 4, left: 4, right: 4 }
            }
        }
    });
} else {
    // Tampilkan pesan jika tidak ada data
    ctx.fillStyle = '#f8f9f5';
    ctx.fillRect(0, 0, ctx.canvas.width, ctx.canvas.height);
    ctx.fillStyle = '#5a6e4a';
    ctx.font = '11px Montserrat';
    ctx.textAlign = 'center';
    ctx.fillText('Belum ada data kegiatan', ctx.canvas.width / 2, ctx.canvas.height / 2);
}

// Calendar functionality
let currentDate = new Date();
let currentMonth = currentDate.getMonth();
let currentYear = currentDate.getFullYear();

function renderCalendar() {
    const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    document.getElementById('currentMonthYear').innerHTML = `${monthNames[currentMonth]}, ${currentYear}`;
    
    const firstDay = new Date(currentYear, currentMonth, 1);
    const lastDay = new Date(currentYear, currentMonth + 1, 0);
    const startingDay = firstDay.getDay();
    const totalDays = lastDay.getDate();
    
    let calendarHTML = '';
    const weekdays = ['MIN', 'SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB'];
    weekdays.forEach(day => {
        calendarHTML += `<div class="cal-weekday">${day}</div>`;
    });
    
    for (let i = 0; i < startingDay; i++) {
        calendarHTML += `<div class="cal-date"></div>`;
    }
    
    const today = new Date();
    for (let i = 1; i <= totalDays; i++) {
        const isToday = (today.getDate() === i && today.getMonth() === currentMonth && today.getFullYear() === currentYear);
        calendarHTML += `<div class="cal-date ${isToday ? 'today' : ''}">${i}</div>`;
    }
    
    document.getElementById('calendarGrid').innerHTML = calendarHTML;
}

// Event listeners for calendar navigation
document.getElementById('prevMonth').addEventListener('click', () => {
    currentMonth--;
    if (currentMonth < 0) {
        currentMonth = 11;
        currentYear--;
    }
    renderCalendar();
});

document.getElementById('nextMonth').addEventListener('click', () => {
    currentMonth++;
    if (currentMonth > 11) {
        currentMonth = 0;
        currentYear++;
    }
    renderCalendar();
});

// Initialize calendar
renderCalendar();

// Toast notification function
function showToast(message, isError = false) {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toastMessage');
    const toastIcon = toast.querySelector('i');
    
    toastMessage.textContent = message;
    if (isError) {
        toastIcon.className = 'fas fa-exclamation-circle';
        toastIcon.style.color = '#E65A5A';
        toast.style.borderLeftColor = '#E65A5A';
    } else {
        toastIcon.className = 'fas fa-check-circle';
        toastIcon.style.color = '#2BA24C';
        toast.style.borderLeftColor = '#436850';
    }
    toast.classList.add('show');
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

// Logout functionality with AJAX
document.getElementById('logoutBtn').addEventListener('click', async () => {
    try {
        const response = await fetch('logout.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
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
        console.error('Error:', error);
        showToast('Terjadi kesalahan saat logout', true);
    }
});

// Read More button
document.getElementById('readmoreBtn').addEventListener('click', () => {
    window.location.href = 'reports.php';
});

// Optional: Add click handlers for calendar dates
document.addEventListener('click', function(e) {
    if (e.target.classList && e.target.classList.contains('cal-date') && e.target.textContent) {
        const selectedDate = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(e.target.textContent).padStart(2, '0')}`;
        showToast(`Memfilter laporan untuk tanggal: ${selectedDate}`);
        // You can add filtering logic here
    }
});

// ============================================
// REAL-TIME DASHBOARD AUTO REFRESH
// ============================================

let dashboardRefreshInterval;

async function refreshDashboard() {
    try {
        const response = await fetch('api/get-dashboard-data.php');
        const data = await response.json();
        
        if (data.success) {
            // Update stat cards
            const statNumbers = document.querySelectorAll('.stat-number');
            if (statNumbers[0]) statNumbers[0].innerText = data.totalReports;
            if (statNumbers[1]) statNumbers[1].innerText = data.totalInstructors;
            
            // Update welcome banner
            const welcomeText = document.querySelector('.welcome-text p');
            if (welcomeText) {
                welcomeText.innerHTML = `Hari ini Anda memiliki <strong>${data.totalReports}</strong> total laporan kegiatan yang perlu dikelola. 
                Pantau dan kelola semua kegiatan panti sosial dengan lebih mudah.`;
            }
            
            // Update chart
            if (window.barChart) {
                window.barChart.data.labels = data.chartLabels;
                window.barChart.data.datasets[0].data = data.chartData;
                window.barChart.update();
            }
        }
    } catch (error) {
        console.error('Refresh dashboard error:', error);
    }
}

// Auto refresh setiap 15 detik
function startAutoRefresh() {
    if (dashboardRefreshInterval) clearInterval(dashboardRefreshInterval);
    dashboardRefreshInterval = setInterval(refreshDashboard, 15000);
}

function stopAutoRefresh() {
    if (dashboardRefreshInterval) clearInterval(dashboardRefreshInterval);
}

// Start auto refresh saat halaman dimuat
document.addEventListener('DOMContentLoaded', () => {
    startAutoRefresh();
    refreshDashboard();
});

// Stop auto refresh saat halaman ditutup
window.addEventListener('beforeunload', stopAutoRefresh);