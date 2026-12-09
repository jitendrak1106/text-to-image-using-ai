# NVIDIA AI Text-to-Image Generator (PHP MVP)

A small PHP 8.1+ application that accepts a text prompt and image dimensions, calls a configured NVIDIA image-generation endpoint, saves the returned image, and displays a preview with a download link.

## Requirements

- PHP 8.1 or newer
- PHP cURL extension enabled
- PHP fileinfo / GD is not required; `getimagesizefromstring()` is used
- An NVIDIA API key and access to the configured model endpoint

## Setup

1. Copy `.env.example` to `.env`.
2. Set `NVIDIA_API_KEY` to your NVIDIA API key.
3. Confirm `NVIDIA_API_URL` matches the currently enabled endpoint shown in your NVIDIA Build account/model API reference.
4. Ensure `public/generated` is writable by the PHP process.
5. Start the development server from the project root:

   ```bash
   php -S localhost:8000 -t public
   ```

6. Open http://localhost:8000.

## Configuration

The default endpoint in `.env.example` is:

`https://ai.api.nvidia.com/v1/genai/black-forest-labs/flux-3-image-klein`

NVIDIA model availability, endpoint URLs, request parameters, response schemas, rate limits and billing can change or vary by account. Verify the current endpoint and payload on the model's NVIDIA Build page before running. The sample backend currently sends `prompt`, `width`, `height`, `seed` and `steps`, and accepts common Base64 response fields (`artifacts[0].base64`, `data[0].b64_json`, or `image`). Adapt these in `public/api/generate.php` if your model endpoint documents a different schema.

## Supported dimensions in this MVP

The UI offers 512, 768 and 1024 pixels for width and height. The backend validates these values and enforces a maximum pixel area of 1,062,400 pixels. The selected model endpoint may impose additional aspect-ratio or resolution constraints.

## Project structure

```text
nvidia-image-generator/
├── config/
│   └── config.php
├── public/
│   ├── api/
│   │   └── generate.php
│   ├── assets/
│   │   ├── app.js
│   │   └── style.css
│   ├── generated/
│   │   └── .gitkeep
│   └── index.php
├── .env.example
├── .gitignore
└── README.md
```

## Security notes before production

- Keep `.env` outside version control and never expose the NVIDIA API key to browser JavaScript.
- Add authentication, CSRF protection and per-user rate limiting before public deployment.
- Add scheduled cleanup for old generated images and enforce storage quotas.
- Consider storing images outside the public web root and serving them through an authenticated download endpoint.
- Configure web-server rules so `.env` and project configuration files cannot be served publicly.
- Do not expose raw upstream error details to end users in a production deployment.

## Troubleshooting

- **401/403:** Check the API key, account access and model entitlement.
- **404:** Verify the endpoint URL on the NVIDIA model page.
- **400/422:** The endpoint may require different parameter names or dimension constraints.
- **No Base64 image found:** Inspect the documented response schema and update image extraction in `generate.php`.
- **cURL error:** Enable PHP cURL and check outbound HTTPS connectivity.
- **Cannot save image:** Grant the PHP process write permission to `public/generated`.

This is an MVP starter project. It has not been live-tested against your NVIDIA account; successful generation depends on your API entitlement and the current endpoint contract.
