@extends('layouts.app')

@section('title', 'Телеметрия')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Телеметрия (CSV данные)</h1>
        <div>
            <a href="/dashboard" class="btn btn-outline-secondary">← На дашборд</a>
            
        </div>
    </div>

    {{-- Статистика --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-primary shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Всего записей</h6>
                    <h4 class="card-title">{{ number_format($total, 0, '', ' ') }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-success shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Активных датчиков</h6>
                    <h4 class="card-title">
                        {{ DB::table('telemetry_legacy')->where('is_active', 'ИСТИНА')->distinct('sensor_id')->count() }}
                    </h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-info shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Типов датчиков</h6>
                    <h4 class="card-title">
                        {{ DB::table('telemetry_legacy')->distinct('sensor_type')->count() }}
                    </h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-warning shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Последнее обновление</h6>
                    <h6 class="card-title">
                        {{ DB::table('telemetry_legacy')->max('timestamp') ?? 'Нет данных' }}
                    </h6>
                </div>
            </div>
        </div>
    </div>

    {{-- Панель фильтров --}}
    <div class="card mb-4 shadow-sm" id="filterControls">
        <div class="card-body">
            <h5 class="card-title mb-3">Фильтры телеметрии</h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Поиск</label>
                    <input type="text" class="form-control" id="searchFilter" 
                           placeholder="Введите текст для поиска...">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Сортировка по</label>
                    <select class="form-select" id="sortColumn">
                        <option value="timestamp">Время</option>
                        <option value="sensor_id">ID датчика</option>
                        <option value="sensor_type">Тип датчика</option>
                        <option value="voltage">Напряжение</option>
                        <option value="temp">Температура</option>
                        <option value="pressure">Давление</option>
                        <option value="humidity">Влажность</option>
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
                    <input type="date" class="form-control" id="dateFrom">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Дата по</label>
                    <input type="date" class="form-control" id="dateTo">
                </div>
                <div class="col-md-1 align-self-end">
                    <button class="btn btn-secondary w-100" id="resetFilters" title="Сбросить фильтры">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Статистика фильтрации --}}
    <div id="filterStats" class="alert alert-info d-none">
        <strong>Статистика фильтрации:</strong>
        <span id="filterStatsText">Показано все записи</span>
    </div>

    {{-- Таблица данных --}}
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped" id="telemetryTable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th data-sort="timestamp">Время</th>
                            <th data-sort="sensor_id">ID датчика</th>
                            <th data-sort="sensor_type">Тип</th>
                            <th data-sort="is_active">Активен</th>
                            <th data-sort="voltage">Напряжение</th>
                            <th data-sort="temp">Температура</th>
                            <th data-sort="pressure">Давление</th>
                            <th data-sort="humidity">Влажность</th>
                            <th>Статус</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr>
                            <td>{{ $item->id }}</td>
                            <td>
                                <small class="text-muted">{{ $item->timestamp }}</small>
                            </td>
                            <td>
                                <span class="badge bg-secondary">{{ $item->sensor_id }}</span>
                            </td>
                            <td>{{ $item->sensor_type }}</td>
                            <td>
                                @if($item->is_active === 'ИСТИНА')
                                    <span class="badge bg-success">Да</span>
                                @else
                                    <span class="badge bg-danger">Нет</span>
                                @endif
                            </td>
                            <td>
                                <div class="progress" style="height: 6px;">
                                    @php
                                        $voltagePercent = min(100, ($item->voltage / 5.0) * 100);
                                        $color = $voltagePercent > 80 ? 'bg-success' : ($voltagePercent > 30 ? 'bg-warning' : 'bg-danger');
                                    @endphp
                                    <div class="progress-bar {{ $color }}" style="width: {{ $voltagePercent }}%"></div>
                                </div>
                                <small>{{ $item->voltage }}V</small>
                            </td>
                            <td>
                                @if($item->temp > 40)
                                    <span class="badge bg-danger">{{ $item->temp }}°C</span>
                                @elseif($item->temp > 25)
                                    <span class="badge bg-warning">{{ $item->temp }}°C</span>
                                @else
                                    <span class="badge bg-success">{{ $item->temp }}°C</span>
                                @endif
                            </td>
                            <td>{{ $item->pressure ?? '—' }}</td>
                            <td>
                                @if($item->humidity)
                                    <div class="progress" style="height: 6px;">
                                        @php
                                            $humidityColor = $item->humidity > 80 ? 'bg-info' : ($item->humidity > 40 ? 'bg-primary' : 'bg-secondary');
                                        @endphp
                                        <div class="progress-bar {{ $humidityColor }}" style="width: {{ $item->humidity }}%"></div>
                                    </div>
                                    <small>{{ $item->humidity }}%</small>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <small class="text-muted">{{ Str::limit($item->status_message, 20) }}</small>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4">
                                <div class="text-muted">
                                    <i class="bi bi-database-exclamation" style="font-size: 2rem;"></i>
                                    <p class="mt-2">Нет данных телеметрии</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            {{-- Пагинация --}}
            @if($items->hasPages())
            <div class="d-flex justify-content-between align-items-center mt-3" id="paginationContainer">
                <div class="text-muted">
                    Показано {{ $items->firstItem() }} - {{ $items->lastItem() }} из {{ $items->total() }}
                </div>
                <nav>
                    {{ $items->links() }}
                </nav>
            </div>
            @endif
        </div>
    </div>
</div>

<style>
.progress {
    background-color: #e9ecef;
    border-radius: 3px;
    margin-bottom: 4px;
}
.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
}
.table th[data-sort] {
    cursor: pointer;
    position: relative;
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
}
#filterControls {
    border-color: #0d6efd;
}
#filterControls .form-control:focus,
#filterControls .form-select:focus {
    border-color: #0d6efd;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}
#filterStats {
    animation: fadeIn 0.5s ease;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

{{-- Подключим Bootstrap Icons для красивых иконок --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
@endsection

@section('scripts')
<script>
class TelemetryFilter {
    constructor(tableId) {
        this.table = document.getElementById(tableId);
        if (!this.table) return;
        
        this.originalRows = Array.from(this.table.querySelectorAll('tbody tr'));
        this.rows = Array.from(this.table.querySelectorAll('tbody tr'));
        this.filterData = {
            search: '',
            column: 'timestamp',
            direction: 'desc',
            dateFrom: '',
            dateTo: ''
        };
        this.init();
    }

    init() {
        this.bindEvents();
        this.restoreFromLocalStorage();
        this.applyFilters();
        
        this.addHeaderSorting();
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
        const searchInput = document.getElementById('searchFilter');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                this.filterData.search = e.target.value.toLowerCase();
                this.applyFilters();
                this.saveToLocalStorage();
            });
        }

        const sortColumn = document.getElementById('sortColumn');
        if (sortColumn) {
            sortColumn.addEventListener('change', (e) => {
                this.filterData.column = e.target.value;
                this.updateHeaderIcons();
                this.applyFilters();
                this.saveToLocalStorage();
            });
        }

        const sortDirection = document.getElementById('sortDirection');
        if (sortDirection) {
            sortDirection.addEventListener('change', (e) => {
                this.filterData.direction = e.target.value;
                this.updateHeaderIcons();
                this.applyFilters();
                this.saveToLocalStorage();
            });
        }

        const dateFrom = document.getElementById('dateFrom');
        if (dateFrom) {
            dateFrom.addEventListener('change', (e) => {
                this.filterData.dateFrom = e.target.value;
                this.applyFilters();
                this.saveToLocalStorage();
            });
        }

        const dateTo = document.getElementById('dateTo');
        if (dateTo) {
            dateTo.addEventListener('change', (e) => {
                this.filterData.dateTo = e.target.value;
                this.applyFilters();
                this.saveToLocalStorage();
            });
        }

        const resetBtn = document.getElementById('resetFilters');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                this.resetFilters();
            });
        }
    }

    getCellValue(row, columnName) {
        const headerCells = this.table.querySelectorAll('thead th');
        let columnIndex = -1;
        
        headerCells.forEach((cell, index) => {
            const text = cell.textContent.trim().toLowerCase();
            if (cell.hasAttribute('data-sort')) {
                const dataSort = cell.getAttribute('data-sort');
                if (dataSort === columnName) {
                    columnIndex = index;
                }
            }
        });

        if (columnIndex === -1) {
            switch(columnName) {
                case 'timestamp': columnIndex = 1; break;
                case 'sensor_id': columnIndex = 2; break;
                case 'sensor_type': columnIndex = 3; break;
                case 'is_active': columnIndex = 4; break;
                case 'voltage': columnIndex = 5; break;
                case 'temp': columnIndex = 6; break;
                case 'pressure': columnIndex = 7; break;
                case 'humidity': columnIndex = 8; break;
                default: columnIndex = 0;
            }
        }

        const cell = row.cells[columnIndex];
        if (!cell) return '';
        
        return cell.textContent.trim();
    }

    searchInRow(row, searchTerm) {
        if (!searchTerm) return true;
        
        for (let cell of row.cells) {
            if (cell.textContent.toLowerCase().includes(searchTerm)) {
                return true;
            }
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
                fromDate.setHours(0, 0, 0, 0);
                if (date < fromDate) return false;
            }
            
            if (dateTo) {
                const toDate = new Date(dateTo);
                toDate.setHours(23, 59, 59, 999);
                if (date > toDate) return false;
            }
            
            return true;
        } catch (e) {
            console.error('Ошибка парсинга даты:', dateStr, e);
            return true;
        }
    }

    sortRows(filteredRows) {
        return filteredRows.sort((a, b) => {
            let valueA = this.getCellValue(a, this.filterData.column);
            let valueB = this.getCellValue(b, this.filterData.column);
            
            if (valueA === '—') valueA = '';
            if (valueB === '—') valueB = '';
            
            const numA = parseFloat(valueA.replace(/[^\d.-]/g, ''));
            const numB = parseFloat(valueB.replace(/[^\d.-]/g, ''));
            
            if (!isNaN(numA) && !isNaN(numB)) {
                valueA = numA;
                valueB = numB;
            }
            
            if (this.filterData.column === 'is_active') {
                const boolA = valueA.includes('Да') || valueA === 'ИСТИНА';
                const boolB = valueB.includes('Да') || valueB === 'ИСТИНА';
                valueA = boolA;
                valueB = boolB;
            }
            
            let comparison = 0;
            if (valueA < valueB) comparison = -1;
            if (valueA > valueB) comparison = 1;
            
            return this.filterData.direction === 'desc' ? -comparison : comparison;
        });
    }

    applyFilters() {
        let filteredRows = this.originalRows.filter(row => {
            if (this.filterData.search && !this.searchInRow(row, this.filterData.search)) {
                return false;
            }
            
            const dateStr = this.getCellValue(row, 'timestamp');
            if (!this.dateInRange(dateStr, this.filterData.dateFrom, this.filterData.dateTo)) {
                return false;
            }
            
            return true;
        });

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
    }

    updateStats(filteredCount) {
        const statsElement = document.getElementById('filterStats');
        const statsTextElement = document.getElementById('filterStatsText');
        
        if (statsElement && statsTextElement) {
            const totalRows = this.originalRows.length;
            const hiddenRows = totalRows - filteredCount;
            
            if (filteredCount === totalRows && !this.filterData.search && !this.filterData.dateFrom && !this.filterData.dateTo) {
                statsElement.classList.add('d-none');
            } else {
                statsElement.classList.remove('d-none');
                
                const percentage = totalRows > 0 ? Math.round((filteredCount / totalRows) * 100) : 0;
                let statsText = `Показано ${filteredCount} из ${totalRows} записей (${percentage}%)`;
                
                if (hiddenRows > 0) {
                    statsText += `<br><small class="text-muted">Фильтры скрыли ${hiddenRows} записей</small>`;
                }
                
                statsTextElement.innerHTML = statsText;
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
        return this.filterData.search || this.filterData.dateFrom || this.filterData.dateTo;
    }

    resetFilters() {
        this.filterData = {
            search: '',
            column: 'timestamp',
            direction: 'desc',
            dateFrom: '',
            dateTo: ''
        };
        
        document.getElementById('searchFilter').value = '';
        document.getElementById('sortColumn').value = 'timestamp';
        document.getElementById('sortDirection').value = 'desc';
        document.getElementById('dateFrom').value = '';
        document.getElementById('dateTo').value = '';
        
        this.updateHeaderIcons();
        this.applyFilters();
        localStorage.removeItem('telemetryFilters');
    }

    saveToLocalStorage() {
        localStorage.setItem('telemetryFilters', JSON.stringify(this.filterData));
    }

    restoreFromLocalStorage() {
        const saved = localStorage.getItem('telemetryFilters');
        if (saved) {
            try {
                const savedData = JSON.parse(saved);
                this.filterData = { ...this.filterData, ...savedData };
                
                document.getElementById('searchFilter').value = this.filterData.search || '';
                document.getElementById('sortColumn').value = this.filterData.column;
                document.getElementById('sortDirection').value = this.filterData.direction;
                document.getElementById('dateFrom').value = this.filterData.dateFrom || '';
                document.getElementById('dateTo').value = this.filterData.dateTo || '';
                
            } catch (e) {
                console.error('Ошибка восстановления фильтров:', e);
                localStorage.removeItem('telemetryFilters');
            }
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.telemetryFilter = new TelemetryFilter('telemetryTable');
    
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && document.activeElement.id === 'searchFilter') {
            document.getElementById('searchFilter').value = '';
            window.telemetryFilter.filterData.search = '';
            window.telemetryFilter.applyFilters();
            window.telemetryFilter.saveToLocalStorage();
        }
    });
});
</script>
@endsection