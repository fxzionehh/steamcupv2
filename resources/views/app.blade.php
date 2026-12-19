
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="theme-color" content="#09090b">
    <meta name="description" content="Sistema de gestión de pedidos de SteamCup">

   <link rel="manifest" href="/build/manifest.webmanifest">

    <link rel="icon" type="image/png" href="/icons/image.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    <title inertia>{{ config('app.name', 'SteamCup') }}</title>

    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
