<div class="modal fade" id="galleryModal" tabindex="-1" aria-labelledby="galleryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden">
            <div class="position-relative bg-dark">
                <div class="gallery-slider">
                    <div class="gallery-slider-track" id="galleryModalTrack"></div>
                </div>
                <button type="button" class="gallery-slider-nav prev" id="galleryModalPrev" aria-label="Foto sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <button type="button" class="gallery-slider-nav next" id="galleryModalNext" aria-label="Foto berikutnya">
                    <i class="bi bi-chevron-right"></i>
                </button>
                <span class="gallery-slider-counter" id="galleryModalCounter" hidden></span>
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="p-3 p-md-4">
                <h5 id="galleryModalTitle" class="mb-1"></h5>
                <p id="galleryModalDesc" class="text-muted small mb-0"></p>
            </div>
        </div>
    </div>
</div>
