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


if __name__ == "__main__":
    main()
