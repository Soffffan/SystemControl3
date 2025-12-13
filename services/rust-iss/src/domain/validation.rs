use validator::Validate;
use serde::Deserialize;

#[derive(Debug, Deserialize, Validate)]
pub struct OsdrSyncRequest {
    #[validate(range(min = 1, max = 100))]
    pub limit: Option<i64>,
}

#[derive(Debug, Deserialize, Validate)]
pub struct SpaceRefreshRequest {
    #[validate(length(min = 1))]
    pub src: String,
}

#[derive(Debug, Deserialize, Validate)]
pub struct SpaceLatestRequest {
    #[validate(length(min = 1, max = 50))]
    pub source: String,
}

//Функции валидации
pub fn validate_osdr_limit(limit: i64) -> Result<(), String> {
    if limit < 1 || limit > 1000 {
        return Err("Limit must be between 1 and 1000".to_string());
    }
    Ok(())
}

pub fn validate_source_name(source: &str) -> Result<(), String> {
    let allowed_sources = ["apod", "neo", "flr", "cme", "spacex", "iss", "osdr"];
    if !allowed_sources.contains(&source) {
        return Err(format!("Invalid source. Allowed: {:?}", allowed_sources));
    }
    Ok(())
}