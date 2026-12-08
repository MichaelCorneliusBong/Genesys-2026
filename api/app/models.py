from datetime import date, datetime

from sqlalchemy import (
    JSON,
    BigInteger,
    Boolean,
    Date,
    DateTime,
    ForeignKey,
    Integer,
    String,
    Text,
    UniqueConstraint,
)
from sqlalchemy.orm import DeclarativeBase, Mapped, mapped_column, relationship


class Base(DeclarativeBase):
    pass


class Archetype(Base):
    __tablename__ = "archetypes"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True)
    name: Mapped[str] = mapped_column(String(255))
    slug: Mapped[str] = mapped_column(String(255), unique=True)
    thumbnail: Mapped[str | None] = mapped_column(String(255))
    description: Mapped[str | None] = mapped_column(Text)
    created_at: Mapped[datetime | None] = mapped_column(DateTime)
    updated_at: Mapped[datetime | None] = mapped_column(DateTime)

    decks: Mapped[list["Deck"]] = relationship(back_populates="archetype")
    guides: Mapped[list["Guide"]] = relationship(back_populates="archetype")
    tier_list_items: Mapped[list["TierListItem"]] = relationship(
        back_populates="archetype"
    )


class Deck(Base):
    __tablename__ = "decks"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True)
    name: Mapped[str] = mapped_column(String(255))
    slug: Mapped[str] = mapped_column(String(255), unique=True)
    description: Mapped[str | None] = mapped_column(Text)
    archetype_id: Mapped[int | None] = mapped_column(
        ForeignKey("archetypes.id", ondelete="CASCADE")
    )
    difficulty: Mapped[str] = mapped_column(String(20), default="beginner")
    is_active: Mapped[bool] = mapped_column(Boolean, default=True)
    author: Mapped[str | None] = mapped_column(String(255))
    source: Mapped[str | None] = mapped_column(String(255))
    tournament_name: Mapped[str | None] = mapped_column(String(255))
    placement: Mapped[str | None] = mapped_column(String(255))
    event_date: Mapped[date | None] = mapped_column(Date)
    created_at: Mapped[datetime | None] = mapped_column(DateTime)
    updated_at: Mapped[datetime | None] = mapped_column(DateTime)

    archetype: Mapped["Archetype | None"] = relationship(back_populates="decks")
    deck_cards: Mapped[list["DeckCard"]] = relationship(back_populates="deck")


class Card(Base):
    __tablename__ = "cards"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True)
    ygoprodeck_id: Mapped[int] = mapped_column(BigInteger, unique=True)
    name: Mapped[str] = mapped_column(String(255))
    slug: Mapped[str | None] = mapped_column(String(255))
    image_url: Mapped[str | None] = mapped_column(String(255))
    local_image: Mapped[str | None] = mapped_column(String(255))
    type: Mapped[str | None] = mapped_column(String(255))
    attribute: Mapped[str | None] = mapped_column(String(255))
    genesys_points: Mapped[int] = mapped_column(Integer, default=0)
    raw_data: Mapped[dict | None] = mapped_column(JSON)
    last_synced_at: Mapped[datetime | None] = mapped_column(DateTime)
    created_at: Mapped[datetime | None] = mapped_column(DateTime)
    updated_at: Mapped[datetime | None] = mapped_column(DateTime)

    deck_cards: Mapped[list["DeckCard"]] = relationship(back_populates="card")


class DeckCard(Base):
    __tablename__ = "deck_cards"
    __table_args__ = (
        UniqueConstraint(
            "deck_id", "card_id", "card_role", name="deck_cards_unique"
        ),
    )

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True)
    deck_id: Mapped[int] = mapped_column(
        ForeignKey("decks.id", ondelete="CASCADE")
    )
    card_id: Mapped[int] = mapped_column(
        ForeignKey("cards.id", ondelete="CASCADE")
    )
    quantity: Mapped[int] = mapped_column(Integer, default=1)
    card_role: Mapped[str] = mapped_column(String(20), default="main")
    created_at: Mapped[datetime | None] = mapped_column(DateTime)
    updated_at: Mapped[datetime | None] = mapped_column(DateTime)

    deck: Mapped["Deck"] = relationship(back_populates="deck_cards")
    card: Mapped["Card"] = relationship(back_populates="deck_cards")


class Guide(Base):
    __tablename__ = "guides"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True)
    archetype_id: Mapped[int] = mapped_column(
        ForeignKey("archetypes.id", ondelete="CASCADE")
    )
    title: Mapped[str] = mapped_column(String(255))
    slug: Mapped[str] = mapped_column(String(255), unique=True)
    description: Mapped[str | None] = mapped_column(Text)
    content: Mapped[str | None] = mapped_column(Text)
    created_at: Mapped[datetime | None] = mapped_column(DateTime)
    updated_at: Mapped[datetime | None] = mapped_column(DateTime)

    archetype: Mapped["Archetype"] = relationship(back_populates="guides")


class Article(Base):
    __tablename__ = "articles"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True)
    title: Mapped[str] = mapped_column(String(255))
    slug: Mapped[str] = mapped_column(String(255), unique=True)
    thumbnail: Mapped[str | None] = mapped_column(String(255))
    content: Mapped[str | None] = mapped_column(Text)
    status: Mapped[str] = mapped_column(String(20), default="draft")
    created_at: Mapped[datetime | None] = mapped_column(DateTime)
    updated_at: Mapped[datetime | None] = mapped_column(DateTime)


class TierList(Base):
    __tablename__ = "tier_lists"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True)
    name: Mapped[str] = mapped_column(String(255))
    description: Mapped[str | None] = mapped_column(Text)
    is_active: Mapped[bool] = mapped_column(Boolean, default=False)
    created_at: Mapped[datetime | None] = mapped_column(DateTime)
    updated_at: Mapped[datetime | None] = mapped_column(DateTime)

    items: Mapped[list["TierListItem"]] = relationship(back_populates="tier_list")


class TierListItem(Base):
    __tablename__ = "tier_list_items"
    __table_args__ = (
        UniqueConstraint(
            "tier_list_id", "archetype_id", name="tier_list_items_unique"
        ),
    )

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True)
    tier_list_id: Mapped[int] = mapped_column(
        ForeignKey("tier_lists.id", ondelete="CASCADE")
    )
    archetype_id: Mapped[int] = mapped_column(
        ForeignKey("archetypes.id", ondelete="CASCADE")
    )
    tier: Mapped[str] = mapped_column(String(1))
    featured_card_id: Mapped[int | None] = mapped_column(
        ForeignKey("cards.id", ondelete="SET NULL")
    )
    position: Mapped[int] = mapped_column(Integer, default=1)
    created_at: Mapped[datetime | None] = mapped_column(DateTime)
    updated_at: Mapped[datetime | None] = mapped_column(DateTime)

    tier_list: Mapped["TierList"] = relationship(back_populates="items")
    archetype: Mapped["Archetype"] = relationship(
        back_populates="tier_list_items"
    )
    featured_card: Mapped["Card | None"] = relationship()
