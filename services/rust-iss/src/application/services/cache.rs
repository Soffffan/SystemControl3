use chrono::{DateTime, Utc};
use serde_json::Value;
use sqlx::PgPool;
use sqlx::Row;
use crate::infrastructure::redis::RedisCache;

pub async fn write_cache(
    pool: &PgPool, 
    redis_cache: &RedisCache,
    source: &str, 
    payload: Value
) -> anyhow::Result<()> {
    //Пишем в PostgreSQL
    sqlx::query("INSERT INTO space_cache(source, payload) VALUES ($1,$2)")
        .bind(source).bind(payload.clone()).execute(pool).await?;
    
    //Также пишем в Redis с TTL 1 час
    let redis_key = format!("space_cache:{}", source);
    redis_cache.set(&redis_key, &payload, Some(std::time::Duration::from_secs(3600))).await?;
    
    Ok(())
}

pub async fn latest_from_cache(
    pool: &PgPool,
    redis_cache: &RedisCache,
    src: &str
) -> Value {
    //Сначала проверяем Redis
    let redis_key = format!("space_cache:{}", src);
    if let Ok(Some(cached)) = redis_cache.get::<Value>(&redis_key).await {
        return cached;
    }
    
    //Если нет в Redis, берем из PostgreSQL
    sqlx::query("SELECT fetched_at, payload FROM space_cache WHERE source=$1 ORDER BY id DESC LIMIT 1")
        .bind(src)
        .fetch_optional(pool).await.ok().flatten()
        .map(|r| serde_json::json!({"at": r.get::<DateTime<Utc>,_>("fetched_at"), "payload": r.get::<Value,_>("payload")}))
        .unwrap_or(serde_json::json!({}))
}