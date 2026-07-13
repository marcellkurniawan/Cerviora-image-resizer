const allowedExtensions = new Set(["jpg", "jpeg", "png", "webp", "avif"]);

const fileInput = document.getElementById("fileInput");
const previewGrid = document.getElementById("previewGrid");
const previewCount = document.getElementById("previewCount");
const validationMessage = document.getElementById("validationMessage");
const qualityInput = document.getElementById("quality");
const qualityValue = document.getElementById("qualityValue");
const processBtn = document.getElementById("processBtn");
const loadingOverlay = document.getElementById("loadingOverlay");
const loadingText = document.getElementById("loadingText");
const resultGrid = document.getElementById("resultGrid");
const downloadSinglesBtn = document.getElementById("downloadSinglesBtn");
const downloadZipBtn = document.getElementById("downloadZipBtn");

const maxWidthInput = document.getElementById("maxWidth");
const maxHeightInput = document.getElementById("maxHeight");
const outputFormatInput = document.getElementById("outputFormat");

let validFiles = [];
let invalidFiles = [];
let resizedResults = [];

function formatBytes(bytes) {
    if (bytes === 0) return "0 B";
    const units = ["B", "KB", "MB", "GB"];
    const index = Math.floor(Math.log(bytes) / Math.log(1024));
    const size = bytes / (1024 ** index);
    return `${size.toFixed(size >= 10 || index === 0 ? 0 : 2)} ${units[index]}`;
}

function getExtension(fileName) {
    const parts = fileName.toLowerCase().split(".");
    if (parts.length < 2) return "";
    return parts.pop();
}

function clearPreview() {
    previewGrid.innerHTML = "";
}

function clearResults() {
    resizedResults = [];
    resultGrid.innerHTML = "";
    toggleDownloadButtons();
}

function setValidationMessage() {
    if (invalidFiles.length === 0) {
        validationMessage.classList.add("hidden");
        validationMessage.textContent = "";
        return;
    }

    const names = invalidFiles.map((f) => f.name).join(", ");
    validationMessage.textContent = `File tidak valid (hanya jpg, jpeg, png, webp, avif): ${names}`;
    validationMessage.classList.remove("hidden");
}

function updatePreviewCount() {
    previewCount.textContent = `${validFiles.length} file`;
}

function createPreviewCard(file) {
    const ext = getExtension(file.name);
    const card = document.createElement("article");
    card.className = "overflow-hidden rounded-xl border border-slate-200 bg-white";
    const imageUrl = URL.createObjectURL(file);

    card.innerHTML = `
        <div class="h-36 w-full bg-slate-100">
            <img src="${imageUrl}" alt="${file.name}" class="h-full w-full object-cover" />
        </div>
        <div class="space-y-1 p-3 text-xs">
            <p class="truncate font-semibold text-slate-900">${file.name}</p>
            <p class="text-slate-600">Size asli: ${formatBytes(file.size)}</p>
            <p class="uppercase text-slate-600">Ekstensi: ${ext}</p>
        </div>
    `;

    return card;
}

function renderPreview() {
    clearPreview();
    validFiles.forEach((file) => {
        previewGrid.appendChild(createPreviewCard(file));
    });
    updatePreviewCount();
}

function toggleLoading(show) {
    if (show) {
        loadingOverlay.classList.remove("hidden");
        loadingOverlay.classList.add("flex");
    } else {
        loadingOverlay.classList.add("hidden");
        loadingOverlay.classList.remove("flex");
    }
}

function toggleDownloadButtons() {
    const disabled = resizedResults.length === 0;
    downloadSinglesBtn.disabled = disabled;
    downloadZipBtn.disabled = disabled;
}

function createSkeletonCard() {
    const card = document.createElement("article");
    card.className = "overflow-hidden rounded-xl border border-slate-200 bg-white";
    card.innerHTML = `
        <div class="skeleton h-36 w-full"></div>
        <div class="space-y-2 p-3">
            <div class="skeleton h-3 w-4/5 rounded"></div>
            <div class="skeleton h-3 w-2/3 rounded"></div>
            <div class="skeleton h-3 w-1/2 rounded"></div>
            <div class="skeleton h-8 w-full rounded-lg"></div>
        </div>
    `;
    return card;
}

function downloadBlob(blob, filename) {
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement("a");
    anchor.href = url;
    anchor.download = filename;
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
    setTimeout(() => URL.revokeObjectURL(url), 2000);
}

function createResultCard(result, index) {
    const card = document.createElement("article");
    card.className = "overflow-hidden rounded-xl border border-slate-200 bg-white";

    card.innerHTML = `
        <div class="h-36 w-full bg-slate-100">
            <img src="${result.previewUrl}" alt="${result.filename}" class="h-full w-full object-cover" />
        </div>
        <div class="space-y-1 p-3 text-xs">
            <p class="truncate font-semibold text-slate-900">${result.filename}</p>
            <p class="text-slate-600">Sebelum: ${formatBytes(result.originalSize)}</p>
            <p class="text-slate-600">Sesudah: ${formatBytes(result.resizedSize)}</p>
            <p class="uppercase text-slate-600">Output: ${result.extension}</p>
            <button data-index="${index}" class="mt-2 w-full rounded-lg bg-[#903749] px-3 py-2 text-xs font-semibold text-white hover:bg-[#7b2f3f]">
                Download file ini
            </button>
        </div>
    `;

    card.querySelector("button").addEventListener("click", () => {
        downloadBlob(result.blob, result.filename);
    });

    return card;
}

function renderResults() {
    resultGrid.innerHTML = "";
    resizedResults.forEach((result, index) => {
        resultGrid.appendChild(createResultCard(result, index));
    });
    toggleDownloadButtons();
}

function parseFilenameFromHeader(response, fallbackName) {
    const encoded = response.headers.get("X-Output-Filename");
    if (!encoded) return fallbackName;

    try {
        return decodeURIComponent(encoded);
    } catch {
        return fallbackName;
    }
}

async function processFile(file, skeletonCard) {
    const formData = new FormData();
    formData.append("image", file);
    formData.append("maxWidth", maxWidthInput.value || "1920");
    formData.append("maxHeight", maxHeightInput.value || "1080");
    formData.append("quality", qualityInput.value || "85");
    formData.append("outputFormat", outputFormatInput.value);

    const fallbackFilename = `${file.name.replace(/\.[^.]+$/, "")}-resized.${outputFormatInput.value}`;
    const response = await fetch("./public/api/resize.php", {
        method: "POST",
        body: formData
    });

    if (!response.ok) {
        let message = "Gagal memproses gambar.";
        const contentType = response.headers.get("Content-Type") || "";
        if (contentType.includes("application/json")) {
            const body = await response.json();
            if (body && body.message) {
                message = body.message;
            }
        }
        throw new Error(`${file.name}: ${message}`);
    }

    const blob = await response.blob();
    const filename = parseFilenameFromHeader(response, fallbackFilename);
    const previewUrl = URL.createObjectURL(blob);
    const extension = getExtension(filename);

    skeletonCard.replaceWith(createResultCard({
        blob,
        filename,
        extension,
        previewUrl,
        originalSize: file.size,
        resizedSize: blob.size
    }, resizedResults.length));

    resizedResults.push({
        blob,
        filename,
        extension,
        previewUrl,
        originalSize: file.size,
        resizedSize: blob.size
    });
}

async function handleResize() {
    if (validFiles.length === 0) {
        validationMessage.textContent = "Pilih minimal 1 file valid terlebih dahulu.";
        validationMessage.classList.remove("hidden");
        return;
    }

    if (!maxWidthInput.value || !maxHeightInput.value) {
        validationMessage.textContent = "Max width dan max height wajib diisi.";
        validationMessage.classList.remove("hidden");
        return;
    }

    validationMessage.classList.add("hidden");
    clearResults();
    toggleLoading(true);
    processBtn.disabled = true;
    downloadSinglesBtn.disabled = true;
    downloadZipBtn.disabled = true;

    const skeletonCards = validFiles.map(() => createSkeletonCard());
    skeletonCards.forEach((card) => resultGrid.appendChild(card));

    const errors = [];
    for (let i = 0; i < validFiles.length; i += 1) {
        loadingText.textContent = `${i + 1}/${validFiles.length} diproses`;
        try {
            await processFile(validFiles[i], skeletonCards[i]);
        } catch (error) {
            skeletonCards[i].remove();
            errors.push(error.message);
        }
    }

    renderResults();
    processBtn.disabled = false;
    toggleLoading(false);

    const mode = document.querySelector("input[name='downloadMode']:checked")?.value || "single";
    if (mode === "zip" && resizedResults.length > 0) {
        await downloadZip();
    } else if (mode === "single" && resizedResults.length > 0) {
        downloadAllSingles();
    }

    if (errors.length > 0) {
        validationMessage.textContent = errors.join(" | ");
        validationMessage.classList.remove("hidden");
    }
}

function handleFileInputChange() {
    const files = Array.from(fileInput.files || []);
    validFiles = [];
    invalidFiles = [];

    files.forEach((file) => {
        const ext = getExtension(file.name);
        if (allowedExtensions.has(ext)) {
            validFiles.push(file);
        } else {
            invalidFiles.push(file);
        }
    });

    setValidationMessage();
    renderPreview();
    clearResults();
}

function downloadAllSingles() {
    if (resizedResults.length === 0) return;
    resizedResults.forEach((item, index) => {
        setTimeout(() => downloadBlob(item.blob, item.filename), index * 200);
    });
}

async function downloadZip() {
    if (resizedResults.length === 0) return;

    const zip = new JSZip();
    resizedResults.forEach((item) => {
        zip.file(item.filename, item.blob);
    });

    const zipBlob = await zip.generateAsync({ type: "blob" });
    downloadBlob(zipBlob, "cerviora-resizeimg.zip");
}

qualityInput.addEventListener("input", () => {
    qualityValue.textContent = qualityInput.value;
});

fileInput.addEventListener("change", handleFileInputChange);
processBtn.addEventListener("click", handleResize);
downloadSinglesBtn.addEventListener("click", downloadAllSingles);
downloadZipBtn.addEventListener("click", downloadZip);

toggleDownloadButtons();
