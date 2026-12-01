{{-- PROJETS-001 : styles du menu Projets. Réutilise rapports.projets._styles (rp-*) et les jetons --st-*. --}}
@include('rapports.projets._styles')
@push('styles')
<style>
.pj-onglets { display:flex; gap:.25rem; overflow-x:auto; overscroll-behavior-x:contain; scroll-snap-type:x proximity;
    border-bottom:1px solid var(--slate-200, #e2e8f0); margin:0 0 1.1rem; position:relative;
    -webkit-mask-image:linear-gradient(90deg,#000 88%,transparent); mask-image:linear-gradient(90deg,#000 88%,transparent); }
.pj-onglets a { flex-shrink:0; scroll-snap-align:start; min-height:44px; display:inline-flex; align-items:center; gap:.35rem;
    padding:.55rem .85rem; color:var(--slate-600, #475569); text-decoration:none; font-weight:600; font-size:.9rem;
    border-bottom:3px solid transparent; white-space:nowrap; }
.pj-onglets a[aria-current="page"] { color:var(--kt-navy, #031525); border-bottom-color:var(--kt-orange, #CC5500); }
.pj-onglets .pj-cpt { font-size:.72rem; font-weight:700; color:var(--slate-500, #64748b); background:var(--slate-100, #f1f5f9); border-radius:999px; padding:.05rem .45rem; }
.pj-onglets .pj-cpt.wait { color:var(--st-wait); background:var(--st-wait-bg); }
.pj-ident { font-size:.88rem; color:var(--slate-600, #475569); margin:.2rem 0 0; }
.pj-actions { display:flex; gap:.5rem; flex-wrap:wrap; align-items:flex-start; }
.pj-btn { display:inline-flex; align-items:center; gap:.35rem; min-height:40px; padding:.45rem .9rem; border-radius:8px; font-weight:600;
    font-size:.88rem; text-decoration:none; border:1px solid var(--slate-300, #cbd5e1); background:#fff; color:var(--kt-navy, #031525); cursor:pointer; }
.pj-btn.principal { background:var(--kt-orange, #CC5500); border-color:var(--kt-orange, #CC5500); color:#fff; }
.pj-btn[disabled] { opacity:.5; cursor:not-allowed; }
.pj-carte { background:#fff; border:1px solid var(--slate-200, #e2e8f0); border-radius:12px; padding:1rem 1.1rem; margin-bottom:.9rem; }
.pj-carte h3 { font-family:var(--font-display); font-size:1rem; margin:0; color:var(--kt-navy, #031525); }
.pj-ligne { display:flex; flex-wrap:wrap; gap:.4rem .9rem; align-items:center; font-size:.86rem; color:var(--slate-600, #475569); }
.pj-pastille-type { display:inline-flex; align-items:center; gap:.3rem; font-size:.75rem; font-weight:600; border:1px solid var(--kt-navy, #031525);
    color:var(--kt-navy, #031525); border-radius:999px; padding:.1rem .55rem; background:#fff; }
.pj-mono { font-family:ui-monospace, SFMono-Regular, Consolas, monospace; font-size:.82rem; }
.pj-hausse { color:var(--st-wait); } .pj-baisse { color:var(--st-done); }
.pj-frise { position:relative; padding-left:1.4rem; }
.pj-frise::before { content:""; position:absolute; left:.38rem; top:.4rem; bottom:.4rem; width:2px; background:var(--slate-200, #e2e8f0); }
.pj-frise .pj-carte { position:relative; }
.pj-noeud { position:absolute; left:-1.32rem; top:1.15rem; width:12px; height:12px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px var(--slate-300, #cbd5e1); }
.pj-noeud[data-st="todo"] { background:var(--st-todo); } .pj-noeud[data-st="progress"] { background:var(--st-progress); }
.pj-noeud[data-st="wait"] { background:var(--st-wait); } .pj-noeud[data-st="stop"] { background:var(--st-stop); }
.pj-noeud[data-st="done"] { background:var(--st-done); }
.pj-score { font-family:var(--font-display); font-size:1.6rem; font-weight:700; color:var(--kt-navy, #031525); font-variant-numeric:tabular-nums; }
.pj-raison { font-size:.8rem; color:var(--slate-500, #64748b); margin-top:.25rem; }
.pj-form { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:.75rem 1rem; }
.pj-form .plein { grid-column:1 / -1; }
.pj-form label { display:block; font-size:.82rem; font-weight:600; color:var(--slate-700, #334155); margin-bottom:.25rem; }
.pj-form input, .pj-form select, .pj-form textarea { width:100%; min-height:40px; border:1px solid var(--slate-300, #cbd5e1); border-radius:8px; padding:.45rem .6rem; font:inherit; }
.pj-puces { display:flex; gap:.4rem; overflow-x:auto; overscroll-behavior-x:contain; padding-bottom:.2rem; }
.pj-puces a { flex-shrink:0; min-height:36px; display:inline-flex; align-items:center; gap:.3rem; padding:.3rem .8rem; border-radius:999px;
    border:1px solid var(--slate-300, #cbd5e1); text-decoration:none; color:var(--slate-700, #334155); font-size:.85rem; font-weight:600; background:#fff; }
.pj-puces a.actif { background:var(--kt-navy, #031525); border-color:var(--kt-navy, #031525); color:#fff; }
.pj-bandeau { display:flex; justify-content:space-between; gap:.8rem; flex-wrap:wrap; align-items:center; background:var(--st-wait-bg);
    color:var(--st-wait); border:1px solid var(--st-wait); border-radius:10px; padding:.7rem 1rem; margin-bottom:1rem; font-weight:600; }
.pj-barre-collante { position:sticky; bottom:0; z-index:5; background:#fff; border-top:1px solid var(--slate-200, #e2e8f0);
    padding:.7rem 1rem; display:flex; gap:.6rem; flex-wrap:wrap; align-items:center; box-shadow:0 -6px 16px rgba(3,21,37,.06); }
.pj-barre-collante select { min-height:40px; border:1px solid var(--slate-300, #cbd5e1); border-radius:8px; padding:.35rem .5rem; }
@media (max-width: 640px) {
    .pj-form { grid-template-columns:1fr; }
    .pj-barre-collante > * { flex:1 1 100%; }
    .pj-actions .pj-btn { flex:1 1 auto; justify-content:center; }
}
@media print { .pj-onglets, .pj-actions, .pj-barre-collante { display:none !important; } }
</style>
@endpush
@push('styles')
<style>
/* DESIGN-3011 D3 : blocs dépliables des pages Projets alignés sur les titres du système */
.pj-summary{list-style:none;cursor:pointer;display:flex;align-items:center;gap:.45rem;font-family:var(--font-display,'Archivo',system-ui,sans-serif);font-size:.95rem;font-weight:700;color:#003366}
.pj-summary::-webkit-details-marker{display:none}
.pj-summary::after{content:'\F282';font-family:'bootstrap-icons';font-size:.75rem;margin-left:auto;color:#94A3B8;transition:transform .15s}
details[open] > .pj-summary::after{transform:rotate(180deg)}
</style>
@endpush
