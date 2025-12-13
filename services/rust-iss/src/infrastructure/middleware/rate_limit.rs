use axum::{
    extract::State,
    http::{Request, StatusCode},
    middleware::Next,
    response::Response,
};
use governor::{DefaultKeyedRateLimiter, Quota, RateLimiter};
use std::num::NonZeroU32;
use std::sync::Arc;

pub struct RateLimiterMiddleware;

impl RateLimiterMiddleware {
    pub fn new(requests_per_minute: u32) -> Arc<DefaultKeyedRateLimiter<String>> {
        let quota = Quota::per_minute(NonZeroU32::new(requests_per_minute).unwrap());
        Arc::new(RateLimiter::keyed(quota))
    }

    pub async fn rate_limit(
        State(limiter): State<Arc<DefaultKeyedRateLimiter<String>>>,
        request: Request<axum::body::Body>,
        next: Next,
    ) -> Result<Response, StatusCode> {
        //Используем IP адрес как ключ
        let key = request
            .headers()
            .get("x-forwarded-for")
            .or_else(|| request.headers().get("x-real-ip"))
            .and_then(|v| v.to_str().ok())
            .unwrap_or("unknown")
            .to_string();

        //Проверяем rate limit
        if limiter.check_key(&key).is_err() {
            return Err(StatusCode::TOO_MANY_REQUESTS);
        }

        Ok(next.run(request).await)
    }
}