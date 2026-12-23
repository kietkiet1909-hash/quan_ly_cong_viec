/* ==========================================================================
   QLCV - admin.js : tiện ích cho khu vực quản trị (xem trước màu danh mục, đồng bộ tên)
   ========================================================================== */
(() => {
  'use strict';
  const QLCV = window.QLCV;
  if (!QLCV) return;

  // Form danh mục: nhắc điền các ngôn ngữ còn trống bằng tên tiếng Việt khi người dùng nhấn "sao chép"
  const viInput = document.getElementById('name_vi');
  if (viInput) {
    const others = Array.from(document.querySelectorAll('input[id^="name_"]')).filter((i) => i !== viInput);
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-sm btn-soft mt-3';
    btn.textContent = QLCV.t('js.copy_default');
    btn.addEventListener('click', () => others.forEach((i) => { if (!i.value.trim()) i.value = viInput.value; }));
    const fields = document.querySelector('.lang-fields');
    if (fields) fields.insertAdjacentElement('afterend', btn);
  }
})();
