# Prisha Pharma CRM

Laravel 13 pharmaceutical field-sales CRM with REST APIs for two companion Flutter apps — Medical Representative and Telecaller.

**Stack:** Laravel 13.43 · PHP 8.3 · MySQL · Laravel Sanctum · spatie/laravel-permission · PhpSpreadsheet · Blade

## Overview

Admin panel and API backend for a pharmaceutical sales operation. Administrators manage clients (doctors, hospitals and medical stores, with editable client types), the product catalogue, Medical Representatives and Telecallers. Field reps and telecallers work from two separate Flutter apps that authenticate against this backend with Sanctum bearer tokens.

## Features

- Client master for doctors, hospitals and medical stores, with user-editable client types and up to five contact numbers per client
- Geo-stamped MR workflow: check-in/check-out presence plus visit entry, each captured with coordinates and a visit photo
- Telecaller workflow: scoped client queue, call status and notes, and in-app messaging to a Medical Representative — no Firebase dependency
- Product catalogue with custom per-visit product lines and sales reporting
- Import and export of clients and products as .csv, .xlsx and .xls
- Role-based panel access for admin and telecaller, with bulk delete and 20–500 rows per page
- Reverse-geocoded visit addresses and map display using OpenStreetMap — no map API key required

## Technical highlights

- Modular monolith: each domain lives in `app/Modules/<Name>/` and is registered through `config/modules.php`
- Strict layering — controller to service to repository, contracts type-hinted, with no queries outside repositories
- Three roles via spatie/laravel-permission: `admin`, `mr` and `telecaller`; session auth for the panel and Sanctum tokens for the apps
- Nullable-but-unique client mobile backed by a real unique index, so blank numbers store as NULL and never collide
- Offline client lists for the mobile apps through a `/persons/sync-state` endpoint
- Shared base classes in `app/Core/` for repositories, the API response envelope and module providers

## Related repositories

- [`prishapharmamrapp`](https://github.com/riteshlahabar/prishapharmamrapp) — Flutter app for Medical Representatives — geo-stamped presence and visit entry
- [`prishapharmatellecallerapp`](https://github.com/riteshlahabar/prishapharmatellecallerapp) — Flutter app for Telecallers — call queue, status, notes and MR messaging

---

Built with **Claude Code (Claude Max)** as the primary development workflow — agent-driven feature delivery, specification and documentation-first development, AI code review and automated test generation.

**Ritesh Lahabar** — Flutter & Laravel developer, Amravati, India  
[GitHub](https://github.com/riteshlahabar) · [LinkedIn](https://www.linkedin.com/in/ritesh-lahabar-0a674b170)
