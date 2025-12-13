const SpaceDashboard = {
    
    init() {
        console.log('Космический дашборд инициализирован');
        
        this.addPageTransitions();
        this.enhanceTables();
        this.enhanceForms();
        this.addLoadingIndicators();
        this.setupSmoothScroll();
        this.setupTooltips();
        this.setupDataRefresh();
    },
    
    addPageTransitions() {
        const mainContent = document.querySelector('main');
        if (mainContent) {
            mainContent.classList.add('content-enter');
            
            document.querySelectorAll('.dashboard-card, .card').forEach((card, index) => {
                card.style.animationDelay = `${index * 0.05}s`;
                card.classList.add('animate-fade-in');
            });
        }
    },
    
    enhanceTables() {
        document.querySelectorAll('.table-hover tbody tr').forEach(row => {
            row.addEventListener('mouseenter', () => {
                row.classList.add('transition-all');
            });
            
            row.addEventListener('click', (e) => {
                if (!e.target.matches('a, button, input, select')) {
                    row.classList.toggle('table-active');
                }
            });
        });
        
        document.querySelectorAll('.table th[data-sortable]').forEach(th => {
            th.style.cursor = 'pointer';
            th.addEventListener('click', function() {
                this.classList.toggle('sorted-asc');
                this.classList.toggle('sorted-desc');
                
                console.log('Сортировка по столбцу:', this.textContent);
            });
        });
    },
    
    enhanceForms() {
        document.querySelectorAll('form').forEach(form => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                form.addEventListener('submit', () => {
                    this.showLoading(submitBtn);
                });
            }
        });
    },
    
    addLoadingIndicators() {
        const style = document.createElement('style');
        style.textContent = `
            .loading-indicator {
                position: relative;
                opacity: 0.7;
            }
            .loading-indicator::after {
                content: '';
                position: absolute;
                top: 50%;
                left: 50%;
                width: 20px;
                height: 20px;
                margin: -10px 0 0 -10px;
                border: 2px solid #f3f3f3;
                border-top: 2px solid #3498db;
                border-radius: 50%;
                animation: spin 1s linear infinite;
            }
        `;
        document.head.appendChild(style);
    },
    
    setupSmoothScroll() {
        document.querySelectorAll('a[href^="#"]:not([href="#"])').forEach(anchor => {
            anchor.addEventListener('click', (e) => {
                e.preventDefault();
                const targetId = anchor.getAttribute('href');
                const targetElement = document.querySelector(targetId);
                
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
    },
    
    setupTooltips() {
        const tooltipTriggerList = [].slice.call(
            document.querySelectorAll('[data-bs-toggle="tooltip"]')
        );
        tooltipTriggerList.map(tooltipTriggerEl => {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    },
    
    //Авто-обновление данных
    setupDataRefresh() {
        const issElements = document.querySelectorAll('[data-auto-refresh="iss"]');
        if (issElements.length > 0) {
            setInterval(() => this.refreshISSData(), 30000);
        }
    },
    
    async refreshISSData() {
        try {
            const response = await fetch('/api/iss/last');
            const data = await response.json();
            
            document.querySelectorAll('[data-iss-field="velocity"]').forEach(el => {
                if (data.payload?.velocity) {
                    el.textContent = Math.round(data.payload.velocity) + ' км/ч';
                    el.classList.add('pulse-important');
                    setTimeout(() => el.classList.remove('pulse-important'), 1000);
                }
            });
            
        } catch (error) {
            console.log('Ошибка обновления данных МКС:', error);
        }
    },
    
    showLoading(button) {
        const originalText = button.innerHTML;
        button.innerHTML = `
            <span class="loading-spinner"></span>
            Обработка...
        `;
        button.disabled = true;
        
        setTimeout(() => {
            button.innerHTML = originalText;
            button.disabled = false;
        }, 5000);
    },
    
    showNotification(message, type = 'info') {
        const types = {
            'success': 'alert-success',
            'error': 'alert-danger',
            'warning': 'alert-warning',
            'info': 'alert-info'
        };
        
        const alert = document.createElement('div');
        alert.className = `alert ${types[type]} alert-dismissible fade show`;
        alert.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            max-width: 400px;
            animation: fadeIn 0.3s ease;
        `;
        
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        document.body.appendChild(alert);
        
        setTimeout(() => {
            if (alert.parentNode) {
                alert.classList.remove('show');
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    },
    
    async fetchData(url, options = {}) {
        try {
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    ...options.headers
                },
                ...options
            });
            
            if (!response.ok) {
                throw new Error(`Ошибка ${response.status}: ${response.statusText}`);
            }
            
            return await response.json();
            
        } catch (error) {
            this.showNotification(`Ошибка загрузки: ${error.message}`, 'error');
            throw error;
        }
    },
    
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString('ru-RU', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    },
    
    formatNumber(num) {
        return new Intl.NumberFormat('ru-RU').format(num);
    }
};

//Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    SpaceDashboard.init();
    
    document.body.classList.add('loaded');
    
    setTimeout(() => {
        document.body.classList.remove('loading');
    }, 500);
});

window.SpaceDashboard = SpaceDashboard;

if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
    console.log('Режим разработки активирован');
    window.debugMode = true;
    
    window.refreshData = () => SpaceDashboard.refreshISSData();
    window.showSuccess = (msg) => SpaceDashboard.showNotification(msg, 'success');
    window.showError = (msg) => SpaceDashboard.showNotification(msg, 'error');
}