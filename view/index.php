<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cerviora | Resize Image</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="./public/assets/styles.css">
</head>

<body class="min-h-screen bg-slate-100 text-slate-800">
    <main class="mx-auto w-full max-w-7xl px-4 py-8 md:px-8">
        <section class="rounded-2xl border border-[#903749]/20 bg-white p-6 shadow-sm md:p-8">
            <header class="mb-6">
                <p class="mb-2 inline-flex rounded-full bg-[#903749]/10 px-3 py-1 text-xs font-semibold text-[#903749]">Cerviora Resize Image</p>
                <h1 class="text-2xl font-bold text-slate-900 md:text-3xl">Resize gambar berkualitas tinggi</h1>
                <p class="mt-2 text-sm text-slate-600">Upload banyak file sekaligus, resize dengan rasio aman, lalu download per file atau ZIP.</p>
            </header>

            <div class="grid gap-6 lg:grid-cols-3">
                <section class="space-y-4 lg:col-span-1">
                    <div class="rounded-xl border border-slate-200 p-4">
                        <label for="fileInput" class="mb-2 block text-sm font-semibold">Upload gambar</label>
                        <input id="fileInput" type="file" accept=".jpg,.jpeg,.png,.webp,.avif" multiple class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-slate-50 p-2 text-sm focus:border-[#903749] focus:outline-none">
                        <p class="mt-2 text-xs text-slate-500">Format: JPG, JPEG, PNG, WEBP, AVIF</p>
                        <p id="validationMessage" class="mt-3 hidden rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"></p>
                    </div>

                    <div class="rounded-xl border border-slate-200 p-4">
                        <h2 class="mb-3 text-sm font-semibold">Pengaturan resize</h2>
                        <div class="space-y-3">
                            <label class="block text-sm">
                                <span class="mb-1 block text-xs text-slate-600">Max width (px)</span>
                                <input id="maxWidth" type="number" min="1" value="1920" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#903749] focus:outline-none">
                            </label>
                            <label class="block text-sm">
                                <span class="mb-1 block text-xs text-slate-600">Max height (px)</span>
                                <input id="maxHeight" type="number" min="1" value="1080" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#903749] focus:outline-none">
                            </label>
                            <label class="block text-sm">
                                <span class="mb-1 block text-xs text-slate-600">Output format</span>
                                <select id="outputFormat" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#903749] focus:outline-none">
                                    <option value="png">PNG</option>
                                    <option value="jpg">JPG</option>
                                    <option value="jpeg">JPEG</option>
                                    <option value="webp">WEBP</option>
                                    <option value="avif">AVIF</option>
                                </select>
                            </label>
                            <label class="block text-sm">
                                <span class="mb-1 block text-xs text-slate-600">Kualitas (1-100)</span>
                                <input id="quality" type="range" min="1" max="100" value="85" class="w-full accent-[#903749]">
                                <div class="text-right text-xs font-semibold text-[#903749]"><span id="qualityValue">85</span>%</div>
                            </label>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 p-4">
                        <h2 class="mb-3 text-sm font-semibold">Mode download</h2>
                        <div class="space-y-2 text-sm">
                            <label class="flex items-center gap-2">
                                <input type="radio" name="downloadMode" value="single" checked class="accent-[#903749]">
                                Download satuan
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="radio" name="downloadMode" value="zip" class="accent-[#903749]">
                                Download ZIP (cerviora-resizeimg.zip)
                            </label>
                        </div>
                    </div>

                    <button id="processBtn" class="w-full rounded-xl bg-[#903749] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#7b2f3f] disabled:cursor-not-allowed disabled:opacity-50">
                        Resize Sekarang
                    </button>
                </section>

                <section class="space-y-6 lg:col-span-2">
                    <div>
                        <div class="mb-3 flex items-center justify-between">
                            <h2 class="text-lg font-semibold">Preview file asli</h2>
                            <span id="previewCount" class="rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-700">0 file</span>
                        </div>
                        <div id="previewGrid" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"></div>
                    </div>

                    <div>
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-lg font-semibold">Hasil resize</h2>
                            <div class="flex gap-2">
                                <button id="downloadSinglesBtn" class="rounded-lg border border-[#903749]/30 px-3 py-2 text-xs font-semibold text-[#903749] transition hover:bg-[#903749]/10 disabled:cursor-not-allowed disabled:opacity-40">Download Satuan</button>
                                <button id="downloadZipBtn" class="rounded-lg bg-[#2b2e4a] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#24273f] disabled:cursor-not-allowed disabled:opacity-40">Download ZIP</button>
                            </div>
                        </div>
                        <div id="resultGrid" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"></div>
                    </div>
                </section>
            </div>
        </section>
    </main>

    <div id="loadingOverlay" class="hidden fixed inset-0 z-40 items-center justify-center bg-slate-900/40 p-4">
        <div class="w-full max-w-sm rounded-xl bg-white p-6 text-center shadow-xl">
            <div class="mx-auto mb-3 h-8 w-8 animate-spin rounded-full border-4 border-slate-200 border-t-[#903749]"></div>
            <p class="text-sm font-semibold">Memproses gambar...</p>
            <p id="loadingText" class="mt-1 text-xs text-slate-500">0/0 selesai</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
    <script src="./public/scripts/app.js"></script>
</body>

</html>