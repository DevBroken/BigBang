document.querySelectorAll('.easymde').forEach(function (textarea) {
    new EasyMDE({
        element: textarea,
        spellChecker: false,
        autoDownloadFontAwesome: false,
        placeholder: "Escribí tu publicación en Markdown...",
        toolbar: [
            { name: 'bold', action: EasyMDE.toggleBold, className: 'icon-bold', title: 'Negrita' },
            { name: 'italic', action: EasyMDE.toggleItalic, className: 'icon-italic', title: 'Cursiva' },
            { name: 'heading', action: EasyMDE.toggleHeadingSmaller, className: 'icon-heading', title: 'Título' },
            '|',
            { name: 'quote', action: EasyMDE.toggleBlockquote, className: 'icon-quote', title: 'Cita' },
            { name: 'unordered-list', action: EasyMDE.toggleUnorderedList, className: 'icon-list', title: 'Lista' },
            { name: 'ordered-list', action: EasyMDE.toggleOrderedList, className: 'icon-list-ordered', title: 'Lista numerada' },
            '|',
            { name: 'link', action: EasyMDE.drawLink, className: 'icon-link', title: 'Enlace' },
            { name: 'image', action: EasyMDE.drawImage, className: 'icon-image', title: 'Imagen' },
            '|',
            { name: 'preview', action: EasyMDE.togglePreview, className: 'icon-eye no-disable', title: 'Vista previa' },
            { name: 'side-by-side', action: EasyMDE.toggleSideBySide, className: 'icon-columns no-disable no-mobile', title: 'Vista dividida' },
            { name: 'fullscreen', action: EasyMDE.toggleFullScreen, className: 'icon-maximize no-disable no-mobile', title: 'Pantalla completa' },
            '|',
            { name: 'undo', action: EasyMDE.undo, className: 'icon-undo no-disable', title: 'Deshacer' },
            { name: 'redo', action: EasyMDE.redo, className: 'icon-redo no-disable', title: 'Rehacer' }
        ]
    });
});

// EasyMDE oculta el textarea (display:none), así que el navegador no puede
// validar el campo 'required': se valida por JS antes de enviar.
document.querySelectorAll('form').forEach(function (form) {
    var body = form.querySelector('textarea[name="body"]');
    if (!body) return;

    form.addEventListener('submit', function (e) {
        if (body.value.trim().length < 10) {
            e.preventDefault();
            alert('El contenido debe tener al menos 10 caracteres');
        }
    });
});