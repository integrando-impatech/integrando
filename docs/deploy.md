# Deploy the site

The [Deploy workflow](../.github/workflows/deploy.yml) builds the site on GitHub and publishes it on the server.

| What you do | What changes |
|---|---|
| Merge a pull request into `main` | Staging, at <https://integrando.impatech.edu.br/staging/> |
| Publish a release | The live site, at <https://integrando.impatech.edu.br/> |

The workflow also applies the table changes. If a step fails, the previous version keeps running or comes back, but the table changes stay. Write each table change so that the previous version still works with it.

## Publish a version on the live site

1. Check the version on staging.
2. On GitHub, open **Releases** and choose **Draft a new release**.
3. Create a tag that starts with `v`, such as `v1.0.0`, with `main` as the target.
4. Choose **Publish release**. A pre-release does not change the live site.
5. Approve the deploy when GitHub asks for it.

While the old site is in the public folder, the workflow refuses to publish on the live site and changes nothing there.

## Return to an earlier version

1. Open **Actions**, then **Deploy**, and choose **Run workflow**.
2. Under **Use workflow from**, choose the tag of the earlier version.

## Set up GitHub

On the free plan, environments and branch rules need a public repository.

Create two environments under **Settings**, **Environments**.

| Environment | Deployment branches and tags | Required reviewers |
|---|---|---|
| `staging` | The branch `main` | None |
| `production` | The tags `v*` | At least one maintainer |

Add these secrets to both environments. Only `ENV_FILE` differs between the two.

| Secret | Value |
|---|---|
| `VPN_PORTAL` | The address of the GlobalProtect portal |
| `VPN_USER` | The user of the VPN |
| `VPN_PASSWORD` | The password of the VPN |
| `VPN_SUBNET` | The network of the server, such as `192.0.2.0/24` |
| `SSH_HOST` | The address of the SSH machine |
| `SSH_USER` | The user of the SSH machine |
| `SERVER_PASSWORD` | The password of the SSH user |
| `SSH_KNOWN_HOSTS` | The output of `ssh-keyscan <SSH_HOST>`, which you run while the VPN is connected |
| `DEPLOY_BASE` | The full path of the folder that contains `public_html`, without `public_html` |
| `ENV_FILE` | The whole `.env` file of that site, as below |

Type the passwords as they are, without quotes or backslashes.

### ENV_FILE of staging

```ini
APP_NAME=Integrando
APP_ENV=staging
APP_KEY=
APP_DEBUG=false
APP_URL=https://integrando.impatech.edu.br/staging

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_HOST=
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=''
DB_PREFIX=stg_

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=465
MAIL_USERNAME=
MAIL_PASSWORD=''
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME=Integrando

# Every email of staging goes to this address.
STAGING_MAILBOX=
# The password of the invented accounts on staging.
DEMO_PASSWORD=''
```

`php artisan key:generate --show` prints a value for `APP_KEY`. Keep the single quotes around the passwords, because `#` and `$` have a meaning outside them.

### ENV_FILE of production

Copy the file of staging and change these lines.

| Line | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_KEY` | Another key |
| `APP_URL` | `https://integrando.impatech.edu.br` |
| `DB_PREFIX` | Empty |
| `STAGING_MAILBOX` and `DEMO_PASSWORD` | Remove both lines |
| `MAIL_COPY_TO` | Optional. The mailbox that receives a hidden copy of the emails without an access link |

GitHub never shows a secret again. To read the current file, open `integrando-staging/current/.env` or `integrando-production/current/.env` on the server. A change to a secret reaches the site with the next deploy.

## Run a command on the server

Each release brings the PHP that the commands need. Go to the folder of the site first.

```sh
cd integrando-staging/current
./php artisan demo:fill
```

`demo:fill` creates the invented accounts of staging. On the live site, `admin:create` creates the first admin.

The details of each deploy are in `integrando-staging/storage/logs/deploy.log` or `integrando-production/storage/logs/deploy.log`. The errors of the site are in the same folder.

## Check the scheduled task

The scheduled task sends the emails that wait in the queue, so no email leaves while it is stopped. The first deploy of a site installs it. Every later deploy ends with its record, such as `The scheduled task ran in 60 of the last 60 minutes.` The line is in the step **Upload the release and publish it**.

A lower number is a warning on the page of the deploy. It is normal in the first hour after the first deploy. Later, look at `schedule-<date>.log` in the folder of the logs, which gets one line each minute while the task runs. If the server doesn't run the task, tell a maintainer.
