'use strict';

const menuButton = document.querySelector('.menu-toggle');
const nav = document.querySelector('#nav');

function closeMenu() {
  nav.classList.remove('is-open');
  menuButton.setAttribute('aria-expanded', 'false');
  menuButton.setAttribute('aria-label', 'Abrir menu');
}

menuButton.addEventListener('click', () => {
  const isOpen = nav.classList.toggle('is-open');
  menuButton.setAttribute('aria-expanded', String(isOpen));
  menuButton.setAttribute('aria-label', isOpen ? 'Fechar menu' : 'Abrir menu');
});

nav.querySelectorAll('a').forEach((link) => {
  link.addEventListener('click', closeMenu);
});

window.matchMedia('(min-width: 701px)').addEventListener('change', (event) => {
  if (event.matches) {
    closeMenu();
  }
});

document.querySelector('#year').textContent = new Date().getFullYear();
