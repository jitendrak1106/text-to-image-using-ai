const form = document.getElementById('generatorForm');
const promptInput = document.getElementById('prompt');
const widthInput = document.getElementById('width');
const heightInput = document.getElementById('height');
const generateBtn = document.getElementById('generateBtn');
const statusEl = document.getElementById('status');
const imageContainer = document.getElementById('imageContainer');
const downloadBtn = document.getElementById('downloadBtn');
const dimensionsLabel = document.getElementById('dimensionsLabel');

function updateDimensionsLabel() {
    dimensionsLabel.textContent = `${widthInput.value} × ${heightInput.value}`;
}

widthInput.addEventListener('change', updateDimensionsLabel);
heightInput.addEventListener('change', updateDimensionsLabel);

form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const prompt = promptInput.value.trim();
    const width = Number(widthInput.value);
    const height = Number(heightInput.value);

    if (!prompt) {
        setStatus('Please enter an image description.', 'error');
        promptInput.focus();
        return;
    }

    if (width * height > 1062400) {
        setStatus('The selected dimensions exceed the model pixel limit.', 'error');
        return;
    }

    generateBtn.disabled = true;
    generateBtn.textContent = 'Generating…';
    downloadBtn.hidden = true;
    setStatus('Generating your image. This may take a little while…');
    imageContainer.innerHTML = '<div class="empty-state"><div class="empty-icon">✦</div><p>Creating your image…</p><span>Please keep this page open.</span></div>';

    try {
        const response = await fetch('/public/api/generate.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ prompt, width, height })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || result.error || `Request failed (${response.status})`);
        }

        const image = document.createElement('img');
        image.src = result.image;
        image.alt = prompt;
        image.onload = () => {
            imageContainer.replaceChildren(image);
            downloadBtn.href = result.image;
            downloadBtn.download = `nvidia-generated-${Date.now()}.${result.format || 'png'}`;
            downloadBtn.hidden = false;
            setStatus('Image generated successfully.', 'success');
        };
        image.onerror = () => {
            setStatus('Image was generated but could not be loaded from storage.', 'error');
            imageContainer.textContent = 'Unable to load the generated image.';
        };
    } catch (error) {
        setStatus(error.message || 'Something went wrong. Please try again.', 'error');
        imageContainer.innerHTML = '<div class="empty-state"><p>Image generation failed</p><span>Check the error message and try again.</span></div>';
    } finally {
        generateBtn.disabled = false;
        generateBtn.textContent = 'Generate image';
    }
});

function setStatus(message, type = '') {
    statusEl.textContent = message;
    statusEl.className = `status ${type}`.trim();
}

updateDimensionsLabel();
