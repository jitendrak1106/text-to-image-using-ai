<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Generate images from text prompts using NVIDIA AI.">
    <title>NVIDIA AI Image Generator</title>
    <link rel="stylesheet" href="/public/assets/style.css">
</head>
<body>
<div class="page-shell">
    <header class="site-header">
        <div class="brand-mark">AI</div>
        <div>
            <h1>AI Image Generator</h1>
            <p>Turn your imagination into images with NVIDIA AI</p>
        </div>
    </header>

    <main class="workspace">
        <section class="panel controls-panel">
            <h2>Create an image</h2>
            <form id="generatorForm">
                <label for="prompt">Image description</label>
                <textarea id="prompt" name="prompt" rows="6" maxlength="8000"
                    placeholder="A shepherd herding his sheep on a mountain which is green lush. he is holding a long stick in his hand and standing behind the sheep." required>A shepherd herding his sheep on a mountain which is green lush. he is holding a long stick in his hand and standing behind the sheep</textarea>
                <div class="field-help">Be descriptive: include subject, setting, style and lighting.</div>

                <div class="settings-grid">
                    <div>
                        <label for="width">Width</label>
                        <select id="width" name="width">
                            <option value="512">512 px</option>
                            <option value="768">768 px</option>
                            <option value="1024" selected>1024 px</option>
                        </select>
                    </div>
                    <div>
                        <label for="height">Height</label>
                        <select id="height" name="height">
                            <option value="512">512 px</option>
                            <option value="768">768 px</option>
                            <option value="1024" selected>1024 px</option>
                        </select>
                    </div>
                </div>

                <div class="resolution-note">Output dimensions are sent to the selected model. Actual supported sizes depend on the NVIDIA endpoint.</div>
                <button type="submit" id="generateBtn">Generate image</button>
                <p id="status" class="status" role="status" aria-live="polite"></p>
            </form>
        </section>

        <section class="panel preview-panel">
            <div class="preview-heading">
                <h2>Your result</h2>
                <span id="dimensionsLabel">1024 × 1024</span>
            </div>
            <div id="imageContainer" class="image-container">
                <div class="empty-state">
                    <div class="empty-icon">✦</div>
                    <p>Your generated image will appear here</p>
                    <span>Enter a prompt and select image dimensions.</span>
                </div>
            </div>
            <a id="downloadBtn" class="download-btn" href="#" download hidden>Download image</a>
        </section>
    </main>

    <footer>Powered by NVIDIA AI inference · Keep your API key private</footer>
</div>
<script src="/public/assets/app.js"></script>
</body>
</html>
