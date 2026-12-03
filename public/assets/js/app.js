'use strict';
document.addEventListener('DOMContentLoaded', () => {
const photoInput = document.getElementById('property-photos');

photoInput?.addEventListener('change', () => {

    const count = photoInput.files?.length || 0;

    const info = document.getElementById(
        'photos-selection-info'
    );

    const button = document.getElementById(
        'upload-photos-button'
    );

    if (info) {
        info.textContent = count > 10
            ? 'Избрани са ' + count +
              ' снимки. Максимумът е 10 наведнъж.'
            : count
                ? 'Избрани снимки: ' + count +
                  ' (до 5 MB всяка)'
                : 'Избери до 10 снимки наведнъж';
    }

    // Забраняваме изпращането на над 10 снимки
    if (button) {
        button.disabled = count > 10;
    }

});

});
