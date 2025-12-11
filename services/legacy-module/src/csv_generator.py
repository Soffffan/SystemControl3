import pandas as pd
import numpy as np
from datetime import datetime, timedelta
import os
import random
from typing import Dict, List, Tuple
from config import config
import logging

logger = logging.getLogger(__name__)

class CSVGenerator:
    """Генератор CSV файлов с разными типами данных"""
    
    def __init__(self):
        self.sensor_ids = [f"SENS{str(i).zfill(4)}" for i in range(1, 101)]
        self.sensor_types = ['TEMPERATURE', 'VOLTAGE', 'PRESSURE', 'HUMIDITY']
        
    def _generate_timestamp_series(self, count: int = 10) -> List[datetime]:
        """Генерирует серию временных меток"""
        now = datetime.now()
        return [now - timedelta(seconds=i*10) for i in range(count)]
    
    def _generate_boolean_series(self, count: int = 10) -> List[str]:
        """Генерирует логические значения (ИСТИНА/ЛОЖЬ)"""
        return ['ИСТИНА' if random.random() > 0.3 else 'ЛОЖЬ' for _ in range(count)]
    
    def _generate_numeric_series(self, min_val: float, max_val: float, count: int = 10) -> List[float]:
        """Генерирует числовые значения с указанной точностью"""
        return [round(random.uniform(min_val, max_val), 2) for _ in range(count)]
    
    def _generate_text_series(self, count: int = 10) -> List[str]:
        """Генерирует текстовые значения"""
        prefixes = ['Датчик', 'Сенсор', 'Модуль', 'Устройство']
        suffixes = ['активный', 'пассивный', 'резервный', 'основной']
        return [f'{random.choice(prefixes)} {random.choice(suffixes)} {i}' 
                for i in range(1, count + 1)]
    
    def generate_dataframe(self) -> pd.DataFrame:
        """
        Генерирует DataFrame с разными типами данных согласно требованиям:
        1. Время и даты timestamp - как СТРОКА!
        2. Логические блоки: ИСТИНА и ЛОЖЬ
        3. Числа - числовой формат
        4. Строки - текст
        """
        record_count = random.randint(5, 20)
        
        # Генерируем Python datetime
        timestamps = self._generate_timestamp_series(record_count)
        
        data = {
            # 1. Время и даты timestamp - как СТРОКА!
            'timestamp': [ts.strftime('%Y-%m-%d %H:%M:%S.%f') for ts in timestamps],
            'timestamp_str': [ts.strftime('%Y-%m-%d %H:%M:%S.%f') for ts in timestamps],
            
            # 2. Логические блоки
            'is_active': self._generate_boolean_series(record_count),
            'is_calibrated': self._generate_boolean_series(record_count),
            
            # 3. Числовые значения
            'voltage': self._generate_numeric_series(*config.voltage_range, record_count),
            'temperature': self._generate_numeric_series(*config.temp_range, record_count),
            'pressure': self._generate_numeric_series(950, 1050, record_count),
            'humidity': self._generate_numeric_series(0, 100, record_count),
            
            # 4. Текстовые значения
            'sensor_id': random.choices(self.sensor_ids, k=record_count),
            'sensor_type': random.choices(self.sensor_types, k=record_count),
            'location': self._generate_text_series(record_count),
            'status_message': ['Норма' if i % 3 == 0 else 'Предупреждение' if i % 3 == 1 else 'Ошибка' 
                            for i in range(record_count)],
            
            # Уникальный ID
            'record_id': [f"REC{str(i).zfill(6)}" for i in range(record_count)]
        }
        
        df = pd.DataFrame(data)
        
        # Убедимся что числовые колонки имеют правильный тип
        numeric_cols = ['voltage', 'temperature', 'pressure', 'humidity']
        for col in numeric_cols:
            if col in df.columns:
                df[col] = pd.to_numeric(df[col], errors='coerce')
        
        return df
    
    def save_csv(self, df: pd.DataFrame) -> str:
        """Сохраняет DataFrame в CSV файл"""
        try:
            # Создаём имя файла с timestamp
            timestamp = datetime.now().strftime('%Y%m%d_%H%M%S_%f')
            filename = f'telemetry_{timestamp}.csv'
            filepath = os.path.join(config.csv_output_dir, filename)
            
            # Сохраняем CSV
            df.to_csv(filepath, index=False, encoding='utf-8-sig')
            
            logger.info(f"Сгенерирован CSV: {filepath} ({len(df)} записей)")
            return filepath
            
        except Exception as e:
            logger.error(f"Ошибка сохранения CSV: {e}")
            raise
    
    def cleanup_old_files(self):
        """Удаляет старые CSV файлы"""
        try:
            cutoff_time = datetime.now() - timedelta(days=config.cleanup_age_days)
            
            for filename in os.listdir(config.csv_output_dir):
                if filename.endswith('.csv'):
                    filepath = os.path.join(config.csv_output_dir, filename)
                    file_time = datetime.fromtimestamp(os.path.getmtime(filepath))
                    
                    if file_time < cutoff_time:
                        os.remove(filepath)
                        logger.info(f"Удалён старый файл: {filename}")
                        
        except Exception as e:
            logger.error(f"Ошибка очистки файлов: {e}")