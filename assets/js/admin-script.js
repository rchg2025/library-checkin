document.addEventListener('DOMContentLoaded', function() {
    
    // Daily Check-in Chart (Bar)
    const dailyChartWrapper = document.querySelector('#dailyCheckinChart')?.parentElement;
    if (dailyChartWrapper && typeof lc_admin_data !== 'undefined' && lc_admin_data.daily_chart) {
        if (lc_admin_data.daily_chart.data && lc_admin_data.daily_chart.data.reduce((a, b) => a + b, 0) > 0) {
            const dailyCtx = dailyChartWrapper.querySelector('canvas');
            new Chart(dailyCtx, {
                type: 'bar',
                data: {
                    labels: lc_admin_data.daily_chart.labels,
                    datasets: [{
                        label: 'Số lượt ra vào',
                        data: lc_admin_data.daily_chart.data,
                        backgroundColor: 'rgba(52, 152, 219, 0.7)',
                        borderColor: 'rgba(52, 152, 219, 1)',
                        borderWidth: 1,
                        borderRadius: 5,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
                    plugins: { legend: { display: false } }
                }
            });
        } else {
            dailyChartWrapper.innerHTML = '<p class="lc-no-data-message">Không có dữ liệu lượt ra vào trong 7 ngày qua.</p>';
        }
    }

    // Unit Check-in Chart (Doughnut)
    const unitChartWrapper = document.querySelector('#unitCheckinChart')?.parentElement;
    if (unitChartWrapper && typeof lc_admin_data !== 'undefined' && lc_admin_data.unit_chart) {
        if (lc_admin_data.unit_chart.data && lc_admin_data.unit_chart.data.length > 0) {
            const unitCtx = unitChartWrapper.querySelector('canvas');
            new Chart(unitCtx, {
                type: 'doughnut',
                data: {
                    labels: lc_admin_data.unit_chart.labels,
                    datasets: [{
                        label: 'Lượt ra vào',
                        data: lc_admin_data.unit_chart.data,
                        backgroundColor: lc_admin_data.unit_chart.colors,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    }
                }
            });
        } else {
             unitChartWrapper.innerHTML = '<p class="lc-no-data-message">Chưa có dữ liệu để hiển thị biểu đồ đơn vị.</p>';
        }
    }

    // "Delete All" functionality
    const deleteAllBtn = document.getElementById('lc-delete-all-btn');
    if (deleteAllBtn) {
        
        // Create modal structure
        const modalHTML = `
            <div id="lc-delete-modal" class="lc-modal-overlay">
                <div class="lc-modal-content">
                    <h3>Xác nhận Xóa</h3>
                    <p>Bạn có chắc chắn muốn xóa vĩnh viễn TOÀN BỘ dữ liệu check-in không? Hành động này không thể hoàn tác.</p>
                    <div class="lc-modal-buttons">
                        <button id="lc-cancel-delete" class="button">Hủy bỏ</button>
                        <button id="lc-confirm-delete" class="button button-danger">Tôi chắc chắn, Xóa!</button>
                    </div>
                </div>
            </div>`;
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        const modal = document.getElementById('lc-delete-modal');
        const confirmBtn = document.getElementById('lc-confirm-delete');
        const cancelBtn = document.getElementById('lc-cancel-delete');

        deleteAllBtn.addEventListener('click', function(e) {
            e.preventDefault();
            modal.style.display = 'flex';
        });

        cancelBtn.addEventListener('click', function() {
            modal.style.display = 'none';
        });

        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                 modal.style.display = 'none';
            }
        });

        confirmBtn.addEventListener('click', function() {
            const originalText = this.textContent;
            this.textContent = 'Đang xử lý...';
            this.disabled = true;

            jQuery.post(lc_admin_data.ajax_url, {
                action: 'lc_delete_all_checkins',
                nonce: lc_admin_data.delete_nonce
            }, function(response) {
                if(response.success) {
                    alert(response.data);
                    window.location.reload();
                } else {
                    alert('Lỗi: ' + response.data);
                    confirmBtn.textContent = originalText;
                    confirmBtn.disabled = false;
                    modal.style.display = 'none';
                }
            });
        });
    }

});

