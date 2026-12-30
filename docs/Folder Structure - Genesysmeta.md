# 📁 Folder Structure - GenesysMeta

This document shows the folder and file structure of the **GenesysMeta** project.

Generated and dependency folders (`vendor/`, `node_modules/`, `storage/framework/`, `public/build/`, and `api/.venv/`) are shown as folders only.

```text
Genesys-2026/
├── .env                              Local root environment file (not committed)
├── .gitignore
├── README.md
├── docker-compose.yml
│
├── api/                              FastAPI + Strawberry GraphQL service
│   ├── .dockerignore
│   ├── .env.example
│   ├── .gitignore
│   ├── Dockerfile
│   ├── requirements.txt
│   └── app/
│       ├── __init__.py
│       ├── config.py
│       ├── database.py
│       ├── main.py
│       ├── models.py
│       └── schema.py
│
├── db/
│   └── conf.d/
│       └── my.cnf
│
├── docs/
│   ├── Business Requirement Document (BRD) - GenesysMeta.pdf
│   ├── Folder Structure - Genesysmeta.md
│   ├── Laporan Capstone Project - GenesysMeta.pdf
│   └── Product Requirement Document (PRD) - GenesysMeta.pdf
│
├── nginx/
│   ├── Dockerfile
│   ├── default.conf
│   └── ssl/
│       ├── genesys.test.crt
│       └── genesys.test.key
│
├── php/
│   ├── Dockerfile
│   ├── docker-entrypoint.sh
│   ├── local.ini
│   └── www.conf
│
└── src/                              Laravel application
    ├── .editorconfig
    ├── .env                          Local Laravel environment file (not committed)
    ├── .env.example
    ├── .gitattributes
    ├── .gitignore
    ├── .gitkeep
    ├── artisan
    ├── bun.lock
    ├── composer.json
    ├── composer.lock
    ├── package-lock.json
    ├── package.json
    ├── phpunit.xml
    ├── pint.json
    ├── postcss.config.js
    ├── tailwind.config.js
    ├── vite.config.js
    │
    ├── app/
    │   ├── Console/
    │   │   └── Commands/
    │   │       ├── DevIde.php
    │   │       ├── ProjectInitialize.php
    │   │       ├── ProjectUpdate.php
    │   │       ├── Recache.php
    │   │       ├── SyncCardPool.php
    │   │       └── SyncYgoCard.php
    │   │
    │   ├── Filament/
    │   │   ├── Admin/
    │   │   │   ├── Pages/
    │   │   │   │   └── Dashboard.php
    │   │   │   ├── Resources/
    │   │   │   │   ├── ActivityResource.php
    │   │   │   │   ├── AppReleaseResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── CreateAppRelease.php
    │   │   │   │   │       ├── EditAppRelease.php
    │   │   │   │   │       └── ListAppReleases.php
    │   │   │   │   ├── ApprovalResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── ListApprovals.php
    │   │   │   │   │       └── ViewApproval.php
    │   │   │   │   ├── ArchetypeResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── CreateArchetype.php
    │   │   │   │   │       ├── EditArchetype.php
    │   │   │   │   │       └── ListArchetypes.php
    │   │   │   │   ├── ArticleResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── CreateArticle.php
    │   │   │   │   │       ├── EditArticle.php
    │   │   │   │   │       └── ListArticles.php
    │   │   │   │   ├── BookmarkResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── CreateBookmark.php
    │   │   │   │   │       ├── EditBookmark.php
    │   │   │   │   │       └── ListBookmarks.php
    │   │   │   │   ├── CardResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── CreateCard.php
    │   │   │   │   │       ├── EditCard.php
    │   │   │   │   │       └── ListCards.php
    │   │   │   │   ├── DeckResource.php
    │   │   │   │   │   ├── Pages/
    │   │   │   │   │   │   ├── CreateDeck.php
    │   │   │   │   │   │   ├── EditDeck.php
    │   │   │   │   │   │   └── ListDecks.php
    │   │   │   │   │   └── RelationManagers/
    │   │   │   │   │       ├── CardsRelationManager.php
    │   │   │   │   │       └── GuidesRelationManager.php
    │   │   │   │   ├── GuideResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── CreateGuide.php
    │   │   │   │   │       ├── EditGuide.php
    │   │   │   │   │       └── ListGuides.php
    │   │   │   │   ├── QuizHistoryResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── CreateQuizHistory.php
    │   │   │   │   │       ├── EditQuizHistory.php
    │   │   │   │   │       └── ListQuizHistories.php
    │   │   │   │   ├── RoleResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── CreateRole.php
    │   │   │   │   │       ├── EditRole.php
    │   │   │   │   │       ├── ListRoles.php
    │   │   │   │   │       └── ViewRole.php
    │   │   │   │   ├── SecurityResource.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── ListSecurity.php
    │   │   │   │   │       └── ViewSecurity.php
    │   │   │   │   ├── TierListItemResource.php
    │   │   │   │   │   ├── ItemsRelationManager.php
    │   │   │   │   │   └── Pages/
    │   │   │   │   │       ├── CreateTierListItem.php
    │   │   │   │   │       ├── EditTierListItem.php
    │   │   │   │   │       └── ListTierListItems.php
    │   │   │   │   ├── TierListResource.php
    │   │   │   │   │   ├── Pages/
    │   │   │   │   │   │   ├── CreateTierList.php
    │   │   │   │   │   │   ├── EditTierList.php
    │   │   │   │   │   │   ├── ListTierLists.php
    │   │   │   │   │   │   └── TierListBoard.php
    │   │   │   │   │   └── RelationManagers/
    │   │   │   │   │       └── ItemsRelationManager.php
    │   │   │   │   └── UserResource.php
    │   │   │   │       └── Pages/
    │   │   │   │           ├── CreateUser.php
    │   │   │   │           ├── EditUser.php
    │   │   │   │           └── ListUsers.php
    │   │   │   └── Widgets/
    │   │   │       ├── ActivityChart.php
    │   │   │       ├── MostBookmarkedDecksWidget.php
    │   │   │       ├── QuizActivityChart.php
    │   │   │       ├── StatsOverview.php
    │   │   │       └── TopArchetypesWidget.php
    │   │   └── Pages/
    │   │       └── Auth/
    │   │           └── EditProfile.php
    │   │
    │   ├── Genesys/
    │   │   └── CardPool.php
    │   │
    │   ├── Http/
    │   │   └── Controllers/
    │   │       ├── ArchetypeController.php
    │   │       ├── ArticleController.php
    │   │       ├── AuthController.php
    │   │       ├── BookmarkController.php
    │   │       ├── CardController.php
    │   │       ├── Controller.php
    │   │       ├── DeckBuilderController.php
    │   │       ├── DeckController.php
    │   │       ├── DownloadController.php
    │   │       ├── GuideController.php
    │   │       ├── HomeController.php
    │   │       ├── ProfileController.php
    │   │       ├── QuizController.php
    │   │       ├── QuizHistoryController.php
    │   │       ├── TierListController.php
    │   │       └── TierListItemController.php
    │   │
    │   ├── Mail/
    │   │   └── LoginOtpMail.php
    │   │
    │   ├── Models/
    │   │   ├── AppRelease.php
    │   │   ├── Archetype.php
    │   │   ├── Article.php
    │   │   ├── Bookmark.php
    │   │   ├── Card.php
    │   │   ├── Deck.php
    │   │   ├── Guide.php
    │   │   ├── QuizHistory.php
    │   │   ├── SecurityWarning.php
    │   │   ├── TierList.php
    │   │   ├── TierListItem.php
    │   │   └── User.php
    │   │
    │   ├── Policies/
    │   │   ├── ActivityPolicy.php
    │   │   ├── AppReleasePolicy.php
    │   │   ├── ArchetypePolicy.php
    │   │   ├── ArticlePolicy.php
    │   │   ├── BookmarkPolicy.php
    │   │   ├── CardPolicy.php
    │   │   ├── DeckPolicy.php
    │   │   ├── GuidePolicy.php
    │   │   ├── QuizHistoryPolicy.php
    │   │   ├── RolePolicy.php
    │   │   ├── TierListItemPolicy.php
    │   │   ├── TierListPolicy.php
    │   │   └── UserPolicy.php
    │   │
    │   ├── Providers/
    │   │   ├── AppServiceProvider.php
    │   │   └── Filament/
    │   │       └── AdminPanelProvider.php
    │   │
    │   └── Services/
    │       ├── DeckValidator.php
    │       ├── YdkDeckExporter.php
    │       ├── YdkDeckImporter.php
    │       └── YgoProDeckService.php
    │
    ├── bootstrap/
    │   ├── app.php
    │   ├── providers.php
    │   └── cache/                      Generated cache files
    │
    ├── config/
    │   ├── app.php
    │   ├── auth.php
    │   ├── cache.php
    │   ├── database.php
    │   ├── filament-logger.php
    │   ├── filament-shield.php
    │   ├── filament.php
    │   ├── filesystems.php
    │   ├── livewire.php
    │   ├── logging.php
    │   ├── mail.php
    │   ├── permission.php
    │   ├── queue.php
    │   ├── services.php
    │   ├── session.php
    │   └── themes.php
    │
    ├── database/
    │   ├── .gitignore
    │   ├── factories/
    │   │   └── UserFactory.php
    │   ├── migrations/
    │   │   ├── 0001_create_users_table.php
    │   │   ├── 0002_create_cache_table.php
    │   │   ├── 0003_create_jobs_table.php
    │   │   ├── 0004_create_permission_tables.php
    │   │   ├── 0005_create_activity_log_table.php
    │   │   ├── 0006_add_event_column_to_activity_log_table.php
    │   │   ├── 0007_add_batch_uuid_column_to_activity_log_table.php
    │   │   ├── 0008_add_themes_settings_to_users_table.php
    │   │   ├── 0009_create_archetypes_table.php
    │   │   ├── 0010_create_decks_table.php
    │   │   ├── 0011_create_guides_table.php
    │   │   ├── 0012_create_cards_table.php
    │   │   ├── 0013_create_tier_lists_table.php
    │   │   ├── 0014_create_tier_list_items_table.php
    │   │   ├── 0015_create_articles_table.php
    │   │   ├── 0016_create_deck_cards_table.php
    │   │   ├── 0017_create_bookmarks_table.php
    │   │   ├── 0018_create_quiz_histories_table.php
    │   │   ├── 0019_create_app_releases_table.php
    │   │   ├── 0020_add_external_url_to_app_releases_table.php
    │   │   ├── 0021_add_otp_attempts_to_users_table.php
    │   │   ├── 0022_add_user_id_to_decks_table.php
    │   │   ├── 0023_add_approval_fields_to_decks_table.php
    │   │   └── 0024_create_security_warnings_table.php
    │   └── seeders/
    │       ├── ArchetypeSeeder.php
    │       ├── ArticleSeeder.php
    │       ├── BookmarkSeeder.php
    │       ├── CardSeeder.php
    │       ├── DatabaseSeeder.php
    │       ├── DeckCardSeeder.php
    │       ├── DeckSeeder.php
    │       ├── GuideSeeder.php
    │       ├── QuizHistorySeeder.php
    │       ├── RoleSeeder.php
    │       ├── TierListItemSeeder.php
    │       ├── TierListSeeder.php
    │       └── UserSeeder.php
    │
    ├── lang/
    │   └── vendor/
    │       ├── filament-logger/en/filament-logger.php
    │       └── filament-shield/en/filament-shield.php
    │
    ├── public/
    │   ├── .htaccess
    │   ├── favicon.ico
    │   ├── favicon.svg
    │   ├── index.php
    │   ├── robots.txt
    │   ├── build/                      Vite build output (generated)
    │   ├── css/
    │   │   ├── Joaopaulolndev/filament-edit-profile/filament-edit-profile-styles.css
    │   │   ├── aymanalhattami/filament-slim-scrollbar/filament-slim-scrollbar.css
    │   │   ├── filament/               Filament CSS assets
    │   │   ├── hasnayeen/themes/       default.css · dracula.css · nord.css · sunset.css
    │   │   └── njxqlus/filament-progressbar/filament-progressbar-styles.css
    │   ├── images/
    │   │   └── genesysmeta-login.svg
    │   ├── js/
    │   │   ├── filament/               Filament JS assets
    │   │   └── njxqlus/filament-progressbar/filament-progressbar-scripts.js
    │   └── vendor/
    │       └── themes/                 default.css · dracula.css · nord.css · sunset.css
    │
    ├── resources/
    │   ├── css/
    │   │   ├── app.css
    │   │   └── filament/
    │   │       └── admin/
    │   │           ├── tailwind.config.js
    │   │           └── theme.css
    │   ├── js/
    │   │   ├── app.js
    │   │   └── bootstrap.js
    │   └── views/
    │       ├── welcome.blade.php
    │       ├── articles/
    │       │   ├── index.blade.php
    │       │   └── show.blade.php
    │       ├── auth/
    │       │   ├── forgot-password.blade.php
    │       │   ├── login.blade.php
    │       │   ├── register.blade.php
    │       │   ├── reset-password.blade.php
    │       │   └── verify-otp.blade.php
    │       ├── bookmarks/
    │       │   └── index.blade.php
    │       ├── builder/
    │       │   ├── edit.blade.php
    │       │   └── index.blade.php
    │       ├── cards/
    │       │   ├── search.blade.php
    │       │   └── show.blade.php
    │       ├── components/
    │       │   └── ui-select.blade.php
    │       ├── decks/
    │       │   ├── archetypes.blade.php
    │       │   ├── list.blade.php
    │       │   └── show.blade.php
    │       ├── downloads/
    │       │   └── index.blade.php
    │       ├── emails/
    │       │   └── login-otp.blade.php
    │       ├── filament/
    │       │   ├── approval-cards.blade.php
    │       │   └── admin/resources/tier-lists/board.blade.php
    │       ├── guides/
    │       │   ├── index.blade.php
    │       │   └── show.blade.php
    │       ├── home.blade.php
    │       ├── layouts/
    │       │   └── app.blade.php
    │       ├── partials/
    │       │   ├── footer.blade.php
    │       │   └── navbar.blade.php
    │       ├── profile/
    │       │   └── index.blade.php
    │       ├── quiz/
    │       │   ├── index.blade.php
    │       │   ├── play.blade.php
    │       │   └── result.blade.php
    │       ├── tierlists/
    │       │   ├── index.blade.php
    │       │   └── show.blade.php
    │       └── vendor/
    │           ├── filament-panels/    Custom Filament panel views
    │           └── pagination/
    │               └── tailwind.blade.php
    │
    ├── routes/
    │   ├── console.php
    │   └── web.php
    │
    ├── storage/
    │   ├── app/
    │   │   ├── .gitignore
    │   │   ├── private/.gitignore
    │   │   └── public/
    │   │       ├── .gitignore
    │   │       └── cards/              Downloaded card images (WebP)
    │   ├── framework/                  Cache, sessions, views (generated)
    │   └── logs/
    │       ├── .gitignore
    │       └── laravel.log
    │
    ├── tests/
    │   ├── Pest.php
    │   ├── TestCase.php
    │   ├── Feature/
    │   │   ├── Auth/
    │   │   │   ├── ForgotPasswordTest.php
    │   │   │   ├── LoginTest.php
    │   │   │   └── RegistrationTest.php
    │   │   ├── BookmarkTest.php
    │   │   ├── DeckBuilderTest.php
    │   │   ├── ExampleTest.php
    │   │   ├── QuizTest.php
    │   │   └── YdkDeckExportTest.php
    │   └── Unit/
    │       └── ExampleTest.php
    │
    ├── vendor/                         Composer dependencies (generated)
    └── node_modules/                   Node.js dependencies (generated)
```

## 📌 Notes

- **Admin Panel** is served at `/admin` and uses 15 Filament resources plus 5 dashboard widgets.
- **Public views** are in `src/resources/views/`, except Filament panel overrides in `src/resources/views/vendor/filament-panels/`.
- **Card images** are stored in `src/storage/app/public/cards/` and converted to WebP.
- **Light/dark mode** follows the system theme by default; a manual choice from the navbar is saved in browser storage, not in the profile.
- **GraphQL API** lives in `api/` as a separate FastAPI service.
- **Environment files** (`.env`) and build/dependency folders are not committed to Git.
