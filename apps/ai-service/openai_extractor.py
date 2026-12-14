import logging
import os

from openai import OpenAI, OpenAIError
from pydantic import ValidationError

from animal_draft import AnimalDraft

logger = logging.getLogger(__name__)

SYSTEM_PROMPT = (
    "Wydobądź z opisu masę zwierzęcia w pełnych gramach. "
    "Przelicz kilogramy na gramy. Jeśli opisu masy nie ma, "
    "zwróć null w weight_grams. Pole name ustaw na null."
)


class OpenAIExtractionError(Exception):
    """Dostawca AI nie zwrócił poprawnego wyniku."""


class OpenAINotConfiguredError(OpenAIExtractionError):
    """Brakuje wymaganej konfiguracji OpenAI."""


def extract_animal_draft(text: str) -> AnimalDraft:
    api_key = os.environ.get("OPENAI_API_KEY", "").strip()
    model = os.environ.get("OPENAI_MODEL", "").strip()
    if not api_key or not model:
        raise OpenAINotConfiguredError("OPENAI_API_KEY and OPENAI_MODEL are required")

    try:
        with OpenAI(api_key=api_key) as client:
            response = client.responses.parse(
                model=model,
                instructions=SYSTEM_PROMPT,
                input=text,
                text_format=AnimalDraft,
                max_output_tokens=1024,
                store=False,
            )
    except (OpenAIError, ValidationError) as error:
        logger.warning("OpenAI extraction failed (%s)", type(error).__name__)
        raise OpenAIExtractionError("OpenAI extraction failed") from error

    draft = response.output_parsed
    if response.status != "completed" or draft is None:
        logger.warning("OpenAI returned no completed draft (status=%s)", response.status)
        raise OpenAIExtractionError("no completed AnimalDraft")

    return draft
