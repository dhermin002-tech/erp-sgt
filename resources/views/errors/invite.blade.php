<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — SGT KayTechnologie</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <meta name="theme-color" content="#003366">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@700&family=IBM+Plex+Sans:wght@400;600&display=swap" rel="stylesheet">
    {{-- CP-A4 R7 : pages d'erreur pour un visiteur non connecté, aux couleurs de la page de connexion (jamais errors::minimal). --}}
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem;
            font-family: 'IBM Plex Sans', system-ui, sans-serif; color: #1e293b;
            background: #060D1A radial-gradient(ellipse 80% 60% at 15% 50%, rgba(0,51,102,.65) 0%, transparent 60%);
        }
        .erreur-carte { background: #fff; border-radius: 12px; padding: 1.75rem; width: 100%; max-width: 440px; border-top: 4px solid #8B0000; }
        .erreur-carte h1 { font-family: 'Archivo', sans-serif; font-size: 1.35rem; color: #003366; margin: 0 0 .75rem; }
    </style>
    @stack('styles')
</head>
<body>
    <main class="erreur-carte">
        <h1>@yield('title')</h1>
        @yield('carte')
    </main>
</body>
</html>
