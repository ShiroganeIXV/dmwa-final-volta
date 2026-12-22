const main = document.querySelector('.detail-img img');
const links = document.querySelectorAll('.thumbs a');

links.forEach((link) => {
  link.addEventListener('click', (event) => {
    if (event.ctrlKey || event.metaKey || event.shiftKey) {
      return;
    }
    event.preventDefault();
    main.src = link.href;
    main.alt = link.querySelector('img').alt;
    links.forEach((other) => other.removeAttribute('aria-current'));
    link.setAttribute('aria-current', 'true');
  });
});

document.querySelectorAll('.sort select').forEach((select) => {
  select.addEventListener('change', () => select.form.requestSubmit());
});

document.querySelector('.menu [aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' });
