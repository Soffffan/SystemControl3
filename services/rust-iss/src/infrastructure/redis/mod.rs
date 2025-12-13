use redis::AsyncCommands;
use serde::{de::DeserializeOwned, Serialize};
use std::time::Duration;

#[derive(Clone)]
pub struct RedisCache {
    client: redis::Client,
}

impl RedisCache {
    pub fn new(client: redis::Client) -> Self {
        Self { client }
    }

    pub async fn get<T: DeserializeOwned>(&self, key: &str) -> anyhow::Result<Option<T>> {
        let mut conn = self.client.get_multiplexed_async_connection().await?;
        let data: Option<String> = conn.get(key).await
            .map_err(|e| anyhow::anyhow!("Redis error: {}", e))?;
        
        match data {
            Some(json) => {
                let value: T = serde_json::from_str(&json)
                    .map_err(|e| anyhow::anyhow!("JSON deserialize error: {}", e))?;
                Ok(Some(value))
            }
            None => Ok(None),
        }
    }

    pub async fn set<T: Serialize>(
        &self, 
        key: &str, 
        value: &T, 
        ttl: Option<Duration>
    ) -> anyhow::Result<()> {
        let mut conn = self.client.get_multiplexed_async_connection().await?;
        let json = serde_json::to_string(value)
            .map_err(|e| anyhow::anyhow!("JSON serialize error: {}", e))?;
        
        let _: () = conn.set(key, &json).await
            .map_err(|e| anyhow::anyhow!("Redis error: {}", e))?;
        
        if let Some(ttl) = ttl {
            let _: () = conn.expire(key, ttl.as_secs() as i64).await
                .map_err(|e| anyhow::anyhow!("Redis expire error: {}", e))?;
        }
        
        Ok(())
    }

    pub async fn delete(&self, key: &str) -> anyhow::Result<()> {
        let mut conn = self.client.get_multiplexed_async_connection().await?;
        let _: () = conn.del(key).await
            .map_err(|e| anyhow::anyhow!("Redis delete error: {}", e))?;
        Ok(())
    }
}