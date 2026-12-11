(() => {
    const forms = [...document.querySelectorAll('[data-ai-wizard]')];
    if (forms.length === 0) {
        return;
    }

    const patterns = [
        ['email', /(?<![\w.+-])[\w.!#$%&'*+/=?^_`{|}~-]+@[\w-]+(?:\.[\w-]+)+(?![\w-])/giu],
        ['phone', /(?<!\w)(?:\+?62|0)(?:[\s().-]*\d){8,13}(?!\w)/gu],
        ['identity', /(?<!\d)(?:\d[\s.-]?){9,19}\d(?!\d)/gu],
        ['identity', /(?<![\p{L}\d@])(?:(?:https?:\/\/|www\.)?[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+)(?:\/[^\s<>"'(),;!?]*)?/giu],
        ['phone', /(?<!\p{L})(?:nol|kosong|satu|dua|tiga|empat|lima|enam|tujuh|delapan|sembilan)(?:(?:[\s,.-]+)(?:nol|kosong|satu|dua|tiga|empat|lima|enam|tujuh|delapan|sembilan)){7,}(?!\p{L})/giu],
        ['address', /(?<!\p{L})(?:jalan|jl\.?|jln\.?|gang|gg\.?)\s+[^,\r\n]+?(?=\s+\b(?:tinggal|berdomisili|mengelola|bekerja|memiliki|membuat|menyusun|mengembangkan)\b|[,;\r\n]|$)/giu],
        ['address', /(?<![\p{L}\d])(?:RT\s*\d{1,3}\s*(?:[\/.-]\s*)?RW\s*\d{1,3}|RW\s*\d{1,3}\s*(?:[\/.-]\s*)?RT\s*\d{1,3})\b/giu],
    ];

    const escapePattern = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    for (const form of forms) {
        const source = form.querySelector('[data-ai-character-source]');
        const counter = form.querySelector('[data-ai-character-count]');
        const counterLive = form.querySelector('[data-ai-character-live]');
        const limit = Number(source?.dataset.characterLimit);
        const scanPanel = form.querySelector('[data-ai-scan-panel]');
        const preview = scanPanel?.querySelector('[data-ai-scan-preview]');
        const scanCount = scanPanel?.querySelector('[data-ai-scan-count]');
        const categories = scanPanel?.querySelector('[data-ai-scan-categories]');
        const scanLive = scanPanel?.querySelector('[data-ai-scan-live]');
        const maskButtons = [...(scanPanel?.querySelectorAll('[data-ai-mask-mode]') || [])];
        if (!source || !counter || !Number.isInteger(limit) || limit < 1 || !scanPanel || !preview || !scanCount || !categories || !scanLive) {
            continue;
        }

        const fileInput = form.querySelector('[data-ai-story-file]');
        const fileStatus = form.querySelector('[data-ai-file-status]');
        if (fileInput && fileStatus) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files?.[0];
                if (!file) {
                    fileStatus.textContent = '';
                    return;
                }
                if (file.size > 2_000_000) {
                    fileStatus.textContent = fileInput.dataset.fileTooLarge;
                    fileInput.value = '';
                    return;
                }
                fileStatus.textContent = fileInput.dataset.fileSelected.replace('{0}', file.name);
            });
        }

        const speechButton = form.querySelector('[data-ai-speech-start]');
        const speechStatus = form.querySelector('[data-ai-speech-status]');
        const SpeechRecognition = typeof window === 'undefined'
            ? null
            : (window.SpeechRecognition || window.webkitSpeechRecognition);
        if (speechButton && speechStatus) {
            if (!SpeechRecognition) {
                speechButton.disabled = true;
                speechStatus.textContent = speechButton.dataset.speechUnsupported;
            } else {
                const recognition = new SpeechRecognition();
                recognition.lang = 'id-ID';
                recognition.continuous = true;
                recognition.interimResults = true;
                let recognizing = false;
                let interimText = '';
                let baseText = source.value;

                const appendFinalText = (text) => {
                    const clean = text.trim();
                    if (!clean) return;
                    source.value = [baseText.trim(), clean].filter(Boolean).join(baseText.trim() ? '\n' : '');
                    baseText = source.value;
                    source.dispatchEvent(new Event('input', { bubbles: true }));
                };

                speechButton.addEventListener('click', () => {
                    if (recognizing) {
                        recognition.stop();
                        return;
                    }
                    baseText = source.value.trim();
                    interimText = '';
                    try {
                        recognition.start();
                    } catch {
                        speechStatus.textContent = speechButton.dataset.speechError;
                    }
                });

                recognition.addEventListener('start', () => {
                    recognizing = true;
                    speechButton.textContent = speechButton.dataset.speechStop;
                    speechButton.setAttribute('aria-pressed', 'true');
                    speechStatus.textContent = speechButton.dataset.speechListening;
                });
                recognition.addEventListener('result', (event) => {
                    interimText = '';
                    for (let index = event.resultIndex; index < event.results.length; index += 1) {
                        const transcript = event.results[index][0]?.transcript || '';
                        if (event.results[index].isFinal) {
                            appendFinalText(transcript);
                        } else {
                            interimText += transcript;
                        }
                    }
                    if (interimText) {
                        speechStatus.textContent = interimText;
                    }
                });
                recognition.addEventListener('error', (event) => {
                    recognizing = false;
                    speechButton.textContent = speechButton.dataset.speechStart;
                    speechButton.setAttribute('aria-pressed', 'false');
                    speechStatus.textContent = event.error === 'language-not-supported'
                        ? speechButton.dataset.speechLanguage
                        : speechButton.dataset.speechError;
                });
                recognition.addEventListener('end', () => {
                    recognizing = false;
                    speechButton.textContent = speechButton.dataset.speechStart;
                    speechButton.setAttribute('aria-pressed', 'false');
                    if (!speechStatus.textContent || speechStatus.textContent === speechButton.dataset.speechListening) {
                        speechStatus.textContent = speechButton.dataset.speechStart;
                    }
                });
            }
        }

        const personalValues = [...form.querySelectorAll('input[type="hidden"]')]
            .filter((input) => ['full_name', 'email', 'phone', 'city', 'country'].includes(input.name.toLowerCase()))
            .map((input) => input.value.trim())
            .filter((value) => value.length >= 3);
        let lastAnnouncement = '';
        let previousLevel = 0;
        let scanInitialized = false;
        let maskMode = 'masked';
        let previousTotals = new Map();

        const tickNumber = (element, value, shouldTick) => {
            if (shouldTick) {
                element.classList.remove('is-ticking');
                void element.offsetWidth;
                element.classList.add('is-ticking');
            }
            element.textContent = String(value);
        };

        const updateCounter = () => {
            const length = Array.from(source.value).length;
            tickNumber(counter, length, counter.textContent !== String(length));
            counter.dataset.level = length >= limit ? 'limit' : (length >= limit * 0.8 ? 'warning' : 'normal');

            const threshold = length >= limit
                ? 3
                : (length >= limit * 0.9 ? 2 : (length >= limit * 0.8 ? 1 : 0));
            if (threshold !== previousLevel) {
                const message = threshold === 3
                    ? scanPanel.dataset.counterLimit
                    : (threshold === 0
                        ? scanPanel.dataset.counterNormal
                        : scanPanel.dataset.counterWarning.replace('{0}', String(Math.round((threshold === 2 ? 0.9 : 0.8) * 100))));
                counterLive.textContent = message;
            }
            previousLevel = threshold;
        };

        const findMatches = (text) => {
            const matches = [];
            for (const [type, pattern] of patterns) {
                for (const match of text.matchAll(pattern)) {
                    matches.push({ end: match.index + match[0].length, start: match.index, text: match[0], type });
                }
            }

            const personalPattern = personalValues.length > 0
                ? new RegExp(personalValues.map(escapePattern).sort((a, b) => b.length - a.length).join('|'), 'giu')
                : null;
            if (personalPattern) {
                for (const match of text.matchAll(personalPattern)) {
                    matches.push({ end: match.index + match[0].length, start: match.index, text: match[0], type: 'identity' });
                }
            }

            matches.sort((first, second) => first.start - second.start || second.text.length - first.text.length);
            const accepted = [];
            for (const match of matches) {
                if (accepted.some((current) => match.start < current.end && match.end > current.start)) {
                    continue;
                }
                accepted.push(match);
            }
            return accepted;
        };

        const updateScan = () => {
            const text = source.value;
            const matches = findMatches(text);
            const fragment = document.createDocumentFragment();
            let cursor = 0;
            const totals = new Map();

            matches.forEach((match, index) => {
                fragment.appendChild(document.createTextNode(text.slice(cursor, match.start)));
                const token = document.createElement('mark');
                token.className = 'ai-pii-token';
                const mask = document.createElement('span');
                mask.className = 'ai-mask-token';
                mask.dataset.masked = String(maskMode === 'masked');
                const original = document.createElement('span');
                original.className = 'ai-mask-original';
                original.textContent = match.text;
                original.setAttribute('aria-hidden', String(maskMode === 'masked'));
                const pill = document.createElement('span');
                pill.className = 'ai-mask-pill';
                const maskLabel = scanPanel.dataset[`mask${match.type[0].toUpperCase()}${match.type.slice(1)}`] || scanPanel.dataset.maskIdentity;
                pill.textContent = maskLabel;
                pill.setAttribute('aria-hidden', String(maskMode !== 'masked'));
                mask.append(original, pill);
                token.appendChild(mask);
                fragment.appendChild(token);
                totals.set(match.type, (totals.get(match.type) ?? 0) + 1);
                cursor = match.end;
            });
            fragment.appendChild(document.createTextNode(text.slice(cursor)));
            preview.replaceChildren(fragment);

            const count = matches.length;
            tickNumber(scanCount, count, scanCount.textContent !== String(count));
            categories.replaceChildren();
            for (const [type, total] of totals) {
                const item = document.createElement('li');
                item.className = 'inline-flex items-center gap-2 border border-line px-2 py-1 text-xs text-muted';
                const label = document.createElement('span');
                label.textContent = scanPanel.dataset[`scan${type[0].toUpperCase()}${type.slice(1)}`] || type;
                const badge = document.createElement('span');
                badge.className = 'motion-count-up ai-pii-badge';
                if (previousTotals.get(type) !== total) {
                    badge.classList.add('is-ticking');
                }
                badge.textContent = String(total);
                item.append(label, badge);
                categories.appendChild(item);
            }
            previousTotals = new Map(totals);
            maskButtons.forEach((button) => {
                button.setAttribute('aria-pressed', String(button.dataset.aiMaskMode === maskMode));
            });

            const announcement = count === 0
                ? scanPanel.dataset.scanNone
                : scanPanel.dataset.scanCount.replace('{0}', String(count));
            if (announcement !== lastAnnouncement) {
                scanLive.textContent = announcement;
                lastAnnouncement = announcement;
            }
            if (!scanInitialized) {
                preview.classList.add('is-scanning');
                preview.addEventListener('animationend', () => preview.classList.remove('is-scanning'), { once: true });
                scanInitialized = true;
            }
        };

        source.addEventListener('input', () => {
            updateCounter();
            updateScan();
        });
        maskButtons.forEach((button) => {
            button.addEventListener('click', () => {
                maskMode = button.dataset.aiMaskMode === 'original' ? 'original' : 'masked';
                updateScan();
            });
        });
        updateCounter();
        updateScan();
    }
})();
