# Residential backend (Laravel 12, PHP 8.2)

API (`/api/v1/*`, read by the Next.js site in `../frontend`), admin panel (`/admin`) and CRM for the Shanta site.

It does the same work, the same way, as `../backend-old` (Filament). Differences: **there is no Filament**. The admin is plain Laravel
(controllers, Blade views, one CSS file, a few small JS files, no build step) and anything that does the same job lives in ONE place.
Database, models, API controllers, console commands, migrations and seeders are unchanged, so both backends can use the same MySQL database.

## Run it

```bash
composer install
cp .env.example .env && php artisan key:generate     # then set DB_*, FRONTEND_URL, REVALIDATE_SECRET
php artisan migrate --seed                           # tables, 5 roles, the Super Admin (SuperAdminSeeder)
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

- Admin: http://localhost:8000/admin (login = the email and password in `database/seeders/SuperAdminSeeder.php`; change the password in /admin after the first login)
- API: http://localhost:8000/api/v1/ping
- Tests: `php artisan test` (sqlite in memory, no MySQL or Redis needed). Importers and the rest of the setup (`shanta:import`, `forms:install` ...) are the same as in the root `README.md`.
- No `npm install` is needed for the admin. Its files are `public/admin-ui/admin.css` and `public/admin-ui/js/*.js`
  (the folder is not called `public/admin` because that would hide the `/admin` route on PHP's built-in server).

Roles: Super Admin, Admin, Content Editor, Sales Manager, Sales Agent, and any role a Super Admin makes on the **Roles** page (`/admin/roles`), where every role gets exactly the permissions ticked for it (see "Roles and permissions" below).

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
| Who may do what | `app/Admin/Access.php` (permissions of the roles), asked through `Resource::canAccess/canCreate/canEdit/canDelete` (403 on a page = back to the dashboard with a toast, `bootstrap/app.php`) |
| Roles page (make a role, tick what it may do) | `RoleResource` + the grid `resources/views/admin/form/types/permissions.blade.php` (built from `Access::areas()`, buttons in `forms.js`) |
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

A new resource also gets its own rows in the Roles grid (View, Create, Edit, Delete, as far as it has them) with no more work. The built-in
roles start with it when it names them: `$defaultRoles = ['Admin', 'Content Editor']` (the default) or `defaultAccess()` for something finer.

Tests: use `tests/Concerns/AdminTesting.php` (see `tests/Feature/Admin/FrameworkTest.php`).

## Roles and permissions

- What a person may do comes from the permissions of their roles, named `<area>.<ability>`: `pages.edit`, `leads.view-all`, `site-settings.edit`,
  `uploads.use`. An area is a resource, or a part of the admin that is not one (`dashboard`, `site-settings`, `uploads`). **Super Admin** needs none:
  it may do everything. No other code looks at role names.
- `Access::can($user, 'pages.edit')` is the one check. A resource asks it for you (`canAccess` = `<slug>.view`, `canCreate`, `canEdit`, `canDelete`),
  a controller or widget calls it directly (`Access::can($user, 'site-settings.edit')`).
- The Roles page (Super Admin only: a role can hand out anything) lists every area with a box per ability. **View** is the way into an area, so ticking
  anything else ticks it too. The list says how much each role gets ("67 of 69", and where) and, under it, a table of who can do what in every area.
  Built-in roles keep their names. Super Admin and Admin (`Access::KEPT`) are never deleted, the other roles can be, but only when nobody has them (give those people another role first).
  The Super Admin role has nothing to set. A built-in role that was deleted is made again, with its starting permissions, the next time a seeder or a test asks for it (`Access::role()`).
- Extra abilities of a resource come from `abilities()`; the ones that only say who a person is, not what they may do, from `flags()`. Leads have
  `view-all` (every lead, and hand them out), `receive` (listed under "Assign to") and `auto` (gets new website leads round-robin).
  `Access::holders('leads.receive')` is everyone who has one.
- Nobody hands out more than they have: on the Users page a person only sees, gives and manages roles whose permissions they have all
  (`Access::manageableRoles()`; flags do not count, Super Admin is only for a Super Admin).
- The five built-in roles start with the permissions they always had (`Resource::defaultAccess()`, `Access::defaults()`); the migration `give_built_in_roles_their_permissions`
  gives them to a database that already has the roles (run `php artisan migrate`), the seeder does it for new ones. After that the Roles page decides.
- Tests: `Access::role('Admin')` (what `AdminTesting::makeUser` uses) makes a built-in role with its starting permissions; any other name starts with none (`Access::give($role, [...])`).

## How the form works (so you can debug it)

- The page posts the whole form as ONE json field (`_form`). `DecodeFormPayload` turns it back into normal input, so big forms never hit PHP's `max_input_vars`.
- Repeaters and builders keep their items as arrays; builders are stored as `[{id, type, data}]`, images as `{path}` (same shapes as the old admin and the API).
- `Field::showWhen('type', ['a', 'b'])` hides a field in the browser AND makes the server ignore it; `Field::visible(fn ($record, $operation) => ...)` is decided on the server when the form is built.
- A dotted field name (`data.header_title`) reads and writes one key inside a JSON column and keeps the other keys.

## What is different from the Filament admin

- No Livewire: pages are normal requests; the few live parts (slug, notes, previews, switches, drag order, bell) call small JSON endpoints.
- Rich text is a small built-in editor (bold, italic, headings, links, lists) that stores clean HTML.
- `spatie/laravel-medialibrary` was dropped (nothing used it). Images are stored as paths in the `public` disk like before.
- Same admin URLs, same database, same API answers (checked endpoint by endpoint against `backend-old`). Added: `/admin/roles` (what each role may do is now ticked there, it was written in the code by role name).
- Removed because nothing used them: the sliders (`/api/v1/sliders/*`, the admin page, the tables `sliders` and `slides`; pages already hold their own slider sections).
