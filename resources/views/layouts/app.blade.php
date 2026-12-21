<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · temirbek</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header><nav><strong>✈ &nbsp; TEMIRBEK AIR</strong><a href="/flights">Рейсы</a><a href="/airports">Аэропорты</a></nav></header>
<main>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @yield('content')
</main>
<footer>Темирбек Ахат &nbsp; / &nbsp; П-24-68б &nbsp; / &nbsp; ЛПР 19 &nbsp; / &nbsp; {{ config('lab.code') }}</footer>
</body>
</html>
