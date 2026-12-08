"""Testy ekstraktora i endpointu /preview — bez wywołań płatnego API.

Klient Anthropic jest zastępowany atrapą, a ANTHROPIC_API_KEY jest usuwany
ze środowiska, więc przypadkowe prawdziwe wywołanie skończy się błędem
konfiguracji, a nie rachunkiem.
"""

from types import SimpleNamespace

import anthropic
import httpx2
import pytest
from fastapi.testclient import TestClient

import claude_extractor
from animal_draft import AnimalDraft
from claude_extractor import (
    ClaudeExtractionError,
    ClaudeNotConfiguredError,
    extract_animal_draft,
)
from main import app

SECRET_PROVIDER_DETAIL = "org_secret_123 overloaded internals"


@pytest.fixture(autouse=True)
def no_real_api_key(monkeypatch):
    monkeypatch.delenv("ANTHROPIC_API_KEY", raising=False)


class FakeClient:
    def __init__(self, *, result=None, error=None):
        self.result = result
        self.error = error
        self.calls = []
        self.beta = SimpleNamespace(messages=SimpleNamespace(parse=self._parse))

    def _parse(self, **kwargs):
        self.calls.append(kwargs)
        if self.error is not None:
            raise self.error
        return self.result


def use_fake_client(monkeypatch, fake):
    monkeypatch.setattr(claude_extractor, "_create_client", lambda: fake)


def parsed_response(draft, stop_reason="end_turn"):
    return SimpleNamespace(parsed_output=draft, stop_reason=stop_reason, _request_id="req_test")


def api_status_error(status_code):
    request = httpx2.Request("POST", "https://api.anthropic.com/v1/messages")
    response = httpx2.Response(status_code, request=request)
    return anthropic.APIStatusError(SECRET_PROVIDER_DETAIL, response=response, body=None)


# --- extract_animal_draft ---------------------------------------------------


def test_missing_api_key_raises_not_configured():
    with pytest.raises(ClaudeNotConfiguredError):
        extract_animal_draft("Azazel waży 450 gramów.")


def test_returns_draft_and_sends_text_to_claude(monkeypatch):
    fake = FakeClient(result=parsed_response(AnimalDraft(weight_grams=450)))
    use_fake_client(monkeypatch, fake)

    draft = extract_animal_draft("Azazel waży 0,45 kg.")

    assert draft.weight_grams == 450
    call = fake.calls[0]
    assert call["model"] == "claude-opus-5-5"
    assert call["output_format"] is AnimalDraft
    assert call["messages"] == [{"role": "user", "content": "Azazel waży 0,45 kg."}]


def test_wraps_api_status_error(monkeypatch):
    use_fake_client(monkeypatch, FakeClient(error=api_status_error(529)))

    with pytest.raises(ClaudeExtractionError):
        extract_animal_draft("Azazel waży 450 gramów.")


def test_wraps_connection_error(monkeypatch):
    request = httpx2.Request("POST", "https://api.anthropic.com/v1/messages")
    use_fake_client(monkeypatch, FakeClient(error=anthropic.APIConnectionError(request=request)))

    with pytest.raises(ClaudeExtractionError):
        extract_animal_draft("Azazel waży 450 gramów.")


def test_missing_parsed_output_is_an_error(monkeypatch):
    use_fake_client(monkeypatch, FakeClient(result=parsed_response(None, stop_reason="refusal")))

    with pytest.raises(ClaudeExtractionError):
        extract_animal_draft("Azazel waży 450 gramów.")


# --- POST /api/v1/animals/preview -------------------------------------------


def test_preview_returns_animal_draft_json(monkeypatch):
    use_fake_client(monkeypatch, FakeClient(result=parsed_response(AnimalDraft(weight_grams=450))))

    response = TestClient(app).post("/api/v1/animals/preview", json={"text": "Azazel waży 0,45 kg."})

    assert response.status_code == 200
    assert response.json() == {"name": None, "weight_grams": 450}


def test_preview_hides_provider_details(monkeypatch):
    use_fake_client(monkeypatch, FakeClient(error=api_status_error(529)))

    response = TestClient(app).post("/api/v1/animals/preview", json={"text": "Azazel"})

    assert response.status_code == 502
    assert response.json() == {
        "detail": "Nie udało się teraz przeanalizować opisu. Spróbuj ponownie później."
    }
    assert SECRET_PROVIDER_DETAIL not in response.text


def test_preview_without_api_key_returns_503():
    response = TestClient(app).post("/api/v1/animals/preview", json={"text": "Azazel"})

    assert response.status_code == 503
    assert response.json() == {"detail": "Usługa podglądu AI nie jest skonfigurowana."}


def test_parse_endpoint_still_uses_local_parser():
    response = TestClient(app).post("/api/v1/animals/parse", json={"text": "Azazel waży 450 gramów."})

    assert response.status_code == 200
    assert response.json() == {"name": None, "weight_grams": 450}
