<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <meta name="description" content="Сайт Васловівського ЗЗСО І-ІІІ ступенів: новини школи, фотогалерея, розклад уроків, інформація про заклад і контакти.">

        <!-- Favicon-->
        <link rel="icon" type="image/x-icon" href="{{asset('/favicon.ico?v=1')}}">

        <link rel="icon" type="image/png" sizes="32x32" href="{{asset('/favicon-32x32.png?v=1')}}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{asset('/favicon-16x16.png?v=1')}}">

        <link rel="apple-touch-icon" sizes="180x180" href="{{asset('/apple-touch-icon.png?v=1')}}">

        <link rel="manifest" href="{{asset('/site.webmanifest')}}">

        <!-- Фон основного блоку — найбільший елемент першого екрана (LCP); без preload браузер знаходить його лише з CSS -->
        <link rel="preload" as="image" href="{{asset('/images/body/bg-image.webp')}}" type="image/webp" fetchpriority="high">

        <script>
            {{-- @json кодує значення для JS-контексту: HTML-екранування {{ }} тут не підходить --}}
            window.recaptchaSiteKey = @json((string) config('services.recaptcha.key'));
            window.mapApiKey = @json((string) config('services.maps.key'));
        </script>
        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body>
        {{-- Окремий корінь Vue: лоадер (Teleport), сповіщення Element Plus і бейдж reCAPTCHA додаються в body поряд --}}
        <div id="app"></div>
    </body>
</html>
