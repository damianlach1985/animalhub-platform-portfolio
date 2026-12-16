import logging
import os
import re

from openai import APIError, APIStatusError, OpenAI, OpenAIError
from pydantic import ValidationError

from animal_draft import AnimalDraft

logger = logging.getLogger(__name__)

SYSTEM_PROMPT = (
    "Wydobądź z opisu imię zwierzęcia (name), nazwę gatunku (species_query) "
    "i masę w pełnych gramach (weight_grams). Imię podaj w mianowniku. "
    "W species_query podaj tylko krótką nazwę gatunku w mianowniku i liczbie "
    "pojedynczej, np. „gekon lamparci”. Użyj nazwy zwyczajowej lub naukowej "
    "z opisu. Jeśli w opisie brakuje gatunku, zwróć null w species_query. "
    "Przelicz kilogramy na gramy. Dla każdej brakującej informacji zwróć null. "
    "Nie zgaduj gatunku ani imienia i nie traktuj nazwy gatunku jako imienia."
)


class OpenAIExtractionError(Exception):
    """Dostawca AI nie zwrócił poprawnego wyniku."""


class OpenAINotConfiguredError(OpenAIExtractionError):
    """Brakuje wymaganej konfiguracji OpenAI."""


def _log_identifier(value: object) -> str | None:
    if isinstance(value, str) and re.fullmatch(r"[A-Za-z0-9_-]{1,128}", value):
        return value
    return None


def extract_animal_draft(text: str) -> AnimalDraft:
    api_key = os.environ.get("OPENAI_API_KEY", "").strip()
    model = os.environ.get("OPENAI_MODEL", "").strip()
    if not api_key or not model:
        raise OpenAINotConfiguredError("OPENAI_API_KEY and OPENAI_MODEL are required")

    try:
        with OpenAI(api_key=api_key, timeout=8.0, max_retries=0) as client:
            response = client.responses.parse(
                model=model,
                instructions=SYSTEM_PROMPT,
                input=text,
                text_format=AnimalDraft,
                max_output_tokens=1024,
                store=False,
            )
    except (OpenAIError, ValidationError) as error:
        logger.warning(
            "OpenAI extraction failed exception_type=%s http_status=%s error_code=%s request_id=%s",
            type(error).__name__,
            error.status_code if isinstance(error, APIStatusError) else None,
            _log_identifier(error.code) if isinstance(error, APIError) else None,
            _log_identifier(error.request_id) if isinstance(error, APIStatusError) else None,
        )
        raise OpenAIExtractionError("OpenAI extraction failed") from error

    draft = response.output_parsed
    if response.status != "completed" or draft is None:
        logger.warning(
            "OpenAI returned no completed draft exception_type=%s response_status=%s error_code=%s request_id=%s",
            OpenAIExtractionError.__name__,
            response.status,
            _log_identifier(response.error.code) if response.error else None,
            _log_identifier(response._request_id),
        )
        raise OpenAIExtractionError("no completed AnimalDraft")

    return draft
