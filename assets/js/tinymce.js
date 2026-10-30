document.addEventListener('DOMContentLoaded', () => {
    let currentPickerCallback = null;

    function closeGalleryModal() {
        const modal = document.getElementById('gallery-modal');
        modal.classList.add('hidden');
    }

    document.getElementById('close-gallery-btn')?.addEventListener('click', closeGalleryModal);
    document.getElementById('cancel-gallery-btn')?.addEventListener('click', closeGalleryModal);

    tinymce.init({
        selector: 'textarea.editor-tinymce',
        height: 500,
        menubar: false,
        plugins: 'code advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount codesample',
        toolbar: 'code undo redo | styles | bold italic | alignleft aligncenter alignright | bullist numlist outdent indent | image link codesample | removeformat',
        images_upload_url: '/api/gallery/image/upload',
        document_base_url:  window.location.origin,
        automatic_uploads: true,
        file_picker_types: 'image',
        codesample_languages: [
            { text: 'HTML/XML', value: 'markup' },
            { text: 'JavaScript', value: 'javascript' },
            { text: 'CSS', value: 'css' },
            { text: 'PHP', value: 'php' },
            { text: 'SQL', value: 'sql' },
            { text: 'Python', value: 'python' }
        ],
        file_picker_callback: (callback, value, meta) => {
            if (meta.filetype === 'image') {
                currentPickerCallback = callback;
                const modal = document.getElementById('gallery-modal');
                const loading = document.getElementById('gallery-loading');
                const empty = document.getElementById('gallery-empty');
                const grid = document.getElementById('gallery-grid');

                modal.classList.remove('hidden');
                loading.classList.remove('hidden');
                empty.classList.add('hidden');
                grid.classList.add('hidden');
                grid.innerHTML = '';

                fetch('/api/gallery/image')
                    .then(response => {
                        if (!response.ok) throw new Error('Error on Loading Gallery');
                        return response.json();
                    })
                    .then(images => {
                        loading.classList.add('hidden');

                        if (!images || images.length === 0) {
                            empty.classList.remove('hidden');
                            return;
                        }

                        grid.classList.remove('hidden');

                        images.forEach(img => {
                            const card = document.createElement('div');
                            card.className = 'group relative aspect-square overflow-hidden rounded-xl border border-slate-200 bg-slate-100 shadow-sm transition-all hover:shadow-md hover:ring-2 hover:ring-indigo-500 cursor-pointer dark:border-slate-700 dark:bg-slate-900';

                            const nameText = img.name || 'Gallery Image';

                            card.innerHTML = `
                                      <img src="${img.url}" alt="${nameText}" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                                      <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-transparent to-transparent opacity-0 transition-opacity duration-200 group-hover:opacity-100 flex items-end p-2">
                                        <span class="truncate text-xs font-medium text-white">${nameText}</span>
                                      </div>
                                    `;
                            card.addEventListener('click', () => {
                                if (currentPickerCallback) {
                                    currentPickerCallback(img.url, { alt: nameText });
                                }
                                closeGalleryModal();
                            });

                            grid.appendChild(card);
                        });
                    })
                    .catch(err => {
                        console.error(err);
                        loading.classList.add('hidden');
                        empty.classList.remove('hidden');
                    });
            }
        }
    });

    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', (e) => {

            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
            }

            const textarea = form.querySelector('textarea.editor-tinymce');
            if (textarea && textarea.hasAttribute('required') && !textarea.value.trim()) {
                e.preventDefault();
                alert("Body can't be empty");
            }
        });
    }
});