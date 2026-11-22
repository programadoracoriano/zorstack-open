import { Controller } from '@hotwired/stimulus';

let tinyMcePromise;

function loadTinyMce() {
    if (window.tinymce) {
        return Promise.resolve(window.tinymce);
    }

    if (!tinyMcePromise) {
        tinyMcePromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js';
            script.referrerPolicy = 'origin';
            script.onload = () => resolve(window.tinymce);
            script.onerror = () => {
                script.remove();
                tinyMcePromise = undefined;
                reject(new Error('Failed to load TinyMCE.'));
            };
            document.head.appendChild(script);
        });
    }

    return tinyMcePromise;
}

export default class extends Controller {
    connect() {
        this.active = true;
        const connection = this.connection = (this.connection || 0) + 1;
        this.textarea = this.element.querySelector('textarea.editor-tinymce');
        this.form = this.textarea.closest('form');
        this.closeGallery = () => this.element.querySelector('#gallery-modal').classList.add('hidden');
        this.closeButton = this.element.querySelector('#close-gallery-btn');
        this.cancelButton = this.element.querySelector('#cancel-gallery-btn');
        this.closeButton.addEventListener('click', this.closeGallery);
        this.cancelButton.addEventListener('click', this.closeGallery);
        this.submit = (event) => {
            this.editor?.save();
            if (this.textarea.hasAttribute('required') && !this.textarea.value.trim()) {
                event.preventDefault();
                alert("Body can't be empty");
            }
        };
        this.form.addEventListener('submit', this.submit);
        this.beforeCache = () => {
            this.active = false;
            this.removeEditor();
        };
        document.addEventListener('turbo:before-cache', this.beforeCache);
        this.initializeEditor(connection).catch((error) => console.error('Unable to initialize the post editor:', error));
    }

    disconnect() {
        this.active = false;
        this.removeEditor();
        document.removeEventListener('turbo:before-cache', this.beforeCache);
        this.form.removeEventListener('submit', this.submit);
        this.closeButton.removeEventListener('click', this.closeGallery);
        this.cancelButton.removeEventListener('click', this.closeGallery);
    }

    removeEditor() {
        if (this.editor) {
            this.editor.save();
            this.editor.remove();
            this.editor = null;
        }
    }

    async initializeEditor(connection) {
        const tinymce = await loadTinyMce();
        if (!this.active || this.connection !== connection) {
            return;
        }

        const [editor] = await tinymce.init({
            target: this.textarea,
            setup: (editor) => {
                this.editor = editor;
            },
            height: 700,
            min_height: 600,
            max_height: 900,
            menubar: false,
            plugins: 'code advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount codesample',
            toolbar: 'code undo redo | styles | bold italic | alignleft aligncenter alignright | bullist numlist outdent indent | image link codesample | removeformat | fullscreen',
            images_upload_url: '/api/gallery/image/upload',
            document_base_url:  window.location.origin,
            automatic_uploads: true,
            file_picker_types: 'image',
            codesample_languages: [
                { text: 'HTML/XML', value: 'markup' },
                { text: 'PHP', value: 'php' },
                { text: 'Python', value: 'python' },
                { text: 'JavaScript', value: 'javascript' },
                { text: 'TypeScript', value: 'typescript' },
                { text: 'React (TSX)', value: 'tsx' },
                { text: 'CSS', value: 'css' },
                { text: 'Bash / Shell', value: 'bash' },
                { text: 'SQL', value: 'sql' },
                { text: 'YAML', value: 'yaml' },
                { text: 'JSON', value: 'json' }
            ],
            codesample_content_css: 'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism-tomorrow.min.css',
            file_picker_callback: (callback, value, meta) => {
                if (meta.filetype === 'image') {
                    const modal = this.element.querySelector('#gallery-modal');
                    const loading = this.element.querySelector('#gallery-loading');
                    const empty = this.element.querySelector('#gallery-empty');
                    const grid = this.element.querySelector('#gallery-grid');
    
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
                                card.className = 'group relative aspect-square overflow-hidden rounded-xl border border-slate-200 bg-slate-100 shadow-sm transition-all hover:shadow-md hover:ring-2 hover:ring-blue-500 cursor-pointer dark:border-slate-700 dark:bg-slate-900';
    
                                const nameText = img.name || 'Gallery Image';
    
                                card.innerHTML = `
                                          <img src="${img.url}" alt="${nameText}" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                                          <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-transparent to-transparent opacity-0 transition-opacity duration-200 group-hover:opacity-100 flex items-end p-2">
                                            <span class="truncate text-xs font-medium text-white">${nameText}</span>
                                          </div>
                                        `;
                                card.addEventListener('click', () => {
                                    callback(img.url, { alt: nameText });
                                    this.closeGallery();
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
        if (this.active && this.connection === connection) {
            this.editor = editor;
        } else if (editor && this.editor === editor) {
            editor?.remove();
            this.editor = null;
        }
    }
}