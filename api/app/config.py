import os
from urllib.parse import quote_plus


def build_database_url() -> str:
    """Use DATABASE_URL when present, otherwise assemble one from DB_* vars."""
    url = os.getenv("DATABASE_URL")
    if url:
        return url

    user = quote_plus(os.getenv("DB_USERNAME", "root"))
    password = quote_plus(os.getenv("DB_PASSWORD", ""))
    host = os.getenv("DB_HOST", "127.0.0.1")
    port = os.getenv("DB_PORT", "3306")
    database = os.getenv("DB_DATABASE", "genesys")

    return (
        f"mysql+asyncmy://{user}:{password}@{host}:{port}/{database}"
        "?charset=utf8mb4"
    )


DATABASE_URL = build_database_url()

CORS_ORIGINS = [
    origin.strip()
    for origin in os.getenv("CORS_ORIGINS", "*").split(",")
    if origin.strip()
]
