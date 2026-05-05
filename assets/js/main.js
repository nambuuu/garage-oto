/**
 * main.js - Xử lý tương tác phía client cho hệ thống quản lý gara
 */

// ---- Khởi tạo sau khi DOM load xong ----
document.addEventListener('DOMContentLoaded', function () {
    initModals();
    initAlertAutoDismiss();
    initConfirmDelete();
    initStockCheck();
});

// ---- Mở/đóng modal ----
function initModals() {
    // Nút mở modal
    document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.dataset.modalOpen);
            if (target) target.classList.add('open');
        });
    });

    // Nút đóng modal
    document.querySelectorAll('[data-modal-close], .modal-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var overlay = btn.closest('.modal-overlay');
            if (overlay) overlay.classList.remove('open');
        });
    });

    // Click ra ngoài modal để đóng
    document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) overlay.classList.remove('open');
        });
    });
}

// ---- Tự động ẩn thông báo sau 4 giây ----
function initAlertAutoDismiss() {
    document.querySelectorAll('.alert').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .4s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 400);
        }, 4000);
    });
}

// ---- Xác nhận trước khi xóa ----
function initConfirmDelete() {
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            var msg = el.dataset.confirm || 'Bạn có chắc chắn muốn thực hiện hành động này?';
            if (!confirm(msg)) {
                e.preventDefault();
                return false;
            }
        });
    });
}

// ---- Kiểm tra số lượng nhập không vượt quá tồn kho ----
function initStockCheck() {
    var qtyInput = document.getElementById('item_quantity');
    var stockMax = document.getElementById('stock_max');
    if (!qtyInput || !stockMax) return;

    qtyInput.addEventListener('input', function () {
        var qty   = parseInt(qtyInput.value) || 0;
        var stock = parseInt(stockMax.value) || 0;
        var btn   = document.getElementById('btn_add_item');
        var warn  = document.getElementById('stock_warn');

        if (qty > stock) {
            if (warn) warn.style.display = 'block';
            if (btn)  btn.disabled = true;
        } else {
            if (warn) warn.style.display = 'none';
            if (btn)  btn.disabled = false;
        }
    });
}

// ---- Cập nhật tồn kho tối đa khi chọn phụ tùng ----
function updateStockMax(selectEl) {
    var option = selectEl.options[selectEl.selectedIndex];
    var stock  = option ? (option.dataset.stock || 0) : 0;
    var stockMaxEl = document.getElementById('stock_max');
    var stockHint  = document.getElementById('stock_hint');
    if (stockMaxEl) stockMaxEl.value = stock;
    if (stockHint)  stockHint.textContent = 'Tồn kho hiện tại: ' + stock;

    // Reset cảnh báo
    var warn = document.getElementById('stock_warn');
    if (warn) warn.style.display = 'none';
    var btn  = document.getElementById('btn_add_item');
    if (btn)  btn.disabled = false;
}

// ---- In hóa đơn ----
function printInvoice() {
    window.print();
}

// ---- Toggle trạng thái active (gửi form ẩn) ----
function toggleActive(userId, currentStatus) {
    if (!confirm('Bạn có chắc muốn thay đổi trạng thái tài khoản này?')) return;
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = '';

    var inputs = {
        action: 'toggle_active',
        user_id: userId,
        is_active: currentStatus ? 0 : 1
    };

    Object.keys(inputs).forEach(function (k) {
        var inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = k;
        inp.value = inputs[k];
        form.appendChild(inp);
    });

    document.body.appendChild(form);
    form.submit();
}

// ---- Gửi reminder (dùng fetch) ----
function sendReminder(reminderId) {
    if (!confirm('Đánh dấu đã gửi nhắc nhở cho khách hàng này?')) return;
    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=send_reminder&reminder_id=' + encodeURIComponent(reminderId)
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) {
            var row = document.getElementById('reminder-row-' + reminderId);
            if (row) row.style.opacity = '.4';
            alert('Đã đánh dấu gửi nhắc nhở thành công.');
        } else {
            alert('Có lỗi xảy ra: ' + (data.message || 'Không rõ'));
        }
    })
    .catch(function () { alert('Không thể kết nối máy chủ.'); });
}
