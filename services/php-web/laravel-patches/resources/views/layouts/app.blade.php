<!doctype html>
<html lang="ru" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Космический дашборд')</title>
    
    {{-- Bootstrap 5 --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    {{-- Иконки Bootstrap --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    {{-- Наши стили --}}
    <style>
        body.loading {
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        body.loaded {
            opacity: 1;
        }
    </style>
    @if(file_exists(resource_path('style/css/app.css')))
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @else
        {{-- Fallback если файла нет --}}
        <style>
            .loading-spinner {
                display: inline-block;
                width: 1rem;
                height: 1rem;
                border: 2px solid currentColor;
                border-radius: 50%;
                border-right-color: transparent;
                animation: spin 1s linear infinite;
            }
        </style>
    @endif
    
    @yield('styles')
</head>
<body class="loading">
    {{-- Навигация --}}
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/dashboard">
                <i class="bi bi-rocket-takeoff me-2"></i>
                <span>Космический дашборд</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}" href="/dashboard">
                            <i class="bi bi-speedometer2 me-1"></i> Дашборд
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('iss') ? 'active' : '' }}" href="/iss">
                            <i class="bi bi-satellite me-1"></i> МКС
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('osdr') ? 'active' : '' }}" href="/osdr">
                            <i class="bi bi-database me-1"></i> OSDR
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('jwst') ? 'active' : '' }}" href="/jwst">
                            <i class="bi bi-stars me-1"></i> JWST
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('telemetry') ? 'active' : '' }}" href="/telemetry">
                            <i class="bi bi-clipboard-data me-1"></i> Телеметрия
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('astronomy') ? 'active' : '' }}" href="/astronomy">
                            <i class="bi bi-moon-stars me-1"></i> Астрономия
                        </a>
                    </li>
                </ul>
                
                <div class="d-flex">
                    <div class="text-light me-3">
                        <small>Статус системы:</small>
                        <span class="badge bg-success">✓ Online</span>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    {{-- Основной контент --}}
    <main class="container">
        @yield('content')
    </main>

    {{-- Футер --}}
    <footer class="mt-5 py-4 bg-light border-top">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h6>Космический дашборд</h6>
                    <p class="text-muted small">
                        Система мониторинга космических данных. ISS, NASA OSDR, JWST, телеметрия.
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="text-muted small mb-0">
                        &copy; {{ date('Y') }} Кассиопея. Все данные получены из открытых источников.
                    </p>
                </div>
            </div>
        </div>
    </footer>

    {{-- Bootstrap JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    {{-- Наши скрипты --}}
    @if(file_exists(resource_path('style/js/app.js')))
        <script src="{{ asset('js/app.js') }}"></script>
    @endif
    
    @yield('scripts')
</body>
</html>