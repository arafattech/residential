# Residential backend (Laravel 12, PHP 8.2)

API (`/api/v1/*`, read by the Next.js site in `../frontend`), admin panel (`/admin`) and CRM for the Shanta site.

It does the same work, the same way, as `../backend-old` (Filament). Differences: **there is no Filament**. The admin is plain Laravel
(controllers, Blade views, one CSS file, a few small JS files, no build step) and anything that does the same job lives in ONE place.
Database, models, API controllers, console commands, migrations and seeders are unchanged, so both backends can use the same MySQL database.

## Run it

```bash
composer install
cp .env.example .env && php artisan key:generate     # then set DB_*, ADMIN_EMAIL, ADMIN_PASSWORD, FRONTEND_URL, REVALIDATE_SECRET
php artisan migrate --seed                           # tables, 5 roles, first admin user from ADMIN_*
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

- Admin: http://localhost:8000/admin (login = `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env`)
- API: http://localhost:8000/api/v1/ping
- Tests: `php artisan test` (sqlite in memory, no MySQL or Redis needed). Importers and the rest of the setup (`shanta:import`, `forms:install` ...) are the same as in the root `README.md`.
- No `npm install` is needed for the admin. Its files are `public/admin-ui/admin.css` and `public/admin-ui/js/*.js`
  (the folder is not called `public/admin` because that would hide the `/admin` route on PHP's built-in server).

Roles: Super Admin, Admin, Content Editor, Sales Manager, Sales Agent. What each role may open is set per resource (`$roles`).

## Where things live (one place per job)

| Job | The one place |
|---|---|
| Menu, routes of every resource | `app/Admin/Registry.php` (finds every `app/Admin/Resources/*Resource.php`; nothing else to register) |
| List, create, edit, save, delete, bulk delete, switches, drag order | `app/Admin/Http/Controllers/ResourceController.php` |
| What a resource has (columns, filters, fields, roles) | one class per resource in `app/Admin/Resources/` (only describes, does no work) |
| Form value <-> stored value, validation rules, defaults | `app/Admin/Form/Schema.php` |
| Field types (text, select, rich, image, repeater, builder ...) | `app/Admin/Form/Field.php` + `resources/views/admin/form/types/*.blade.php` |
| Toast wording ("saved", "deleted", "N deleted" ...) and dialog texts | `lang/en/admin.php`, sent by `app/Admin/Support/Toast.php` |
| Delete button | `resources/views/components/admin/delete.blade.php` (`<x-admin.delete>`) |
| Confirm dialog (any "are you sure") | one `<dialog>` in `resources/views/admin/layouts/app.blade.php`, opened by `data-confirm*` attributes (`public/admin-ui/js/core.js`) |
| Uploads (image, images, video, file) | `UploadController` + `app/Admin/Support/Files.php`, the form only keeps the stored path |
| Slugs and keys made from a title | `SlugController` (`/admin/slug`) |
| Texts that follow other fields while typing (notes, previews) | `ResourceController::live()` |
| Bell notifications | `app/Notifications/AdminNotice.php` (Laravel database notifications) + `NotificationController` |
| Who may do what | `Resource::canAccess/canCreate/canEdit/canDelete` (403 on a page = back to the dashboard with a toast, `bootstrap/app.php`) |
| Site settings page | `SiteSettingsController` |

Messages never get written inside a resource. A resource that needs a special message calls `Toast::success/warning/danger/info()`.

## Add a resource (one file)

```php
// app/Admin/Resources/LocationResource.php
class LocationResource extends Resource
{
    protected string $model = Location::class;
    protected string $icon = 'map-pin';          // an icon from resources/views/admin/partials/icons.blade.php
    protected string $group = 'Website';         // menu group: CRM, Website, Careers, System
    protected int $sort = 60;                    // place in the group

    public function columns(): array
    {
        return [Column::text('name')->searchable()->bold(), Column::text('slug')->searchable()];
    }

    public function fields(): array
    {
        return [Field::text('name')->required()->max(80)->slugTarget(), Field::slug(80), Field::number('sort_order')->default(0)];
    }
}
```

That gives `/admin/locations` (list with search, paging, columns menu, bulk delete), create and edit pages, the delete flow
with its confirm dialog, the toasts, the menu entry and the 403 rules. Optional hooks: `mutateBeforeCreate`, `mutateBeforeSave`,
`afterSave`, `toggled`, `redirectAfterSave`, `routes()` (extra routes named `admin.<slug>.<name>`), `listActions()`, `recordActions()`,
`editFooterView()`, `query()` (rows a person may see), `filters()`, `bulkActions()`, `reorderColumn`.

Tests: use `tests/Concerns/AdminTesting.php` (see `tests/Feature/Admin/FrameworkTest.php`).

## How the form works (so you can debug it)

- The page posts the whole form as ONE json field (`_form`). `DecodeFormPayload` turns it back into normal input, so big forms never hit PHP's `max_input_vars`.
- Repeaters and builders keep their items as arrays; builders are stored as `[{id, type, data}]`, images as `{path}` (same shapes as the old admin and the API).
- `Field::showWhen('type', ['a', 'b'])` hides a field in the browser AND makes the server ignore it; `Field::visible(fn ($record, $operation) => ...)` is decided on the server when the form is built.
- A dotted field name (`data.header_title`) reads and writes one key inside a JSON column and keeps the other keys.

## What is different from the Filament admin

- No Livewire: pages are normal requests; the few live parts (slug, notes, previews, switches, drag order, bell) call small JSON endpoints.
- Rich text is a small built-in editor (bold, italic, headings, links, lists) that stores clean HTML.
- `spatie/laravel-medialibrary` was dropped (nothing used it). Images are stored as paths in the `public` disk like before.
- Same admin URLs, same roles, same database, same API answers (checked endpoint by endpoint against `backend-old`).
