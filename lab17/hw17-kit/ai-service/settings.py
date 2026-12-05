"""Settings of the ai-service: every value comes from environment variables or .env (pydantic-settings). Teacher-written."""
import re
from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", extra="ignore")
    ai_service_key: str = ""                 # no default secret: an empty key refuses to start
    ai_chaos: str = "none"                   # none | slow:1..10 | error500 | rate429 | bad_json  (APP_ENV=local only)
    needs_review_below: float = 0.7          # STUDENT S3: choose the value from train/validation data and explain why
    app_env: str = "local"
    log_file: str = "logs/ai-service.log"
    expose_test_routes: str = "0"            # "1" adds /_test/boom (APP_ENV=local only)
    train_csv: str = "data/train.csv"


def load_settings() -> Settings:
    s = Settings()
    if not re.fullmatch(r"[A-Za-z0-9_-]{16,128}", s.ai_service_key) or s.ai_service_key == "change-me":
        raise SystemExit("AI_SERVICE_KEY missing / placeholder / not URL-safe alphabet [A-Za-z0-9_-] 16-128 chars "
                         "(make one: python -c \"import secrets;print(secrets.token_urlsafe(32))\"): refusing to start")
    if not re.fullmatch(r"none|error500|rate429|bad_json|slow:(10|[1-9])", s.ai_chaos):
        raise SystemExit("AI_CHAOS not in allowlist (none|slow:1-10|error500|rate429|bad_json): refusing to start")
    if s.ai_chaos != "none" and s.app_env != "local":
        raise SystemExit("AI_CHAOS only allowed when APP_ENV=local: refusing to start")
    if s.expose_test_routes == "1" and s.app_env != "local":
        raise SystemExit("EXPOSE_TEST_ROUTES only allowed when APP_ENV=local: refusing to start")
    if not 0 <= s.needs_review_below <= 1:
        raise SystemExit("NEEDS_REVIEW_BELOW must be between 0 and 1: refusing to start")
    return s
