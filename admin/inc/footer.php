    </div><!-- /p-4 -->
</div><!-- /admin-content -->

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
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- App JS -->
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<?= $ekstra_js ?? '' ?>
</body>
</html>
