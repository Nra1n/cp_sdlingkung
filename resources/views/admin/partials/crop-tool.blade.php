{{-- Alat potong (crop) foto untuk form admin.
     Cara pakai: tambahkan atribut data-crop="3/4" dan data-preview="#idPratinjau"
     pada input[type=file]. Saat foto dipilih, modal crop akan terbuka otomatis. --}}

@push('styles')
    <link href="{{ asset('vendor/cropperjs/cropper.min.css') }}?v=1" rel="stylesheet">
    <style>
        .crop-stage { height: 58vh; background: #0b1720; border-radius: 12px; overflow: hidden; }
        .crop-stage img { display: block; max-width: 100%; }
        .crop-modal-hint { font-size: .78rem; color: var(--muted, #6c757d); }
    </style>
@endpush

<div class="modal fade" id="cropPhotoModal" tabindex="-1" aria-labelledby="cropPhotoModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header">
                <h5 class="modal-title" id="cropPhotoModalTitle"><i class="bi bi-crop me-2 text-success"></i>Atur Potongan Foto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="crop-stage">
                    <img id="cropPhotoImage" src="" alt="Foto yang akan dipotong">
                </div>
                <p class="crop-modal-hint mt-2 mb-0">
                    Geser foto untuk mengatur posisi, scroll / gunakan tombol untuk memperbesar.
                    Foto akan disimpan dengan rasio yang dipilih agar tampilannya pas di website.
                </p>
            </div>
            <div class="modal-footer flex-wrap gap-2">
                <div class="me-auto btn-group">
                    <button type="button" class="btn btn-outline-secondary" data-crop-action="rotate-left" aria-label="Putar ke kiri"><i class="bi bi-arrow-counterclockwise"></i></button>
                    <button type="button" class="btn btn-outline-secondary" data-crop-action="rotate-right" aria-label="Putar ke kanan"><i class="bi bi-arrow-clockwise"></i></button>
                    <button type="button" class="btn btn-outline-secondary" data-crop-action="zoom-out" aria-label="Perkecil"><i class="bi bi-zoom-out"></i></button>
                    <button type="button" class="btn btn-outline-secondary" data-crop-action="zoom-in" aria-label="Perbesar"><i class="bi bi-zoom-in"></i></button>
                    <button type="button" class="btn btn-outline-secondary" data-crop-action="reset" aria-label="Atur ulang"><i class="bi bi-arrow-repeat"></i></button>
                </div>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" data-crop-action="apply"><i class="bi bi-check2-circle me-1"></i>Gunakan Foto</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('vendor/cropperjs/cropper.min.js') }}?v=1"></script>
    <script>
        (() => {
            const modalEl = document.getElementById('cropPhotoModal');
            const imageEl = document.getElementById('cropPhotoImage');
            if (!modalEl || typeof window.Cropper === 'undefined') return;

            const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            let cropper = null;
            let currentInput = null;
            let originalPreviewSrc = null;
            let applied = false;

            const parseRatio = (value) => {
                if (!value) return NaN;
                const parts = String(value).split('/').map(Number);
                return parts.length === 2 && parts[1] ? parts[0] / parts[1] : Number(value);
            };

            const destroyCropper = () => {
                if (cropper) { cropper.destroy(); cropper = null; }
                imageEl.src = '';
            };

            document.querySelectorAll('input[type="file"][data-crop]').forEach((input) => {
                input.addEventListener('change', () => {
                    const file = input.files && input.files[0];
                    if (!file || !file.type.startsWith('image/')) return;

                    const preview = input.dataset.preview ? document.querySelector(input.dataset.preview) : null;

                    currentInput = input;
                    applied = false;
                    originalPreviewSrc = preview ? preview.src : null;

                    const reader = new FileReader();
                    reader.onload = () => {
                        imageEl.src = reader.result;
                        cropper = new window.Cropper(imageEl, {
                            aspectRatio: parseRatio(input.dataset.crop) || NaN,
                            viewMode: 1,
                            autoCropArea: 1,
                            background: false,
                            responsive: true,
                        });
                        modal.show();
                    };
                    reader.readAsDataURL(file);
                });
            });

            modalEl.addEventListener('click', (event) => {
                const button = event.target.closest('[data-crop-action]');
                if (!button || !cropper) return;

                const action = button.dataset.cropAction;
                if (action === 'rotate-left') cropper.rotate(-90);
                if (action === 'rotate-right') cropper.rotate(90);
                if (action === 'zoom-in') cropper.zoom(0.1);
                if (action === 'zoom-out') cropper.zoom(-0.1);
                if (action === 'reset') cropper.reset();

                if (action === 'apply') {
                    const canvas = cropper.getCroppedCanvas({
                        height: 1200,
                        width: Math.round(1200 * (parseRatio(currentInput.dataset.crop) || 1)),
                        imageSmoothingEnabled: true,
                        imageSmoothingQuality: 'high',
                    });
                    if (!canvas) return;

                    canvas.toBlob((blob) => {
                        if (!blob) return;

                        // Ganti isi input file dengan hasil crop agar terkirim ke server.
                        const transfer = new DataTransfer();
                        transfer.items.add(new File([blob], 'foto-crop.jpg', { type: 'image/jpeg' }));
                        currentInput.files = transfer.files;

                        const preview = currentInput.dataset.preview
                            ? document.querySelector(currentInput.dataset.preview)
                            : null;
                        if (preview) {
                            preview.src = URL.createObjectURL(blob);
                            preview.classList.remove('d-none');
                        }

                        applied = true;
                        modal.hide();
                    }, 'image/jpeg', 0.92);
                }
            });

            // Ditutup tanpa memakai hasil crop: batalkan pilihan file.
            modalEl.addEventListener('hidden.bs.modal', () => {
                if (!applied && currentInput) {
                    currentInput.value = '';
                    const preview = currentInput.dataset.preview
                        ? document.querySelector(currentInput.dataset.preview)
                        : null;
                    if (preview && originalPreviewSrc) preview.src = originalPreviewSrc;
                }
                destroyCropper();
                currentInput = null;
                originalPreviewSrc = null;
            });
        })();
    </script>
@endpush
