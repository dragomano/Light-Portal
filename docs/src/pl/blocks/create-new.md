---
description: Krótki opis interfejsu tworzenia bloków
order: 2
---

# Dodaj wtyczkę

Aby dodać blok, wybierz jego typ w menu tworzenia bloków. Możesz [włączyć wtyczki](../plugins/manage) dodające typy bloków lub formaty treści.

W zależności od typu bloku dostępne będą różne ustawienia, rozprzestrzeniane na różne karty.

## Typy bloków

### Wbudowane typy treści

- **BBC**: Umożliwia stosowanie znaczników BBCode w treści
- **HTML**: Nieprzetworzona treść HTML
- **PHP**: Kod PHP do wykonania (tylko dla administratorów)

### Bloki oparte na wtyczkach

Bloki ze wtyczek rozszerzają funkcjonalność. Przykłady:

- **Markdown**: Włącza obsługę składni Markdown dla treści
- **ArticleList**: Wyświetla artykuły z kategorii/stron z możliwością dostosowania opcji wyświetlania
- **Kalkulator**: Interaktywny widget kalkulatora
- **Statystyki**: Statystyki forum
- **Aktualności**: Najnowsze komunikaty
- **Ankiety**: Aktywne ankiety na forum
- **Najnowsze posty**: Najnowsze wpisy na forum
- **Informacje o użytkowniku**: Dane aktualnego użytkownika
- **Kto jest online**: Lista użytkowników online

## Karta zawartości

Tutaj możesz skonfigurować:

- tytuł
- notatka
- zawartość (tylko dla niektórych bloków)

![Karta zawartości](content_tab.png)

## Karta dostępu i rozmieszczenia

Tutaj możesz skonfigurować:

- umieść
- uprawnienia
- obszary

![Karta dostępu i rozmieszczenia](access_tab.png)

## Karta wyglądu

Jeśli typ bloku to obsługuje, ustaw **Klasę CSS tytułu** i **Klasę CSS treści**, aby nadać styl nagłówkowi i treści. Obie listy zawierają style akcentowe i kontrastowe.

![Karta wyglądu](appearance_tab.png)

## Karta tuning

Tunery specyficzne dla bloku są zazwyczaj dostępne na karcie **Tuning**.

![Karta dostrajania](tuning_tab.png)

Wtyczki mogą dodawać własne dostosowania do każdej z tych sekcji, w zależności od intencji programistów.
