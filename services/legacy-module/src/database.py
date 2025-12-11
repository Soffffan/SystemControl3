import psycopg2
from psycopg2.extras import execute_values
import pandas as pd
from typing import List, Optional
import logging
from config import config

logger = logging.getLogger(__name__)

class DatabaseManager:
    """Менеджер работы с PostgreSQL"""
    
    def __init__(self):
        self.connection = None
        self._ensure_table()
    
    def _get_connection(self):
        """Получает соединение с БД"""
        if not self.connection or self.connection.closed:
            self.connection = psycopg2.connect(
                host=config.pg_host,
                port=config.pg_port,
                user=config.pg_user,
                password=config.pg_password,
                database=config.pg_database,
                connect_timeout=10
            )
        return self.connection
    
    def _ensure_table(self):
        """Проверяет что таблица существует (создана в init.sql)"""
        try:
            conn = self._get_connection()
            cursor = conn.cursor()
            
            # Просто проверяем что таблица существует и имеет правильную структуру
            cursor.execute("SELECT COUNT(*) FROM telemetry_legacy LIMIT 1")
            
            # Проверяем наличие всех нужных колонок
            cursor.execute("""
                SELECT column_name 
                FROM information_schema.columns 
                WHERE table_name = 'telemetry_legacy'
            """)
            
            existing_columns = {row[0] for row in cursor.fetchall()}
            required_columns = {
                'timestamp', 'is_active', 'is_calibrated', 'voltage',
                'temp', 'pressure', 'humidity', 'sensor_id',
                'sensor_type', 'location', 'status_message',
                'timestamp_str', 'record_id', 'source_file'
            }
            
            missing_columns = required_columns - existing_columns
            if missing_columns:
                logger.warning(f"Отсутствующие колонки в таблице: {missing_columns}")
            
            cursor.close()
            conn.close()
            
            logger.info("Таблица telemetry_legacy проверена")
            
        except Exception as e:
            logger.error(f"Ошибка проверки таблицы: {e}")
            raise
    
    def insert_data(self, df: pd.DataFrame, source_file: str) -> int:
        """
        Вставляет данные из DataFrame в БД
        """
        try:
             # ДОБАВЬ ЭТО ПЕРВОЙ СТРОКОЙ В try:
            logger.info("=== НАЧАЛО insert_data ===")
            logger.info(f"Размер DataFrame: {len(df)} строк")

            conn = self._get_connection()
            cursor = conn.cursor()
            
            # 1. Копируем DataFrame
            df_copy = df.copy()
            
            # 2. ЛОГИРУЕМ ТИПЫ ДАННЫХ ДЛЯ ОТЛАДКИ
            logger.info(f"Типы данных в df до обработки:")
            for col in df_copy.columns:
                logger.info(f"  {col}: {df_copy[col].dtype}, пример: {df_copy[col].iloc[0] if len(df_copy) > 0 else 'N/A'}")
            
            # 3. Переименовываем temperature → temp
            if 'temperature' in df_copy.columns:
                df_copy['temp'] = df_copy['temperature']
                df_copy = df_copy.drop(columns=['temperature'])
            
            # 4. Добавляем source_file
            df_copy['source_file'] = source_file
            
            # 5. ПРЕОБРАЗУЕМ ВСЕ datetime64 в Python datetime
            for col in df_copy.columns:
                if pd.api.types.is_datetime64_any_dtype(df_copy[col]):
                    logger.info(f"Преобразуем {col} из {df_copy[col].dtype} в Python datetime")
                    df_copy[col] = df_copy[col].dt.to_pydatetime()
            
            # 6. ЛОГИРУЕМ ТИПЫ ПОСЛЕ ОБРАБОТКИ
            logger.info(f"Типы данных после обработки:")
            for col in df_copy.columns:
                sample = df_copy[col].iloc[0] if len(df_copy) > 0 else 'N/A'
                logger.info(f"  {col}: тип {type(sample)}, значение: {sample}")
            
            # 7. Подготавливаем данные в правильном порядке
            columns_order = [
                'timestamp', 'is_active', 'is_calibrated', 'voltage',
                'temp', 'pressure', 'humidity', 'sensor_id',
                'sensor_type', 'location', 'status_message',
                'timestamp_str', 'record_id', 'source_file'
            ]
            
            # Создаём DataFrame в правильном порядке
            insert_df = pd.DataFrame()
            for col in columns_order:
                if col in df_copy.columns:
                    insert_df[col] = df_copy[col]
                else:
                    insert_df[col] = None
            
            # 8. Заменяем NaN на NULL
            insert_df = insert_df.where(pd.notnull(insert_df), None)
            
            # 9. Преобразуем в список кортежей
            # Преобразуем DataFrame в список списков, затем в список кортежей
            data_list = insert_df.values.tolist()
            data_tuples = [tuple(row) for row in data_list]
            
            # 10. Вставляем данные
            insert_query = """
                INSERT INTO telemetry_legacy 
                (timestamp, is_active, is_calibrated, voltage, temp, 
                pressure, humidity, sensor_id, sensor_type, location,
                status_message, timestamp_str, record_id, source_file)
                VALUES %s
                ON CONFLICT (record_id) 
                DO UPDATE SET 
                    voltage = EXCLUDED.voltage,
                    temp = EXCLUDED.temp,
                    status_message = EXCLUDED.status_message,
                    recorded_at = NOW()
            """
            
            execute_values(cursor, insert_query, data_tuples)
            conn.commit()
            
            inserted_count = cursor.rowcount
            cursor.close()
            
            logger.info(f"Вставлено {inserted_count} записей из {source_file}")
            return inserted_count
            
        except Exception as e:
            logger.error(f"Ошибка вставки данных: {e}", exc_info=True)
            if conn:
                conn.rollback()
            raise
    
    def get_stats(self) -> dict:
        """Получает статистику по данным"""
        try:
            conn = self._get_connection()
            cursor = conn.cursor()
            
            cursor.execute("""
                SELECT 
                    COUNT(*) as total_records,
                    COUNT(DISTINCT sensor_id) as unique_sensors,
                    MIN(timestamp) as oldest_record,
                    MAX(timestamp) as newest_record,
                    AVG(voltage) as avg_voltage,
                    AVG(temp) as avg_temperature
                FROM telemetry_legacy
            """)
            
            stats = cursor.fetchone()
            cursor.close()
            
            return {
                'total_records': stats[0],
                'unique_sensors': stats[1],
                'oldest_record': stats[2],
                'newest_record': stats[3],
                'avg_voltage': float(stats[4]) if stats[4] else 0,
                'avg_temperature': float(stats[5]) if stats[5] else 0
            }
            
        except Exception as e:
            logger.error(f"Ошибка получения статистики: {e}")
            return {}
    
    def close(self):
        """Закрывает соединение с БД"""
        if self.connection and not self.connection.closed:
            self.connection.close()