import { Editor } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'

document.addEventListener('DOMContentLoaded', () => {
    const textarea = document.querySelector('.tiptap-textarea')

    if (textarea) {
        const editor = new Editor({
            element: document.querySelector('#tiptap-editor-container'),
            extensions: [
                StarterKit,
            ],
            content: textarea.value,
            onUpdate: ({ editor }) => {
                textarea.value = editor.getHTML()
            },
        })

        const form = textarea.closest('form')
        if (form) {
            form.addEventListener('submit', () => {
                textarea.value = editor.getHTML()
            })
        }
    }
})