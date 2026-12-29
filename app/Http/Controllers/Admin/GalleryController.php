<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GalleryController extends Controller
{
    public function index()
    {
        $galleries = Gallery::latest()->with('images')->paginate(12);

        return view('admin.galeri.index', compact('galleries'));
    }

    public function create()
    {
        $gallery = new Gallery(['is_published' => true, 'category' => 'Kegiatan']);

        return view('admin.galeri.create', compact('gallery'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateGallery($request);
        $validated['is_published'] = $request->boolean('is_published');

        if ($validated['media_type'] === 'photo') {
            $paths = $this->storeUploadedPhotos($request);
            $validated['image'] = $paths[0];
            $validated['video_url'] = null;
        } else {
            $validated['image'] = null;
        }
        unset($validated['media_type'], $validated['remove_images']);

        $gallery = Gallery::create($validated);

        if (isset($paths)) {
            $this->attachPhotos($gallery, $paths);
        }

        return redirect()->route('admin.galeri.index')
            ->with('success', 'Konten galeri berhasil ditambahkan.');
    }

    public function edit(Gallery $gallery)
    {
        return view('admin.galeri.edit', compact('gallery'));
    }

    public function update(Request $request, Gallery $gallery)
    {
        $validated = $this->validateGallery($request, $gallery);
        $validated['is_published'] = $request->boolean('is_published');

        if ($validated['media_type'] === 'photo') {
            $validated['video_url'] = null;

            // Galeri lama yang fotonya belum terdaftar pada relasi: daftarkan sampulnya.
            if ($gallery->images()->doesntExist() && filled($gallery->image)) {
                $this->attachPhotos($gallery, [$gallery->image]);
            }

            // Hapus foto lama yang ditandai untuk dihapus.
            $removeIds = $this->validatedRemoveIds($request, $gallery);
            if ($removeIds !== []) {
                $gallery->images()->whereIn('id', $removeIds)->get()
                    ->each(fn ($photo) => Media::delete($photo->image));
                $gallery->images()->whereIn('id', $removeIds)->delete();
            }

            // Tambahkan foto baru di belakang foto lama.
            $paths = $this->storeUploadedPhotos($request);
            if ($paths !== []) {
                $this->attachPhotos($gallery, $paths, (int) $gallery->images()->max('position'));
            }

            // Foto sampul selalu foto pertama kegiatan.
            $validated['image'] = $gallery->images()->value('image');
        } else {
            // Berpindah ke video: hapus semua foto kegiatan.
            $gallery->images()->get()->each(fn ($photo) => Media::delete($photo->image));
            $gallery->images()->delete();
            Media::delete($gallery->image);
            $validated['image'] = null;
        }
        unset($validated['media_type'], $validated['remove_images']);

        $gallery->update($validated);

        return redirect()->route('admin.galeri.index')
            ->with('success', 'Konten galeri berhasil diperbarui.');
    }

    public function destroy(Gallery $gallery)
    {
        $gallery->images->each(fn ($photo) => Media::delete($photo->image));
        Media::delete($gallery->image);
        $gallery->delete();

        return redirect()->route('admin.galeri.index')
            ->with('success', 'Konten galeri berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateGallery(Request $request, ?Gallery $gallery = null): array
    {
        $validated = $request->validate([
            'media_type' => ['required', 'in:photo,video'],
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'in:'.implode(',', Gallery::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'array'],
            'image.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'video_url' => [
                'exclude_unless:media_type,video',
                'required',
                'url',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== null && (! is_string($value) || Gallery::youtubeEmbedUrl($value) === null)) {
                        $fail('Masukkan link video YouTube yang valid.');
                    }
                },
            ],
        ], [], [
            'media_type' => 'jenis konten',
            'title' => 'judul',
            'category' => 'kategori',
            'description' => 'deskripsi',
            'image' => 'foto',
            'image.*' => 'foto',
            'remove_images' => 'foto',
            'remove_images.*' => 'foto',
            'video_url' => 'link video YouTube',
        ]);

        $newFiles = (array) $request->file('image', []);

        // Jumlah foto lama yang tersisa setelah penghapusan. Galeri lama yang
        // fotonya belum terdaftar pada relasi dihitung dari foto sampulnya.
        if ($gallery === null) {
            $remaining = 0;
        } elseif ($gallery->images()->exists()) {
            $remaining = $gallery->images()->count() - count($this->validatedRemoveIds($request, $gallery));
        } else {
            $remaining = filled($gallery->image) ? 1 : 0;
        }

        if (
            $validated['media_type'] === 'photo'
            && count($newFiles) === 0
            && $remaining === 0
        ) {
            throw ValidationException::withMessages([
                'image' => $gallery === null
                    ? 'Pilih minimal satu foto untuk konten galeri.'
                    : 'Kegiatan foto harus memiliki minimal satu foto: unggah foto baru atau biarkan minimal satu foto lama.',
            ]);
        }

        return $validated;
    }

    /**
     * Daftar ID foto yang diminta dihapus dan benar milik kegiatan ini.
     *
     * @return array<int, int>
     */
    private function validatedRemoveIds(Request $request, ?Gallery $gallery): array
    {
        if ($gallery === null) {
            return [];
        }

        $ids = array_filter(array_map('intval', (array) $request->input('remove_images', [])));

        return $ids === []
            ? []
            : $gallery->images()->whereIn('id', $ids)->pluck('id')->all();
    }

    /**
     * Simpan semua foto yang diunggah dan kembalikan daftar path-nya.
     *
     * @return array<int, string>
     */
    private function storeUploadedPhotos(Request $request): array
    {
        $paths = [];

        foreach ((array) $request->file('image', []) as $file) {
            $paths[] = Media::store($file, 'galeri');
        }

        return $paths;
    }

    /**
     * Simpan foto ke kegiatan dengan urutan setelah foto yang sudah ada.
     *
     * @param  array<int, string>  $paths
     */
    private function attachPhotos(Gallery $gallery, array $paths, int $startPosition = 0): void
    {
        foreach ($paths as $index => $path) {
            $gallery->images()->create([
                'image' => $path,
                'position' => $startPosition + $index + 1,
            ]);
        }
    }
}
