use std::time::Duration;
use tokio::task;
use tracing::{error, info};
use tracing_subscriber::{EnvFilter, FmtSubscriber};

use rust_iss::infrastructure::db::appstate::AppState;
use rust_iss::migrations::init::init_db;
use rust_iss::api::routers::{space_router, health_router, iss_router, osdr_router};

use axum::{Json, Router};
use axum::routing::get;
use axum::middleware;
use chrono::Utc;
use std::sync::Arc;

use rust_iss::application::services::iss_service::fetch_and_store_iss;
use rust_iss::application::services::osdr_service::fetch_and_store_osdr;
use rust_iss::application::services::apod_service::fetch_apod;
use rust_iss::application::services::neows_service::fetch_neo_feed;
use rust_iss::application::services::donki_service::fetch_donki;
use rust_iss::application::services::spacex_service::fetch_spacex_next;

#[tokio::main]
async fn main() -> anyhow::Result<()> {
    //Настройка логирования
    let subscriber = FmtSubscriber::builder()
        .with_env_filter(EnvFilter::from_default_env())
        .finish();
    tracing::subscriber::set_global_default(subscriber)?;
    
    //Создаем состояние приложения
    let state = AppState::new().await?;
    init_db(&state.pool).await?;
    
    info!("Starting rust_iss with all background tasks");
    
    
    //ISS задача
    let state_iss = state.clone();
    task::spawn(async move {
        info!("Starting ISS background task (every {} seconds)", state_iss.every_iss);
        loop {
            if let Err(e) = fetch_and_store_iss(&state_iss.pool, &state_iss.fallback_url).await {
                error!("ISS background task error: {:?}", e);
            }
            tokio::time::sleep(Duration::from_secs(state_iss.every_iss)).await;
        }
    });
    
    //OSDR задача
    let state_osdr = state.clone();
    task::spawn(async move {
        info!("Starting OSDR background task (every {} seconds)", state_osdr.every_osdr);
        loop {
            if let Err(e) = fetch_and_store_osdr(&state_osdr).await {
                error!("OSDR background task error: {:?}", e);
            }
            tokio::time::sleep(Duration::from_secs(state_osdr.every_osdr)).await;
        }
    });
    
    //APOD задача
    let state_apod = state.clone();
    task::spawn(async move {
        info!("Starting APOD background task (every {} seconds)", state_apod.every_apod);
        loop {
            if let Err(e) = fetch_apod(&state_apod).await {
                error!("APOD background task error: {:?}", e);
            }
            tokio::time::sleep(Duration::from_secs(state_apod.every_apod)).await;
        }
    });
    
    //NEO задача
    let state_neo = state.clone();
    task::spawn(async move {
        info!("Starting NEO background task (every {} seconds)", state_neo.every_neo);
        loop {
            if let Err(e) = fetch_neo_feed(&state_neo).await {
                error!("NEO background task error: {:?}", e);
            }
            tokio::time::sleep(Duration::from_secs(state_neo.every_neo)).await;
        }
    });
    
    //DONKI задача
    let state_donki = state.clone();
    task::spawn(async move {
        info!("Starting DONKI background task (every {} seconds)", state_donki.every_donki);
        loop {
            if let Err(e) = fetch_donki(&state_donki).await {
                error!("DONKI background task error: {:?}", e);
            }
            tokio::time::sleep(Duration::from_secs(state_donki.every_donki)).await;
        }
    });
    
    //SpaceX задача
    let state_spacex = state.clone();
    task::spawn(async move {
        info!("Starting SpaceX background task (every {} seconds)", state_spacex.every_spacex);
        loop {
            if let Err(e) = fetch_spacex_next(&state_spacex).await {
                error!("SpaceX background task error: {:?}", e);
            }
            tokio::time::sleep(Duration::from_secs(state_spacex.every_spacex)).await;
        }
    });
    
    info!("Running initial data fetch...");
    
    //ISS
    if let Err(e) = fetch_and_store_iss(&state.pool, &state.fallback_url).await {
        error!("Initial ISS fetch error: {:?}", e);
    } else {
        info!("Initial ISS data fetched");
    }
    
    //OSDR
    tokio::time::sleep(Duration::from_secs(1)).await;
    if let Err(e) = fetch_and_store_osdr(&state).await {
        error!("Initial OSDR fetch error: {:?}", e);
    } else {
        info!("Initial OSDR data fetched");
    }
    
    //Настраиваем API
    let rate_limiter = rust_iss::infrastructure::middleware::rate_limit::RateLimiterMiddleware::new(100);
    
    let app = Router::new()
        .merge(health_router::router())
        .merge(iss_router::router())
        .merge(osdr_router::router())
        .merge(space_router::router())
        .layer(middleware::from_fn_with_state(
            rate_limiter,
            rust_iss::infrastructure::middleware::rate_limit::RateLimiterMiddleware::rate_limit,
        ))
        .with_state(state);
    
    let listener = tokio::net::TcpListener::bind(("0.0.0.0", 3000)).await?;
    info!("Main API server listening on 0.0.0.0:3000");
    info!("All services started successfully!");
    
    info!("Starting Axum server...");
    
    match axum::serve(listener, app).await {
        Ok(_) => {
            info!("Server shutdown gracefully");
            Ok(())
        }
        Err(e) => {
            error!("Server error: {:?}", e);
            Err(e.into())
        }
    }
}