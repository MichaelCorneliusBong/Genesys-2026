from collections.abc import AsyncIterator

from sqlalchemy.ext.asyncio import (
    AsyncSession,
    async_sessionmaker,
    create_async_engine,
)

from .config import DATABASE_URL

engine = create_async_engine(DATABASE_URL, pool_pre_ping=True)

SessionLocal = async_sessionmaker(engine, expire_on_commit=False)


async def get_context() -> AsyncIterator[dict[str, AsyncSession]]:
    """Provide one database session per GraphQL request."""
    async with SessionLocal() as session:
        yield {"db": session}
