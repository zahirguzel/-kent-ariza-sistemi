<?php
$ayar = isset($baglanti) ? getAyar($baglanti) : [];
?>
<!-- FOOTER -->
<footer class="bg-dark text-white mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="fas fa-city fa-2x text-primary"></i>
                    <div>
                        <h5 class="mb-0 fw-bold"><?= h($ayar['site_adi'] ?? 'Kent Arıza Sistemi') ?></h5>
                        <small class="text-white-50"><?= h($ayar['site_slogan'] ?? '') ?></small>
                    </div>
                </div>
                <p class="text-white-50 small">İskenderun'u daha yaşanabilir bir şehir yapmak için
                    vatandaşlarımızın katkılarına ihtiyacımız var. Gördüğünüz her sorunu bize bildirin.</p>
            </div>
            <div class="col-lg-2 col-6">
                <h6 class="fw-bold text-white mb-3">Hızlı Erişim</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="<?= BASE_URL ?>/index.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-1 small"></i>Ana Sayfa</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/bildirim-yap.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-1 small"></i>Bildirim Yap</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/sorgula.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-1 small"></i>Takip Sorgula</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/harita.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-1 small"></i>Harita</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-6">
                <h6 class="fw-bold text-white mb-3">Bilgi</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="<?= BASE_URL ?>/giris.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-1 small"></i>Giriş Yap</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/kayit.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-1 small"></i>Üye Ol</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/hakkinda.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-1 small"></i>Hakkında</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/iletisim.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-1 small"></i>İletişim</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6 class="fw-bold text-white mb-3">İletişim</h6>
                <ul class="list-unstyled text-white-50 small">
                    <li class="mb-2"><i class="fas fa-map-marker-alt me-2 text-primary"></i>Yenişehir Mah. Mareşal Çakmak Cad. No: 48 İskenderun/HATAY</li>
                    <li class="mb-2">
                        <i class="fas fa-phone me-2 text-primary"></i>
                        <a href="tel:+903266134990" class="text-white-50 text-decoration-none">0326 613 49 90</a>
                    </li>
                    <li class="mb-1 ps-4"><a href="tel:+903266134991" class="text-white-50 text-decoration-none">0326 613 49 91</a></li>
                    <li class="mb-1 ps-4"><a href="tel:+903266134992" class="text-white-50 text-decoration-none">0326 613 49 92</a></li>
                    <li class="mb-2 ps-4"><a href="tel:+903266134993" class="text-white-50 text-decoration-none">0326 613 49 93</a></li>
                    <li class="mb-2"><i class="fas fa-envelope me-2 text-primary"></i><a href="mailto:bilgi@iskenderun.bel.tr" class="text-white-50 text-decoration-none">bilgi@iskenderun.bel.tr</a></li>
                    <li class="mb-2"><i class="fas fa-headset me-2 text-primary"></i>İstek &amp; Talep: <a href="tel:4441939" class="text-white-50 text-decoration-none">444 19 39</a></li>
                    <li class="mb-2"><i class="fab fa-whatsapp me-2 text-success"></i>WhatsApp: <a href="https://wa.me/905305421939" target="_blank" rel="noopener" class="text-white-50 text-decoration-none">0530 542 19 39</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="border-top border-secondary py-3">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <p class="text-white-50 small mb-0">&copy; <?= date('Y') ?> İskenderun Belediyesi. Tüm hakları saklıdır.</p>
            <div class="d-flex gap-3">
                <a href="<?= BASE_URL ?>/admin/" class="text-white-50 small text-decoration-none"><i class="fas fa-lock me-1"></i>Yönetici</a>
                <a href="<?= BASE_URL ?>/personel/" class="text-white-50 small text-decoration-none"><i class="fas fa-hard-hat me-1"></i>Personel</a>
                <a href="<?= BASE_URL ?>/birim/" class="text-white-50 small text-decoration-none"><i class="fas fa-building me-1"></i>Birim</a>
            </div>
        </div>
    </div>
</footer>
<!-- /FOOTER -->

<!-- Bootstrap 5 JS -->
<!-- Lightbox Modal -->
<div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-transparent border-0">
      <div class="modal-body p-0 position-relative">
        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-2 z-3" data-bs-dismiss="modal" style="background-color:rgba(0,0,0,.5);border-radius:50%;padding:.6rem;"></button>
        <img id="lightboxImg" src="" alt="" class="w-100 rounded-3" style="max-height:85vh;object-fit:contain;background:#000;">
        <div id="lightboxAlt" class="text-white text-center small mt-2 px-2"></div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<?= $ekstra_js ?? '' ?>
</body>
</html>
