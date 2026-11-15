# make.sh

`make.sh` is the project CLI. It is a thin wrapper that runs every command **inside the `web` Docker container**, so you don't need PHP or Composer tools on your machine.

## Requirements

- Docker with Compose
- The dev stack running: `docker compose -f compose.dev.yaml up -d`

## Usage

```bash
bash make.sh <command> [arguments]
```

Run it with no arguments, or with `help`, to list the commands.

## Commands

### Code generation

| Command | What it does |
| --- | --- |
| `make <maker> [args]` | Runs a Symfony Maker command (`make:<maker>`). |

```bash
bash make.sh make entity
bash make.sh make controller PostController
```

### Database

| Command | What it does |
| --- | --- |
| `createdb` | Creates the database. |
| `cleardb` | Drops the database (`--force`, no confirmation). |
| `migrate` | Runs the Doctrine migrations. |
| `migratetestdb` | Runs the migrations on the `test` environment, without prompts. |

### Users

| Command | What it does |
| --- | --- |
| `createsuperuser` | Creates an admin user (`app:create-admin`). See [ADMIN_USER_CREATION.md](ADMIN_USER_CREATION.md). |

### Cache

| Command | What it does |
| --- | --- |
| `clear` | Clears the cache for the `dev` and `test` environments. |

### Permissions

| Command | What it does |
| --- | --- |
| `permissions` | Creates `public/images/` and `public/media/` (upload and image-cache folders) and makes them, plus `var/`, writable by the PHP user. Run it if uploads or image previews fail with a "Permission denied" error. |

### Quality checks

| Command | What it does |
| --- | --- |
| `phpunit [args]` | Runs PHPUnit. Arguments are passed through. |
| `twiglint [paths]` | Checks the Twig templates with djlint, then twig-cs-fixer. Default path: `templates`. |
| `format [paths]` | Formats the Twig templates with djlint, then fixes them with twig-cs-fixer. |
| `test` | Runs all checks in order (see below). |

```bash
bash make.sh phpunit --filter PostTest
bash make.sh twiglint templates/admin
```

#### What `test` runs

1. PHPStan (`--memory-limit=256M`)
2. Doctrine mapping validation (`doctrine:schema:validate --skip-sync`)
3. Twig lint
4. PHPUnit

It stops at the first failing step.

## Twig formatting

Two tools work together and must run in this order:

1. **djlint** (`.djlintrc`) formats the HTML layout and the `{{ }}` expressions.
2. **twig-cs-fixer** (`.twig-cs-fixer.php`) handles the remaining Twig rules.

twig-cs-fixer has the quote, hash-key, punctuation-spacing and trailing-comma rules disabled, because they undo djlint's output. Use `format` to apply both tools and `twiglint` to check them.

## Good to know

- The script stops on the first error.
- An unknown command prints an error plus the help, and exits with code 1.
- Commands run without a TTY (`exec -T`), so interactive prompts are not supported.
