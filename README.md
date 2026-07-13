## Cerviora ResizeImg

Website sederhana untuk resize gambar multi-file dengan kualitas tetap baik, dibangun dengan:

- PHP + GD (backend resize)
- Native JavaScript (frontend logic)
- Tailwind CSS v4 (via CDN)

## Struktur Folder

- `view/index.php` => template utama UI
- `public/assets/styles.css` => style tambahan (termasuk skeleton)
- `public/scripts/app.js` => logic validasi, preview, resize, download
- `public/api/resize.php` => endpoint resize server-side
- `index.php` => entry point
- `development.log` => log perubahan saat development

## Fitur

- Upload multi-file (JPG, JPEG, PNG, WEBP, AVIF)
- Validasi realtime ekstensi file
- Preview file input (thumbnail, size asli, ekstensi)
- Resize dengan max width, max height, quality
- Output format: PNG, JPG, JPEG, WEBP, AVIF
- Download per file
- Download gabungan ZIP (`cerviora-resizeimg.zip`)
- Loading overlay + skeleton loading hasil resize

## Menjalankan

1. Letakkan project di web server PHP (contoh: Laragon).
2. Pastikan ekstensi GD aktif di PHP.
3. Buka URL project, lalu upload dan resize gambar.