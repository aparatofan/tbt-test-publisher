(() => {
  'use strict';
  const form = document.getElementById('tbtpub-form');
  if (!form) return;
  const el = id => document.getElementById('tbtpub-' + id);
  const title = el('title'), excerpt = el('excerpt'), value = el('value');
  const feedback = el('feedback'), submit = el('submit'), links = el('links');
  const config = {
    tbt: ['Test shortcode', '[tbt_test test="your-test-slug"]', 'Copy the shortcode of a published TBT Test Maker test.'],
    qsm: ['Test shortcode', '[qsm quiz=232]', 'Copy the QSM quiz shortcode.'],
    multidecker: ['Deck URL', 'https://multidecker.com/…', 'Copy the HTTPS link to the Multidecker activity.'],
    other: ['Shortcode or URL', '[activity id="123"]', 'Use a single registered shortcode or an HTTPS activity link.']
  };
  let media;
  let previousSource = form.elements.source.value;
  const sourceValues = { [previousSource]: value.value };
  function render() {
    const source = form.elements.source.value;
    const [label, placeholder, hint] = config[source];
    el('value-label').textContent = label;
    value.placeholder = placeholder;
    el('hint').textContent = hint;
    el('classification').hidden = source === 'tbt';
    el('inherited').hidden = source !== 'tbt';
    el('preview-title').textContent = title.value.trim() || 'Your test title';
    el('preview-excerpt').textContent = excerpt.value.trim() || 'Your test excerpt will appear here.';
    el('preview-action').textContent = source === 'multidecker' ? 'Start practising' : 'Start test';
  }
  form.addEventListener('input', render);
  form.addEventListener('change', event => {
    if (event.target.name === 'source') {
      sourceValues[previousSource] = value.value;
      previousSource = form.elements.source.value;
      value.value = sourceValues[previousSource] || '';
      render();
    }
  });
  el('select').addEventListener('click', () => {
    if (!media) {
      media = wp.media({ title: 'Select featured image', button: { text: 'Use image' }, library: { type: 'image' }, multiple: false });
      media.on('open', () => {
        const selection = media.state().get('selection');
        selection.reset();
        if (Number(el('image').value)) {
          const attachment = wp.media.attachment(Number(el('image').value));
          attachment.fetch();
          selection.add(attachment);
        }
      });
      media.on('select', () => {
        const image = media.state().get('selection').first().toJSON();
        const url = image.sizes?.medium_large?.url || image.sizes?.medium?.url || image.url;
        el('image').value = String(image.id);
        ['thumbnail', 'preview-image'].forEach(id => {
          const node = el(id);
          node.src = url;
          node.hidden = false;
          node.nextElementSibling.hidden = true;
        });
      });
    }
    media.open();
  });
  function message(text, error) {
    feedback.textContent = text;
    feedback.classList.toggle('is-error', error);
    feedback.hidden = false;
  }
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;
    if (!el('image').value || el('image').value === '0') {
      message('Select a featured image first.', true);
      el('select').focus();
      return;
    }
    const data = new FormData(form);
    const editing = Number(data.get('id')) > 0;
    data.append('action', 'tbtpub_save');
    data.append('nonce', TBTPUB_ADMIN.nonce);
    submit.disabled = true;
    feedback.hidden = true;
    links.hidden = true;
    try {
      const response = await fetch(TBTPUB_ADMIN.ajax, { method: 'POST', credentials: 'same-origin', body: data });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.data?.message || 'Publishing failed. Please try again.');
      form.elements.id.value = String(result.data.id);
      submit.textContent = 'Save changes';
      form.querySelector('h2').textContent = 'Edit published test';
      message(editing ? 'Changes saved.' : 'Test published successfully.', false);
      el('view').href = result.data.viewUrl;
      el('edit').href = result.data.editUrl;
      el('new').href = result.data.newUrl;
      links.hidden = false;
      // Refreshing after successful publication opens the saved entry, not a
      // blank create form that could accidentally publish a second post.
      history.replaceState(null, '', result.data.editUrl);
    } catch (error) {
      message(error.message || 'Publishing failed. Please try again.', true);
    } finally {
      submit.disabled = false;
    }
  });
  render();
})();
