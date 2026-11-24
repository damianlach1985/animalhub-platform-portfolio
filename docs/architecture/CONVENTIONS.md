### Konwencja nazewnictwa portów i adapterów

W AnimalHub stosujemy następujące zasady:

- **Port** — interfejs nazwany zgodnie z odpowiedzialnością, bez sufiksu `Interface`.
- **Adapter** — klasa implementująca port, której nazwa wskazuje technologię lub sposób realizacji.
- Nazwa adaptera powinna jednoznacznie wskazywać, jaki port implementuje.

Przykłady:

| Port | Adapter |
|---|---|
| `AnimalRepository` | `DoctrineAnimalRepository` |
| `AnimalIdGenerator` | `SymfonyAnimalIdGenerator` |
| `EmailSender` | `SymfonyMailerEmailSender` |
| `PaymentGateway` | `StripePaymentGateway` |

Porty nie zawierają zależności od frameworków ani implementacji infrastrukturalnych.

Adaptery implementują porty i mogą korzystać z technologii takich jak Doctrine, Symfony, Redis czy zewnętrzne API.

Konwencja obowiązuje w całym projekcie AnimalHub.