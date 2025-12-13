use axum::http::StatusCode;
use axum::Json;

pub type GenericResponse<T> = Result<Json<T>, (StatusCode, String)>;