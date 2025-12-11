#!/usr/bin/env python3
"""
Основной скрипт legacy-модуля
Генерирует CSV, экспортирует в XLSX, загружает в PostgreSQL
"""

import time
import signal
import sys
import logging
from datetime import datetime
import schedule

from config import config
from csv_generator import CSVGenerator
from xlsx_exporter import XLSXExporter
from database import DatabaseManager

# Настройка логирования
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    handlers=[
        logging.StreamHandler(),
        logging.FileHandler('/data/csv/legacy.log')
    ]
)

logger = logging.getLogger(__name__)

class LegacyModule:
    """Основной класс legacy-модуля"""
    
    def __init__(self):
        self.running = True
        self.generator = CSVGenerator()
        self.exporter = XLSXExporter()
        self.db = DatabaseManager()
        
        # Обработка сигналов для graceful shutdown
        signal.signal(signal.SIGINT, self._signal_handler)
        signal.signal(signal.SIGTERM, self._signal_handler)
    
    def _signal_handler(self, signum, frame):
        """Обработчик сигналов остановки"""
        logger.info(f"Получен сигнал {signum}, завершаю работу...")
        self.running = False
        self.db.close()
        sys.exit(0)
    
    def run_generation_cycle(self):
        """Выполняет один цикл генерации данных"""
        try:
            logger.info("Запуск цикла генерации данных...")
            
            # 1. Генерируем DataFrame
            df = self.generator.generate_dataframe()
            
            # 2. Сохраняем в CSV
            csv_path = self.generator.save_csv(df)
            
            # 3. Экспортируем в XLSX
            xlsx_path = self.exporter.export_to_xlsx(csv_path)
            
            # 4. ЗАГРУЖАЕМ В PostgreSQL ИСПОЛЬЗУЯ ОРИГИНАЛЬНЫЙ df
            # НЕ читаем из CSV, используем сгенерированный!
            inserted_count = self.db.insert_data(df, csv_path)  # ← используем df, а не чтение из CSV
            
            # 5. Получаем статистику (если нужно)
            stats = self.db.get_stats()
            logger.info(f"Статистика: {stats}")
            
            # 6. Очищаем старые файлы
            if datetime.now().hour == 0:
                self.generator.cleanup_old_files()
            
            logger.info(f"Цикл завершён. CSV: {csv_path}, XLSX: {xlsx_path}")
            
        except Exception as e:
            logger.error(f"Ошибка в цикле генерации: {e}")
    
    def run(self):
        """Основной цикл работы модуля"""
        logger.info(f"""
        ============================================
        Legacy Module запущен
        Конфигурация:
        - Интервал генерации: {config.generation_period_sec} сек
        - Папка CSV: {config.csv_output_dir}
        - БД: {config.pg_host}:{config.pg_port}/{config.pg_database}
        ============================================
        """)
        
        # Валидируем конфигурацию
        try:
            config.validate()
        except ValueError as e:
            logger.error(f"Ошибка конфигурации: {e}")
            sys.exit(1)
        
        # Настраиваем расписание
        schedule.every(config.generation_period_sec).seconds.do(
            self.run_generation_cycle
        )
        
        # Выполняем первый цикл сразу
        self.run_generation_cycle()
        
        # Основной цикл
        while self.running:
            try:
                schedule.run_pending()
                time.sleep(1)
            except KeyboardInterrupt:
                logger.info("Получен KeyboardInterrupt, завершаю работу...")
                self.running = False
            except Exception as e:
                logger.error(f"Ошибка в основном цикле: {e}")
                time.sleep(10)  # Пауза при ошибке
        
        logger.info("Legacy Module остановлен")
        self.db.close()

if __name__ == "__main__":
    module = LegacyModule()
    module.run()