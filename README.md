# Backtrack

Backtrack is a responsive website that helps video game players organize their collections, track their progress, manage a wishlist, and decide what to play next. It is built for people with games across multiple consoles and PC, especially those with large backlogs.

A team capstone project for the CVTC IT Software Development program.

**Live site:** https://backtrack.site.je

## Features

- **Accounts:** register, log in, and log out.
- **My Library:** your own games with search, filters (status, platform, tags), sorting, and progress tracking (Backlog, Playing, On Hold, Completed).
- **Shared Catalog:** a searchable catalog of games. Each platform-specific release is its own entry. Add entries to your library or wishlist.
- **Wishlist:** games you want but haven't added to your library.
- **Game Picker:** suggests a game from your library based on selected tags and an optional platform. Completed games are excluded unless you include them.
- **Settings:** display name and email. The username is read-only.
- **Admin tools (inside Settings, admins only):** add and edit catalog entries and review game requests. Games are deactivated, never permanently deleted.

## Tech stack

- **Back end:** PHP 8 (PDO) and MySQL
- **Front end:** HTML, CSS, vanilla JavaScript
- **Local development:** MAMP or XAMPP (Apache + PHP + MySQL)
- **Hosting:** InfinityFree

## Status

- [x] Database schema and seed data
- [x] Registration, login, and logout
- [x] Shared header and base styles
- [x] Hosting and database connection
- [x] Route guards (`require_login()` / `require_admin()`)
- [x] My Library
- [x] Catalog
- [x] Wishlist
- [x] Game Picker
- [x] Settings and admin tools
- [x] Responsive pass and testing
- [x] User documentation and presentation

## Team

Alex Ingalls - Team Leader and Project Architect

Carrie Andersen - Record Keeper

Michael Onstad - Quality Control

Ethan Sippy - Quality Control
