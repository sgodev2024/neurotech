(function () {
    'use strict';

    const imageTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    const videoTypes = ['video/mp4', 'video/webm'];
    const imageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    const videoExtensions = ['mp4', 'webm'];
    const imageMaxBytes = 10 * 1024 * 1024;
    const videoMaxBytes = 60 * 1024 * 1024;

    function init(root) {
        if (!root) {
            return;
        }

        const input = root.querySelector('.product-media-input');
        const dropzone = root.querySelector('.product-media-dropzone');
        const previewsContainer = root.querySelector('[data-media-container]') || root.querySelector('.product-media-previews');
        let tokensContainer = root.querySelector('.product-media-tokens');
        const errorBox = root.querySelector('.product-media-error');
        const maxMedia = Number(root.dataset.maxMedia || 15);
        const maxVideos = Number(root.dataset.maxVideos || 5);

        if (!tokensContainer) {
            tokensContainer = document.createElement('div');
            tokensContainer.className = 'product-media-tokens';
            tokensContainer.style.display = 'none';
            root.appendChild(tokensContainer);
        }

        let selectedFiles = []; // Array of { token: string, file: File }
        let objectUrls = [];

        function generateToken() {
            return 'new_' + Math.random().toString(36).substring(2, 9) + '_' + Date.now();
        }

        function extension(file) {
            const parts = file.name.toLowerCase().split('.');
            return parts.length > 1 ? parts.pop() : '';
        }

        function typeOf(file) {
            const ext = extension(file);

            if (imageTypes.includes(file.type) && imageExtensions.includes(ext)) {
                return 'image';
            }

            if (videoTypes.includes(file.type) && videoExtensions.includes(ext)) {
                return 'video';
            }

            return null;
        }

        function existingCards() {
            if (!previewsContainer) return [];
            return Array.from(previewsContainer.querySelectorAll('[data-existing-media]'));
        }

        function newCards() {
            if (!previewsContainer) return [];
            return Array.from(previewsContainer.querySelectorAll('[data-new-media]'));
        }

        function showError(message) {
            if (errorBox) {
                errorBox.textContent = message;
                errorBox.classList.toggle('is-visible', Boolean(message));
            }
        }

        function validate(file, pendingFiles) {
            const mediaType = typeOf(file);
            const currentExisting = existingCards();
            const currentExistingVideos = currentExisting.filter((card) => card.dataset.mediaType === 'video').length;
            const currentNewVideos = selectedFiles.filter((item) => typeOf(item.file) === 'video').length;
            const pendingVideos = pendingFiles.filter((item) => typeOf(item) === 'video').length;

            if (!mediaType) {
                return `File "${file.name}" không đúng định dạng JPG, JPEG, PNG, WEBP, GIF, MP4 hoặc WEBM.`;
            }

            if (mediaType === 'image' && file.size > imageMaxBytes) {
                return 'Ảnh không được vượt quá 10 MB.';
            }

            if (mediaType === 'video' && file.size > videoMaxBytes) {
                return 'Video không được vượt quá 60 MB.';
            }

            if (currentExisting.length + selectedFiles.length + pendingFiles.length + 1 > maxMedia) {
                return `Album chỉ được chứa tối đa ${maxMedia} media.`;
            }

            if (mediaType === 'video' && (currentExistingVideos + currentNewVideos + pendingVideos + 1) > maxVideos) {
                return `Album chỉ được chứa tối đa ${maxVideos} video.`;
            }

            return null;
        }

        function syncInputAndTokens() {
            if (!previewsContainer) return;

            // Re-order selectedFiles according to current DOM order of new cards
            const currentNewCards = newCards();
            const ordered = [];
            currentNewCards.forEach((card) => {
                const tok = card.dataset.token;
                const match = selectedFiles.find((sf) => sf.token === tok);
                if (match) {
                    ordered.push(match);
                }
            });
            // Ensure any un-rendered items are still kept
            selectedFiles.forEach((sf) => {
                if (!ordered.includes(sf)) {
                    ordered.push(sf);
                }
            });
            selectedFiles = ordered;

            const transfer = new DataTransfer();
            tokensContainer.innerHTML = '';

            selectedFiles.forEach((item) => {
                transfer.items.add(item.file);

                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = 'media_tokens[]';
                tokenInput.value = item.token;
                tokensContainer.appendChild(tokenInput);
            });

            input.files = transfer.files;
        }

        function clearObjectUrls() {
            objectUrls.forEach((url) => URL.revokeObjectURL(url));
            objectUrls = [];
        }

        function createNewMediaCard(item) {
            if (!previewsContainer) return;

            const file = item.file;
            const token = item.token;
            const mediaType = typeOf(file);
            const card = document.createElement('div');
            card.className = 'product-media-card';
            card.dataset.newMedia = '';
            card.dataset.token = token;
            card.dataset.mediaType = mediaType;

            const dragHandle = document.createElement('div');
            dragHandle.className = 'product-media-drag-handle';
            dragHandle.title = 'Kéo để sắp xếp thứ tự';
            dragHandle.setAttribute('aria-label', 'Kéo để sắp xếp thứ tự');
            dragHandle.innerHTML = '<i class="fas fa-grip-vertical"></i>';

            const preview = document.createElement('div');
            preview.className = 'product-media-preview';
            const url = URL.createObjectURL(file);
            objectUrls.push(url);

            if (mediaType === 'video') {
                const video = document.createElement('video');
                const play = document.createElement('span');
                video.src = url;
                video.muted = true;
                video.playsInline = true;
                video.preload = 'metadata';
                play.className = 'product-media-play';
                play.textContent = '▶';
                preview.append(video, play);
            } else {
                const image = document.createElement('img');
                image.src = url;
                image.alt = file.name;
                preview.append(image);
            }

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'product-media-remove';
            remove.setAttribute('aria-label', `Xóa ${file.name}`);
            remove.textContent = '×';
            remove.addEventListener('click', function () {
                const idx = selectedFiles.findIndex((sf) => sf.token === token);
                if (idx !== -1) {
                    selectedFiles.splice(idx, 1);
                }
                card.remove();
                syncInputAndTokens();
                showError('');
            });

            const orderInput = document.createElement('input');
            orderInput.type = 'hidden';
            orderInput.name = 'media_order[]';
            orderInput.value = 'new:' + token;

            card.append(dragHandle, preview, remove, orderInput);
            previewsContainer.appendChild(card);
        }

        function addFiles(files) {
            const pending = [];
            let lastError = '';

            Array.from(files).forEach((file) => {
                const error = validate(file, pending);
                if (error) {
                    lastError = error;
                    return;
                }

                pending.push(file);
            });

            pending.forEach((file) => {
                const item = {
                    token: generateToken(),
                    file: file
                };
                selectedFiles.push(item);
                createNewMediaCard(item);
            });

            syncInputAndTokens();
            showError(lastError);
        }

        // Attach delete event to existing media cards
        root.querySelectorAll('[data-remove-existing]').forEach((button) => {
            button.addEventListener('click', function () {
                const card = button.closest('[data-existing-media]');
                if (card) {
                    card.remove();
                    syncInputAndTokens();
                }
                showError('');
            });
        });

        // Initialize SortableJS
        if (window.Sortable && previewsContainer) {
            new window.Sortable(previewsContainer, {
                animation: 150,
                handle: '.product-media-drag-handle',
                ghostClass: 'product-media-card-ghost',
                chosenClass: 'product-media-card-chosen',
                dragClass: 'product-media-card-drag',
                forceFallback: false,
                onEnd: function () {
                    syncInputAndTokens();
                }
            });
        }

        dropzone.addEventListener('click', () => input.click());
        dropzone.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                input.click();
            }
        });
        input.addEventListener('change', () => addFiles(input.files));

        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
            });
        });

        dropzone.addEventListener('drop', (event) => addFiles(event.dataTransfer.files));
        window.addEventListener('beforeunload', clearObjectUrls, { once: true });
    }

    window.ProductMediaUploader = { init };
})();
