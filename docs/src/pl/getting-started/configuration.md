---
description: Krótkie podsumowanie dostępnych ustawień portalu
order: 3
outline: [ 2, 3 ]
---

# Ustawienia portalu

Użyj szybkiego dostępu przez element w głównym menu forum lub odpowiedniej sekcji w panelu administratora, aby otworzyć ustawienia portalu.

Nie opiszemy szczegółowo każdego z dostępnych ustawień, wymienimy tylko te najważniejsze.

## Ustawienia ogólne

W tej sekcji można w pełni dostosować stronę główną portalu, włączyć tryb autonomiczny oraz zmienić uprawnienia użytkowników dotyczące dostępu do elementów portalu.

### Ustawienia strony głównej i artykułów {#settings-for-the-front-page-and-articles}

Aby zmienić zawartość strony głównej portalu, wybierz odpowiedni tryb „strona główna portalu”:

- Wyłącz
- Określona strona (tylko wybrana strona będzie wyświetlana)
- Wszystkie strony z wybranych kategorii
- Wybrane strony
- Wszystkie wątki z wybranych działów
- Wybrane wątki
- Wybrane działy

### Tryb autonomiczny

W tym trybie możesz określić własną stronę główną i usunąć niepotrzebne elementy z menu głównego (listy użytkowników, kalendarza itp.). Na przykład zobacz `portal.php` w katalogu głównym forum.

### Uprawnienia

Określ, kto może uzyskiwać dostęp do bloków i stron portalu i jakie czynności mogą wykonywać te osoby.

## Strony i bloki

W tej sekcji można zmienić ogólne ustawienia stron i bloków używanych zarówno podczas ich tworzenia, jak i wyświetlania.

## Panele

W tej sekcji możesz zmienić niektóre ustawienia istniejących paneli portalowych i dostosować kierunek bloków w tych panelach.

![Panele portalu](panels.png)

## Inne

W tej sekcji możesz zmienić różne ustawienia pomocnicze portalu, które mogą być przydatne dla twórców szablonów i wtyczek.

### Tryb kompatybilności

- Zmień parametr `action`, aby używać Light Portal razem z podobnymi modyfikacjami. Strona główna otworzy się pod podanym adresem.
- Podobnie jak w przypadku `action`, zmień parametr `page`, aby strony portalu otwierały się pod innymi adresami URL.

### Konserwacja

- Tygodniowa optymalizacja tabel portalu, włącz tę opcję, aby raz w tygodniu wiersze z pustymi wartościami w tabelach portalu w bazie danych zostały usunięte i tabele zostaną zoptymalizowane.
