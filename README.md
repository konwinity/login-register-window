# PHP Auth Demo

A simple user registration and login system built with PHP OOP and a clean HTML frontend.

## Files

| File | Purpose |
|------|---------|
| `api.php` | Backend logic — handles register, login, logout, returns JSON |
| `index.html` | Frontend — forms and profile UI, communicates via `fetch()` |

## Requirements

- PHP 8.0 or higher

## Quick Start

1. Put both files in the same folder
2. Run the built-in PHP server:
   ```bash
   php -S localhost:8000
   ```
3. Open in your browser: [http://localhost:8000/index.html](http://localhost:8000/index.html)

## Features

- Register with first name, last name, username, age, and password
- Passwords hashed with **bcrypt** (`password_hash`)
- User data stored in **PHP session** (no database needed)
- Session persists on page reload — no need to log in again
- Input validation on both frontend and backend

## How It Works

```
index.html  →  fetch('api.php')  →  api.php
                                 ←  { ok: true, user: { ... } }
```

The HTML page never reloads — all communication happens in the background via `fetch()`.
