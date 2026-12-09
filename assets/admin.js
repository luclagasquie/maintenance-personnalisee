(() => {
    const selectButton = document.querySelector('#mp-logo-select');
    const removeButton = document.querySelector('#mp-logo-remove');
    const field = document.querySelector('#mp-logo');
    const preview = document.querySelector('#mp-logo-preview');
    const image = preview.querySelector('img');
    let frame;

    function setLogo(id, url) {
        field.value = id;
        if (url) {
            image.src = url;
        } else {
            image.removeAttribute('src');
        }
        preview.hidden = !url;
        removeButton.hidden = !url;
    }

    selectButton.addEventListener('click', () => {
        if (!frame) {
            frame = wp.media({
                title: 'Choisir le logo',
                button: { text: 'Utiliser cette image' },
                library: { type: 'image' },
                multiple: false
            });

            frame.on('open', () => {
                const selection = frame.state().get('selection');
                selection.reset();
                if (Number(field.value) > 0) {
                    const attachment = wp.media.attachment(Number(field.value));
                    attachment.fetch();
                    selection.add(attachment);
                }
            });

            frame.on('select', () => {
                const attachment = frame.state().get('selection').first().toJSON();
                const thumbnail = attachment.sizes && attachment.sizes.thumbnail;
                setLogo(attachment.id, thumbnail ? thumbnail.url : attachment.url);
            });
        }
        frame.open();
    });

    removeButton.addEventListener('click', () => {
        setLogo(0, '');
        selectButton.focus();
    });
})();
