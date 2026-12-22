document.addEventListener('submit', (event) => {
  const question = event.target.dataset.confirm;
  if (question && !window.confirm(question)) {
    event.preventDefault();
    return;
  }
  const button = event.target.querySelector('button.btn');
  if (button && event.target.method === 'post') {
    button.disabled = true;
  }
});

window.addEventListener('pageshow', () => {
  document.querySelectorAll('button.btn[disabled]').forEach((button) => {
    button.disabled = false;
  });
});
