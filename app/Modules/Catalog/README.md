# Product Catalog

> [!IMPORTANT]
> **BA 3102 · Group 9** owns this module.
> Your group also owns **Search & Filters** (`app/Modules/Search`).
> **Graded for your group:** Must 1–2 in this module and Must 1–2 in Search & Filters. Must 3–4 in both modules count as Stretch (bonus).

## Team — Group 9
| | |
| --- | --- |
| Group GitHub account | @pzyrellshayne, @xKiyoshi,  |
| Members | 4 (names are in the class tracker) |

## Scope
Categories, product listing, product detail page, and admin product management with image upload. Owner of the `products` and `categories` tables.

## Progress
**Difficulty:** Medium–easy · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `Category` and `Product` models, core tables
> - [x] Product listing with pagination and product detail page
> - [x] `CatalogService::getProduct()` and `isAvailable()`

**Your work: Must items (graded)**
- [x] 1. Category page (`/categories/{slug}`) and working links in the sidebar
- [x] 2. Admin product list, create, edit, deactivate (`/admin/products`) with validation (price > 0, unique slug from name)
- [x] 3. Product image upload to `storage/app/public/products`; update `Product::imageUrl()`
- [x] 4. Admin category create, edit, delete + feature tests for the admin pages

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Multiple images per product
- [ ] "Related products" on the product page

## Interface provided — `App\Contracts\CatalogServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `getProduct` | `int $id` | `?Product` (active only) | Done |
| `isAvailable` | `int $productId, int $qty` | `bool` | Done |

## Events
- Fires: none
- Listens to: none

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `admin` middleware | Protect admin pages |
| Cart team | route `cart.add` | Add to cart button on the product page |
| Reviews team | view `reviews::partials.product-reviews` | Reviews section on the product page |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `categories` (core) | name, slug, parent_id | `database/migrations/2026_01_01_000100_create_catalog_tables.php` |
| `products` (core) | category_id, name, slug, description, price, stock, image, is_active | same file |

`stock` is changed only by Inventory team. The admin form may set the starting stock when a product is created.

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| GET | `/products` | `ProductController@index` | — |
| GET | `/products/{product:slug}` | `ProductController@show` | — |
| GET | `/categories/{category:slug}` | `ProductController@category` | — |
| GET | `/admin/products` | `AdminProductController@index` | auth, admin |
| GET | `/admin/products/create` | `AdminProductController@create` | auth, admin |
| POST | `/admin/products` | `AdminProductController@store` | auth, admin |
| GET | `/admin/products/{product}/edit` | `AdminProductController@edit` | auth, admin |
| PUT | `/admin/products/{product}` | `AdminProductController@update` | auth, admin |
| PATCH | `/admin/products/{product}/toggle` | `AdminProductController@toggle` (deactivate / activate) | auth, admin |
| GET | `/admin/categories` | `AdminCategoryController@index` | auth, admin |
| GET | `/admin/categories/create` | `AdminCategoryController@create` | auth, admin |
| POST | `/admin/categories` | `AdminCategoryController@store` | auth, admin |
| GET | `/admin/categories/{category}/edit` | `AdminCategoryController@edit` | auth, admin |
| PUT | `/admin/categories/{category}` | `AdminCategoryController@update` | auth, admin |
| DELETE | `/admin/categories/{category}` | `AdminCategoryController@destroy` | auth, admin |

## Setup and testing
- Seeded data: 4 categories, 12 products
- Manual test: open `/products`, open a product, check price and stock
- Category page: click a category in the sidebar of `/products`
- Admin pages: log in as `admin@shop.test`, open `/admin/products` and `/admin/categories`
- Image upload needs the storage link once: `php artisan storage:link` (uploads go to `storage/app/public/products`)
- Notes: products are deactivated, not deleted (orders point to them). A category that still has products or sub-categories cannot be deleted. The admin form only sets stock when a product is created.
- Automated tests: `php artisan test tests/Feature/Catalog` (`CategoryPageTest`, `AdminProductTest`, `AdminCategoryTest`; the image tests need the PHP `gd` extension)

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-12 | [Catalog] Add category page and sidebar links (Must 1) | #54 | Group 9 |
| 2026-12-14 | [Cataslog] Add admin product list, create, edit, deactivate (Must 2) | #64 | Group 9 |
| 2026-12-14 | [Catalog] Add product image upload, update `Product::imageUrl()` (Must 3) | #64 | Group 9 |
| 2026-12- | [Catalog] Add admin category management and feature tests (Must 4) | | Group 9 |
| 2026-12-15 | [Catalog] Add category page feature tests | #65 | Group 9 |
| 2026-12-18 | [Catalog] Add admin product feature tests | #67 | Group 9 |