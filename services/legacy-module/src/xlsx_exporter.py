import pandas as pd
from openpyxl import Workbook
from openpyxl.styles import Font, Alignment, PatternFill, Border, Side
from openpyxl.utils import get_column_letter
from datetime import datetime
import os
from typing import Optional
import logging
from config import config

logger = logging.getLogger(__name__)

class XLSXExporter:
    """Экспортёр данных в XLSX с форматированием"""
    
    def __init__(self):
        self.default_styles = self._create_styles()
    
    def _create_styles(self) -> dict:
        """Создаёт стили для XLSX"""
        return {
            'header_font': Font(bold=True, color='FFFFFF', size=12),
            'header_fill': PatternFill(start_color='366092', end_color='366092', fill_type='solid'),
            'header_alignment': Alignment(horizontal='center', vertical='center'),
            'data_font': Font(size=11),
            'boolean_true_fill': PatternFill(start_color='C6EFCE', end_color='C6EFCE', fill_type='solid'),
            'boolean_false_fill': PatternFill(start_color='FFC7CE', end_color='FFC7CE', fill_type='solid'),
            'date_format': 'yyyy-mm-dd hh:mm:ss',
            'number_format': '0.00',
            'border': Border(
                left=Side(style='thin'),
                right=Side(style='thin'),
                top=Side(style='thin'),
                bottom=Side(style='thin')
            )
        }
    
    def export_to_xlsx(self, csv_path: str, output_path: Optional[str] = None) -> str:
        """
        Экспортирует CSV в XLSX с подстановкой значений и форматированием
        
        Args:
            csv_path: Путь к CSV файлу
            output_path: Опциональный путь для сохранения XLSX
            
        Returns:
            Путь к созданному XLSX файлу
        """
        try:
            # Загружаем данные из CSV
            df = pd.read_csv(csv_path, encoding='utf-8-sig')
            
            # Определяем путь для XLSX
            if not output_path:
                output_path = csv_path.replace('.csv', '.xlsx')
            
            # Создаём новый workbook
            wb = Workbook()
            ws = wb.active
            ws.title = "Telemetry Data"
            
            # Записываем заголовок с датой и временем
            ws.append(["Экспорт телеметрии", f"Сгенерировано: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}"])
            ws.append([])  # Пустая строка
            
            # Записываем заголовки столбцов
            headers = list(df.columns)
            ws.append(headers)
            
            # Применяем стили к заголовкам
            for col_idx, header in enumerate(headers, 1):
                cell = ws.cell(row=3, column=col_idx)
                cell.font = self.default_styles['header_font']
                cell.fill = self.default_styles['header_fill']
                cell.alignment = self.default_styles['header_alignment']
                cell.border = self.default_styles['border']
            
            # Записываем данные
            for row_idx, row in df.iterrows():
                excel_row = []
                for col_idx, value in enumerate(row):
                    cell_value = value
                    
                    # Преобразуем типы данных
                    if pd.isna(value):
                        cell_value = ''
                    elif isinstance(value, str) and value in ['ИСТИНА', 'ЛОЖЬ']:
                        cell_value = value
                    elif isinstance(value, (int, float)):
                        cell_value = float(value)
                    
                    excel_row.append(cell_value)
                
                ws.append(excel_row)
                
                # Применяем форматирование к строке
                for col_idx, value in enumerate(row, 1):
                    cell = ws.cell(row=row_idx + 4, column=col_idx)
                    cell.border = self.default_styles['border']
                    
                    # Форматирование логических значений
                    if isinstance(value, str) and value == 'ИСТИНА':
                        cell.fill = self.default_styles['boolean_true_fill']
                    elif isinstance(value, str) and value == 'ЛОЖЬ':
                        cell.fill = self.default_styles['boolean_false_fill']
                    
                    # Форматирование дат
                    if headers[col_idx - 1] == 'timestamp_str' and value:
                        cell.number_format = self.default_styles['date_format']
                    
                    # Форматирование чисел
                    if headers[col_idx - 1] in ['voltage', 'temperature', 'pressure', 'humidity']:
                        cell.number_format = self.default_styles['number_format']
            
            # Настраиваем ширину столбцов
            for col_idx, column in enumerate(df.columns, 1):
                max_length = 0
                column_letter = get_column_letter(col_idx)
                
                # Находим максимальную длину в столбце
                for cell in ws[column_letter]:
                    try:
                        if len(str(cell.value)) > max_length:
                            max_length = len(str(cell.value))
                    except:
                        pass
                
                # Устанавливаем ширину с запасом
                adjusted_width = min(max_length + 2, 50)
                ws.column_dimensions[column_letter].width = adjusted_width
            
            # Добавляем сводку
            summary_row = len(df) + 6
            ws.append([])
            ws.append(["Сводка", ""])
            ws.append(["Всего записей:", len(df)])
            ws.append(["Минимальное напряжение:", df['voltage'].min()])
            ws.append(["Максимальное напряжение:", df['voltage'].max()])
            ws.append(["Средняя температура:", df['temperature'].mean().round(2)])
            ws.append(["Активных датчиков:", (df['is_active'] == 'ИСТИНА').sum()])
            
            # Сохраняем файл
            wb.save(output_path)
            
            logger.info(f"Экспортировано в XLSX: {output_path}")
            return output_path
            
        except Exception as e:
            logger.error(f"Ошибка экспорта в XLSX: {e}")
            raise