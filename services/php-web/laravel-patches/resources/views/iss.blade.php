@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h3 class="mb-3">МКС данные</h3>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Последний снимок</h5>
                    @if(!empty($last['payload']))
                        <ul class="list-group">
                            <li class="list-group-item">Широта {{ $last['payload']['latitude'] ?? '—' }}</li>
                            <li class="list-group-item">Долгота {{ $last['payload']['longitude'] ?? '—' }}</li>
                            <li class="list-group-item">Высота км {{ $last['payload']['altitude'] ?? '—' }}</li>
                            <li class="list-group-item">Скорость км/ч {{ $last['payload']['velocity'] ?? '—' }}</li>
                            <li class="list-group-item">Время {{ $last['fetched_at'] ?? '—' }}</li>
                        </ul>
                    @else
                        <div class="text-muted">нет данных</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Тренд движения</h5>
                    @if(!empty($trend))
                        <ul class="list-group">
                            <li class="list-group-item">Движение {{ ($trend['movement'] ?? false) ? 'да' : 'нет' }}</li>
                            <li class="list-group-item">Смещение км {{ number_format($trend['delta_km'] ?? 0, 3, '.', ' ') }}</li>
                            <li class="list-group-item">Интервал сек {{ $trend['dt_sec'] ?? 0 }}</li>
                            <li class="list-group-item">Скорость км/ч {{ $trend['velocity_kmh'] ?? '—' }}</li>
                        </ul>
                    @else
                        <div class="text-muted">нет данных</div>
                    @endif
                    <div class="mt-3">
                        <a class="btn btn-outline-primary" href="/osdr">Перейти к OSDR</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Панель фильтров для истории --}}
    <div class="card mb-4 shadow-sm" id="filterControls">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <i class="bi bi-filter"></i> Фильтры истории МКС
                <small class="text-muted ms-2">({{ $history->total() }} записей)</small>
            </h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Поиск в JSON</label>
                    <input type="text" class="form-control" id="searchFilter" 
                           placeholder="широта, долгота, скорость...">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Сортировка</label>
                    <select class="form-select" id="sortColumn">
                        <option value="fetched_at">Время получения</option>
                        <option value="latitude">Широта</option>
                        <option value="longitude">Долгота</option>
                        <option value="altitude">Высота</option>
                        <option value="velocity">Скорость</option>
                        <option value="id">ID записи</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Порядок</label>
                    <select class="form-select" id="sortDirection">
                        <option value="desc">По убыванию</option>
                        <option value="asc">По возрастанию</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Дата с</label>
                    <input type="datetime-local" class="form-control" id="dateFrom">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Дата по</label>
                    <input type="datetime-local" class="form-control" id="dateTo">
                </div>
            </div>
            <div class="row g-3 mt-2">
                <div class="col-md-8">
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="filterMoving" value="true">
                        <label class="form-check-label" for="filterMoving">
                            Только при движении (скорость > 0)
                        </label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="filterHighAltitude" value="true">
                        <label class="form-check-label" for="filterHighAltitude">
                            Высокая высота (> 400 км)
                        </label>
                    </div>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-secondary me-2" id="resetFilters">
                        <i class="bi bi-arrow-clockwise"></i> Сбросить
                    </button>
                    
                </div>
            </div>
        </div>
    </div>

    {{-- Статистика фильтрации --}}
    <div id="filterStats" class="alert alert-info d-none">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong>Статистика фильтрации:</strong>
                <span id="filterStatsText" class="ms-2">Загружено {{ $history->total() }} записей</span>
            </div>
            <div id="currentMetrics">
                
            </div>
        </div>
    </div>

    {{-- Таблица истории --}}
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped" id="issHistoryTable">
                    <thead class="table-light">
                        <tr>
                            <th data-sort="id">#</th>
                            <th data-sort="fetched_at">Время получения</th>
                            <th data-sort="latitude">Широта</th>
                            <th data-sort="longitude">Долгота</th>
                            <th data-sort="altitude">Высота (км)</th>
                            <th data-sort="velocity">Скорость (км/ч)</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($history as $record)
                        @php
                            $payload = json_decode($record->payload, true);
                            $latitude = $payload['latitude'] ?? '—';
                            $longitude = $payload['longitude'] ?? '—';
                            $altitude = $payload['altitude'] ?? '—';
                            $velocity = $payload['velocity'] ?? '—';
                            $visibility = $payload['visibility'] ?? '—';
                            $isMoving = !empty($velocity) && $velocity > 0;
                            $isHighAltitude = !empty($altitude) && $altitude > 400;
                        @endphp
                        <tr data-record-id="{{ $record->id }}"
                            data-latitude="{{ $latitude }}"
                            data-longitude="{{ $longitude }}"
                            data-altitude="{{ $altitude }}"
                            data-velocity="{{ $velocity }}"
                            data-fetched-at="{{ $record->fetched_at }}"
                            data-raw-json="{{ htmlspecialchars(json_encode($payload, JSON_UNESCAPED_UNICODE)) }}">
                            <td>{{ $record->id }}</td>
                            <td>
                                <small class="text-muted">{{ $record->fetched_at }}</small>
                            </td>
                            <td>
                                @if($latitude !== '—')
                                    <span class="badge {{ $latitude >= 0 ? 'bg-info' : 'bg-warning' }}">
                                        {{ number_format($latitude, 4) }}°
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($longitude !== '—')
                                    <span class="badge {{ $longitude >= 0 ? 'bg-success' : 'bg-danger' }}">
                                        {{ number_format($longitude, 4) }}°
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($altitude !== '—')
                                    <div class="progress" style="height: 6px;">
                                        @php
                                            $altPercent = min(100, ($altitude / 500) * 100);
                                            $altColor = $altitude > 450 ? 'bg-danger' : 
                                                       ($altitude > 400 ? 'bg-warning' : 'bg-success');
                                        @endphp
                                        <div class="progress-bar {{ $altColor }}" style="width: {{ $altPercent }}%"></div>
                                    </div>
                                    <small>{{ number_format($altitude, 2) }} км</small>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($velocity !== '—')
                                    @if($velocity > 27000)
                                        <span class="badge bg-danger">{{ number_format($velocity, 0) }}</span>
                                    @elseif($velocity > 25000)
                                        <span class="badge bg-warning">{{ number_format($velocity, 0) }}</span>
                                    @else
                                        <span class="badge bg-success">{{ number_format($velocity, 0) }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($visibility === 'daylight')
                                    <span class="badge bg-warning"><i class="bi bi-sun"></i> День</span>
                                @elseif($visibility === 'eclipse')
                                    <span class="badge bg-secondary"><i class="bi bi-moon"></i> Тень</span>
                                @else
                                    <small class="text-muted">—</small>
                                @endif
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-secondary view-json" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#jsonModal"
                                        data-json="{{ htmlspecialchars(json_encode([
                                            'id' => $record->id,
                                            'fetched_at' => $record->fetched_at,
                                            'source_url' => $record->source_url,
                                            'payload' => $payload
                                        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}">
                                    <i class="bi bi-code"></i>
                                </button>
                                
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <div class="text-muted">
                                    <i class="bi bi-database-exclamation" style="font-size: 2rem;"></i>
                                    <p class="mt-2">История данных МКС пуста</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            {{-- Пагинация (добавьте этот код вместо существующего блока) --}}
            @if($history->hasPages())
            <div class="d-flex justify-content-between align-items-center mt-4">
                <div class="text-muted">
                    Показано {{ $history->firstItem() }} - {{ $history->lastItem() }} из {{ $history->total() }}
                </div>
                <nav>
                    <ul class="pagination mb-0">
                        {{-- Первая страница --}}
                        <li class="page-item {{ $history->onFirstPage() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $history->url(1) }}" aria-label="Первая">
                                <span aria-hidden="true">&laquo;&laquo;</span>
                            </a>
                        </li>
                        
                        {{-- Предыдущая страница --}}
                        <li class="page-item {{ $history->onFirstPage() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $history->previousPageUrl() }}" aria-label="Предыдущая">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        
                        {{-- Номера страниц --}}
                        @php
                            $start = max(1, $history->currentPage() - 2);
                            $end = min($history->lastPage(), $history->currentPage() + 2);
                        @endphp
                        @for($page = $start; $page <= $end; $page++)
                            <li class="page-item {{ $page == $history->currentPage() ? 'active' : '' }}">
                                <a class="page-link" href="{{ $history->url($page) }}">{{ $page }}</a>
                            </li>
                        @endfor
                        
                        {{-- Следующая страница --}}
                        <li class="page-item {{ !$history->hasMorePages() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $history->nextPageUrl() }}" aria-label="Следующая">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                        
                        {{-- Последняя страница --}}
                        <li class="page-item {{ !$history->hasMorePages() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $history->url($history->lastPage()) }}" aria-label="Последняя">
                                <span aria-hidden="true">&raquo;&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
                
                {{-- Выбор количества на странице --}}
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" 
                            data-bs-toggle="dropdown" aria-expanded="false">
                        {{ request('per_page', 50) }} на странице
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['per_page' => 25, 'page' => 1]) }}">25</a></li>
                        <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['per_page' => 50, 'page' => 1]) }}">50</a></li>
                        <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['per_page' => 100, 'page' => 1]) }}">100</a></li>
                        <li><a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['per_page' => 200, 'page' => 1]) }}">200</a></li>
                    </ul>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Модальное окно JSON --}}
<div class="modal fade" id="jsonModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Данные записи</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre id="jsonContent" class="bg-light p-3 rounded" style="max-height: 500px; overflow: auto;"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                <button type="button" class="btn btn-primary" id="copyJsonBtn">
                    <i class="bi bi-clipboard"></i> Копировать
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.progress {
    background-color: #e9ecef;
    border-radius: 3px;
    margin-bottom: 4px;
}
.table th[data-sort] {
    cursor: pointer;
    position: relative;
    user-select: none;
}
.table th[data-sort]:hover {
    background-color: #f8f9fa;
}
.table th.sort-asc::after {
    content: " ▲";
    font-size: 12px;
    color: #0d6efd;
}
.table th.sort-desc::after {
    content: " ▼";
    font-size: 12px;
    color: #0d6efd;
}
.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
    transition: background-color 0.2s ease;
}
.badge {
    font-weight: 500;
    min-width: 80px;
}
#filterControls {
    border-color: #6f42c1;
}
#filterControls .form-control:focus,
#filterControls .form-select:focus {
    border-color: #6f42c1;
    box-shadow: 0 0 0 0.25rem rgba(111, 66, 193, 0.25);
}
#filterStats {
    animation: fadeIn 0.5s ease;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
.coordinate-badge {
    font-family: monospace;
}
</style>

{{-- Подключим Bootstrap Icons --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
@endsection

@section('scripts')
<script>
class IssHistoryFilter {
    constructor(tableId) {
        this.table = document.getElementById(tableId);
        if (!this.table) return;
        
        this.originalRows = Array.from(this.table.querySelectorAll('tbody tr'));
        this.rows = Array.from(this.table.querySelectorAll('tbody tr'));
        this.filterData = {
            search: '',
            column: 'fetched_at',
            direction: 'desc',
            dateFrom: '',
            dateTo: '',
            filterMoving: false,
            filterHighAltitude: false
        };
        this.init();
    }

    init() {
        this.bindEvents();
        this.addHeaderSorting();
        this.restoreFromLocalStorage();
        this.applyFilters();
        this.setupJsonViewer();
        this.setupExport();
    }

    addHeaderSorting() {
        const headers = this.table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                const column = header.getAttribute('data-sort');
                const currentColumn = this.filterData.column;
                const currentDirection = this.filterData.direction;
                
                if (column === currentColumn) {
                    this.filterData.direction = currentDirection === 'asc' ? 'desc' : 'asc';
                } else {
                    this.filterData.column = column;
                    this.filterData.direction = 'desc';
                }
                
                document.getElementById('sortColumn').value = this.filterData.column;
                document.getElementById('sortDirection').value = this.filterData.direction;
                
                this.updateHeaderIcons();
                this.applyFilters();
                this.saveToLocalStorage();
            });
        });
        
        this.updateHeaderIcons();
    }

    updateHeaderIcons() {
        const headers = this.table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.classList.remove('sort-asc', 'sort-desc');
            const column = header.getAttribute('data-sort');
            if (column === this.filterData.column) {
                header.classList.add(this.filterData.direction === 'asc' ? 'sort-asc' : 'sort-desc');
            }
        });
    }

    bindEvents() {
        document.getElementById('searchFilter').addEventListener('input', (e) => {
            this.filterData.search = e.target.value.toLowerCase();
            this.applyFilters();
            this.saveToLocalStorage();
        });

        document.getElementById('sortColumn').addEventListener('change', (e) => {
            this.filterData.column = e.target.value;
            this.updateHeaderIcons();
            this.applyFilters();
            this.saveToLocalStorage();
        });

        document.getElementById('sortDirection').addEventListener('change', (e) => {
            this.filterData.direction = e.target.value;
            this.updateHeaderIcons();
            this.applyFilters();
            this.saveToLocalStorage();
        });

        document.getElementById('dateFrom').addEventListener('change', (e) => {
            this.filterData.dateFrom = e.target.value;
            this.applyFilters();
            this.saveToLocalStorage();
        });

        document.getElementById('dateTo').addEventListener('change', (e) => {
            this.filterData.dateTo = e.target.value;
            this.applyFilters();
            this.saveToLocalStorage();
        });

        document.getElementById('filterMoving').addEventListener('change', (e) => {
            this.filterData.filterMoving = e.target.checked;
            this.applyFilters();
            this.saveToLocalStorage();
        });

        document.getElementById('filterHighAltitude').addEventListener('change', (e) => {
            this.filterData.filterHighAltitude = e.target.checked;
            this.applyFilters();
            this.saveToLocalStorage();
        });

        document.getElementById('resetFilters').addEventListener('click', () => {
            this.resetFilters();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && document.activeElement.id === 'searchFilter') {
                document.getElementById('searchFilter').value = '';
                this.filterData.search = '';
                this.applyFilters();
                this.saveToLocalStorage();
            }
        });
    }

    getRowValue(row, columnName) {
        if (columnName === 'id') {
            return parseInt(row.getAttribute('data-record-id')) || 0;
        }
        
        if (['latitude', 'longitude', 'altitude', 'velocity'].includes(columnName)) {
            const value = row.getAttribute('data-' + columnName);
            return value === '—' ? null : parseFloat(value);
        }
        
        if (columnName === 'fetched_at') {
            return row.getAttribute('data-fetched-at');
        }
        
        return '';
    }

    searchInRow(row, searchTerm) {
        if (!searchTerm) return true;
        
        for (let cell of row.cells) {
            if (cell.textContent.toLowerCase().includes(searchTerm)) {
                return true;
            }
        }
        
        try {
            const rawJson = row.getAttribute('data-raw-json');
            if (rawJson && rawJson.toLowerCase().includes(searchTerm)) {
                return true;
            }
        } catch (e) {
            console.error('Ошибка поиска в JSON:', e);
        }
        
        return false;
    }

    dateInRange(dateStr, dateFrom, dateTo) {
        if (!dateStr) return true;
        if (!dateFrom && !dateTo) return true;
        
        try {
            const date = new Date(dateStr);
            
            if (dateFrom) {
                const fromDate = new Date(dateFrom);
                if (date < fromDate) return false;
            }
            
            if (dateTo) {
                const toDate = new Date(dateTo);
                if (date > toDate) return false;
            }
            
            return true;
        } catch (e) {
            console.error('Ошибка парсинга даты:', dateStr, e);
            return true;
        }
    }

    applyRowFilters(row) {
        if (this.filterData.search && !this.searchInRow(row, this.filterData.search)) {
            return false;
        }
        
        const dateStr = row.getAttribute('data-fetched-at');
        if (!this.dateInRange(dateStr, this.filterData.dateFrom, this.filterData.dateTo)) {
            return false;
        }
        
        if (this.filterData.filterMoving) {
            const velocity = parseFloat(row.getAttribute('data-velocity'));
            if (!velocity || velocity <= 0) {
                return false;
            }
        }
        
        if (this.filterData.filterHighAltitude) {
            const altitude = parseFloat(row.getAttribute('data-altitude'));
            if (!altitude || altitude <= 400) {
                return false;
            }
        }
        
        return true;
    }

    sortRows(filteredRows) {
        return filteredRows.sort((a, b) => {
            let valueA = this.getRowValue(a, this.filterData.column);
            let valueB = this.getRowValue(b, this.filterData.column);
            
            if (valueA === null && valueB === null) return 0;
            if (valueA === null) return 1;
            if (valueB === null) return -1;
            
            let comparison = 0;
            
            if (typeof valueA === 'number' && typeof valueB === 'number') {
                comparison = valueA - valueB;
            } else {
                comparison = String(valueA).localeCompare(String(valueB));
            }
            
            return this.filterData.direction === 'desc' ? -comparison : comparison;
        });
    }

    calculateMetrics(filteredRows) {
        let totalAltitude = 0;
        let totalVelocity = 0;
        let countWithAltitude = 0;
        let countWithVelocity = 0;
        
        filteredRows.forEach(row => {
            const altitude = parseFloat(row.getAttribute('data-altitude'));
            const velocity = parseFloat(row.getAttribute('data-velocity'));
            
            if (!isNaN(altitude) && altitude !== '—') {
                totalAltitude += altitude;
                countWithAltitude++;
            }
            
            if (!isNaN(velocity) && velocity !== '—') {
                totalVelocity += velocity;
                countWithVelocity++;
            }
        });
        
        return {
            avgAltitude: countWithAltitude > 0 ? totalAltitude / countWithAltitude : 0,
            avgSpeed: countWithVelocity > 0 ? totalVelocity / countWithVelocity : 0,
            total: filteredRows.length
        };
    }

    applyFilters() {
        let filteredRows = this.originalRows.filter(row => 
            this.applyRowFilters(row)
        );

        filteredRows = this.sortRows(filteredRows);
        
        this.updateTable(filteredRows);
        
        this.updateStats(filteredRows.length);
        
        this.togglePagination(filteredRows.length);
    }

    updateTable(filteredRows) {
        const tbody = this.table.querySelector('tbody');
        tbody.innerHTML = '';
        
        filteredRows.forEach(row => {
            tbody.appendChild(row.cloneNode(true));
        });
        
        this.setupJsonViewer();
    }

    updateStats(filteredCount) {
        const statsElement = document.getElementById('filterStats');
        const statsTextElement = document.getElementById('filterStatsText');
        
        if (statsElement && statsTextElement) {
            const totalRows = this.originalRows.length;
            const hiddenRows = totalRows - filteredCount;
            const metrics = this.calculateMetrics(this.originalRows.filter(row => 
                this.applyRowFilters(row)
            ));
            
            if (filteredCount === totalRows && !this.isFilterActive()) {
                statsElement.classList.add('d-none');
            } else {
                statsElement.classList.remove('d-none');
                
                const percentage = totalRows > 0 ? Math.round((filteredCount / totalRows) * 100) : 0;
                let statsText = `Показано ${filteredCount} из ${totalRows} записей (${percentage}%)`;
                
                if (hiddenRows > 0) {
                    statsText += `<br><small class="text-muted">Фильтры скрыли ${hiddenRows} записей</small>`;
                }
                
                statsTextElement.innerHTML = statsText;
                
                document.getElementById('avgAltitude').textContent = 
                    `Высота: ${metrics.avgAltitude.toFixed(2)} км`;
                document.getElementById('avgSpeed').textContent = 
                    `Скорость: ${metrics.avgSpeed.toFixed(0)} км/ч`;
                document.getElementById('totalRecords').textContent = 
                    `Записей: ${filteredCount}`;
            }
        }
    }

    togglePagination(filteredCount) {
        const paginationContainer = document.getElementById('paginationContainer');
        if (paginationContainer) {
            if (this.isFilterActive()) {
                paginationContainer.style.display = 'none';
            } else {
                paginationContainer.style.display = 'flex';
            }
        }
    }

    isFilterActive() {
        return this.filterData.search || 
               this.filterData.dateFrom || 
               this.filterData.dateTo ||
               this.filterData.filterMoving ||
               this.filterData.filterHighAltitude;
    }

    resetFilters() {
        this.filterData = {
            search: '',
            column: 'fetched_at',
            direction: 'desc',
            dateFrom: '',
            dateTo: '',
            filterMoving: false,
            filterHighAltitude: false
        };
        
        document.getElementById('searchFilter').value = '';
        document.getElementById('sortColumn').value = 'fetched_at';
        document.getElementById('sortDirection').value = 'desc';
        document.getElementById('dateFrom').value = '';
        document.getElementById('dateTo').value = '';
        document.getElementById('filterMoving').checked = false;
        document.getElementById('filterHighAltitude').checked = false;
        
        this.updateHeaderIcons();
        this.applyFilters();
        localStorage.removeItem('issHistoryFilters');
    }

    saveToLocalStorage() {
        localStorage.setItem('issHistoryFilters', JSON.stringify(this.filterData));
    }

    restoreFromLocalStorage() {
        const saved = localStorage.getItem('issHistoryFilters');
        if (saved) {
            try {
                const savedData = JSON.parse(saved);
                this.filterData = { ...this.filterData, ...savedData };
                
                document.getElementById('searchFilter').value = this.filterData.search || '';
                document.getElementById('sortColumn').value = this.filterData.column;
                document.getElementById('sortDirection').value = this.filterData.direction;
                document.getElementById('dateFrom').value = this.filterData.dateFrom || '';
                document.getElementById('dateTo').value = this.filterData.dateTo || '';
                document.getElementById('filterMoving').checked = this.filterData.filterMoving || false;
                document.getElementById('filterHighAltitude').checked = this.filterData.filterHighAltitude || false;
                
            } catch (e) {
                console.error('Ошибка восстановления фильтров:', e);
                localStorage.removeItem('issHistoryFilters');
            }
        }
    }

    setupJsonViewer() {
        document.querySelectorAll('.view-json').forEach(button => {
            button.removeEventListener('click', this.showJsonHandler);
            button.addEventListener('click', this.showJsonHandler);
        });
    }

    showJsonHandler(e) {
        const json = e.target.getAttribute('data-json') || 
                    e.target.closest('.view-json').getAttribute('data-json');
        
        document.getElementById('jsonContent').textContent = json;
        
        const copyBtn = document.getElementById('copyJsonBtn');
        copyBtn.onclick = () => {
            navigator.clipboard.writeText(json).then(() => {
                const originalText = copyBtn.innerHTML;
                copyBtn.innerHTML = '<i class="bi bi-check"></i> Скопировано!';
                setTimeout(() => {
                    copyBtn.innerHTML = originalText;
                }, 2000);
            });
        };
    }

    setupExport() {
        document.getElementById('exportBtn').addEventListener('click', () => {
            this.exportFilteredData();
        });
    }

    exportFilteredData() {
        const filteredRows = this.originalRows.filter(row => 
            this.applyRowFilters(row)
        );
        
        if (filteredRows.length === 0) {
            alert('Нет данных для экспорта');
            return;
        }
        
        const data = filteredRows.map(row => ({
            id: row.getAttribute('data-record-id'),
            fetched_at: row.getAttribute('data-fetched-at'),
            latitude: row.getAttribute('data-latitude'),
            longitude: row.getAttribute('data-longitude'),
            altitude: row.getAttribute('data-altitude'),
            velocity: row.getAttribute('data-velocity')
        }));
        
        const csv = this.convertToCSV(data);
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', `iss_history_${new Date().toISOString().split('T')[0]}.csv`);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    convertToCSV(data) {
        const headers = ['ID', 'Время получения', 'Широта', 'Долгота', 'Высота (км)', 'Скорость (км/ч)'];
        const rows = data.map(item => [
            item.id,
            item.fetched_at,
            item.latitude,
            item.longitude,
            item.altitude,
            item.velocity
        ]);
        
        return [headers.join(','), ...rows.map(row => row.join(','))].join('\n');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.issHistoryFilter = new IssHistoryFilter('issHistoryTable');
});
</script>
@endsection