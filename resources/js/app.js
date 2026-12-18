import $ from 'jquery';
window.$ = window.jQuery = $;

import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

// кириллица, латиница, цифры, пробел и разрешённые знаки
const NAME_TEXT_PATTERN = /^[\p{Script=Cyrillic}\p{Script=Latin}0-9][\p{Script=Cyrillic}\p{Script=Latin}0-9 .,\-–—"'!:?&()$]*$/u;

// первый символ текста должен быть буквой или цифрой
const TEXT_START_PATTERN = /^[\p{Script=Cyrillic}\p{Script=Latin}0-9]/u;

// проверка названия альбома, исполнителя или трека
function nameError(text, label) {
    if (!NAME_TEXT_PATTERN.test(text)) {
        return `${label} должно начинаться с буквы (кириллица или латиница) или цифры и может содержать только буквы, цифры, пробел и символы . , - — – " ' ! : ? & ( ) $`;
    }

    return '';
}

document.addEventListener('DOMContentLoaded', function () {
    // включаем подсказки и всплывающие справки
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
        new bootstrap.Tooltip(element);
    });

    document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (element) {
        new bootstrap.Popover(element);
    });

    initTypeInfo();
    initInterestingFact();
    initCounters();
    initImageField();
    initTrackRows();
    initFormValidation();
    initCommentForm();
    initRickrollVideo();
});

// запускаем видео при открытии и останавливаем при закрытии окна
function initRickrollVideo() {
    const modal = document.getElementById('forgotPasswordModal');
    const video = modal?.querySelector('video');

    if (!modal || !video) {
        return;
    }

    modal.addEventListener('show.bs.modal', function () {
        video.play().catch(function () {});
    });

    modal.addEventListener('hidden.bs.modal', function () {
        video.pause();
        video.currentTime = 0;
    });
}

// проверка формы комментария перед отправкой
function initCommentForm() {
    const form = document.querySelector('[data-comment-form]');

    if (!form) {
        return;
    }

    const input = form.querySelector('[data-comment-input]');
    const feedback = form.querySelector('[data-comment-error]');

    if (!input || !feedback) {
        return;
    }

    function validate() {
        const text = input.value.trim();
        let message = '';

        if (text === '') {
            message = 'Напишите текст комментария';
        } else if (text.length < 2) {
            message = 'Комментарий должен содержать минимум 2 символа';
        } else if (text.length > 500) {
            message = 'Комментарий не должен быть длиннее 500 символов';
        } else if (!TEXT_START_PATTERN.test(text)) {
            message = 'Комментарий должен начинаться с буквы (кириллица или латиница) или цифры';
        }

        input.classList.toggle('is-invalid', message !== '');
        feedback.textContent = message;
        feedback.classList.toggle('d-block', message !== '');

        return message === '';
    }

    input.addEventListener('input', validate);
    input.addEventListener('blur', validate);

    form.addEventListener('submit', function (event) {
        if (!validate()) {
            event.preventDefault();
            input.focus();
            input.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
}

// краткая справка по выбранному типу релиза
function initTypeInfo() {
    const select = document.getElementById('type');
    const info = document.getElementById('typeInfo');

    if (!select || !info) {
        return;
    }

    function updateInfo() {
        const option = select.selectedOptions[0];

        if (!option || option.value === '') {
            info.textContent = 'Наведите на тип релиза, чтобы увидеть краткую справку';
            return;
        }

        info.textContent = option.title || 'Описание типа релиза пока не добавлено';
    }

    select.addEventListener('change', updateInfo);
    updateInfo();
}

// показываем поле факта только при включённом переключателе
function initInterestingFact() {
    const toggle = document.getElementById('interestingFactToggle');
    const container = document.getElementById('interestingFactContainer');
    const field = document.getElementById('interesting_fact');

    if (!toggle || !container || !field) {
        return;
    }

    function sync() {
        container.hidden = !toggle.checked;
        field.disabled = !toggle.checked;
        field.required = toggle.checked;
    }

    toggle.addEventListener('change', sync);
    sync();
}

// счётчики символов у текстовых полей
function initCounters() {
    document.querySelectorAll('[data-counter-target]').forEach(function (field) {
        const counter = document.getElementById(field.dataset.counterTarget);

        if (!counter) {
            return;
        }

        function update() {
            counter.textContent = field.value.length + ' / ' + field.maxLength;
        }

        field.addEventListener('input', update);
        update();
    });
}

// проверка файла обложки до отправки
function initImageField() {
    const input = document.getElementById('image');
    const preview = document.getElementById('imagePreview');

    if (!input) {
        return;
    }

    let previewUrl = null;

    input.addEventListener('change', function () {
        const file = input.files[0];

        if (previewUrl !== null) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        if (!file) {
            if (preview) {
                preview.hidden = true;
            }

            clearError(input, 'image');
            return;
        }

        const allowed = ['image/jpeg', 'image/png', 'image/webp'];

        if (!allowed.includes(file.type)) {
            setError(input, 'image', 'Поддерживаются только JPEG, PNG и WebP');
            return;
        }

        const maxSize = Number(input.dataset.maxSize || 0);

        if (maxSize > 0 && file.size > maxSize) {
            setError(input, 'image', 'Размер изображения не должен превышать 5 МБ');
            return;
        }

        clearError(input, 'image');

        if (preview) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.hidden = false;
        }
    });
}

// добавление, удаление и проверка треков
function initTrackRows() {
    const container = document.getElementById('tracksContainer');
    const template = document.getElementById('trackRowTemplate');
    const addButton = document.getElementById('addTrackBtn');

    if (!container || !template || !addButton) {
        return;
    }

    let nextIndex = Number(container.dataset.nextIndex || 0);

    function renumber() {
        container.querySelectorAll('.track-row').forEach(function (row, index) {
            const number = row.querySelector('[data-track-number]');

            if (number) {
                number.textContent = index + 1;
            }
        });
    }

    function updateDuration(row) {
        const minutesInput = row.querySelector('[data-duration-minutes]');
        const secondsInput = row.querySelector('[data-duration-seconds]');
        const totalInput = row.querySelector('[data-duration-total]');

        if (!minutesInput || !secondsInput || !totalInput) {
            return true;
        }

        const minutes = Number(minutesInput.value);
        const seconds = Number(secondsInput.value);

        let message = '';

        if (minutesInput.value === '' || secondsInput.value === '') {
            message = 'Заполните минуты и секунды';
        } else if (!Number.isInteger(minutes) || minutes < 0 || minutes > 120) {
            message = 'Минут должно быть от 0 до 120';
        } else if (!Number.isInteger(seconds) || seconds < 0 || seconds > 59) {
            message = 'Секунд должно быть от 0 до 59';
        } else if (minutes * 60 + seconds < 1) {
            message = 'Длительность должна быть больше нуля';
        } else if (minutes * 60 + seconds > 7200) {
            message = 'Длительность не должна превышать 2 часа';
        }

        totalInput.value = String(minutes * 60 + seconds);

        setRowError(row, minutesInput, secondsInput, 'duration', message);

        return message === '';
    }

    function validateTitle(row) {
        const input = row.querySelector('[data-track-title]');

        if (!input) {
            return true;
        }

        const value = input.value.trim();

        let message = '';

        if (value.length === 0) {
            message = 'Укажите название трека';
        } else if (value.length < 2) {
            message = 'Название трека должно содержать минимум 2 символа';
        } else if (value.length > 200) {
            message = 'Название трека не должно быть длиннее 200 символов';
        } else {
            message = nameError(value, 'Название трека');
        }

        if (message === '' && value !== '') {
            // const normalized = value.replace(/\s+/g, ' ').toLocaleLowerCase();
            const normalized = value.replace(/\s+/g, ' ');
            const duplicates = Array.from(container.querySelectorAll('[data-track-title]'))
                .filter(function (titleInput) {
                    // titleInput.value приводить к нижнему регистру нельзя: регистр учитывается
                    return titleInput.value.trim().replace(/\s+/g, ' ') === normalized;
                });

            if (duplicates.length > 1) {
                message = 'Название трека должно быть уникальным в рамках альбома';
            }
        }

        setRowError(row, input, input, 'track_title', message);

        return message === '';
    }

    addButton.addEventListener('click', function () {
        const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));

        container.insertAdjacentHTML('beforeend', html);
        nextIndex++;

        renumber();

        const rows = container.querySelectorAll('.track-row');
        const lastRow = rows[rows.length - 1];

        if (lastRow) {
            updateDuration(lastRow);
        }
    });

    container.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-track-btn');

        if (!button) {
            return;
        }

        const rows = container.querySelectorAll('.track-row');

        if (rows.length <= 1) {
            alert('У альбома должен остаться хотя бы один трек');
            return;
        }

        button.closest('.track-row').remove();
        renumber();
        container.querySelectorAll('.track-row').forEach(validateTitle);
    });

    container.addEventListener('input', function (event) {
        const row = event.target.closest('.track-row');

        if (!row) {
            return;
        }

        if (event.target.matches('[data-duration-minutes], [data-duration-seconds]')) {
            updateDuration(row);
        }

        if (event.target.matches('[data-track-title]')) {
            container.querySelectorAll('.track-row').forEach(validateTitle);
        }
    });

    container.addEventListener('change', function (event) {
        const row = event.target.closest('.track-row');

        if (!row) {
            return;
        }

        if (event.target.matches('[data-duration-minutes], [data-duration-seconds]')) {
            updateDuration(row);
        }
    });

    // сохраняем функции для общей проверки формы
    window.albumTrackChecks = {
        container: container,
        updateDuration: updateDuration,
        validateTitle: validateTitle,
    };

    renumber();
    container.querySelectorAll('.track-row').forEach(updateDuration);
}

// проверка полей альбома и отправки формы
function initFormValidation() {
    const form = document.getElementById('albumForm');

    if (!form) {
        return;
    }

    const minYear = Number(document.getElementById('release_year')?.min || 1860);
    const maxYear = Number(document.getElementById('release_year')?.max || new Date().getFullYear());

    const validators = {
        type: function (value) {
            return value === '' ? 'Выберите тип релиза' : '';
        },
        title: function (value) {
            const text = value.trim();

            if (text.length < 2) {
                return 'Название должно содержать минимум 2 символа';
            }

            if (text.length > 150) {
                return 'Название не должно быть длиннее 150 символов';
            }

            return nameError(text, 'Название');
        },
        artist: function (value) {
            const text = value.trim();

            if (text.length < 2) {
                return 'Имя исполнителя должно содержать минимум 2 символа';
            }

            if (text.length > 200) {
                return 'Имя исполнителя не должно быть длиннее 200 символов';
            }

            return nameError(text, 'Имя исполнителя');
        },
        release_year: function (value) {
            if (value === '') {
                return 'Укажите год выпуска';
            }

            const year = Number(value);

            if (!Number.isInteger(year)) {
                return 'Год выпуска должен быть целым числом';
            }

            if (year < minYear) {
                return 'Год выпуска не может быть раньше ' + minYear;
            }

            if (year > maxYear) {
                return 'Год выпуска не может быть в будущем';
            }

            return '';
        },
        description: function (value) {
            const text = value.trim();

            if (text === '') {
                return '';
            }

            if (text.length < 2) {
                return 'Описание должно содержать минимум 2 символа';
            }

            if (text.length > 500) {
                return 'Описание не должно быть длиннее 500 символов';
            }

            if (!TEXT_START_PATTERN.test(text)) {
                return 'Описание должно начинаться с буквы (кириллица или латиница) или цифры';
            }

            return '';
        },
        interesting_fact: function (value) {
            const toggle = document.getElementById('interestingFactToggle');

            if (toggle && !toggle.checked) {
                return '';
            }

            const text = value.trim();

            if (text.length < 2) {
                return 'Интересный факт должен содержать минимум 2 символа';
            }

            if (text.length > 1000) {
                return 'Интересный факт не должен быть длиннее 1000 символов';
            }

            if (!TEXT_START_PATTERN.test(text)) {
                return 'Интересный факт должен начинаться с буквы (кириллица или латиница) или цифры';
            }

            return '';
        },
    };

    const duplicateBox = document.getElementById('duplicateError');
    const titleInput = document.getElementById('title');
    const artistInput = document.getElementById('artist');
    let duplicateFound = false;
    let duplicateTimer = null;
    let duplicateRequestId = 0;

    function duplicateValues() {
        if (!titleInput || !artistInput) {
            return null;
        }

        return {
            title: titleInput.value.trim().replace(/\s+/g, ' '),
            artist: artistInput.value.trim().replace(/\s+/g, ' '),
        };
    }

    function duplicateKey(values) {
        return values.title + '\u0000' + values.artist;
    }

    function showDuplicateError(show) {
        duplicateFound = show;

        if (duplicateBox) {
            duplicateBox.hidden = !show;
        }
    }

    function resetDuplicateError() {
        duplicateRequestId++;
        clearTimeout(duplicateTimer);
        showDuplicateError(false);
    }

    function checkDuplicate() {
        const values = duplicateValues();

        if (!form.dataset.duplicateUrl || !values || values.title === '' || values.artist === '') {
            return;
        }

        const key = duplicateKey(values);
        const requestId = ++duplicateRequestId;

        fetch(form.dataset.duplicateUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({
                title: values.title,
                artist: values.artist,
                ignore: form.dataset.albumId ? Number(form.dataset.albumId) : null,
            }),
        })
            .then(function (response) {
                return response.ok ? response.json() : null;
            })
            .then(function (data) {
                if (!data || requestId !== duplicateRequestId) {
                    return;
                }

                const current = duplicateValues();

                if (!current || duplicateKey(current) !== key) {
                    return;
                }

                showDuplicateError(Boolean(data.duplicate));
            })
            .catch(function () {
                // при ошибке сети дубликат проверит сервер
            });
    }

    function scheduleDuplicateCheck() {
        resetDuplicateError();

        const values = duplicateValues();

        if (!values || values.title === '' || values.artist === '' || !form.dataset.duplicateUrl) {
            return;
        }

        duplicateTimer = setTimeout(checkDuplicate, 400);
    }

    function validateField(input) {
        const key = input.dataset.validate;

        if (!key || !validators[key]) {
            return true;
        }

        const message = validators[key](input.value);

        if (message === '') {
            clearError(input, key);
            return true;
        }

        setError(input, key, message);
        return false;
    }

    form.querySelectorAll('[data-validate]').forEach(function (input) {
        input.addEventListener('input', function () {
            validateField(input);
        });

        input.addEventListener('blur', function () {
            validateField(input);
        });

        input.addEventListener('change', function () {
            validateField(input);
        });

        if (input.id === 'title' || input.id === 'artist') {
            input.addEventListener('input', scheduleDuplicateCheck);
        }
    });

    form.addEventListener('submit', function (event) {
        let firstInvalid = null;

        form.querySelectorAll('[data-validate]').forEach(function (input) {
            if (!validateField(input) && firstInvalid === null) {
                firstInvalid = input;
            }
        });

        const trackChecks = window.albumTrackChecks;

        if (trackChecks) {
            trackChecks.container.querySelectorAll('.track-row').forEach(function (row) {
                if (!trackChecks.validateTitle(row) && firstInvalid === null) {
                    firstInvalid = row.querySelector('[data-track-title]');
                }

                if (!trackChecks.updateDuration(row) && firstInvalid === null) {
                    firstInvalid = row.querySelector('[data-duration-minutes]');
                }
            });
        }

        const image = document.getElementById('image');

        if (image && image.files[0]) {
            const allowed = ['image/jpeg', 'image/png', 'image/webp'];
            const maxSize = Number(image.dataset.maxSize || 0);

            if (!allowed.includes(image.files[0].type)) {
                setError(image, 'image', 'Поддерживаются только JPEG, PNG и WebP');

                if (firstInvalid === null) {
                    firstInvalid = image;
                }
            } else if (maxSize > 0 && image.files[0].size > maxSize) {
                setError(image, 'image', 'Размер изображения не должен превышать 5 МБ');

                if (firstInvalid === null) {
                    firstInvalid = image;
                }
            }
        }

        if (firstInvalid !== null) {
            event.preventDefault();
            firstInvalid.focus();
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else if (duplicateFound) {
            event.preventDefault();

            if (duplicateBox) {
                duplicateBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });
}

// показываем ошибку у обычного поля
function setError(input, key, message) {
    input.classList.add('is-invalid');

    const group = input.closest('.mb-3') || input.closest('.card-body') || input.parentElement;
    const feedback = group ? group.querySelector('[data-error-for="' + key + '"]') : null;

    if (feedback) {
        feedback.textContent = message;
        feedback.classList.add('d-block');
    }
}

// убираем ошибку у обычного поля
function clearError(input, key) {
    input.classList.remove('is-invalid');

    const group = input.closest('.mb-3') || input.closest('.card-body') || input.parentElement;
    const feedback = group ? group.querySelector('[data-error-for="' + key + '"]') : null;

    if (feedback) {
        feedback.textContent = '';
        feedback.classList.remove('d-block');
    }
}

// показываем ошибку внутри строки трека
function setRowError(row, firstInput, secondInput, key, message) {
    firstInput.classList.toggle('is-invalid', message !== '');
    secondInput.classList.toggle('is-invalid', message !== '');

    const feedback = row.querySelector('[data-error-for="' + key + '"]');

    if (feedback) {
        feedback.textContent = message;
        feedback.classList.toggle('d-block', message !== '');
    }
}
