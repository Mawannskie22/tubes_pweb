<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · LMS Labor</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-body">
    <main class="login-shell">
        <section class="login-intro">
            <a class="login-brand" href="{{ route('login') }}"><x-mark /> LMS Labor</a>
            <div>
                <p class="login-lead">Telkom University</p>
                <h1 class="login-title">Portal<br>Praktikum</h1>
            </div>
            <svg class="auditorium" viewBox="0 -72 600 387" fill="none" stroke="currentColor" stroke-linejoin="round" aria-hidden="true">
                {{-- Axonometric section of a stepped lecture hall. --}}
                @for ($tier = 0; $tier < 9; $tier++)
                    <g transform="translate({{ $tier * 23 }},{{ $tier * 21 }})">
                        @foreach ([0, 154, 308] as $block)
                            <g transform="translate({{ $block }},{{ -$block / 2 }})">
                                <path fill="#153b81" d="M-70 154 60 89l24 12-130 65z"/>
                                <path fill="#102f6c" d="M-46 166l130-65v10l-130 65z"/>
                                <path fill="#295aba" d="M-70 154l24 12v10l-24-12z"/>
                                @if ($tier === 3 && $block === 154)
                                    <path d="M-70 154 60 89l24 12-130 65z" stroke="#f7c84b" fill="#f7c84b"/>
                                @endif
                            </g>
                        @endforeach
                    </g>
                @endfor
            </svg>
        </section>
        <section class="login-main">
            <div class="login-card">
                @yield('content')
            </div>
        </section>
    </main>
</body>
</html>
