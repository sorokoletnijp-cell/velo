# ВелоПрокат — проект по ООП на Laravel (вариант 19)

Учебный проект по предметной области «Прокат велосипедов»: велосипеды, клиенты и аренды.
Серверная часть написана на **PHP 8.5 + Laravel 13.46**, интерфейс — на Blade-шаблонах,
данные по умолчанию хранятся в **SQLite** (MySQL поддерживается), тесты — PHPUnit.

Структура аутентификации приведена к виду референсного проекта
[mikhalkevich/oop_laravel](https://github.com/mikhalkevich/oop_laravel):
`routes/auth.php`, контроллеры `app/Http/Controllers/Auth`, профиль, гостевой и основной
layout, компоненты Blade и формы входа/регистрации/восстановления пароля.

## Стек

| Слой | Технологии |
| --- | --- |
| Язык | PHP 8.5 (strict types, enum, readonly, типизация) |
| Фреймворк | Laravel 13.46 (MVC, Eloquent, Blade, Artisan) |
| База данных | SQLite по умолчанию, MySQL (Laragon/HeidiSQL) — опционально |
| Фронтенд | Blade + CSS + небольшой JS без сборщика (`public/css`, `public/js`) |
| Тесты | PHPUnit 12 (116 тестов, 409 проверок) |
| Пакеты | Composer (laravel/framework, phpunit, faker, pint, boost) |

## Что уже установлено на этом ПК

Установлены переносные версии инструментов и добавлены в пользовательский `PATH`:

| Инструмент | Версия | Путь |
| --- | --- | --- |
| PHP | 8.5.13 | `C:\Users\vboxuser\bin\php\php.exe` |
| Composer | 2.11.4 | `C:\Users\vboxuser\bin\composer.bat` |
| Git | 2.56.1 | `C:\Users\vboxuser\bin\git\cmd\git.exe` |
| Node.js / npm | 24.11.1 / 11.6.2 | `C:\Users\vboxuser\bin\node\` |

После изменения `PATH` откройте **новый** терминал. Проверить установку:

```powershell
php -v
composer --version
git --version
node --version
```

## Быстрый старт (SQLite, без MySQL)

1. Откройте новый терминал в папке проекта.
2. Установите PHP-зависимости (если папки `vendor` ещё нет):

```powershell
composer install
```

3. Если нет файла `.env`, создайте его и сгенерируйте ключ:

```powershell
copy .env.example .env
php artisan key:generate
```

4. Создайте файл базы SQLite (если его ещё нет) и заполните базу демо-данными:

```powershell
New-Item -ItemType File -Path database\database.sqlite -Force
php artisan migrate:fresh --seed
```

5. Запустите сервер:

```powershell
start.bat
```

Файл `start.bat` запускает встроенный сервер PHP с маршрутизатором `public/router.php`
на `http://127.0.0.1:8000/` и одновременно планировщик `php artisan schedule:work`
для ежечасной отправки писем о сроке аренды. Вручную сервер:

```powershell
cd public
php -S 127.0.0.1:8000 router.php
```

Если запускаете сервер вручную, планировщик запустите в отдельном терминале:

```powershell
php artisan schedule:work
```

Остановить сервер — `Ctrl+C`.

### Демо-доступ

| Роль | Email | Пароль | Возможности |
| --- | --- | --- | --- |
| Администратор | `admin@velorent.test` | `password` | полный доступ: каталог, клиенты, аренды, закрытие любой аренды, блокировка клиентов, управление ролями, вкладка «Сроки аренд» |
| Оператор | `operator@velorent.test` | `password` | главная роль: раздел «Пользователи», смена ролей всех, включая администраторов, и вкладка «Сроки аренд» всех пользователей; роль `operator` через форму не назначается; бизнес-данными не управляет |
| Пользователь | `user@velorent.test` | `password` | каталог, **самостоятельная аренда и отмена своей аренды**, только свои аренды и профиль; раздел «Клиенты» скрыт |

Демо-пользователь привязан к клиентскому профилю «Анна Смирнова», поэтому он может
самостоятельно арендовать и отменять свои аренды, а в разделе «Мои аренды» видит только историю Анны.

Обычный пользователь **не может**:
- видеть раздел «Клиенты» и список клиентов (страница возвращает 403, пункт меню скрыт);
- видеть чужие аренды и чужие сроки аренды — список, карточка, история велосипеда и обзор показывают только его аренды;
- создавать, редактировать и удалять велосипедов и клиентов;
- переводить велосипед на обслуживание и обратно;
- блокировать/разблокировать клиентов;
- оформлять аренду на другого клиента;
- отменять чужую аренду;
- открывать разделы «Пользователи» и «Сроки аренд».

Эти действия скрыты в интерфейсе через `@can` и дополнительно запрещены на сервере
middleware `can:manage-bikes`, `can:manage-clients`, `can:manage-rentals`, `can:manage-users`,
`can:view-rental-deadlines` и Gates `view-rental`, `cancel-rental` (чужая аренда — 403).

### Роли и управление ими

| Роль | Что может |
| --- | --- |
| `operator` | главная роль: видит список пользователей, меняет роль **любого другого пользователя, включая администраторов**, и видит вкладку «Сроки аренд» всех пользователей; не может назначить роль `operator`, не меняет свою роль и не управляет арендами |
| `admin` | операции с каталогом, клиентами и арендами, закрытие/отбор любой аренды, вкладка «Сроки аренд»; меняет роли пользователей и других администраторов; не может менять роль оператора, назначать `operator` и менять свою роль |
| `user` | каталог, самостоятельная аренда велосипеда и отмена своей аренды, только свои аренды и профиль; клиенты и чужие аренды скрыты |

- Управление ролями находится в `/admin/users` и доступно администратору и оператору.
- Роль меняется через форму в таблице пользователей: `PATCH /admin/users/{user}/role`.
- Свою роль не может изменить никто.
- Роль `operator` не назначается через интерфейс: её может задать только сидер/консоль/БД.
  Поэтому через форму нельзя создать второго оператора или повысить себя до оператора.
- Оператор может понизить администратора до `user` или снова назначить его `admin`;
  администратор не может менять роль оператора.
- Проверки: `Gate::define('manage-users' / 'update-role' / 'assign-role' / 'view-rental' / 'cancel-rental' / 'view-rental-deadlines', ...)`
  в `AppServiceProvider`, `User::isAdmin()`, `User::isOperator()`, `User::isUser()`, `User::ROLES`,
  `User::ASSIGNABLE_ROLES`.

Новый пользователь, зарегистрированный через форму регистрации, получает роль `user`
и клиентский профиль (`clients.user_id`), привязанный к этому аккаунту.

### Самостоятельная аренда пользователя

- Арендовать велосипед **для себя** может только роль `user`; администратор оформляет
  аренду на выбранного клиента, оператор не может оформлять аренды.
- В каталоге и на странице велосипеда у обычного пользователя есть кнопка **«Арендовать»**,
  а на обзоре и в разделе аренд — **«Арендовать велосипед»**.
- Форма `/rentals/create` для пользователя фиксирует клиента по его профилю:
  `client_id` из запроса игнорируется, подставить чужого клиента нельзя.
- Сервер проверяет доступность велосипеда, лимит тарифа, блокировку клиента и заряд
  электровелосипеда через `RentalService`.
- Пользователь может **отменить свою активную аренду** кнопкой «Отменить аренду»
  (`POST /rentals/{rental}/return`); администратор может закрыть/отобрать любую аренду.
  Проверка — Gate `cancel-rental` (администратор или владелец аренды). Оператор отменять
  аренды не может.
- Если у клиента достигнут лимит тарифа («Стандарт» — 2 активные аренды), новую аренду
  можно оформить только после отмены/возврата одной из активных.

### Сортировка каталога

В выпадающем списке `/bicycles` доступны варианты:

- название (А–Я / Я–А);
- ставка (сначала дешёвые / сначала дорогие);
- год выпуска (сначала новые / сначала старые);
- свободные велосипеды сначала;
- по типу, пункту проката и серийному номеру.

Сортировка реализована в `EloquentBicycleRepository::search()` и передаётся параметром `sort`.

### Сроки аренд и письма

- Вкладка **«Сроки аренд»** (`/rentals/remaining`) доступна администратору и оператору.
  Она показывает все активные аренды, клиента, email пользователя, срок возврата, статус
  и оставшееся время (`Rental::remainingLabel()`, `Rental::remainingHours()`).
- Команда `php artisan rentals:notify-remaining` отправляет каждому пользователю с активной
  арендой письмо, сколько часов и минут осталось до возврата (или на сколько просрочено).
  Письма уходят только клиентам, привязанным к аккаунту `users` через `clients.user_id`.
- Команда зарегистрирована в планировщике (`routes/console.php`) и запускается каждый час:
  `Schedule::command('rentals:notify-remaining')->hourly()`.
- `start.bat` автоматически запускает `php artisan schedule:work`; при ручном запуске сервера
  запустите планировщик отдельно.
- Проверить письма вручную:

```powershell
php artisan rentals:notify-remaining
```

- По умолчанию в `.env` стоит `MAIL_MAILER=log`: письма пишутся в
  `storage/logs/laravel.log`. Для реальной отправки настройте SMTP в `.env`
  (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`)
  и укажите реальный email в профиле пользователя.

### Демонстрационные данные

8 велосипедов трёх типов (городские, горные, электро), 4 клиента, 2 активные аренды
и 1 закрытая аренда с просрочкой. Электровелосипед Shulz E-Goa имеет заряд 12% и
недоступен для выдачи, горный Scott Aspect 970 — на обслуживании.

## Запуск с MySQL (необязательно)

Если нужен MySQL (например, Laragon/HeidiSQL):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=velorent
DB_USERNAME=root
DB_PASSWORD=
```

Создайте базу `velorent`, затем выполните `php artisan migrate:fresh --seed`.
По умолчанию проект настроен на SQLite и запускается без MySQL.

## Тесты

```powershell
php vendor/bin/phpunit
```

Ожидаемый результат: `OK (116 tests, 409 assertions)`.

Покрытие:

| Файл | Что проверяет |
| --- | --- |
| tests/Feature/AuthTest.php | вход, выход, гости, пароли |
| tests/Feature/Auth/RegistrationTest.php | регистрация и роль по умолчанию `user` |
| tests/Feature/AdminAccessTest.php | админский раздел, обычный пользователь, демо-учётки |
| tests/Feature/RolePermissionsTest.php | обычный пользователь: видит только свои аренды, отменяет свою, не отменяет чужую; клиенты и админ-раздел запрещены |
| tests/Feature/UserRoleManagementTest.php | иерархия `operator` > `admin` > `user`: оператор меняет админов, никто не назначает `operator`, свою роль менять нельзя |
| tests/Feature/ProfileTest.php | профиль, смена пароля, удаление аккаунта |
| tests/Feature/PasswordResetTest.php | восстановление пароля |
| tests/Feature/BicycleManagementTest.php | CRUD велосипедов, валидация, фото, обслуживание, права |
| tests/Feature/ClientManagementTest.php | CRUD клиентов, телефон, блокировка, удаление |
| tests/Feature/RentalFlowTest.php | выдача, лимиты, VIP-скидка, возврат, пеня, ошибки |
| tests/Feature/SelfRentalTest.php | пользователь арендует только для себя, чужого клиента подставить нельзя |
| tests/Feature/RentalDeadlinesTest.php | вкладка «Сроки аренд» для админа и оператора, запрет пользователю |
| tests/Feature/RentalReminderTest.php | ежечасная команда и письмо с оставшимися часами |
| tests/Feature/CatalogSortingTest.php | расширенные сортировки каталога |
| tests/Unit/MoneyTest.php | денежный объект-значение |
| tests/Unit/PricingTest.php | часы, скидка, пеня, декораторы |
| tests/Unit/RentalPolicyTest.php | политики тарифов, блокировка, заряд |

## Структура

```text
app/
├── Console/Commands/      SendRentalRemainingNotifications (rentals:notify-remaining)
├── Enums/                 BikeStatus, ClientTier, RentalStatus
├── Events/                RentalOpened, RentalClosed
├── Exceptions/            RentalException и наследники
├── Factories/             BikeFactory (тип -> класс)
├── Http/
│   ├── Controllers/
│   │   ├── Auth/          Breeze-контроллеры входа, регистрации, паролей, email
│   │   ├── Admin/         UserController (список пользователей и смена ролей: админ/оператор)
│   │   ├── BaseController.php, ProfileController.php, DashboardController.php
│   │   └── BicycleController, ClientController, RentalController
│   └── Requests/          FormRequest: Bike, Client, Rental, Auth/Login, ProfileUpdate
├── Listeners/             журналирование событий аренды
├── Models/                Bicycle (abstract), CityBike, MountainBike, EBike, Client, Rental, User
│   └── Concerns/          HasAvailability (типаж состояния)
├── Notifications/         RentalRemainingNotification (письмо о сроке аренды)
├── Observers/             BicycleObserver, RentalObserver
├── Policies/              RentalPolicyInterface, StandardPolicy, VipPolicy, PolicyFactory
├── Pricing/               PriceCalculatorInterface, декораторы Base/Discount/LateFee
├── Providers/             привязки интерфейсов, Gate, Route::bind, наблюдатели
├── Repositories/          BicycleRepositoryInterface, EloquentBicycleRepository
├── Rules/                 UniqueBikeSerial
├── Services/              RentalService, PhotoUploader
├── Support/               Money, RentalPrice, RentalDecision, RussianPlural
└── View/Components/       AppLayout, GuestLayout (Blade-компоненты)
config/                    конфигурация Laravel
database/
├── migrations/            users+role, city_bikes, mountain_bikes, ebikes, clients+user_id, rentals
├── factories/             CityBike, MountainBike, EBike, Client, User
└── seeders/               DatabaseSeeder, UserSeeder, DemoSeeder
lang/ru/                   русские переводы auth, passwords, validation
resources/views/
├── layouts/               app, guest, navigation
├── components/            компоненты Breeze (кнопки, поля, модальные окна и т.д.)
├── auth/                  login, register, forgot-password, reset-password, confirm-password, verify-email
├── profile/               edit + partials
├── admin/users/           список пользователей и смена ролей
├── bicycles/, clients/, rentals/ (в т.ч. remaining), dashboard, welcome
routes/web.php             маршруты приложения
routes/auth.php            Breeze-маршруты аутентификации
routes/console.php         планировщик ежечасных писем
public/css/app.css         стили
public/js/app.js           динамические поля типа, предпросмотр стоимости, подтверждения
public/router.php          маршрутизатор встроенного сервера PHP
start.bat                  запуск сервера и планировщика
tests/                     PHPUnit: Unit + Feature
```

## ООП в PHP: что где используется

| Тема из теории | Реализация |
| --- | --- |
| Классы, свойства, методы, инкапсуляция | Eloquent-модели, `$fillable`, `casts()`, приватные зависимости сервисов |
| Наследование и полиморфизм | `Bicycle` (abstract) → `CityBike`, `MountainBike`, `EBike`; полиморфная связь `rentable` (morphTo/morphMany) |
| Абстрактные классы и методы | `Bicycle`, `AbstractRentalPolicy`, шаблонный метод `evaluate()` |
| Интерфейсы | `RentalPolicyInterface`, `PriceCalculatorInterface`, `BicycleRepositoryInterface` |
| Типажи | `HasAvailability` (переходы статусов), `HasFactory`, `SerializesModels` |
| Магические методы | `__toString()` у Bicycle/Client/Rental, `__invoke()` и `__debugInfo()` у Money |
| Статические методы и константы | `BikeFactory::create()`, `LateFeeDecorator::LATE_MULTIPLIER`, enum-константы |
| Исключения | `RentalException` и наследники; в контроллерах превращаются в понятные сообщения |
| Пространства имён и Composer | PSR-4 `App\`, `Database\`, `Tests\`; автозагрузка Composer |
| Спецификаторы доступа, final, readonly | `final class Money`, `readonly`-свойства, конструкторы с продвижением свойств |

## Laravel: что где используется

| Раздел теории | Реализация |
| --- | --- |
| Маршрутизация | `routes/web.php`, `routes/auth.php`, ресурсные маршруты, `Route::bind('bicycle', ...)` |
| Контроллеры | `BicycleController`, `ClientController`, `RentalController`, `DashboardController`, `ProfileController`, `Auth\*` |
| Представления | Blade: `layouts/app.blade.php`, `layouts/guest.blade.php`, `layouts/navigation.blade.php`, компоненты, формы и карточки |
| База данных и миграции | миграции `city_bikes`, `mountain_bikes`, `ebikes`, `clients` (+`user_id`), `rentals`, роль пользователя |
| Модели и связи | `morphTo`, `morphMany`, `hasMany/belongsTo`, `withCount('activeRentals')`, локальные scope `active()` и `overdue()` |
| Загрузка данных | `DatabaseSeeder`, `UserSeeder`, `DemoSeeder` |
| События моделей | `BicycleObserver`, `RentalObserver` |
| События и слушатели | `RentalOpened` / `RentalClosed` → `LogRentalOpened` / `LogRentalClosed` |
| Middleware | `auth` на рабочих маршрутах, `guest` для входа/регистрации, `can:manage-users` для админ-раздела |
| Авторизация | `Gate::define('manage-bikes' / 'manage-clients' / 'manage-rentals' / 'manage-users' / 'update-role' / 'assign-role' / 'view-rental' / 'cancel-rental' / 'view-rental-deadlines', ...)`, middleware `can:*`, `@can`, роли `admin`/`operator`/`user` и привязка `User` ↔ `Client` |
| Планировщик и уведомления | `routes/console.php`, `app/Console/Commands`, `RentalRemainingNotification`, `Rental::remainingLabel()`, `php artisan schedule:work` |
| Аутентификация | Breeze-структура: `routes/auth.php`, `Auth\*`, сессии, восстановление пароля, подтверждение email |
| Запросы и ответы | FormRequest (валидация, сообщения), редиректы и flash-сообщения |
| Провайдеры и DI | `AppServiceProvider`: привязки репозитория и калькулятора, singleton, Gate |
| Внедрение зависимостей | конструкторы контроллеров, `RentalService`, `PolicyFactory` |
| Загрузка изображений | `PhotoUploader`, диск `bikes` (`public/bikes`), правило `image|mimes|max` |
| Artisan и Composer | `php artisan migrate`, `seed`, `route:list`; зависимости через Composer |

## Шаблоны проектирования

| Шаблон | Где |
| --- | --- |
| Factory Method / Factory | `BikeFactory`, `PolicyFactory` |
| Strategy | `RentalPolicyInterface`, `PriceCalculatorInterface` |
| Decorator | `DiscountDecorator` и `LateFeeDecorator` поверх `BaseRentCalculator` |
| Repository | `BicycleRepositoryInterface` / `EloquentBicycleRepository` |
| Observer | наблюдатели Eloquent, события и слушатели |
| Template Method | `AbstractRentalPolicy::evaluate()` вызывает абстрактные `maxActive()` и `discount()` |
| State | `BikeStatus` + типаж `HasAvailability` |
| Singleton | привязки `singleton()` в `AppServiceProvider` |
| Facade | фасады Laravel (`DB`, `Auth`, `Storage`, `Log`) |
| Builder | построитель запросов Eloquent, `when()`, локальные scope |

## SOLID

- **SRP** — домен, валидация, HTTP, хранение и представление разделены по слоям.
- **OCP** — новый тип велосипеда добавляется классом и строкой в `BikeFactory`, новый тариф — политикой.
- **LSP** — наследники `Bicycle` взаимозаменяемы в полиморфной связи.
- **ISP** — узкие интерфейсы политик, цен и репозитория.
- **DIP** — сервисы зависят от интерфейсов, привязки в провайдере.

## Правила предметной области

| Правило | Где проверяется |
| --- | --- |
| Велосипед не выдаётся дважды | `RentalService::issue()` (блокировка строки и активные аренды), `RentalPolicy` |
| Лимит: «Стандарт» — 2, VIP — 4 | `StandardPolicy`, `VipPolicy` |
| VIP-скидка 10% | `VipPolicy` → поле `discount` аренды |
| Заблокированный клиент не получает велосипед | `AbstractRentalPolicy::evaluate()` |
| Электровелосипед с зарядом ниже 20% не выдаётся | `EBike::technicalUnavailableReason()` |
| Велосипед на обслуживании недоступен | `HasAvailability` |
| Стоимость: часы × ставка, минимум 1 час | `BaseRentCalculator`, `Rental::billableHours()` |
| Просрочка: пеня 1,5 ставки за каждый начатый час | `LateFeeDecorator`, `Rental::lateHours()` |
| Нельзя вернуть закрытую аренду | `RentalService::returnItem()` |
| Нельзя удалить велосипед/клиента с активной арендой | контроллеры + проверка связанных аренд |
| Серийный номер уникален среди всех типов | `UniqueBikeSerial` |
| Инварианты полей: год 1990…2026, ставка ≥ 100 ₽/час, телефон ≥ 10 цифр | FormRequest + доменные проверки |

## Маршруты

| Метод | Путь | Действие |
| --- | --- | --- |
| GET | `/` | приветственная страница или редирект на обзор |
| GET/POST | `/login` | форма и аутентификация |
| GET/POST | `/register` | регистрация обычного пользователя |
| GET/POST | `/forgot-password` | запрос ссылки для сброса пароля |
| GET/POST | `/reset-password/{token}` | сброс пароля |
| POST | `/logout` | выход |
| GET | `/dashboard` | сводка |
| GET | `/profile`, POST/PATCH/DELETE | профиль, смена данных, удаление аккаунта |
| GET | `/bicycles` | каталог, фильтры `type`, `q`, расширенная сортировка `sort` (всем авторизованным) |
| GET/POST | `/bicycles/create`, `/bicycles` | форма и создание (только админ) |
| GET | `/bicycles/{bicycle}` | просмотр (всем авторизованным) |
| GET/PUT/DELETE | `/bicycles/{bicycle}/edit`, `/bicycles/{bicycle}` | изменение, удаление (только админ) |
| POST | `/bicycles/{bicycle}/maintenance` | перевод на обслуживание и обратно (только админ) |
| GET | `/clients` | список клиентов (только админ; пользователю — 403) |
| GET/POST | `/clients/create`, `/clients` | форма и создание клиентов (только админ) |
| GET/PUT/DELETE | `/clients/{client}/edit`, `/clients/{client}` | изменение, удаление (только админ) |
| POST | `/clients/{client}/toggle-block` | блокировка/разблокировка (только админ) |
| GET | `/rentals` | список аренд: админу — все, пользователю — только свои |
| GET/POST | `/rentals/create`, `/rentals` | оформление аренды: админ выбирает клиента, пользователь (только роль `user`) арендует на себя |
| GET | `/rentals/remaining` | сроки всех активных аренд (администратор и оператор) |
| GET | `/rentals/{rental}` | карточка аренды: админу — любая, пользователю — только своя (иначе 403) |
| POST | `/rentals/{rental}/return` | отмена/закрытие аренды: админ — любую, пользователь — только свою |
| GET | `/admin/users` | список пользователей и смена ролей (администратор и оператор) |
| PATCH | `/admin/users/{user}/role` | изменить роль пользователя (по правилам иерархии ролей) |

## Скриншоты

![Каталог](docs/screenshots/catalog.png)
![Клиенты](docs/screenshots/clients.png)
![Аренды](docs/screenshots/rentals.png)
![Форма велосипеда](docs/screenshots/bicycle_form.png)

Полный отчёт: [docs/Отчет_ВелоПрокат_Laravel.docx](docs/Отчет_ВелоПрокат_Laravel.docx).

## Устранение неполадок

| Симптом | Что делать |
| --- | --- |
| `php` не найден | откройте новый терминал; PHP лежит в `C:\Users\vboxuser\bin\php\php.exe` |
| `Database file does not exist` | создайте `database\database.sqlite` и выполните `php artisan migrate:fresh --seed` |
| `SQLSTATE[HY000] [1045] Access denied` | выбран MySQL: проверьте `DB_USERNAME`/`DB_PASSWORD` в `.env` |
| `419 Page Expired` | проверьте `APP_KEY`, `SESSION_DRIVER` и наличие `@csrf` в формах |
| Порт 8000 занят | `php -S 127.0.0.1:8001 router.php` из папки `public` |
| Фото не открывается | файлы лежат в `public/bikes`; проверьте права на запись и `APP_URL` |
| Нужно сбросить базу | `php artisan migrate:fresh --seed` |
| Не обновляются стили/шаблоны | `php artisan view:clear` и обновите страницу (`Ctrl+F5`) |
