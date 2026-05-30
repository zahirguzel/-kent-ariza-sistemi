// ================================================================
//  Kent Arıza Sistemi - Ana JavaScript Dosyası
// ================================================================

'use strict';

// ---- Flash mesajlarını otomatik gizle ----
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.alert.auto-dismiss').forEach(el => {
        setTimeout(() => {
            el.style.transition = 'opacity .5s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 500);
        }, 4000);
    });

    // ---- Aktif nav linkini vurgula ----
    const path = window.location.pathname;
    document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {
        if (link.getAttribute('href') && path.includes(link.getAttribute('href').split('/').pop().replace('.php', ''))) {
            link.classList.add('active');
        }
    });
});

// ---- Fotoğraf Lightbox ----
function fotoGoster(el) {
    const modal = document.getElementById('lightboxModal');
    if (!modal) return;
    const src = typeof el === 'string' ? el : el.src;
    const alt = typeof el === 'string' ? '' : (el.alt || '');
    modal.querySelector('#lightboxImg').src = src;
    modal.querySelector('#lightboxAlt').textContent = alt;
    new bootstrap.Modal(modal).show();
}

// ---- Fotoğraf önizleme ----
function fotoOnizle(input, previewContainerId) {
    const container = document.getElementById(previewContainerId);
    if (!container || !input.files) return;
    container.innerHTML = '';
    Array.from(input.files).forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = e => {
            const wrapper = document.createElement('div');
            wrapper.className = 'position-relative d-inline-block';
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'img-thumbnail';
            img.style.cssText = 'width:100px;height:80px;object-fit:cover;margin:4px;border-radius:8px;';
            wrapper.appendChild(img);
            container.appendChild(wrapper);
        };
        reader.readAsDataURL(file);
    });
}

// ---- Harita Marker Rengi (aciliyete göre) ----
function getMarkerColor(aciliyet) {
    const map = { acil: '#dc2626', yuksek: '#ea580c', orta: '#d97706', dusuk: '#16a34a' };
    return map[aciliyet] || '#6b7280';
}

// ---- Takip No formatla ----
function formatTakipNo(input) {
    input.value = input.value.toUpperCase();
}

// ---- Admin sidebar toggle (mobile) ----
const sidebarToggle = document.getElementById('sidebarToggle');
const adminSidebar  = document.getElementById('adminSidebar');
if (sidebarToggle && adminSidebar) {
    sidebarToggle.addEventListener('click', () => adminSidebar.classList.toggle('show'));
    document.addEventListener('click', e => {
        if (adminSidebar.classList.contains('show') && !adminSidebar.contains(e.target) && e.target !== sidebarToggle) {
            adminSidebar.classList.remove('show');
        }
    });
}
