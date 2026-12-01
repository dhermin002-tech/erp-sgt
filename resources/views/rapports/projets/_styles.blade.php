@push('styles')
<style>
.rp-header {
    background:linear-gradient(135deg,#001f3f 0%,#003366 60%,#002244 100%);
    border-radius:14px;padding:1.25rem 1.5rem;margin-bottom:1.25rem;color:#fff;
    display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;
}
.rp-header h1 { font-family:var(--font-display,'Archivo',system-ui,sans-serif);font-size:1.3rem;font-weight:700;margin:0; }
.rp-header p { color:rgba(255,255,255,.65);font-size:.85rem;margin:.2rem 0 0; }
.rp-lien { color:#fff;text-decoration:none;font-size:.85rem;opacity:.8; }
.rp-lien:hover { opacity:1;text-decoration:underline; }

.rp-grille { display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:1rem; }
.rp-carte {
    background:var(--white);border:1px solid var(--slate-200);border-radius:12px;padding:1rem 1.1rem;
    display:flex;flex-direction:column;gap:.6rem;text-decoration:none;color:var(--slate-700);
    box-shadow:0 1px 4px rgba(0,0,0,.05);transition:box-shadow .15s,border-color .15s;
}
.rp-carte:hover { border-color:#003366;box-shadow:0 4px 14px rgba(0,51,102,.12); }
.rp-carte:focus-visible { outline:2px solid #003366;outline-offset:2px; }
.rp-carte.ko { border-left:4px solid #8B0000; }
.rp-carte.attention { border-left:4px solid #CC5500; }
.rp-etat { font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em; }
.rp-etat.ko { color:#8B0000; }
.rp-etat.attention { color:#B45309; }
.rp-etat.ok { color:#166534; }
.rp-badges { display:flex;flex-wrap:wrap;gap:.35rem; }
.rp-carte-titre { display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem; }
.rp-carte-titre h2 { font-family:var(--font-display,'Archivo',system-ui,sans-serif);font-size:1rem;font-weight:700;margin:0;color:#003366; }
.rp-pct { font-family:var(--font-display,'Archivo',system-ui,sans-serif);font-size:1.35rem;font-weight:700;color:#003366;line-height:1; }

.rp-barre { height:8px;border-radius:999px;background:var(--slate-100,#f1f5f9);overflow:hidden; }
.rp-barre > span { display:block;height:100%;border-radius:999px;background:#CC5500; }
.rp-barre.ok > span { background:#16A34A; }
.rp-barre.fin { height:6px; }

.rp-chiffres { display:flex;flex-wrap:wrap;gap:.35rem .9rem;font-size:.8rem;color:var(--slate-500); }
.rp-chiffres b { color:var(--slate-700); }
.rp-rouge { color:#8B0000 !important; }

.rp-badge { display:inline-flex;align-items:center;gap:.25rem;font-size:.72rem;font-weight:700;padding:.15rem .5rem;border-radius:999px;white-space:nowrap; }
.rp-badge.ok { background:#DCFCE7;color:#166534; }
.rp-badge.attention { background:#FEF3C7;color:#92400E; }
.rp-badge.ko { background:#FEE2E2;color:#8B0000; }
.rp-badge.neutre { background:var(--slate-100,#f1f5f9);color:var(--slate-600); }
.rp-badge.p0 { background:#8B0000;color:#fff; }
.rp-badge.p1 { background:#FEE2E2;color:#8B0000; }
.rp-badge.p2 { background:#FEF3C7;color:#92400E; }
.rp-badge.p3 { background:var(--slate-100,#f1f5f9);color:var(--slate-600); }

.rp-section, .rp-kpis { scroll-margin-top:72px; }
.rp-section { background:var(--white);border:1px solid var(--slate-200);border-radius:12px;padding:1rem 1.1rem;margin-bottom:1rem; }
.rp-section > summary { list-style:none; cursor:pointer; }
.rp-section > summary::-webkit-details-marker { display:none; }
.rp-section > summary > h2::after { content:'\F282'; font-family:'bootstrap-icons'; font-size:.75rem; margin-left:auto; color:var(--slate-400); transition:transform .15s; }
.rp-section[open] > summary > h2::after { transform:rotate(180deg); }
.rp-section > h2, .rp-section > summary > h2 { font-family:var(--font-display,'Archivo',system-ui,sans-serif);font-size:.95rem;font-weight:700;color:#003366;margin:0 0 .75rem;display:flex;align-items:center;gap:.45rem; }
.rp-kpis { display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.75rem;margin-bottom:1rem; }
.rp-kpi { background:var(--white);border:1px solid var(--slate-200);border-radius:12px;padding:.8rem 1rem; }
.rp-kpi span { display:block;font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em;color:var(--slate-500); }
.rp-kpi b { font-family:var(--font-display,'Archivo',system-ui,sans-serif);font-size:1.4rem;color:#003366; }

.rp-titre { border:1px solid var(--slate-200);border-radius:10px;margin-bottom:.5rem;overflow:hidden; }
.rp-titre > summary { list-style:none;cursor:pointer;padding:.7rem .9rem;display:grid;grid-template-columns:1fr 140px 48px 16px;gap:.75rem;align-items:center; }
.rp-titre > summary::-webkit-details-marker { display:none; }
.rp-titre > summary::after { content:"\F282";font-family:bootstrap-icons;color:var(--slate-500);transition:transform .15s; }
.rp-titre[open] > summary::after { transform:rotate(180deg); }
.rp-titre > summary:hover { background:var(--slate-50,#f8fafc); }
.rp-titre[open] > summary { border-bottom:1px solid var(--slate-200);background:var(--slate-50,#f8fafc); }
.rp-titre-nom { font-weight:600;font-size:.88rem;color:var(--slate-700);min-width:0; }
.rp-titre-nom small { display:block;font-weight:400;color:var(--slate-500);font-size:.76rem;margin-top:.15rem; }
.rp-titre-pct { font-weight:700;font-size:.85rem;text-align:right;color:#003366; }
.rp-titre-corps { padding:.8rem .9rem;font-size:.84rem;display:flex;flex-direction:column;gap:.7rem; }
.rp-liste { list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.3rem; }
.rp-liste li { display:flex;gap:.45rem;align-items:flex-start; }
.rp-liste .fait { color:#16A34A; }
.rp-liste .afaire { color:var(--slate-500); }
.rp-sr { position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap; }
.rp-sous { font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--slate-500);margin:0 0 .3rem; }

.rp-revue { border:1px solid var(--slate-200);border-radius:10px;margin-bottom:.5rem; }
.rp-revue > summary { cursor:pointer;padding:.65rem .9rem;display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;font-size:.86rem; }
.rp-revue-corps { padding:.2rem .9rem .9rem;font-size:.84rem;color:var(--slate-700); }
.rp-revue-corps h3 { font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;color:var(--slate-500);margin:.7rem 0 .25rem; }
.rp-md { white-space:pre-wrap;word-break:break-word;font-family:inherit;margin:0;font-size:.84rem;line-height:1.5; }

.rp-ligne { display:flex;gap:.6rem;align-items:flex-start;padding:.55rem 0;border-bottom:1px solid var(--slate-100,#f1f5f9);font-size:.85rem; }
.rp-ligne:last-child { border-bottom:none; }
.rp-ligne.levee { background:var(--slate-50,#f8fafc);border-radius:8px;padding-left:.5rem;padding-right:.5rem; }
.rp-ligne-texte { flex:1;min-width:0; }
.rp-meta { font-size:.75rem;color:var(--slate-500); }

.rp-form { display:flex;flex-wrap:wrap;gap:.5rem;align-items:flex-end;margin-top:.75rem; }
.rp-form textarea, .rp-form input[type=text], .rp-form select {
    padding:.45rem .6rem;border:1.5px solid var(--slate-200);border-radius:7px;font-size:.85rem;background:var(--slate-50,#f8fafc);font-family:inherit;
}
.rp-form textarea { flex:1 1 260px;min-height:60px; }
.rp-form input[type=text] { flex:1 1 220px; }
.rp-btn { display:inline-flex;align-items:center;gap:.35rem;padding:.45rem .9rem;border-radius:7px;font-size:.84rem;font-weight:600;border:none;cursor:pointer;background:#003366;color:#fff;min-height:40px; }
.rp-btn.orange { background:#CC5500; }
.rp-btn.discret { background:none;color:var(--slate-600);border:1.5px solid var(--slate-200);padding:.25rem .7rem;font-size:.8rem; }

.rp-evolution { display:flex;align-items:flex-end;gap:3px;height:90px;margin-top:1.1rem;border-top:1px dashed var(--slate-200);position:relative; }
.rp-evolution::before { content:'100 %';position:absolute;right:0;top:-1.05rem;font-size:.68rem;color:var(--slate-500); }
.rp-evolution > div { flex:1;min-width:6px;background:#003366;border-radius:3px 3px 0 0;opacity:.85; }
.rp-vide { color:var(--slate-500);font-size:.84rem;font-style:italic; }
.rp-onglets { display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem; }
.rp-onglets a { font-size:.82rem;font-weight:600;padding:.35rem .8rem;border-radius:999px;border:1.5px solid var(--slate-200);text-decoration:none;color:var(--slate-600);background:var(--white); }
.rp-onglets a:hover { border-color:#003366;color:#003366; }

.rp-impression-entete { display:none; }
.rp-synthese { display:flex; flex-wrap:wrap; gap:.5rem; margin-bottom:.6rem; }
.rp-filtre { display:inline-flex; align-items:center; gap:.4rem; min-height:40px; padding:.4rem .85rem; border-radius:999px;
    border:1.5px solid var(--slate-200); background:var(--white); color:var(--slate-700); font-size:.84rem; font-weight:600; cursor:pointer; }
.rp-filtre b { font-family:var(--font-display,'Archivo',sans-serif); }
.rp-filtre.ko { color:#8B0000; } .rp-filtre.attention { color:#9A3F00; } .rp-filtre.ok { color:#166534; }
.rp-filtre.actif { background:#003366; border-color:#003366; color:#fff; }
.rp-carte[hidden] { display:none; }
.rp-explication { font-size:.8rem; color:var(--slate-500); margin:0 0 1rem; line-height:1.5; max-width:90ch; }
.rp-repli.repliable .rp-repli-contenu { max-height:13.5rem; overflow:hidden;
    -webkit-mask-image:linear-gradient(180deg,#000 70%,transparent); mask-image:linear-gradient(180deg,#000 70%,transparent); }
.rp-repli.repliable.ouvert .rp-repli-contenu { max-height:none; -webkit-mask-image:none; mask-image:none; }
.rp-repli-bouton { margin-top:.5rem; }
.rp-revue-corps.sgt-md { padding-top:.6rem; }

@media (max-width:640px) {
    .rp-titre > summary { grid-template-columns:1fr 48px 16px; row-gap:.45rem; }
    .rp-titre > summary .rp-titre-nom { grid-column:1 / -1; }
    .rp-titre-pct { text-align:right; }
    .rp-synthese .rp-filtre { flex:1 1 calc(50% - .5rem); justify-content:center; }
}
@media print {
    .rp-impression-entete { display:flex !important; align-items:center; gap:1rem; margin-bottom:1rem; padding-bottom:.6rem; border-bottom:2px solid #CC5500; font-size:.85rem; color:#1E293B; }
    .rp-form, .rp-onglets, .rp-btn, .sidebar, .sidebar-overlay, .top-bar, .rp-synthese { display:none !important; }
    .rp-repli .rp-repli-contenu { max-height:none !important; -webkit-mask-image:none !important; mask-image:none !important; }
    .main-content { margin:0 !important;padding:0 !important;width:100% !important; }
    .rp-header { background:#003366 !important; }
    .rp-header, .rp-barre, .rp-barre > span, .rp-badge, .rp-evolution > div, .rp-carte {
        -webkit-print-color-adjust:exact; print-color-adjust:exact;
    }
    .rp-carte, .rp-section, .rp-titre, .rp-revue { break-inside:avoid; }
    .rp-titre > summary::after { display:none; }
}
</style>
@endpush
