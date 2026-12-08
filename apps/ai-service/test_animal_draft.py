import pytest
from pydantic import ValidationError

from animal_draft import AnimalDraft, parse_animal_draft


def test_accepts_positive_weight():
    draft = AnimalDraft(name="Azazel", weight_grams=450)

    assert draft.weight_grams == 450


def test_allows_missing_weight():
    draft = AnimalDraft(name="Azazel")

    assert draft.weight_grams is None


def test_rejects_negative_weight():
    with pytest.raises(ValidationError):
        AnimalDraft(name="Azazel", weight_grams=-450)


def test_extracts_weight_from_text():
    draft = parse_animal_draft("Azazel waży 450 gramów.")

    assert draft.weight_grams == 450


def test_leaves_weight_empty_when_text_has_no_weight():
    draft = parse_animal_draft("Dodaj pytona królewskiego o imieniu Azazel.")

    assert draft.weight_grams is None