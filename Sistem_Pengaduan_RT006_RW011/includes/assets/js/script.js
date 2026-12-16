(() => {
  'use strict';
  const root = document.documentElement;
  const saved = localStorage.getItem('rt-theme');
  const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  const initial = saved || (prefersDark ? 'dark' : 'light');
  root.dataset.theme = initial;

  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'theme-toggle';
  button.setAttribute('aria-label', 'Ganti mode tampilan');
  const updateLabel = () => {
    const dark = root.dataset.theme === 'dark';
    button.innerHTML = dark ? '<span aria-hidden="true">☀</span>' : '<span aria-hidden="true">☾</span>';
    button.title = dark ? 'Beralih ke mode terang' : 'Beralih ke mode gelap';
    button.setAttribute('aria-pressed', String(dark));
  };
  button.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('rt-theme', root.dataset.theme);
    updateLabel();
  });
  updateLabel();

  const nav = document.querySelector('.nav-menu');
  const adminTop = document.querySelector('.rt-admin-top');
  if (nav) nav.appendChild(button);
  else if (adminTop) {
    const spacer = adminTop.querySelector('.spacer');
    if (spacer) spacer.before(button); else adminTop.appendChild(button);
  } else {
    button.style.position = 'fixed';
    button.style.right = '20px';
    button.style.top = '20px';
    button.style.zIndex = '200';
    document.body.appendChild(button);
  }
})();
