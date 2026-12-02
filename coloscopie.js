'use strict';
(() => {
  const card = document.querySelector('.podcast');
  if (!card) return;
  const img = card.querySelector('[data-coloscopie-image]');
  const play = card.querySelector('[data-coloscopie-play]');
  const episode = card.querySelector('[data-coloscopie-episode]');
  const link = card.querySelector('[data-coloscopie-link]');
  if (!img || !play || !episode || !link) return;
  const fallbackSrc = img.getAttribute('src');
  const fallbackAlt = img.alt;
  let currentId = '';
  function valid(data) {
    return data && /^[A-Za-z0-9_-]{11}$/.test(data.videoId) &&
      typeof data.title === 'string' && /^Coloscopie\s+avec\s+\S/i.test(data.title);
  }
  async function read(url, timeout) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeout);
    try {
      const response = await fetch(url, { cache: 'no-cache', signal: controller.signal });
      if (!response.ok) throw new Error('HTTP ' + response.status);
      const data = await response.json();
      if (!valid(data)) throw new Error('Épisode non valide');
      return data;
    } finally { clearTimeout(timer); }
  }
  function render(data) {
    currentId = data.videoId;
    const url = 'https://www.youtube.com/watch?v=' + data.videoId;
    play.href = url;
    play.setAttribute('aria-label', 'Regarder ' + data.title + ' sur YouTube');
    link.href = url;
    link.textContent = data.title + ' ↗';
    episode.hidden = false;
    img.src = fallbackSrc;
    img.alt = fallbackAlt;
    // Miniature servie par RECS : aucune requête directe à YouTube avant le clic.
    const thumbnail = new Image();
    thumbnail.onload = () => {
      if (currentId !== data.videoId) return;
      img.src = thumbnail.src;
      img.alt = data.title;
    };
    thumbnail.src = 'coloscopie.php?image=' + encodeURIComponent(data.videoId);
  }
  // Le JSON de secours fonctionne également sur un hébergement purement statique.
  // La réponse dynamique reste prioritaire, même si le secours arrive plus tard.
  let dynamic = false;
  read('coloscopie.json', 3000).then(data => { if (!dynamic) render(data); }).catch(() => {});
  read('coloscopie.php', 14000).then(data => { dynamic = true; render(data); }).catch(() => {});
})();
