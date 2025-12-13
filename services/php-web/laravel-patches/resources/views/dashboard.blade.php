@extends('layouts.app')

@section('title', 'Дашборд')

@section('content')
<div class="container py-4">
    <h1 class="mb-4">Космический дашборд</h1>
    
    {{-- Навигационные карточки --}}
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <a href="/iss" class="card dashboard-card text-decoration-none">
                <div class="card-body text-center">
                    <div class="dashboard-icon mb-3">🛰️</div>
                    <h5 class="card-title">МКС</h5>
                    <p class="text-muted small">Положение и телеметрия</p>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="/osdr" class="card dashboard-card text-decoration-none">
                <div class="card-body text-center">
                    <div class="dashboard-icon mb-3">🔭</div>
                    <h5 class="card-title">OSDR</h5>
                    <p class="text-muted small">Данные NASA</p>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="/jwst" class="card dashboard-card text-decoration-none">
                <div class="card-body text-center">
                    <div class="dashboard-icon mb-3">🌌</div>
                    <h5 class="card-title">JWST</h5>
                    <p class="text-muted small">Галерея изображений</p>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="/telemetry" class="card dashboard-card text-decoration-none">
                <div class="card-body text-center">
                    <div class="dashboard-icon mb-3">📊</div>
                    <h5 class="card-title">Телеметрия</h5>
                    <p class="text-muted small">CSV данные</p>
                </div>
            </a>
        </div>
    </div>

    {{-- Краткая информация МКС --}}
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title d-flex justify-content-between">
                        <span>Международная космическая станция</span>
                        <a href="/iss" class="btn btn-sm btn-outline-primary">Подробнее →</a>
                    </h5>
                    
                    @if(!empty($iss['payload']))
                    <div id="issMiniMap" style="height: 200px; border-radius: 0.5rem;" class="mb-3"></div>
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="text-muted small">Скорость</div>
                            <div class="h4" id="issSpeed">
                                {{ isset($iss['payload']['velocity']) ? number_format($iss['payload']['velocity'], 0, '', ' ') : '—' }} км/ч
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small">Высота</div>
                            <div class="h4" id="issAltitude">
                                {{ isset($iss['payload']['altitude']) ? number_format($iss['payload']['altitude'], 0, '', ' ') : '—' }} км
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small">Координаты</div>
                            <div class="h6" id="issCoords">
                                {{ $iss['payload']['latitude'] ?? '—' }}, {{ $iss['payload']['longitude'] ?? '—' }}
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="text-center py-4">
                        <div class="text-muted">
                            <i class="bi bi-satellite" style="font-size: 3rem;"></i>
                            <p class="mt-2">Данные МКС временно недоступны</p>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Быстрые ссылки</h5>
                    <div class="list-group list-group-flush">
                        <a href="/astronomy" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            Астрономические события
                            <span class="badge bg-primary rounded-pill">new</span>
                        </a>
                        <a href="/osdr" class="list-group-item list-group-item-action">NASA OSDR данные</a>
                        <a href="/telemetry" class="list-group-item list-group-item-action">Анализ телеметрии</a>
                        <a href="/jwst" class="list-group-item list-group-item-action">JWST галерея</a>
                    </div>
                    
                    {{-- Статистика --}}
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="text-muted small">Статус системы</h6>
                        <div class="mt-2">
                            @if(!empty($iss['payload']))
                            <span class="badge bg-success">МКС: онлайн</span>
                            @else
                            <span class="badge bg-warning">МКС: нет данных</span>
                            @endif
                            <span class="badge bg-info ms-1">API: работает</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- JWST галерея (упрощенная версия) --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title m-0">JWST — последние изображения</h5>
                        <a href="/jwst" class="btn btn-sm btn-outline-primary">Вся галерея →</a>
                    </div>
                    
                    <div id="jwstPreview" class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                        <p class="mt-2 text-muted">Загрузка изображений...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CMS блок (очищенный) --}}
    @php
        // Временная заглушка для CMS - используем старый код
        try {
            $cmsContent = \App\Models\CmsPage::where('slug', 'dashboard_experiment')->first();
        } catch (\Exception $e) {
            $cmsContent = null;
        }
    @endphp
    
    @if($cmsContent ?? false)
    <div class="card shadow-sm mt-4">
        <div class="card-header bg-light">
            <h6 class="mb-0">CMS блок</h6>
        </div>
        <div class="card-body">
            {!! $cmsContent->body !!}
        </div>
    </div>
    @endif
</div>

<style>
.dashboard-card {
    transition: all 0.3s ease;
    border: 1px solid #e9ecef;
}
.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    border-color: #0d6efd;
}
.dashboard-icon {
    font-size: 2.5rem;
    transition: transform 0.3s ease;
}
.dashboard-card:hover .dashboard-icon {
    transform: scale(1.1);
}
.list-group-item {
    border: none;
    padding: 0.75rem 0;
    transition: background-color 0.2s ease;
}
.list-group-item:hover {
    background-color: rgba(0, 123, 255, 0.05);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', async function() {
    @if(!empty($iss['payload']) && isset($iss['payload']['latitude']) && isset($iss['payload']['longitude']))
    if (typeof L !== 'undefined') {
        const lat = {{ $iss['payload']['latitude'] ?? 0 }};
        const lon = {{ $iss['payload']['longitude'] ?? 0 }};
        
        if (lat !== 0 && lon !== 0) {
            const map = L.map('issMiniMap').setView([lat, lon], 3);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap'
            }).addTo(map);
            L.marker([lat, lon])
                .addTo(map)
                .bindPopup('МКС')
                .openPopup();
        }
    }
    @endif

    async function loadJwstPreview() {
        const container = document.getElementById('jwstPreview');
        try {
            const response = await fetch('/api/jwst/feed?source=jpg&perPage=4');
            const data = await response.json();
            
            if (data.items && data.items.length > 0) {
                let html = '<div class="row g-3">';
                data.items.slice(0, 4).forEach(item => {
                    html += `
                        <div class="col-md-3 col-6">
                            <div class="card border-0">
                                <a href="${item.link || item.url}" target="_blank" rel="noopener">
                                    <img src="${item.url}" class="card-img-top rounded" alt="JWST" 
                                         style="height: 120px; object-fit: cover;">
                                </a>
                                <div class="card-body p-2">
                                    <small class="text-muted">${item.caption?.substring(0, 30) || ''}...</small>
                                </div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                container.innerHTML = html;
            } else {
                container.innerHTML = '<p class="text-muted">Изображения не найдены</p>';
            }
        } catch (error) {
            console.log('Ошибка загрузки JWST:', error);
            container.innerHTML = '<p class="text-danger">Ошибка загрузки галереи</p>';
        }
    }
    
    loadJwstPreview();
});
</script>

{{-- Подключим Bootstrap Icons --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

{{-- Подключим Leaflet для карты --}}
@if(!empty($iss['payload']) && isset($iss['payload']['latitude']) && isset($iss['payload']['longitude']))
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endif
@endsection