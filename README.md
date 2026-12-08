# Астрокалькулятор 1.3.0

Административный компонент Joomla **4.3+ / 5 / 6** и плагин Web Services. Один установочный пакет: `pkg_astrocalc-1.3.0-j4-j6.zip`.

Языки интерфейса и ответов API: русский, украинский, белорусский, английский.

## Что считает

1. **Натальная карта** по дате, времени, часовому поясу и координатам. Положения приблизительные, погрешность около одного градуса. Поле `reading` — расшифровка: общий разбор, любовь, работа и деньги, здоровье, долгий фон и связи карты. У точки есть текст знака и дом.
2. **Характер по дате рождения** — квадрат Пифагора. Сначала девять качеств от «характер, сила воли» до «память, ум», затем линии: целеустремлённость, семейность, стабильность, самооценка, достаток, талант, духовность и темперамент. Сетки и счёта цифр нет.
3. **Личный гороскоп** по транзитам на вчера, сегодня, завтра, послезавтра, неделю, месяц и год. Четыре темы: общий, любовный, работа, здоровье, у каждой оценка от 1 до 10. Текст пишется один раз на срок и хранится в `#__astrocalc_forecast`.
4. **Биоритмы**: физический цикл 23 дня, эмоциональный 28, интеллектуальный 33. Процент от −100 до 100, фаза и критический день.
5. **Таро**: карта дня и расклад из семи карт на неделю. Случайный жребий один раз на пользователя API и срок, дальше чтение из `#__astrocalc_tarot`. Необязательный `user_key` отделяет людей будущего приложения под одним токеном Joomla.

## Установка

Расширения → Установить → загрузить пакет. Скрипт включает плагин `webservices/astrocalc` и создаёт таблицы. В меню админки: Астрокалькулятор → Обзор, Инструкция, Настройки интеграции, Проверка API.

Нужны PHP 8.1+ и право `core.manage`. Внешний API требует `X-Joomla-Token` и право `core.api`. Отдельного API конфигурации нет: реклама и RuStore остаются памяткой в админке. Публичный ключ RuStore наружу не выходит.

## API

Базовый путь: `/api/index.php/v1/astrocalc/`

| Метод | Путь | Доступ |
| --- | --- | --- |
| GET, POST | `natal` | токен |
| GET, POST | `psychomatrix` | токен |
| GET, POST | `horoscope` | токен |
| GET, POST | `biorhythm` | токен |
| GET, POST | `tarot/day` | токен |
| GET, POST | `tarot/week` | токен |

Параметр `lang`: `ru` (по умолчанию), `uk`, `be`, `en`. Тело JSON или query.

```bash
curl -s -X POST "https://example.com/api/index.php/v1/astrocalc/horoscope" \
  -H "Content-Type: application/json" \
  -H "X-Joomla-Token: TOKEN" \
  -d '{"birth_date":"1990-05-17","birth_time":"14:30:00","timezone":"Europe/Moscow","latitude":55.75,"longitude":37.62,"period":"today","lang":"ru"}'
```

Ответ Joomla `JsonResponse`: полезные данные в `data`. Периоды гороскопа: `yesterday`, `today`, `tomorrow`, `day_after`, `week`, `month`, `year`. Натал: `birth_date`, `birth_time`, `timezone`, `latitude`, `longitude`. Биоритмы: `on_date` необязателен. Таро: `timezone` и необязательный `user_key` (до 64 символов, латиница, цифры и `_.:@-`).

Страница «Проверка API» вызывает те же расчёты на сервере и токен не нужен. Подробности — в пункте меню «Инструкция».

## Настройки

- Язык API по умолчанию и флаг приблизительного расчёта.
- Адрес сервера обновлений и проверка версии.
- Реклама (сеть, блок, заметка) — только хранение для будущего приложения, в самой Joomla реклама не показывается.
- RuStore: приложение, пакет, компания, товары `sku|title|price`, deeplink, публичный ключ. Ключ остаётся в админке.

Обновление пакета: [updates/astrocalc.xml](updates/astrocalc.xml).

## Сборка

```bash
python3 dev/build_i18n.py
python3 dev/write_core.py
python3 dev/write_sky.py
python3 dev/write_natal.py
python3 dev/write_tarot.py
python3 dev/write_guide.py
python3 build_package.py
```

Архив: `dist/pkg_astrocalc-1.3.0-j4-j6.zip`.

## English

Administrator component and Web Services plugin for Joomla 4.3+, 5 and 6. Install `pkg_astrocalc-1.3.0-j4-j6.zip`. Approximate natal chart with a written reading (~1°), character from willpower through memory plus the line qualities, a transit horoscope in four scored categories, biorhythms, a daily tarot card and a weekly spread. Languages: `lang=ru|uk|be|en`.

There is no configuration API. Ad and RuStore fields are an admin memo for a future app. The RuStore public key never leaves the administrator. External routes need `X-Joomla-Token`.
