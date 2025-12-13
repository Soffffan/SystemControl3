// services/rust-iss/src/main.rs
mod config;
mod domain;
mod infrastructure;
mod repositories;
mod clients;
mod services;
mod handlers;
mod routes;
mod middleware;
mod state;

use std::time::Duration;
use axum::{Router, middleware};
use tracing::{error, info};
use tracing_subscriber::{EnvFilter, FmtSubscriber};

use crate::{
    config::Settings,
    state::AppState,
    routes::api_routes,
    middleware::rate_limit::rate_limit_middleware,
};

#[tokio::main]
async fn main() -> anyhow::Result<()> {
    // Инициализация логирования
    let subscriber = FmtSubscriber::builder()
        .with_env_filter(EnvFilter::from_default_env())
        .finish();
    tracing::subscriber::set_global_default(subscriber)?;
    
    // Загрузка переменных окружения
    dotenvy::dotenv().ok();
    
    info!("Starting rust_iss service...");
    
    // Инициализация состояния приложения
    let state = AppState::new().await
        .map_err(|e| anyhow::anyhow!("Failed to initialize app state: {}", e))?;
    
    // Инициализация БД
    init_database(&state.pool).await?;
    
    // Запуск фоновых задач
    start_background_tasks(state.clone()).await;
    
    // Создание роутера с middleware
    let app = Router::new()
        .merge(api_routes())
        .layer(middleware::from_fn_with_state(
            state.clone(),
            rate_limit_middleware,
        ))
        .with_state(state);
    
    // Запуск сервера
    let listener = tokio::net::TcpListener::bind(("0.0.0.0", 3000)).await?;
    info!("Server listening on http://0.0.0.0:3000");
    
    axum::serve(listener, app.into_make_service()).await?;
    
    Ok(())
}

async fn init_database(pool: &sqlx::PgPool) -> anyhow::Result<()> {
    sqlx::query(
        "CREATE TABLE IF NOT EXISTS iss_fetch_log(
            id BIGSERIAL PRIMARY KEY,
            fetched_at TIMESTAMPTZ NOT NULL DEFAULT now(),
            source_url TEXT NOT NULL,
            payload JSONB NOT NULL
        )"
    ).execute(pool).await?;
    
    sqlx::query(
        "CREATE TABLE IF NOT EXISTS osdr_items(
            id BIGSERIAL PRIMARY KEY,
            dataset_id TEXT,
            title TEXT,
            status TEXT,
            updated_at TIMESTAMPTZ,
            inserted_at TIMESTAMPTZ NOT NULL DEFAULT now(),
            raw JSONB NOT NULL
        )"
    ).execute(pool).await?;
    
    sqlx::query(
        "CREATE UNIQUE INDEX IF NOT EXISTS ux_osdr_dataset_id
         ON osdr_items(dataset_id) WHERE dataset_id IS NOT NULL"
    ).execute(pool).await?;
    
    sqlx::query(
        "CREATE TABLE IF NOT EXISTS space_cache(
            id BIGSERIAL PRIMARY KEY,
            source TEXT NOT NULL,
            fetched_at TIMESTAMPTZ NOT NULL DEFAULT now(),
            payload JSONB NOT NULL
        )"
    ).execute(pool).await?;
    
    sqlx::query("CREATE INDEX IF NOT EXISTS ix_space_cache_source ON space_cache(source,fetched_at DESC)").execute(pool).await?;
    
    Ok(())
}

async fn start_background_tasks(state: AppState) {
    let config = state.config.clone();
    
    // Задача синхронизации OSDR
    let state_clone = state.clone();
    tokio::spawn(async move {
        loop {
            let interval = config.fetch_every_seconds;
            if let Err(e) = sync_osdr_task(&state_clone).await {
                error!("OSDR sync task error: {}", e);
            }
            tokio::time::sleep(Duration::from_secs(interval)).await;
        }
    });
    
    // Задача синхронизации ISS
    let state_clone = state.clone();
    tokio::spawn(async move {
        loop {
            let interval = config.iss_every_seconds;
            if let Err(e) = sync_iss_task(&state_clone).await {
                error!("ISS sync task error: {}", e);
            }
            tokio::time::sleep(Duration::from_secs(interval)).await;
        }
    });
    
    // Другие фоновые задачи...
}

async fn sync_osdr_task(state: &AppState) -> anyhow::Result<()> {
    use crate::services::osdr_service::OsdrService;
    
    let osdr_service = OsdrService::new(
        state.osdr_repository.clone(),
        state.nasa_client.clone(),
    );
    
    let written = osdr_service.sync_from_nasa().await?;
    info!("OSDR sync completed: {} items written", written);
    
    Ok(())
}

async fn sync_iss_task(state: &AppState) -> anyhow::Result<()> {
    use crate::services::iss_service::IssService;
    
    let iss_service = IssService::new(
        state.iss_repository.clone(),
        state.iss_client.clone(),
    );
    
    iss_service.sync_current_position().await?;
    info!("ISS sync completed");
    
    Ok(())
}