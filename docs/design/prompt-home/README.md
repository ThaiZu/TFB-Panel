# Panel jako jedno pole pytania — cztery koncepcje

Makiety koncepcyjne ekranu startowego dla franczyzobiorcy. U góry pasek liczb,
u dołu pole pytania, a pomiędzy nimi odpowiedź, która schodzi z góry. Odpowiedź
jest przede wszystkim obrazem: wykres, oś dnia, pasek stanu, gotowy formularz.
Tekst tylko nazywa to, co widać. Zasady wspólne Panelu są w
[design systemie](../../design-system/README.md).

Otwórz `index.html`, potem jedną z czterech makiet. To propozycje do oceny, nie
wdrożone warianty. Dane są fikcyjne i wspólne dla wariantów, bez połączeń z API.
Treść makiet jest po francusku, bo pytania franczyzobiorcy są częścią koncepcji.

## Forma

Jasne tło i kolory Panelu (bordo `#8d1d2c`, krem `#f6e7ce`, tło `#faf7f2`,
Vank na liczby, Gotham na tekst). Futurystyczny jest układ, nie paleta:
filety jednego piksela zamiast ramek, duże liczby Vank, rozstrzelone wersaliki
jako mikropodpisy, dużo pustego miejsca, pole pytania przyklejone do dołu ekranu,
odpowiedź wjeżdżająca z góry, cienka linia przebiegająca w czasie oczekiwania.
Wykresy są z samych aplów i prostokątów o zaokrąglonych rogach — bez kreskowania,
bez kół, bez pastylek i kropek.

## Pasek operacyjny

Pięć równych pól na pełnej szerokości, rozdzielonych filetami, ten sam w każdym
wariancie i przyklejony do góry przy przewijaniu: obrót dnia, tygodnia i miesiąca,
miejsce w sieci, liczba zadań do zrobienia. Nic więcej.

## Trzy rodziny pytań

Przykłady właściciela wyznaczają trzy formy odpowiedzi:

| Pytanie | Odpowiedź |
| --- | --- |
| « Fais-moi les factures du mois » | Kwoty klientów jako paski, pod nimi formularz do zatwierdzenia. |
| « Donne-moi les chiffres de… » | Słupki tydzień do tygodnia i pasmo godzinowe. |
| « Où est-ce que j'en suis avec… » | Pasek 23 zamówień w stanach i oś jutrzejszego dnia. |

Przygotowane są też: porównanie z siecią (paski i przebieg miejsca przez pół roku),
produkty i marża, lista zadań. Inne pytanie trafia na odpowiedź o obrocie.

## Cztery koncepcje

1. **Le fil** (`variant-1.html`) — odpowiedzi układają się nad polem pytania,
   ostatnia tuż nad nim. Najprostsze do zrozumienia.
2. **Plein écran** (`variant-2.html`) — jedna odpowiedź naraz, na całą przestrzeń
   między paskiem a polem. Najlepsze dla szerokiego wykresu.
3. **Le mur** (`variant-3.html`) — każda odpowiedź zostaje kafelkiem, który
   franczyzobiorca przypina. Jego ekran startowy to zbiór jego własnych pytań.
4. **L'atelier** (`variant-4.html`) — pytania po lewej, odpowiedź po prawej,
   formularz wypełnia się i zatwierdza bez zmiany ekranu.

## Weryfikacja

Chromium, 1920 × 1080 i 1180 px, bez błędów w konsoli. Sprawdzone automatycznie:
żadna odpowiedź (sześć pytań × trzy przewijane warianty × dwie szerokości) nie
wchodzi pod przyklejone pole pytania, a pasek liczb zostaje u góry przy przewijaniu.
Nie sprawdzano na danych produkcyjnych ani w powłoce Panelu — makiety są
samodzielnymi plikami i korzystają tylko z czcionek repozytorium.
