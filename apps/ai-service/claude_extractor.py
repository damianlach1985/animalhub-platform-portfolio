import logging
import os

import anthropic
from pydantic import ValidationError

from animal_draft import AnimalDraft

logger = logging.getLogger(__name__)

MODEL = "claude-opus-5-5"
SYSTEM_PROMPT = (
    "Wydobądź z opisu masę zwierzęcia w pełnych gramach. "
    "Przelicz kilogramy na gramy. Jeśli opisu masy nie ma, "
    "zwróć null w weight_grams. Pole name ustaw na null."
)


class ClaudeExtractionError(Exception):
    """Dostawca AI nie zwrócił poprawnego wyniku.

    Treść wyjątku jest przeznaczona tylko do logów — nie pokazuj jej klientowi.
    """


class ClaudeNotConfiguredError(ClaudeExtractionError):
    """Brak klucza ANTHROPIC_API_KEY w środowisku."""


def _create_client() -> anthropic.Anthropic:
    api_key = os.environ.get("ANTHROPIC_API_KEY")
    if not api_key:
        raise ClaudeNotConfiguredError("ANTHROPIC_API_KEY is not set")
    return anthropic.Anthropic(api_key=api_key)


def extract_animal_draft(text: str) -> AnimalDraft:
    client = _create_client()

    try:
        response = client.beta.messages.parse(
            model=MODEL,
            max_tokens=1024,
            system=SYSTEM_PROMPT,
            messages=[{"role": "user", "content": text}],
            output_format=AnimalDraft,
            # Gdy klasyfikator bezpieczeństwa odmówi, API samo ponowi
            # zapytanie na modelu zapasowym w ramach tego samego wywołania.
            betas=["server-side-fallback-2026-07-01"],
            fallbacks="default",
        )
    except anthropic.AuthenticationError as error:
        logger.error("Anthropic rejected the API key: %s", error)
        raise ClaudeExtractionError("authentication failed") from error
    except anthropic.RateLimitError as error:
        logger.warning("Anthropic rate limit hit: %s", error)
        raise ClaudeExtractionError("rate limited") from error
    except anthropic.APIStatusError as error:
        logger.error(
            "Anthropic API error %s (request_id=%s): %s",
            error.status_code,
            error.request_id,
            error.message,
        )
        raise ClaudeExtractionError(f"api status {error.status_code}") from error
    except anthropic.APIConnectionError as error:
        logger.error("Cannot reach Anthropic API: %s", error)
        raise ClaudeExtractionError("connection error") from error
    except ValidationError as error:
        # Model zwrócił JSON niezgodny z AnimalDraft (np. weight_grams <= 0).
        logger.warning("Claude output failed AnimalDraft validation: %s", error)
        raise ClaudeExtractionError("invalid model output") from error

    draft = response.parsed_output
    if draft is None:
        logger.warning(
            "Claude returned no parsed output (stop_reason=%s, request_id=%s)",
            response.stop_reason,
            response._request_id,
        )
        raise ClaudeExtractionError(f"no parsed output: {response.stop_reason}")

    return draft
