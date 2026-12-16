import asyncio
import json

import httpx
import pytest
from openai import OpenAI

import openai_extractor
from animal_draft import AnimalDraft
from main import app
from openai_extractor import OpenAINotConfiguredError, extract_animal_draft

SECRET_PROVIDER_DETAIL = "org_secret_123 overloaded internals"


@pytest.fixture(autouse=True)
def offline_openai(monkeypatch):
    monkeypatch.delenv("OPENAI_API_KEY", raising=False)
    monkeypatch.delenv("OPENAI_MODEL", raising=False)

    def unexpected_client(**kwargs):
        pytest.fail("Test must supply a mocked OpenAI transport")

    monkeypatch.setattr(openai_extractor, "OpenAI", unexpected_client)


def mock_openai(monkeypatch, handler):
    monkeypatch.setenv("OPENAI_API_KEY", "test-key")
    monkeypatch.setenv("OPENAI_MODEL", "test-model")
    monkeypatch.setattr(
        openai_extractor,
        "OpenAI",
        lambda **kwargs: OpenAI(
            **kwargs,
            base_url="https://openai.example.test/v1",
            http_client=httpx.Client(transport=httpx.MockTransport(handler)),
        ),
    )


def post(path, text):
    async def send():
        async with httpx.AsyncClient(
            transport=httpx.ASGITransport(app=app),
            base_url="http://test",
        ) as client:
            return await client.post(path, json={"text": text})

    return asyncio.run(send())


def response_json(content, status="completed"):
    return {
        "id": "resp_test",
        "object": "response",
        "created_at": 0,
        "model": "test-model",
        "status": status,
        "output": [{
            "id": "msg_test",
            "type": "message",
            "role": "assistant",
            "status": status,
            "content": [content],
        }],
    }


def output_text(weight, name=None, species_query=None):
    return {
        "type": "output_text",
        "text": json.dumps({"name": name, "species_query": species_query, "weight_grams": weight}),
        "annotations": [],
    }


def test_sdk_sends_text_and_parses_structured_output(monkeypatch):
    text = "Azazel to pyton królewski i waży 0,45 kg."

    def handler(request):
        assert request.method == "POST"
        assert request.url.path == "/v1/responses"
        body = json.loads(request.content)
        assert body["model"] == "test-model"
        assert body["input"] == text
        assert body["instructions"] == openai_extractor.SYSTEM_PROMPT
        assert body["store"] is False
        schema_format = body["text"]["format"]
        assert schema_format["type"] == "json_schema"
        assert schema_format["name"] == "AnimalDraft"
        assert schema_format["strict"] is True
        assert schema_format["schema"]["required"] == ["name", "species_query", "weight_grams"]
        return httpx.Response(200, json=response_json(output_text(450, "Azazel", "pyton królewski")))

    mock_openai(monkeypatch, handler)

    assert extract_animal_draft(text) == AnimalDraft(name="Azazel", species_query="pyton królewski", weight_grams=450)


@pytest.mark.parametrize("configured_variable", ["OPENAI_API_KEY", "OPENAI_MODEL", None])
def test_preview_without_full_configuration_returns_503(monkeypatch, configured_variable):
    if configured_variable is not None:
        monkeypatch.setenv(configured_variable, "test")

    with pytest.raises(OpenAINotConfiguredError):
        extract_animal_draft("Azazel")

    response = post("/api/v1/animals/preview", "Azazel")
    assert response.status_code == 503
    assert response.json() == {"detail": "Usługa podglądu AI nie jest skonfigurowana."}


def test_preview_returns_animal_draft_json(monkeypatch):
    mock_openai(monkeypatch, lambda _: httpx.Response(200, json=response_json(output_text(450))))

    response = post("/api/v1/animals/preview", "Azazel waży 0,45 kg.")

    assert response.status_code == 200
    assert response.json() == {"name": None, "species_query": None, "weight_grams": 450}


@pytest.mark.parametrize("status_code", [401, 429, 503])
def test_preview_hides_provider_details(monkeypatch, status_code, caplog):
    mock_openai(
        monkeypatch,
        lambda _: httpx.Response(
            status_code,
            headers={"x-request-id": "req_test_502", "x-private-header": "private-header-value"},
            json={"error": {"message": SECRET_PROVIDER_DETAIL, "code": "test_provider_code"}},
        ),
    )

    response = post("/api/v1/animals/preview", "private-animal-description")

    assert response.status_code == 502
    assert response.json() == {
        "detail": "Nie udało się teraz przeanalizować opisu. Spróbuj ponownie później."
    }
    assert SECRET_PROVIDER_DETAIL not in response.text
    records = [record for record in caplog.records if record.name == openai_extractor.__name__]
    assert len(records) == 1
    record = records[0]
    expected_type = {401: "AuthenticationError", 429: "RateLimitError", 503: "InternalServerError"}
    assert f"exception_type={expected_type[status_code]}" in record.message
    assert f"http_status={status_code}" in record.message
    assert "error_code=test_provider_code" in record.message
    assert "request_id=req_test_502" in record.message
    assert record.exc_info is None
    for private_value in (
        SECRET_PROVIDER_DETAIL, "test-key", "private-header-value", "private-animal-description",
    ):
        assert private_value not in record.message


@pytest.mark.parametrize(("content", "status"), [
    ({"type": "refusal", "refusal": "test refusal"}, "completed"),
    (output_text(-10), "completed"),
    (output_text(450), "incomplete"),
])
def test_preview_returns_502_for_unusable_output(monkeypatch, content, status):
    mock_openai(monkeypatch, lambda _: httpx.Response(200, json=response_json(content, status)))

    response = post("/api/v1/animals/preview", "Azazel")

    assert response.status_code == 502


def test_preview_returns_502_for_connection_failure(monkeypatch):
    attempts = 0

    def handler(request):
        nonlocal attempts
        attempts += 1
        raise httpx.ConnectError("offline", request=request)

    mock_openai(monkeypatch, handler)

    response = post("/api/v1/animals/preview", "Azazel")

    assert response.status_code == 502
    assert attempts == 1


def test_parse_endpoint_still_uses_local_parser():
    response = post("/api/v1/animals/parse", "Azazel waży 450 gramów.")

    assert response.status_code == 200
    assert response.json() == {"name": None, "species_query": None, "weight_grams": 450}
