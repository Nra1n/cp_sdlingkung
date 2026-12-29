document.addEventListener('DOMContentLoaded', function () {
    // 1. Bayangan navbar saat halaman digulir
    const header = document.querySelector('.site-header');
    if (header) {
        const toggleShadow = () => header.classList.toggle('is-scrolled', window.scrollY > 12);
        toggleShadow();
        window.addEventListener('scroll', toggleShadow, { passive: true });
    }

    // 2. Animasi muncul saat elemen masuk viewport
    const revealItems = document.querySelectorAll('.reveal');
    if (revealItems.length) {
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });

            revealItems.forEach((item) => observer.observe(item));
        } else {
            revealItems.forEach((item) => item.classList.add('is-visible'));
        }
    }

    // 3. Konfirmasi sebelum menghapus data
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'Yakin ingin menghapus data ini?')) {
                event.preventDefault();
            }
        });
    });

    // 4. Pratinjau gambar sebelum upload (admin)
    document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        // Input dengan alat crop menangani pratinjau sendiri (hasil potongan).
        if (input.dataset.crop) return;

        const target = document.querySelector(input.dataset.preview);
        if (!target) return;

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;
            target.src = URL.createObjectURL(file);
        });
    });

    // 5. Sidebar admin untuk layar kecil
    const sidebar = document.querySelector('.admin-sidebar');
    const backdrop = document.querySelector('.sidebar-backdrop');
    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            sidebar?.classList.toggle('show');
            backdrop?.classList.toggle('show');
        });
    });
    backdrop?.addEventListener('click', () => {
        sidebar?.classList.remove('show');
        backdrop.classList.remove('show');
    });

    // 6. Tooltip Bootstrap (jika dipakai)
    if (window.bootstrap && window.bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new window.bootstrap.Tooltip(el));
    }

    // 7. Lightbox galeri: tampilkan semua foto kegiatan yang diklik sebagai slider
    const galleryModal = document.getElementById('galleryModal');
    if (galleryModal) {
        const track = document.getElementById('galleryModalTrack');
        const prevBtn = document.getElementById('galleryModalPrev');
        const nextBtn = document.getElementById('galleryModalNext');
        const counter = document.getElementById('galleryModalCounter');
        const titleEl = document.getElementById('galleryModalTitle');
        const descEl = document.getElementById('galleryModalDesc');
        let current = 0;

        const render = (images, title) => {
            track.innerHTML = '';
            images.forEach((src, index) => {
                const slide = document.createElement('div');
                slide.className = 'gallery-slider-slide';
                const img = document.createElement('img');
                img.src = src;
                img.alt = title ? title + ' (foto ' + (index + 1) + ')' : 'Foto galeri';
                img.loading = index === 0 ? 'eager' : 'lazy';
                slide.appendChild(img);
                track.appendChild(slide);
            });

            const multiple = images.length > 1;
            prevBtn.hidden = nextBtn.hidden = counter.hidden = !multiple;
        };

        const goTo = (index) => {
            const total = track.children.length;
            if (!total) return;

            current = (index + total) % total;
            track.style.transform = 'translateX(-' + current * 100 + '%)';
            counter.textContent = (current + 1) + ' / ' + total;
        };

        galleryModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            let images = [];
            try {
                images = JSON.parse(trigger.dataset.images || '[]');
            } catch (error) {
                images = [];
            }
            if (!Array.isArray(images) || !images.length) {
                images = trigger.dataset.src ? [trigger.dataset.src] : [];
            }

            const title = trigger.dataset.title || '';
            titleEl.textContent = title;
            descEl.textContent = trigger.dataset.desc || '';

            render(images, title);
            track.style.transition = 'none';
            goTo(0);
            requestAnimationFrame(() => { track.style.transition = ''; });
        });

        galleryModal.addEventListener('hidden.bs.modal', function () {
            track.innerHTML = '';
            track.style.transform = '';
            current = 0;
        });

        prevBtn.addEventListener('click', () => goTo(current - 1));
        nextBtn.addEventListener('click', () => goTo(current + 1));

        document.addEventListener('keydown', (event) => {
            if (!galleryModal.classList.contains('show')) return;
            if (event.key === 'ArrowLeft') goTo(current - 1);
            if (event.key === 'ArrowRight') goTo(current + 1);
        });

        // Geser manual (swipe) pada layar sentuh
        let touchStartX = null;
        track.addEventListener('touchstart', (event) => {
            touchStartX = event.touches[0].clientX;
        }, { passive: true });
        track.addEventListener('touchend', (event) => {
            if (touchStartX === null) return;

            const deltaX = event.changedTouches[0].clientX - touchStartX;
            if (Math.abs(deltaX) > 40) {
                goTo(deltaX < 0 ? current + 1 : current - 1);
            }
            touchStartX = null;
        });
    }

    document.querySelectorAll('.gallery-video-preview').forEach((preview) => {
        preview.addEventListener('click', () => {
            const embedUrl = preview.dataset.videoEmbed;
            if (!embedUrl) return;

            const url = new URL(embedUrl);
            url.searchParams.set('autoplay', '1');
            url.searchParams.set('origin', preview.dataset.videoOrigin || window.location.origin);

            const iframe = document.createElement('iframe');
            iframe.title = preview.dataset.videoTitle || 'Video galeri';
            iframe.loading = 'lazy';
            iframe.referrerPolicy = 'origin';
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            iframe.allowFullscreen = true;
            iframe.src = url.toString();

            preview.replaceWith(iframe);
        });
    });
});
