# Integrando

The website of [Integrando](https://integrando.impatech.edu.br/), an IMPA Tech extension project. High school and undergraduate students across Brazil book free online lessons with IMPA Tech students.

This repository rebuilds the current PHP site as one application. Laravel runs on the server, and Inertia connects it to pages written in React, TypeScript and Tailwind CSS. GitHub Actions builds the React files, so the server runs only PHP.

Code uses English names. The interface and the addresses are in Portuguese. [GLOSSARY.md](GLOSSARY.md) lists the words we use for each concept. [CONTRIBUTING.md](CONTRIBUTING.md) explains how to build a page, and for that you need only Node.js.

## Run the site on your computer

1. Install [Git](https://git-scm.com/downloads) and [Node.js 24](https://nodejs.org/en/download).

2. Install PHP 8.5 and Composer.

   | System | Command |
   |---|---|
   | Linux | `/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"` |
   | macOS | `/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"` |
   | Windows, in PowerShell as administrator | `iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))` |

   Open a new terminal and check that `php --version` shows 8.5.

3. Start MySQL 8.4. With [Docker](https://docs.docker.com/get-started/get-docker/), this is one command:

   ```sh
   docker run --name integrando-mysql -e MYSQL_ROOT_PASSWORD=integrando -p 3306:3306 -d mysql:8.4
   ```

4. Get the code.

   ```sh
   git clone https://github.com/integrando-impatech/integrando.git
   cd integrando
   ```

5. Create the two databases, one for the site and one for the tests. MySQL needs about 20 seconds before it accepts this command for the first time.

   ```sh
   docker exec -i integrando-mysql mysql -uroot -pintegrando < database/create-local-databases.sql
   ```

   In PowerShell, use `Get-Content database/create-local-databases.sql | docker exec -i integrando-mysql mysql -uroot -pintegrando`.

6. Install the rest, create the tables and fill them with an invented project.

   ```sh
   composer setup
   ```

7. Start the site in one terminal and the builder of the pages in another.

   ```sh
   php artisan serve
   npm run dev
   ```

Open <http://localhost:8000>.

If your MySQL uses another port, user or password, change them in the `.env` file.

### Invented accounts

Everyone works with invented data only. The password of every account is `senha1234`.

| Role | Address |
|---|---|
| Admin | `admin@example.com` |
| Tutor | `tutora@example.com`, `tutor@example.com`, `tutora2@example.com` |
| Student | `aluna@example.com`, `aluno@example.com` |
| Suspended student | `suspenso@example.com` |

`php artisan demo:fill` replaces the data of the new tables with the same invented project.

### Emails

Emails wait in a queue. This command sends them and writes each one to `storage/logs/laravel.log` instead of a mail server:

```sh
php artisan queue:work
```

## Deploy

A merge to `main` updates staging, and a published release updates the live site. [docs/deploy.md](docs/deploy.md) explains both and lists the settings that they need.

## Checks

Every pull request runs these commands.

| Command | What it checks |
|---|---|
| `composer test` | The tests. They need the MySQL from above. |
| `composer style` | The style of the PHP code. `composer style:fix` corrects it. |
| `npm run types` | The TypeScript types, which include the data of each page. |
| `npm run style` | The style of everything else. `npm run style:fix` corrects it. |
| `npm run build` | The build. |
| `composer audit` and `npm audit` | Known vulnerabilities. |

One more check needs a running site that answers several requests at the same time. It sends 20 bookings of one slot and expects one lesson. It creates its own accounts and removes them.

```sh
PHP_CLI_SERVER_WORKERS=8 php artisan serve --no-reload
php artisan check:bookings
```

The tests use two entry points. [tests/Web](tests/Web) sends requests as a visitor, a student, a tutor or an admin, and checks the page data, the records and the emails. [tests/Commands](tests/Commands) runs a command and checks the records and what it printed. [HomeTest](tests/Web/HomeTest.php) and [ImportTest](tests/Commands/ImportTest.php) are examples to copy.
