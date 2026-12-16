from animal_draft import parse_animal_draft
from openai_extractor import extract_animal_draft


def main() -> None:
    cases = [
        ("Azazel waży 450 gramów.", 450),
        ("Waga Azazela to 450 g.", 450),
        ("Azazel waży 0,45 kg.", 450),
        ("Azazel to samiec pytona królewskiego.", None),
    ]

    parser_score = 0
    openai_score = 0

    for text, expected in cases:
        parser_weight = parse_animal_draft(text).weight_grams
        openai_weight = extract_animal_draft(text).weight_grams

        parser_score += int(parser_weight == expected)
        openai_score += int(openai_weight == expected)
        print(f"{text} → oczekiwano: {expected}, parser: {parser_weight}, "
              f"OpenAI: {openai_weight}")

    print(f"\nParser: {parser_score}/{len(cases)}")
    print(f"OpenAI: {openai_score}/{len(cases)}")


    draft_cases = [
        ("Azazel to samiec pytona królewskiego i waży 0,45 kg.", ("Azazel", "pyton królewski", 450)),
        ("To gekon lamparci.", (None, "gekon lamparci", None)),
        ("450 g.", (None, None, 450)),
    ]
    draft_score = 0

    for text, expected in draft_cases:
        draft = extract_animal_draft(text)
        result = (draft.name, draft.species_query.casefold() if draft.species_query else None, draft.weight_grams)
        draft_score += int(result == expected)
        print(f"{text} → oczekiwano: {expected}, OpenAI: {result}")

    print(f"OpenAI (pełny podgląd): {draft_score}/{len(draft_cases)}")


if __name__ == "__main__":
    main()
