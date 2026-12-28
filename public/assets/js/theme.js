// Charge avant l'affichage : evite un eclair de theme clair ou de menu deplie.
(function () {
  const root = document.documentElement;
  root.classList.add('js');
  try {
    const theme = localStorage.getItem('gp-theme');
    if (theme === 'dark' || theme === 'light') root.dataset.theme = theme;
    if (localStorage.getItem('gp-nav') === 'compact') root.dataset.nav = 'compact';
  } catch (e) { /* stockage bloque : valeurs par defaut */ }
})();
