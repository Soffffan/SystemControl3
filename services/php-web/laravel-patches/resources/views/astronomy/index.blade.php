@extends('layouts.app')

@section('title', 'Метеорные потоки')

@section('content')
<div class="container py-4">
    {{-- Заголовок и кнопки --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="mb-0">🌠 Метеорные потоки</h1>
            <p class="text-muted mb-0">Активные и предстоящие метеорные дожди</p>
        </div>
        <div>
            <a href="/" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> На главную
            </a>
        </div>
    </div>

    {{-- Панель статистики --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-primary shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Всего потоков</h6>
                    <h4 class="card-title">{{ $showers_count }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-success shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Активных сейчас</h6>
                    <h4 class="card-title">{{ $active_count }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-info shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Следующий пик</h6>
                    <h6 class="card-title">
                        @if(!empty($showers))
                            {{ $showers[0]['peak_month'] ?? '—' }} {{ $showers[0]['peak_day'] ?? '' }}
                        @else
                            —
                        @endif
                    </h6>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-warning shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Обновлено</h6>
                    <h6 class="card-title">{{ $last_update }}</h6>
                </div>
            </div>
        </div>
    </div>

    {{-- Панель фильтров --}}
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <i class="bi bi-funnel"></i> Фильтры и настройки
            </h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Отображение</label>
                    <div class="btn-group w-100" role="group">
                        <a href="{{ url()->current() }}?active=true" 
                           class="btn {{ $active_only ? 'btn-primary' : 'btn-outline-primary' }}">
                            <i class="bi bi-stars"></i> Только активные
                        </a>
                        <a href="{{ url()->current() }}?active=false" 
                           class="btn {{ !$active_only ? 'btn-primary' : 'btn-outline-primary' }}">
                            <i class="bi bi-list-stars"></i> Все потоки
                        </a>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Сортировка</label>
                    <select class="form-select" id="sortSelect" onchange="sortTable(this.value)">
                        <option value="date">По дате пика</option>
                        <option value="name">По названию</option>
                        <option value="zhr">По интенсивности (ZHR)</option>
                        <option value="active">Сначала активные</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Список метеорных потоков --}}
    <div class="card shadow-sm">
        <div class="card-body">
            @if(empty($showers))
                <div class="text-center py-5">
                    <i class="bi bi-cloud-slash" style="font-size: 3rem;"></i>
                    <h4 class="mt-3">Нет данных о метеорных потоках</h4>
                    <p class="text-muted">Попробуйте обновить страницу или проверьте подключение</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover" id="showersTable">
                        <thead class="table-light">
                            <tr>
                                <th>Поток</th>
                                <th>Дата пика</th>
                                <th>Интенсивность</th>
                                <th>Скорость</th>
                                <th>Родительское тело</th>
                                <th>Созвездие</th>
                                <th>Видимость</th>
                                <th>Фаза Луны</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($showers as $shower)
                            <tr class="{{ $shower['active'] ? 'table-success' : '' }}" 
                                data-shower-id="{{ $shower['id'] }}"
                                data-peak-date="{{ $shower['peak_date'] ?? '' }}"
                                data-zhr="{{ is_numeric($shower['zhr']) ? $shower['zhr'] : 0 }}"
                                data-active="{{ $shower['active'] ? '1' : '0' }}">
                                <td>
                                    <strong>{{ $shower['name'] }}</strong>
                                    
                                </td>
                                <td>
                                    <div>
                                        {{ $shower['peak_month'] ?? '—' }} {{ $shower['peak_day'] ?? '' }}
                                    </div>
                                    <small class="text-muted">
                                        @if($shower['peak_date'])
                                            {{ \Carbon\Carbon::parse($shower['peak_date'])->format('d.m.Y') }}
                                        @endif
                                    </small>
                                </td>
                                <td>
                                    @if(is_numeric($shower['zhr']))
                                        <div class="progress" style="height: 6px;">
                                            @php
                                                $zhr = min($shower['zhr'], 200);
                                                $width = ($zhr / 200) * 100;
                                                $color = $zhr > 100 ? 'bg-danger' : ($zhr > 50 ? 'bg-warning' : 'bg-info');
                                            @endphp
                                            <div class="progress-bar {{ $color }}" style="width: {{ $width }}%"></div>
                                        </div>
                                        <small>{{ $shower['zhr'] }} метеоров/час</small>
                                    @else
                                        <span class="text-muted">{{ $shower['zhr'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($shower['velocity'])
                                        <span class="badge bg-secondary">
                                            {{ $shower['velocity'] }} км/с
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <small>{{ $shower['parent_body'] }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-dark">
                                        {{ $shower['constellation'] ?? '—' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $shower['visibility'] == 'Отличная' ? 'success' : 
                                                            ($shower['visibility'] == 'Хорошая' ? 'info' : 'warning') }}">
                                        {{ $shower['visibility'] ?? 'Средняя' }}
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted">{{ $shower['moon_phase'] ?? '—' }}</small>
                                </td>
                                <td>
                                    @if($shower['active'])
                                        <span class="badge bg-success">
                                            <i class="bi bi-star-fill"></i> Активен
                                        </span>
                                        @if($shower['activity_start'] && $shower['activity_end'])
                                        <br>
                                        <small class="text-muted">
                                            до {{ \Carbon\Carbon::parse($shower['activity_end'])->format('d.m') }}
                                        </small>
                                        @endif
                                    @else
                                        <span class="badge bg-secondary">
                                            <i class="bi bi-clock"></i> Ожидается
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            {{-- Дополнительная информация --}}
                            <tr class="shower-details d-none" id="details-{{ $shower['id'] }}">
                                <td colspan="7" class="bg-light">
                                    <div class="p-3">
                                        <h6>Подробности: {{ $shower['name'] }}</h6>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <p><strong>Период активности:</strong><br>
                                                    @if($shower['activity_start'] && $shower['activity_end'])
                                                        {{ \Carbon\Carbon::parse($shower['activity_start'])->format('d.m.Y') }} – 
                                                        {{ \Carbon\Carbon::parse($shower['activity_end'])->format('d.m.Y') }}
                                                    @else
                                                        Неизвестно
                                                    @endif
                                                </p>
                                                <p><strong>Координаты радианта:</strong><br>
                                                    @if($shower['ra'] && $shower['dec'])
                                                        RA: <code>{{ $shower['ra'] }}</code>, Dec: <code>{{ $shower['dec'] }}</code>
                                                    @else
                                                        —
                                                    @endif
                                                </p>
                                                <p><strong>Цвет метеоров:</strong><br>
                                                    {{ $shower['color'] ?? 'Различные' }}
                                                </p>
                                            </div>
                                            <div class="col-md-4">
                                                <p><strong>Видимость:</strong><br>
                                                    {{ $shower['visibility'] ?? 'Средняя' }}
                                                </p>
                                                <p><strong>Фаза Луны на пике:</strong><br>
                                                    {{ $shower['moon_phase'] ?? 'Неизвестно' }}
                                                </p>
                                                <p><strong>Скорость метеоров:</strong><br>
                                                    {{ $shower['velocity'] ?? '—' }} км/с
                                                </p>
                                            </div>
                                            <div class="col-md-4">
                                                @if($shower['description'])
                                                    <p><strong>Описание:</strong><br>
                                                        {{ $shower['description'] }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                        <button class="btn btn-sm btn-outline-secondary" 
                                                onclick="toggleDetails('{{ $shower['id'] }}')">
                                            <i class="bi bi-x-circle"></i> Скрыть
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>                

                {{-- Легенда --}}
                <div class="mt-4">
                    <h6><i class="bi bi-info-circle"></i> Обозначения:</h6>
                    <div class="d-flex flex-wrap gap-3">
                        <div><span class="badge bg-success me-1">Активен</span> — поток активен сейчас</div>
                        <div><span class="badge bg-secondary me-1">Ожидается</span> — в ближайшие месяцы</div>
                        <div><span class="badge bg-dark me-1">Созвездие</span> — радиант потока</div>
                        <div><span class="badge bg-danger me-1">ZHR</span> — метеоров в час на пике</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Модальное окно для обновления --}}
<div class="modal fade" id="refreshModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center p-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Загрузка...</span>
                </div>
                <p class="mt-3">Обновление данных...</p>
            </div>
        </div>
    </div>
</div>

<style>
.table th {
    font-weight: 600;
    color: #495057;
}
.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
    cursor: pointer;
}
.table-success {
    background-color: rgba(25, 135, 84, 0.05) !important;
}
.progress {
    background-color: #e9ecef;
    border-radius: 3px;
}
.shower-details {
    border-left: 4px solid #6f42c1;
}
.badge {
    font-weight: 500;
}
</style>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
@endsection

@section('scripts')
<script>
function toggleDetails(showerId) {
    const detailsRow = document.getElementById(`details-${showerId}`);
    detailsRow.classList.toggle('d-none');
}

document.querySelectorAll('#showersTable tbody tr:not(.shower-details)').forEach(row => {
    row.addEventListener('click', function(e) {
        if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON') return;
        
        const showerId = this.getAttribute('data-shower-id');
        toggleDetails(showerId);
    });
});

function sortTable(criteria) {
    const rows = Array.from(document.querySelectorAll('#showersTable tbody tr:not(.shower-details)'));
    const tbody = document.querySelector('#showersTable tbody');
    
    rows.sort((a, b) => {
        switch(criteria) {
            case 'name':
                const nameA = a.cells[0].textContent.toLowerCase();
                const nameB = b.cells[0].textContent.toLowerCase();
                return nameA.localeCompare(nameB);
                
            case 'date':
                const dateA = a.getAttribute('data-peak-date') || '9999-12-31';
                const dateB = b.getAttribute('data-peak-date') || '9999-12-31';
                return dateA.localeCompare(dateB);
                
            case 'zhr':
                const zhrA = parseFloat(a.getAttribute('data-zhr')) || 0;
                const zhrB = parseFloat(b.getAttribute('data-zhr')) || 0;
                return zhrB - zhrA;
                
            case 'active':
                const activeA = a.getAttribute('data-active') === '1' ? 0 : 1;
                const activeB = b.getAttribute('data-active') === '1' ? 0 : 1;
                return activeA - activeB;
                
            default:
                return 0;
        }
    });
    
    tbody.innerHTML = '';
    rows.forEach(row => {
        tbody.appendChild(row);
        const showerId = row.getAttribute('data-shower-id');
        const detailsRow = document.getElementById(`details-${showerId}`);
        if (detailsRow) {
            tbody.appendChild(detailsRow);
        }
    });
}

setTimeout(() => {
    if (document.visibilityState === 'visible') {
        refreshData();
    }
}, 5 * 60 * 1000);
</script>
@endsection