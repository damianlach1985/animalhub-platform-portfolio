from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, ValidationError

from animal_draft import AnimalDraft, parse_animal_draft
from claude_extractor import (
    ClaudeExtractionError,
    ClaudeNotConfiguredError,
    extract_animal_draft,
)

app = FastAPI()


class ParseAnimalRequest(BaseModel):
    text: str


@app.post("/api/v1/animals/parse", response_model=AnimalDraft)
def parse_animal(request: ParseAnimalRequest) -> AnimalDraft:
    try:
        return parse_animal_draft(request.text)
    except ValidationError as error:
        raise HTTPException(
            status_code=422,
            detail="Waga musi być większa od zera.",
        ) from error


@app.post("/api/v1/animals/preview", response_model=AnimalDraft)
def preview_animal(request: ParseAnimalRequest) -> AnimalDraft:
    try:
        return extract_animal_draft(request.text)
    except ClaudeNotConfiguredError as error:
        raise HTTPException(
            status_code=503,
            detail="Usługa podglądu AI nie jest skonfigurowana.",
        ) from error
    except ClaudeExtractionError as error:
        raise HTTPException(
            status_code=502,
            detail="Nie udało się teraz przeanalizować opisu. Spróbuj ponownie później.",
        ) from error
