import re

from pydantic import BaseModel, Field


class AnimalDraft(BaseModel):
    name: str | None = Field(default=None, min_length=1, max_length=255)
    species_query: str | None = Field(default=None, min_length=1, max_length=255)
    weight_grams: int | None = Field(default=None, gt=0)


def parse_animal_draft(text: str) -> AnimalDraft:
    match = re.search(r"\bważy\s+(-?\d+)\s+gramów\b", text)

    if match is None:
        return AnimalDraft()

    weight_grams = int(match.group(1))
    return AnimalDraft(weight_grams=weight_grams)