// ถามยืนยันก่อนส่งฟอร์มที่มี data-confirm="ข้อความ" (แทน onsubmit="return confirm(...)" ซึ่ง CSP ไม่อนุญาต)
document.addEventListener('submit', function (event) {
    var form = event.target;
    var message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
