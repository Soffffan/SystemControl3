@extends('layouts.app')

@section('title', 'JWST Галерея')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>JWST — Галерея изображений</h1>
        <a href="/dashboard" class="btn btn-outline-secondary">← На дашборд</a>
    </div>
    
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <p class="text-muted">Галерея изображений космического телескопа James Webb. Используйте фильтры для поиска нужных изображений.</p>
        </div>
    </div>

    {{-- Блок фильтров --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title">Фильтры</h5>
            <form id="jwstFilter" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Тип поиска</label>
                    <select class="form-select" name="source" id="srcSel">
                        <option value="jpg" selected>Все JPG</option>
                        <option value="suffix">По суффиксу</option>
                        <option value="program">По программе</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Суффикс</label>
                    <input type="text" class="form-control" name="suffix" id="suffixInp" placeholder="_cal / _thumb" style="display:none">
                    <input type="text" class="form-control" name="program" id="progInp" placeholder="2734" style="display:none">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Инструмент</label>
                    <select class="form-select" name="instrument">
                        <option value="">Любой</option>
                        <option>NIRCam</option><option>MIRI</option>
                        <option>NIRISS</option><option>NIRSpec</option><option>FGS</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">На странице</label>
                    <select class="form-select" name="perPage">
                        <option>12</option><option selected>24</option>
                        <option>36</option><option>48</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" type="submit">Показать</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Галерея --}}
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title m-0">Последние изображения</h5>
                <div class="btn-group">
                    <button class="btn btn-outline-secondary jwst-nav-prev">‹</button>
                    <button class="btn btn-outline-secondary jwst-nav-next">›</button>
                </div>
            </div>

            <div class="jwst-slider">
                <div id="jwstTrack" class="jwst-track"></div>
            </div>
            
            <div id="jwstInfo" class="small text-muted mt-3 text-center"></div>
        </div>
    </div>
</div>

<style>
.jwst-slider {
    position: relative;
    margin: 0 -0.5rem;
}
.jwst-track {
    display: flex;
    gap: 1rem;
    overflow-x: auto;
    padding: 0.5rem;
    scroll-behavior: smooth;
    scroll-snap-type: x mandatory;
}
.jwst-item {
    flex: 0 0 200px;
    scroll-snap-align: start;
}
.jwst-item img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    border-radius: 0.5rem;
    transition: transform 0.3s ease;
}
.jwst-item img:hover {
    transform: scale(1.02);
}
.jwst-cap {
    font-size: 0.85rem;
    margin-top: 0.5rem;
    text-align: center;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const track = document.getElementById('jwstTrack');
    const info = document.getElementById('jwstInfo');
    const form = document.getElementById('jwstFilter');
    const srcSel = document.getElementById('srcSel');
    const sfxInp = document.getElementById('suffixInp');
    const progInp = document.getElementById('progInp');

    function toggleInputs() {
        sfxInp.style.display = (srcSel.value === 'suffix') ? 'block' : 'none';
        progInp.style.display = (srcSel.value === 'program') ? 'block' : 'none';
        sfxInp.name = (srcSel.value === 'suffix') ? 'suffix' : '';
        progInp.name = (srcSel.value === 'program') ? 'program' : '';
    }
    srcSel.addEventListener('change', toggleInputs);
    toggleInputs();

    async function loadFeed(qs) {
        track.innerHTML = '<div class="col-12 text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-2">Загрузка изображений...</p></div>';
        
        try {
            const url = '/api/jwst/feed?' + new URLSearchParams(qs).toString();
            const response = await fetch(url);
            const data = await response.json();
            
            track.innerHTML = '';
            (data.items || []).forEach(item => {
                const figure = document.createElement('figure');
                figure.className = 'jwst-item m-0';
                figure.innerHTML = `
                    <a href="${item.link || item.url}" target="_blank" rel="noopener noreferrer">
                        <img loading="lazy" src="${item.url}" alt="JWST Image" class="shadow-sm">
                    </a>
                    <figcaption class="jwst-cap">${item.caption || ''}</figcaption>
                `;
                track.appendChild(figure);
            });
            
            info.textContent = `Загружено ${data.count || 0} изображений`;
            
        } catch (error) {
            track.innerHTML = '<div class="col-12 text-center py-5 text-danger"><p>Ошибка загрузки данных</p></div>';
            info.textContent = 'Ошибка соединения';
        }
    }

    form.addEventListener('submit', function(event) {
        event.preventDefault();
        const formData = new FormData(form);
        const params = Object.fromEntries(formData.entries());
        loadFeed(params);
    });

    document.querySelector('.jwst-nav-prev').addEventListener('click', () => {
        track.scrollBy({ left: -600, behavior: 'smooth' });
    });
    document.querySelector('.jwst-nav-next').addEventListener('click', () => {
        track.scrollBy({ left: 600, behavior: 'smooth' });
    });

    loadFeed({ source: 'jpg', perPage: 24 });
});
</script>
@endsection