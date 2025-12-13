import os
from dataclasses import dataclass
from typing import Optional
from dotenv import load_dotenv

load_dotenv()

@dataclass
class Config:
    csv_output_dir: str = os.getenv('CSV_OUT_DIR', '/data/csv')
    
    generation_period_sec: int = int(os.getenv('GEN_PERIOD_SEC', '300'))
    cleanup_age_days: int = 7
    
    pg_host: str = os.getenv('PGHOST', 'iss_db')
    pg_port: str = os.getenv('PGPORT', '5432')
    pg_user: str = os.getenv('PGUSER', 'monouser')
    pg_password: str = os.getenv('PGPASSWORD', 'monopass')
    pg_database: str = os.getenv('PGDATABASE', 'monolith')
    
    voltage_range: tuple = (3.2, 12.6)
    temp_range: tuple = (-50.0, 80.0)
    
    @property
    def pg_connection_string(self) -> str:
        return f"postgresql://{self.pg_user}:{self.pg_password}@{self.pg_host}:{self.pg_port}/{self.pg_database}"
    
    def validate(self) -> bool:
        required_vars = ['pg_password']
        for var in required_vars:
            if not getattr(self, var, None):
                raise ValueError(f"Missing required configuration: {var}")
        return True

config = Config()