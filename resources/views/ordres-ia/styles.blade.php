@once
@push('styles')
<style>
/* Ordres IA — aligné sur le système SGT (DESIGN-3011) */
.ordres-filtres {
    display: flex; align-items: flex-end; gap: .75rem; flex-wrap: wrap;
    background: var(--white); border: 1px solid var(--slate-200); border-radius: 12px;
    padding: 1rem; margin-bottom: 1.1rem;
}
.ordres-champ-filtre { display: flex; flex-direction: column; gap: .3rem; min-width: 180px; }
.ordres-champ-filtre label, .ordres-champ {
    font-size: .72rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--slate-500);
}
.ordres-champ { display: grid; gap: .35rem; }
.ordres-filtres select, .ordres-champ select, .ordres-champ textarea {
    padding: .55rem .75rem; border: 1.5px solid var(--slate-200); border-radius: 8px;
    background: var(--slate-50); color: var(--slate-700); min-height: 42px; font: inherit; font-size: .88rem;
    text-transform: none; letter-spacing: normal; font-weight: 500;
}
.ordres-bouton {
    display: inline-flex; align-items: center; gap: .4rem;
    border: 0; border-radius: 9px; min-height: 42px; padding: .55rem 1.05rem; font: inherit; font-size: .88rem;
    font-weight: 600; background: linear-gradient(135deg, #E0600F, #CC5500); color: #fff; cursor: pointer;
    box-shadow: 0 4px 14px rgba(204,85,0,.3);
}
.ordres-reinit { align-self: center; font-size: .84rem; color: var(--slate-600); }
.ordres-liste { display: grid; gap: .7rem; }
.ordres-detail { display: grid; gap: 1rem; max-width: 70rem; }
.ordres-carte {
    background: var(--white); border: 1px solid var(--slate-200); border-radius: 12px;
    padding: 1rem 1.15rem; min-width: 0; box-shadow: 0 1px 3px rgba(15,23,42,.04);
}
.ordres-carte h2 {
    font-family: 'Archivo', var(--font-display), sans-serif; color: #003366; font-size: 1rem; font-weight: 700;
    margin: 0 0 .45rem; display: flex; align-items: center; gap: .45rem;
}
.ordres-carte a { color: #003366; text-decoration: none; }
.ordres-carte a:hover { text-decoration: underline; }
.ordres-carte p { margin: .3rem 0; overflow-wrap: anywhere; color: var(--slate-700); }
.ordre-ligne { display: flex; gap: .9rem; align-items: flex-start; }
.ordre-corps { flex: 1; min-width: 0; }
.ordre-meta { display: flex; flex-wrap: wrap; gap: .3rem 1rem; font-size: .8rem; color: var(--slate-500) !important; }
.ordre-meta i { margin-right: .2rem; }
.ordre-extrait { font-size: .84rem; color: var(--slate-600) !important; background: var(--slate-50); border-radius: 8px; padding: .5rem .7rem; }
.ordre-statut { display: inline-flex; align-items: center; flex-shrink: 0; font-size: .72rem; font-weight: 700;
    padding: .25rem .65rem; border-radius: 999px; white-space: nowrap; }
.ordre-statut--a_executer { background: #FBF0DC; color: #8A5300; }
.ordre-statut--pris { background: #E5EDFD; color: #1D4ED8; }
.ordre-statut--fait { background: #E2F3EA; color: #166534; }
.ordre-statut--rejete { background: #FBE6E7; color: #8B0000; }
.ordre-statut--annule { background: #EEF1F5; color: #475569; }
.ordre-infos { display: grid; gap: .45rem; margin: .6rem 0 0; }
.ordre-infos div { display: flex; gap: .75rem; flex-wrap: wrap; font-size: .86rem; }
.ordre-infos dt { min-width: 90px; font-weight: 700; color: var(--slate-500); font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; padding-top: .15rem; }
.ordre-infos dd { margin: 0; color: var(--slate-700); }
.ordres-texte { white-space: pre-wrap; line-height: 1.55; }
.ordres-formulaire { margin-bottom: 1rem; }
.ordres-formulaire summary { cursor: pointer; display: list-item; padding: .4rem 0; color: #003366; font-weight: 700; }
.ordres-formulaire form { display: grid; gap: .75rem; margin-top: .5rem; }
.ordres-formulaire .ordres-bouton { justify-self: start; }
.ordres-erreur { color: #8B0000; }
@media (max-width: 640px) {
    .ordres-filtres { display: grid; grid-template-columns: minmax(0, 1fr); }
    .ordres-champ-filtre { min-width: 0; }
    .ordres-bouton { justify-content: center; }
    .ordre-ligne { flex-direction: column; gap: .5rem; }
}
</style>
@endpush
@endonce
