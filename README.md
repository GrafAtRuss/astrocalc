# Астрокалькулятор 1.1.0

Административный компонент Joomla **4.3+ / 5 / 6** и плагин Web Services. Один установочный пакет: `pkg_astrocalc-1.1.0-j4-j6.zip`.

Языки интерфейса и ответов API: русский, украинский, белорусский, английский.

## Что считает

1. **Натальная карта** по дате, времени, часовому поясу и координатам. Положения Солнца, Луны, Меркурия, Венеры, Марса, Юпитера, Сатурна, Урана, Нептуна, Плутона и асцендента — по средним элементам, погрешность около одного градуса. Это не Swiss Ephemeris. В ответе есть пометка на выбранном языке.
2. **Характер по дате рождения** — квадрат Пифагора / психоматрица. В поле `character` только связный текст, без сетки, линий и ячеек. Счётчики остаются в JSON (`qualities`, `working_numbers`) для приложения.
3. **Личный гороскоп** по солнечному знаку на вчера, сегодня, завтра, послезавтра, неделю, месяц и год. Это текст знака, а не расчёт транзитов.

## Установка

Расширения → Установить → загрузить пакет. Скрипт включает плагин `webservices/astrocalc`. В меню админки: Астрокалькулятор → Обзор, Настройки интеграции, Проверка API.

Нужны PHP 8.1+ и право `core.manage`. Внешний API требует токен пользователя (`X-Joomla-Token`) и право `core.api`. Конфигурация приложения (`appconfig`) публичная и **не** отдаёт публичный ключ RuStore.

## API

Базовый путь: `/api/index.php/v1/astrocalc/`

| Метод | Путь | Доступ |
| --- | --- | --- |
| GET, POST | `natal` | токен |
| GET, POST | `psychomatrix` | токен |
| GET, POST | `horoscope` | токен |
| GET, POST | `appconfig` | публично |

Параметр `lang`: `ru` (по умолчанию), `uk`, `be`, `en`. Тело JSON или query.

```bash
curl -s -X POST "https://example.com/api/index.php/v1/astrocalc/horoscope" \
  -H "Content-Type: application/json" \
  -H "X-Joomla-Token: TOKEN" \
  -d '{"birth_date":"1990-05-17","period":"week","lang":"ru"}'
```

Ответ Joomla `JsonResponse`: полезные данные в `data`. Периоды гороскопа: `yesterday`, `today`, `tomorrow`, `day_after`, `week`, `month`, `year`. Натал: `birth_date`, `birth_time`, `timezone`, `latitude`, `longitude`.

Страница «Проверка API» вызывает те же расчёты на сервере и токен не нужен.

## Настройки

- Язык API по умолчанию и флаг приблизительного расчёта.
- Адрес сервера обновлений и проверка версии.
- Реклама (сеть, блок, заметка) — только хранение для будущего приложения, в самой Joomla реклама не показывается.
- RuStore: приложение, пакет, компания, товары `sku|title|price`, deeplink, публичный ключ. Ключ остаётся в админке. В `appconfig` есть `public_key_set`.

Обновление пакета: [updates/astrocalc.xml](updates/astrocalc.xml). Версия пакета видна в менеджере расширений и на обзоре компонента.

## Сборка

```bash
python3 dev/build_i18n.py
python3 build_package.py
```

Архив: `dist/pkg_astrocalc-1.1.0-j4-j6.zip`.

## English

Administrator component and Web Services plugin for Joomla 4.3+, 5 and 6. Install `pkg_astrocalc-1.1.0-j4-j6.zip`. It calculates an approximate natal chart (~1°, not Swiss Ephemeris), a Pythagorean character description as prose, and a sun-sign horoscope for yesterday, today, tomorrow, the day after tomorrow, a week, a month and a year. Languages: Russian, Ukrainian, Belarusian, English (`lang=ru|uk|be|en`).

Settings cover the update server, ad-network placeholders and RuStore sales metadata for a future app. The RuStore public key is never returned by the API. External calculation routes need `X-Joomla-Token`. `GET/POST /api/index.php/v1/astrocalc/appconfig` is public.
