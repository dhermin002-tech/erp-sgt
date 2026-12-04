// Capture du bandeau hors ligne de la PWA (CP-A4) : export web servi par interception, API simulée, file préremplie.
const path = require('path');
const fs = require('fs');
const { chromium } = require('C:/laragon/www/fpn.ga/node_modules/playwright');

const dist = process.argv[2];
const sortie = process.argv[3];
const origine = 'http://sgt.local';
const types = { '.html': 'text/html', '.js': 'application/javascript', '.css': 'text/css', '.json': 'application/json',
  '.png': 'image/png', '.ico': 'image/x-icon', '.ttf': 'font/ttf', '.svg': 'image/svg+xml' };

const file = {
  file: [{ tacheId: 4, action: { type: 'archivage' }, operation: 'capturecpa4',
    confirmation: { url: '/confirmer-mot-de-passe', ouverte: true } }],
  taches: [], details: {},
};

(async () => {
  const navigateur = await chromium.launch();
  const page = await navigateur.newPage({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 1 });
  let archivage = 'ok';
  await page.route(origine + '/**', async (route) => {
    const url = new URL(route.request().url());
    const p = url.pathname;
    if (p === '/api/v1/me') return route.fulfill({ json: { id: 1, nom_complet: 'Manager Recette', role: 'manager' } });
    if (p.endsWith('/archiver')) {
      if (archivage === 'coupure') return route.abort('failed');
      return route.fulfill({ status: 204, body: '' });
    }
    if (p === '/up') return route.fulfill({ status: 200, body: 'ok' });
    if (p.startsWith('/api/') || p.startsWith('/sanctum')) return route.fulfill({ status: 503, json: { message: 'API simulée' } });
    let fichier = path.join(dist, decodeURIComponent(p));
    if (!fs.existsSync(fichier) || fs.statSync(fichier).isDirectory()) fichier = path.join(dist, 'index.html');
    return route.fulfill({ body: fs.readFileSync(fichier), contentType: types[path.extname(fichier)] || 'application/octet-stream' });
  });
  await page.addInitScript((donnees) => {
    localStorage.setItem('sgt.hors-ligne.v1.1', JSON.stringify(donnees));
  }, file);
  await page.goto(origine + '/');
  await page.getByText('Rejouer l’action').waitFor({ timeout: 30000 });
  await page.waitForTimeout(1500);
  await page.screenshot({ path: path.join(sortie, 'pwa-bandeau-confirmation-390.png') });

  archivage = 'coupure';
  await page.getByText('Rejouer l’action').click();
  await page.waitForTimeout(2500);
  await page.screenshot({ path: path.join(sortie, 'pwa-bandeau-erreur-390.png') });
  const alerte = await page.getByRole('alert').allInnerTexts();
  console.log('alertes:', JSON.stringify(alerte));
  await navigateur.close();
})().catch((e) => { console.error(e); process.exit(1); });
