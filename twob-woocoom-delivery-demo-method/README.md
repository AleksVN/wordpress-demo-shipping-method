# TWOB WooCommerce Delivery Demo Method

Демонстраційний WooCommerce-плагін у стилі ООП. Модуль додає власний метод доставки, сторінку налаштувань, checkout-перевірки, збереження даних у замовленні, REST API для оновлення статусу доставки та логування.

## Можливості

- Власний метод доставки WooCommerce: `TWOB Delivery Demo Method`.
- Додавання методу доставки через стандартні зони доставки WooCommerce.
- Сторінка налаштувань: `WooCommerce → TWOB Delivery`.
- Автоматична генерація API-токена при активації плагіна.
- Можливість регенерувати токен з адмінки.
- REST endpoint для зовнішньої служби доставки:
  - `POST /wp-json/twob/v1/delivery/update`
- Перевірка доступу через заголовок:
  - `X-TWOB-TOKEN`
- Checkout nonce validation:
  - класичний checkout через hidden nonce;
  - WooCommerce Blocks через Store API nonce, який обробляє WooCommerce.
- Збереження delivery-даних у meta замовлення:
  - `_twob_delivery_status`
  - `_twob_tracking_number`
  - `_twob_estimated_delivery`
  - `_twob_last_event_id`
- Додавання примітки до замовлення після API-оновлення.
- Якщо доставка має статус `delivered`, замовлення переводиться у статус `completed`.
- Логування через WooCommerce Logger.
- Sanitization / escaping / nonce / capability checks.
- Без змін ядра WordPress або WooCommerce.

## Встановлення

1. Встановити та активувати WooCommerce.
2. Завантажити архів плагіна через:
   - `Плагіни → Додати новий → Завантажити плагін`
   - або розпакувати папку в `wp-content/plugins/`.
3. Активувати плагін `TWOB WooCommerce Delivery Demo Method`.
4. Перейти в `WooCommerce → TWOB Delivery`.
5. Перевірити, що API Token згенерований.
6. Перейти в `WooCommerce → Налаштування → Доставка → Зони доставки`.
7. Відкрити потрібну зону доставки.
8. Натиснути `Додати спосіб доставки`.
9. Обрати `TWOB Delivery Demo Method`.
10. Налаштувати назву та вартість доставки.

## Де побачити метод доставки на фронті

Метод доставки не з'являється автоматично одразу після активації плагіна. Його потрібно додати до конкретної shipping zone.

Шлях:

```text
WooCommerce → Налаштування → Доставка → Зони доставки → Додати спосіб доставки
```

Після цього на checkout з'явиться метод:

```text
TWOB Courier
```

або інша назва, якщо її змінено в налаштуваннях shipping method.

## Налаштування плагіна

Сторінка:

```text
WooCommerce → TWOB Delivery
```

На сторінці доступні:

- увімкнення/вимкнення інтеграції;
- Delivery API URL;
- API Token;
- кнопка регенерації токена;
- debug log.

API Token генерується плагіном. Його потрібно передати зовнішній службі доставки. Ця служба має надсилати токен у заголовку `X-TWOB-TOKEN`.

## REST API доставки

Endpoint:

```http
POST /wp-json/twob/v1/delivery/update
```

Headers:

```http
Content-Type: application/json
X-TWOB-TOKEN: YOUR_TOKEN_FROM_ADMIN
```

Body:

```json
{
  "event_id": "evt_1001",
  "order_id": 123,
  "delivery_status": "in_transit",
  "tracking_number": "TWOB-590001",
  "estimated_delivery": "2026-06-10"
}
```

## Дозволені delivery_status

```text
created
in_transit
delivered
failed
cancelled
```

Якщо передати інший статус, API поверне помилку `422`.

## Що робить API

Коли зовнішня система викликає endpoint:

```text
POST /wp-json/twob/v1/delivery/update
```

плагін:

1. Перевіряє `X-TWOB-TOKEN`.
2. Читає JSON payload.
3. Валідує `order_id` і `delivery_status`.
4. Перевіряє, чи існує замовлення.
5. Зберігає delivery-дані в meta замовлення.
6. Додає order note.
7. Логує подію.
8. Якщо `delivery_status = delivered`, викликає:

```php
$order->update_status('completed');
```

Це важливо: модуль не змінює статус напряму в базі даних. Він використовує стандартний WooCommerce API, щоб WooCommerce міг виконати свої хуки, переходи статусів і пов'язану логіку.

## Idempotency

Поле `event_id` потрібне, щоб не обробити одну й ту саму подію двічі.

Якщо той самий `event_id` уже був записаний у замовлення, плагін поверне успішну відповідь із:

```json
{
  "duplicate": true
}
```

Це корисно, бо зовнішні webhook-системи часто повторюють запит, якщо не отримали відповідь з першого разу.

## Приклад тесту через Postman

Method:

```text
POST
```

URL:

```text
http://example.local/wp-json/twob/v1/delivery/update
```

Headers:

```text
Content-Type: application/json
X-TWOB-TOKEN: токен_з_адмінки
```

Body:

```json
{
  "event_id": "evt_test_001",
  "order_id": 123,
  "delivery_status": "in_transit",
  "tracking_number": "TWOB-590001",
  "estimated_delivery": "2026-06-10"
}
```

 Можливий наступний запит, який завершує:

```json
{
  "event_id": "evt_test_002",
  "order_id": 233,
  "delivery_status": "delivered",
  "estimated_delivery": "2026-06-10"
}
```

## Де зберігаються meta-дані

Якщо HPOS вимкнений, WooCommerce зберігає order meta в:

```text
wp_postmeta
```

Якщо HPOS увімкнений, WooCommerce зберігає order meta в:

```text
wp_wc_orders_meta
```

Код плагіна не працює напряму з таблицями. Він використовує:

```php
$order->update_meta_data();
$order->save();
```

Тому WooCommerce сам вирішує, куди записувати дані.

## Логування

Логи можна дивитися тут:

```text
WooCommerce → Статус → Логи
```

Джерело логу:

```text
twob-woocoom-delivery-demo-method
```

Логуються:

- успішні delivery update події;
- некоректний JSON;
- відсутній `order_id`;
- неправильний `delivery_status`;
- неіснуюче замовлення;
- дублікати `event_id`.

## Безпека

У плагіні використано:

- `current_user_can('manage_woocommerce')` для доступу до адмін-сторінки;
- `settings_fields()` для nonce на сторінці налаштувань;
- `check_admin_referer()` для регенерації токена;
- `sanitize_text_field()`, `sanitize_key()`, `absint()` для очищення даних;
- `esc_html__()`, `esc_attr()`, `esc_url()` для безпечного виводу;
- `hash_equals()` для порівняння API-токена;
- `permission_callback` для REST API endpoint.


## Основні файли

```text
twob-woocoom-delivery-demo-method.php
includes/class-twob-wcd-plugin.php
includes/class-twob-wcd-settings-page.php
includes/class-twob-wcd-shipping-method.php
includes/class-twob-wcd-checkout.php
includes/class-twob-wcd-webhook-controller.php
includes/class-twob-wcd-logger.php
```
