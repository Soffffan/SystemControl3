@extends('layouts.app')

@section('title', 'NASA OSDR')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>NASA OSDR <small class="text-muted">({{ $items->total() }} записей)</small></h1>
        <div>
            <a href="/" class="btn btn-outline-secondary">← На главную</a>
            <a href="/iss" class="btn btn-outline-primary ms-2">К МКС</a>
        </div>
    </div>

    {{-- Панель фильтров --}}
    <div class="card mb-4 shadow-sm" id="filterControls">
        <div class="card-body">
            <h5 class="card-title mb-3">Фильтры OSDR</h5>
            <form method="GET" action="{{ url()->current() }}" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Поиск</label>
                        <input type="text" class="form-control" name="search" id="searchFilter" 
                               value="{{ request('search') }}"
                               placeholder="ID, название, статус..."
                               onchange="this.form.submit()">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Сортировка</label>
                        <select class="form-select" name="sort_column" id="sortColumn" onchange="this.form.submit()">
                            <option value="title" {{ request('sort_column') == 'title' ? 'selected' : '' }}>Название</option>
                            <option value="dataset_id" {{ request('sort_column') == 'dataset_id' ? 'selected' : '' }}>ID датасета</option>
                            <option value="updated_at" {{ request('sort_column') == 'updated_at' ? 'selected' : '' }}>Дата обновления</option>
                            <option value="inserted_at" {{ request('sort_column') == 'inserted_at' ? 'selected' : '' }}>Дата добавления</option>
                            <option value="id" {{ request('sort_column') == 'id' ? 'selected' : '' }}>ID записи</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Порядок</label>
                        <select class="form-select" name="sort_direction" id="sortDirection" onchange="this.form.submit()">
                            <option value="asc" {{ request('sort_direction') == 'asc' ? 'selected' : '' }}>По возрастанию</option>
                            <option value="desc" {{ request('sort_direction') == 'desc' ? 'selected' : '' }}>По убыванию</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Только с URL</label>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="has_url" id="filterHasUrl" 
                                   value="1" {{ request('has_url') ? 'checked' : '' }} onchange="this.form.submit()">
                        </div>
                    </div>
                    <div class="col-md-1 align-self-end">
                        <a href="{{ url()->current() }}" class="btn btn-secondary w-100" id="resetFilters" title="Сбросить фильтры">
                            <i class="bi bi-arrow-clockwise"></i>
                        </a>
                    </div>
                </div>
                {{-- Скрытые поля для пагинации --}}
                <input type="hidden" name="per_page" value="{{ request('per_page', 50) }}">
                <input type="hidden" name="page" value="1">
            </form>
        </div>
    </div>

    {{-- Статистика --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-primary shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Всего записей</h6>
                    <h4 class="card-title">{{ number_format($items->total(), 0, '', ' ') }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-success shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">С REST URL</h6>
                    <h4 class="card-title">{{ number_format($withUrlCount, 0, '', ' ') }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-info shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">На странице</h6>
                    <h4 class="card-title">{{ $items->count() }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-warning shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted">Страница</h6>
                    <h4 class="card-title">{{ $items->currentPage() }} из {{ $items->lastPage() }}</h4>
                </div>
            </div>
        </div>
    </div>

    {{-- Таблица данных --}}
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>dataset_id</th>
                            <th>title</th>
                            <th>REST_URL</th>
                            <th>updated_at</th>
                            <th>inserted_at</th>
                            <th>status</th>
                            <th>raw</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $row)
                        <tr>
                            <td>{{ $row['id'] }}</td>
                            <td>
                                <span class="badge bg-dark">
                                    {{ $row['dataset_id'] ?? '—' }}
                                </span>
                            </td>
                            <td style="max-width:300px;">
                                <div class="text-truncate" title="{{ $row['title'] ?? '' }}">
                                    {{ $row['title'] ?? '—' }}
                                </div>
                            </td>
                            <td>
                                @if(!empty($row['rest_url']))
                                    <a href="{{ $row['rest_url'] }}" target="_blank" 
                                       class="btn btn-sm btn-outline-primary">
                                        открыть
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <small class="text-muted">{{ $row['updated_at'] ?? '—' }}</small>
                            </td>
                            <td>
                                <small class="text-muted">{{ $row['inserted_at'] ?? '—' }}</small>
                            </td>
                            <td>
                                @if(!empty($row['status']))
                                    @php
                                        $statusLower = strtolower($row['status']);
                                        if (str_contains($statusLower, 'complete') || str_contains($statusLower, 'success')) {
                                            $statusClass = 'success';
                                        } elseif (str_contains($statusLower, 'error') || str_contains($statusLower, 'fail')) {
                                            $statusClass = 'danger';
                                        } elseif (str_contains($statusLower, 'process') || str_contains($statusLower, 'pending')) {
                                            $statusClass = 'warning';
                                        } else {
                                            $statusClass = 'secondary';
                                        }
                                    @endphp
                                    <span class="badge bg-{{ $statusClass }}">
                                        {{ $row['status'] }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <button class="btn btn-outline-secondary btn-sm" 
                                        data-bs-toggle="collapse" 
                                        data-bs-target="#raw-{{ $row['id'] }}-{{ md5($row['dataset_id'] ?? (string)$row['id']) }}">
                                    JSON
                                </button>
                            </td>
                        </tr>
                        <tr class="collapse" id="raw-{{ $row['id'] }}-{{ md5($row['dataset_id'] ?? (string)$row['id']) }}">
                            <td colspan="8">
                                <pre class="mb-0" style="max-height:260px;overflow:auto">{{ json_encode($row['raw'] ?? [], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) }}</pre>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <div class="text-muted">
                                    <i class="bi bi-database-exclamation"></i>
                                    <p class="mt-2">Нет данных OSDR</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            {{-- Пагинация --}}
            @if($items->hasPages())
            <div class="d-flex justify-content-between align-items-center mt-4">
                <div class="text-muted">
                    Показано {{ $items->firstItem() }} - {{ $items->lastItem() }} из {{ $items->total() }}
                </div>
                <nav>
                    <ul class="pagination mb-0">
                        {{-- Первая страница --}}
                        <li class="page-item {{ $items->onFirstPage() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $items->url(1) }}@if(request()->has('search'))&search={{ request('search') }}@endif @if(request()->has('has_url'))&has_url=1 @endif @if(request()->has('sort_column'))&sort_column={{ request('sort_column') }}@endif @if(request()->has('sort_direction'))&sort_direction={{ request('sort_direction') }}@endif" 
                               aria-label="Первая">
                                <span aria-hidden="true">&laquo;&laquo;</span>
                            </a>
                        </li>
                        
                        {{-- Предыдущая страница --}}
                        <li class="page-item {{ $items->onFirstPage() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $items->previousPageUrl() }}" aria-label="Предыдущая">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        
                        {{-- Номера страниц --}}
                        @php
                            $start = max(1, $items->currentPage() - 2);
                            $end = min($items->lastPage(), $items->currentPage() + 2);
                        @endphp
                        @for($page = $start; $page <= $end; $page++)
                            <li class="page-item {{ $page == $items->currentPage() ? 'active' : '' }}">
                                <a class="page-link" href="{{ $items->url($page) }}@if(request()->has('search'))&search={{ request('search') }}@endif @if(request()->has('has_url'))&has_url=1 @endif @if(request()->has('sort_column'))&sort_column={{ request('sort_column') }}@endif @if(request()->has('sort_direction'))&sort_direction={{ request('sort_direction') }}@endif">
                                    {{ $page }}
                                </a>
                            </li>
                        @endfor
                        
                        {{-- Следующая страница --}}
                        <li class="page-item {{ !$items->hasMorePages() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $items->nextPageUrl() }}" aria-label="Следующая">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                        
                        {{-- Последняя страница --}}
                        <li class="page-item {{ !$items->hasMorePages() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $items->url($items->lastPage()) }}@if(request()->has('search'))&search={{ request('search') }}@endif @if(request()->has('has_url'))&has_url=1 @endif @if(request()->has('sort_column'))&sort_column={{ request('sort_column') }}@endif @if(request()->has('sort_direction'))&sort_direction={{ request('sort_direction') }}@endif" 
                               aria-label="Последняя">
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

<style>
.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
}
.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}
.badge {
    font-weight: 500;
}
#filterControls {
    border-color: #6f42c1;
}
#filterControls .form-control:focus,
#filterControls .form-select:focus {
    border-color: #6f42c1;
    box-shadow: 0 0 0 0.25rem rgba(111, 66, 193, 0.25);
}
.pagination .page-item.active .page-link {
    background-color: #0d6efd;
    border-color: #0d6efd;
}
.pagination .page-link {
    color: #0d6efd;
}
.pagination .page-link:hover {
    color: #0d6efd;
}
</style>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
@endsection

@section('scripts')
<script>
let searchTimeout;
document.getElementById('searchFilter').addEventListener('input', function(e) {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        document.querySelector('input[name="page"]').value = 1;
        this.form.submit();
    }, 500);
});

document.getElementById('resetFilters').addEventListener('click', function(e) {
    this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
    this.disabled = true;
});
</script>
@endsection