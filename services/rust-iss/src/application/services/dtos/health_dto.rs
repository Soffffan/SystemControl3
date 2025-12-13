use chrono::{DateTime, Utc};
use serde::Serialize;

#[derive(Serialize)]
pub struct HealthDto { pub status: &'static str, pub now: DateTime<Utc> }
