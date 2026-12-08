from __future__ import annotations

from datetime import date, datetime
from typing import NewType

import strawberry
from sqlalchemy import func, select
from sqlalchemy.ext.asyncio import AsyncSession
from sqlalchemy.orm import selectinload
from strawberry.types import Info

from .models import (
    Archetype,
    Article,
    Card,
    Deck,
    DeckCard,
    Guide,
    TierList,
    TierListItem,
)

JSON = strawberry.scalar(
    NewType("JSON", dict),
    serialize=lambda value: value,
    parse_value=lambda value: value,
)


async def _deck_cards(db: AsyncSession, deck_id: int) -> list[DeckCard]:
    result = await db.execute(
        select(DeckCard)
        .options(selectinload(DeckCard.card))
        .where(DeckCard.deck_id == deck_id)
        .order_by(DeckCard.id)
    )
    return list(result.scalars())


async def _archetype(db: AsyncSession, archetype_id: int | None):
    if archetype_id is None:
        return None
    return await db.get(Archetype, archetype_id)


@strawberry.type
class CardType:
    id: int
    ygoprodeck_id: int
    name: str
    slug: str | None
    image_url: str | None
    local_image: str | None
    type: str | None
    attribute: str | None
    genesys_points: int
    raw_data: JSON | None
    last_synced_at: datetime | None

    @strawberry.field
    def image_path(self) -> str | None:
        if not self.local_image:
            return None
        return f"/storage/{self.local_image}"

    @strawberry.field
    def description(self) -> str | None:
        return (self.raw_data or {}).get("desc")

    @strawberry.field
    def atk(self) -> int | None:
        return (self.raw_data or {}).get("atk")

    @strawberry.field
    def defense(self) -> int | None:
        return (self.raw_data or {}).get("def")

    @strawberry.field
    def level(self) -> int | None:
        return (self.raw_data or {}).get("level")

    @strawberry.field
    def race(self) -> str | None:
        return (self.raw_data or {}).get("race")

    @strawberry.field
    def attribute_name(self) -> str | None:
        return (self.raw_data or {}).get("attribute") or self.attribute

    @strawberry.field
    async def decks(self, info: Info) -> list[DeckType]:
        result = await info.context["db"].execute(
            select(Deck)
            .options(selectinload(Deck.archetype))
            .join(DeckCard, DeckCard.deck_id == Deck.id)
            .where(DeckCard.card_id == self.id)
            .distinct()
            .order_by(Deck.name)
        )
        return list(result.scalars())

    @strawberry.field
    async def deck_cards(self, info: Info) -> list[DeckCardType]:
        result = await info.context["db"].execute(
            select(DeckCard)
            .options(
                selectinload(DeckCard.card),
                selectinload(DeckCard.deck).selectinload(Deck.archetype),
            )
            .where(DeckCard.card_id == self.id)
            .order_by(DeckCard.id)
        )
        return list(result.scalars())


@strawberry.type
class DeckCardType:
    id: int
    quantity: int
    card_role: str
    card: CardType

    @strawberry.field
    async def deck(self, info: Info) -> DeckType:
        result = await info.context["db"].execute(
            select(Deck)
            .options(selectinload(Deck.archetype))
            .where(Deck.id == self.deck_id)
        )
        return result.scalar_one()


@strawberry.type
class DeckType:
    id: int
    name: str
    slug: str
    description: str | None
    archetype_id: int | None
    difficulty: str
    is_active: bool
    author: str | None
    source: str | None
    tournament_name: str | None
    placement: str | None
    event_date: date | None

    @strawberry.field
    async def archetype(self, info: Info) -> ArchetypeType | None:
        return await _archetype(info.context["db"], self.archetype_id)

    @strawberry.field
    async def cards(self, info: Info) -> list[DeckCardType]:
        return await _deck_cards(info.context["db"], self.id)

    @strawberry.field
    async def total_genesys_points(self, info: Info) -> int:
        cards = await _deck_cards(info.context["db"], self.id)
        return sum(
            deck_card.card.genesys_points * deck_card.quantity
            for deck_card in cards
            if deck_card.card
            and deck_card.card_role in ("main", "extra")
        )


@strawberry.type
class ArchetypeType:
    id: int
    name: str
    slug: str
    thumbnail: str | None
    description: str | None

    @strawberry.field
    async def decks_count(self, info: Info) -> int:
        return await info.context["db"].scalar(
            select(func.count())
            .select_from(Deck)
            .where(Deck.archetype_id == self.id)
        )

    @strawberry.field
    async def decks(self, info: Info) -> list[DeckType]:
        result = await info.context["db"].execute(
            select(Deck)
            .where(Deck.archetype_id == self.id)
            .order_by(Deck.created_at.desc())
        )
        return list(result.scalars())

    @strawberry.field
    async def guides(self, info: Info) -> list[GuideType]:
        result = await info.context["db"].execute(
            select(Guide)
            .where(Guide.archetype_id == self.id)
            .order_by(Guide.created_at.desc())
        )
        return list(result.scalars())


@strawberry.type
class GuideType:
    id: int
    archetype_id: int
    title: str
    slug: str
    description: str | None
    content: str | None

    @strawberry.field
    async def archetype(self, info: Info) -> ArchetypeType | None:
        return await _archetype(info.context["db"], self.archetype_id)


@strawberry.type
class ArticleType:
    id: int
    title: str
    slug: str
    thumbnail: str | None
    content: str | None
    status: str


@strawberry.type
class TierListItemType:
    id: int
    tier_list_id: int
    archetype_id: int
    tier: str
    featured_card_id: int | None
    position: int

    @strawberry.field
    async def archetype(self, info: Info) -> ArchetypeType | None:
        return await _archetype(info.context["db"], self.archetype_id)

    @strawberry.field
    async def featured_card(self, info: Info) -> CardType | None:
        if self.featured_card_id is None:
            return None
        return await info.context["db"].get(Card, self.featured_card_id)

    @strawberry.field
    async def tier_list(self, info: Info) -> TierListType | None:
        return await info.context["db"].get(TierList, self.tier_list_id)


@strawberry.type
class TierListType:
    id: int
    name: str
    description: str | None
    is_active: bool

    @strawberry.field
    async def items(self, info: Info) -> list[TierListItemType]:
        result = await info.context["db"].execute(
            select(TierListItem)
            .where(TierListItem.tier_list_id == self.id)
            .order_by(TierListItem.position)
        )
        return list(result.scalars())


@strawberry.type
class CardSynergy:
    card: CardType
    synergy_count: int


@strawberry.type
class Query:
    @strawberry.field
    async def cards(
        self, info: Info, search: str | None = None
    ) -> list[CardType]:
        statement = select(Card)
        if search:
            statement = statement.where(Card.name.like(f"%{search}%"))
        result = await info.context["db"].execute(
            statement.order_by(Card.name)
        )
        return list(result.scalars())

    @strawberry.field
    async def card(
        self, info: Info, id: int | None = None, slug: str | None = None
    ) -> CardType | None:
        if id is not None:
            return await info.context["db"].get(Card, id)
        if slug:
            return (
                await info.context["db"].execute(
                    select(Card).where(Card.slug == slug).limit(1)
                )
            ).scalars().first()
        return None

    @strawberry.field
    async def card_synergy(
        self, info: Info, card_id: int, limit: int = 10
    ) -> list[CardSynergy]:
        db: AsyncSession = info.context["db"]

        if await db.get(Card, card_id) is None:
            return []

        target_decks = select(DeckCard.deck_id).where(
            DeckCard.card_id == card_id
        )
        synergy_count = func.count(
            func.distinct(DeckCard.deck_id)
        ).label("synergy_count")

        result = await db.execute(
            select(Card, synergy_count)
            .join(DeckCard, DeckCard.card_id == Card.id)
            .where(
                DeckCard.deck_id.in_(target_decks),
                Card.id != card_id,
            )
            .group_by(Card.id)
            .order_by(synergy_count.desc())
            .limit(limit)
        )

        return [
            CardSynergy(card=row[0], synergy_count=row[1])
            for row in result.all()
        ]

    @strawberry.field
    async def decks(
        self, info: Info, archetype: str | None = None
    ) -> list[DeckType]:
        statement = select(Deck).options(selectinload(Deck.archetype))
        if archetype:
            statement = statement.join(Archetype).where(
                Archetype.slug == archetype
            )
        result = await info.context["db"].execute(
            statement.order_by(Deck.name)
        )
        return list(result.scalars())

    @strawberry.field
    async def deck(
        self, info: Info, id: int | None = None, slug: str | None = None
    ) -> DeckType | None:
        db: AsyncSession = info.context["db"]
        statement = select(Deck).options(selectinload(Deck.archetype))
        if id is not None:
            statement = statement.where(Deck.id == id)
        elif slug:
            statement = statement.where(Deck.slug == slug)
        else:
            return None
        return (await db.execute(statement)).scalar_one_or_none()

    @strawberry.field
    async def archetypes(self, info: Info) -> list[ArchetypeType]:
        result = await info.context["db"].execute(
            select(Archetype).order_by(Archetype.name)
        )
        return list(result.scalars())

    @strawberry.field
    async def archetype(
        self,
        info: Info,
        id: int | None = None,
        slug: str | None = None,
    ) -> ArchetypeType | None:
        db: AsyncSession = info.context["db"]
        if id is not None:
            return await db.get(Archetype, id)
        if slug:
            return (
                await db.execute(
                    select(Archetype).where(Archetype.slug == slug).limit(1)
                )
            ).scalars().first()
        return None

    @strawberry.field
    async def guides(self, info: Info) -> list[GuideType]:
        result = await info.context["db"].execute(
            select(Guide).order_by(Guide.created_at.desc())
        )
        return list(result.scalars())

    @strawberry.field
    async def guide(self, info: Info, slug: str) -> GuideType | None:
        return await info.context["db"].scalar(
            select(Guide).where(Guide.slug == slug)
        )

    @strawberry.field
    async def articles(self, info: Info) -> list[ArticleType]:
        result = await info.context["db"].execute(
            select(Article).order_by(Article.created_at.desc())
        )
        return list(result.scalars())

    @strawberry.field
    async def article(self, info: Info, slug: str) -> ArticleType | None:
        return await info.context["db"].scalar(
            select(Article).where(Article.slug == slug)
        )

    @strawberry.field
    async def tier_lists(self, info: Info) -> list[TierListType]:
        result = await info.context["db"].execute(
            select(TierList).order_by(TierList.created_at.desc())
        )
        return list(result.scalars())

    @strawberry.field
    async def tier_list(self, info: Info, id: int) -> TierListType | None:
        return await info.context["db"].get(TierList, id)


schema = strawberry.Schema(query=Query)
