const form = document.querySelector('#settings');
const fields = form.elements;
const preview = document.querySelector('.preview');
const language = document.querySelector('#language');
const urls = new Map();

function artwork(name) {
  const field = fields[name];
  const file = field.files[0];
  if (!file) return fields['clear' + name]?.checked ? '' : field.dataset.url;
  if (urls.get(name)?.file !== file) {
    if (urls.has(name)) URL.revokeObjectURL(urls.get(name).url);
    urls.set(name, {file, url: URL.createObjectURL(file)});
  }
  return urls.get(name).url;
}

function update() {
  const lang = language.value;
  preview.lang = lang;
  preview.className = 'preview ' + fields.mode.value;
  preview.querySelector('span').textContent = fields.namedItem('name').value;
  preview.querySelector('h1').textContent = fields[lang + 'Title'].value;
  preview.querySelector('p').textContent = fields[lang + 'Text'].value;
  const logo = preview.querySelector('img');
  logo.hidden = !artwork('logo');
  if (!logo.hidden) logo.src = artwork('logo');
  const background = artwork('background');
  preview.style.background = fields.usecolour.checked ? fields.colour.value : '';
  if (background) preview.style.background = 'url("' + background + '") center/cover';
  preview.style.setProperty('--accent', fields.useaccent.checked ? fields.accent.value : '');
  preview.querySelectorAll('button').forEach((button, i) => {
    button.textContent = (lang === 'fr' ? 'Continuer avec ' : 'Continue with ') + ['Google','Microsoft'][i];
  });
}
form.addEventListener('input', update);
language.addEventListener('change', update);
update();
