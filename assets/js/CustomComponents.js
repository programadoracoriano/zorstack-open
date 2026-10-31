function openDeleteModal(actionUrl, itemName, csrfToken) {
  const modal = document.getElementById('global-delete-modal');
  const form = document.getElementById('global-delete-form');
  const descriptionEl = document.getElementById('modal-description');
  const tokenInput = document.getElementById('modal-csrf-token');

  form.action = actionUrl;
  descriptionEl.textContent = descriptionEl.dataset.template.replace('%item%', itemName);
  tokenInput.value = csrfToken;
  modal.showModal();
}

document.addEventListener('DOMContentLoaded', () => {
  const input = document.getElementById('post_imageFile_file');
  const preview = document.getElementById('image-preview');
  const container = document.getElementById('image-preview-container');

  if (!input || !preview || !container) {
    console.warn('Elementos de preview não encontrados no DOM.');
    return;
  }

  input.addEventListener('change', (e) => {
    const file = e.target.files[0];
    console.log('Ficheiro selecionado:', file);

    if (file) {
      const objectUrl = URL.createObjectURL(file);

      // 1. Define o onload ANTES de alterar o src
      preview.onload = () => {
        URL.revokeObjectURL(objectUrl);
      };

      // 2. Atribui a imagem e mostra a div
      preview.src = objectUrl;
      container.classList.remove('hidden');
    } else {
      preview.src = '';
      container.classList.add('hidden');
    }
  });
});
