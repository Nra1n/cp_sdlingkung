@php($photoUrls = $gallery->photo_urls)
<button type="button" class="gallery-item border-0 p-0 w-100 text-start"
        data-bs-toggle="modal" data-bs-target="#galleryModal"
        data-images='@json($photoUrls)'
        data-title="{{ $gallery->title }}"
        data-desc="{{ $gallery->description }}">
    <img src="{{ $gallery->image_url }}" alt="{{ $gallery->title }}" loading="lazy">
    @if(count($photoUrls) > 1)
        <span class="gallery-count"><i class="bi bi-collection"></i> {{ count($photoUrls) }}</span>
    @endif
    <span class="zoom"><i class="bi bi-arrows-fullscreen"></i></span>
    <span class="gallery-caption">
        <h6>{{ $gallery->title }}</h6>
        <small>{{ $gallery->category }}</small>
    </span>
</button>
