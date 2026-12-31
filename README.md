

# Guardsman Web

[![No Maintenance Intended](http://unmaintained.tech/badge.svg)](http://unmaintained.tech/)
[![img](https://img.shields.io/badge/We%20support-BlueHats-blue.svg)](https://bluehats.world)

**Guardsman Web** is a web-based administration panel designed for managing and automating tasks such as auto-punishment expiry, data backups, and statistics. This project is no longer actively maintained, so use it at your own risk.

---

## Installation

Choose one of the two:

- [With Docker](#with-docker), which installs everything, database included.
- [Manually](#dependency-installation), on a Debian or Ubuntu server.

Last edited by **Jaiden** 10 months ago.

Special thanks to the **Pterodactyl Project** for their in-depth installation instructions, which were utilized in this guide.

---

> [!WARNING]
> ### Deprecation Notice & Repository Status
> 
> With the official release of **Guardsman V2**, this legacy project has been **deprecated**, and active development has **ceased**. 
> 
> This repository is a fork of the original codebase, created following the privatization of the primary upstream repository.
> 
> ---
> 
> #### Intellectual Property
> All contents within this repository are the property of **Bunker Bravo LLC**.
> 
> #### Important Notes & Disclaimers
> * **Not a Replacement:** This repository does not serve as a functional replacement for Guardsman V2.
> * **Maintenance:** The codebase is unmaintained and contains deprecated components.
> * **Source Code Availability:** Neither the frontend nor backend components of Guardsman V2 will be made open-source. As a result, this repository will not receive further feature updates or alignment with V2.
> 
> ---
> 
> *Thank you to the community for your continued support of the Guardsman project.*


---

### With Docker

1. Clone the repository and create its configuration file:
   ```bash
   git clone https://github.com/Sintaxytb/Guardsman-Web-Origin-Repo guardsman-web
   cd guardsman-web
   cp .env.example .env
   echo "base64:$(openssl rand -base64 32)"
   ```

2. In `.env`, set `APP_KEY` to the value the last command printed, `APP_URL` to the address of the panel, such as `http://localhost:8000`, and `DB_PASSWORD` to a password of your choice. Compose creates the database from these values. Fill in the [other settings](#configuration) you need.

3. Start the panel, then create the first role and user:
   ```bash
   docker compose up -d --build
   docker compose exec -u www-data panel php artisan g:role:make
   docker compose exec -u www-data panel php artisan g:user:make
   ```

The panel answers on port 8000, or on `APP_PORT`. The scheduled tasks run in the same container. After changing a `VITE_*` value, build again with `docker compose up -d --build`.

---

### Dependency Installation

Guardsman Web requires several system dependencies and programs to function properly. Follow the steps below to install them:

1. Install the `software-properties-common` package to add the `add-apt-repository` command:
   ```bash
   sudo apt -y install software-properties-common curl apt-transport-https ca-certificates gnupg
   ```

2. Add additional repositories for PHP, Redis, and MariaDB:
   ```bash
   sudo LC_ALL=C.UTF-8 add-apt-repository -y ppa:ondrej/php
   ```

3. Update the repositories list:
   ```bash
   sudo apt update && sudo apt upgrade -y
   ```

4. Install the required dependencies:
   ```bash
   sudo apt -y install php8.3 php8.3-{common,cli,gd,mysql,mbstring,bcmath,xml,fpm,curl,zip} mariadb-server nginx tar unzip git
   ```

5. Install **Composer**, a PHP package/dependency manager:
   ```bash
   sudo curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer
   ```

---

### Database Creation

Guardsman Web requires MariaDB: MySQL refuses the default values of the schema. Open a prompt as an administrator with `sudo mariadb`, then run the following with a password of your own:

```sql
CREATE DATABASE guardsman CHARACTER SET utf8mb4;
CREATE USER 'guardsman'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON guardsman.* TO 'guardsman'@'localhost';
```

---

### Project Installation

Building the panel requires Node.js 20.19 or later (`node -v`). If your distribution ships an older one, install it from [nodejs.org](https://nodejs.org/en/download).

1. Clone the repository in `/opt/guardsman-web`, the directory the rest of this guide uses:
   ```bash
   sudo git clone https://github.com/Sintaxytb/Guardsman-Web-Origin-Repo /opt/guardsman-web
   sudo chown -R $USER /opt/guardsman-web
   cd /opt/guardsman-web
   ```

2. Install the PHP dependencies, then create the configuration file and its application key:
   ```bash
   composer install --no-dev
   cp .env.example .env
   php artisan key:generate
   ```

3. Fill in `.env`, as described [below](#configuration).

4. Create the tables:
   ```bash
   php artisan migrate
   ```

5. Build the panel. Build it again after changing a `VITE_*` value, because these are written in the pages:
   ```bash
   npm ci
   npm run build
   ```

6. Let the web server write its files:
   ```bash
   sudo chown -R www-data:www-data storage bootstrap/cache public
   ```

---

### Configuration

| Setting | Use |
| --- | --- |
| `APP_URL` | Address of the panel, without a final `/`. Links use HTTPS when it starts with `https://`. |
| `DB_*` | The database, user and password created above. |
| `GUARDSMAN_DISCORD_TOKEN` | Secret shared with the Discord bot, which sends it as `GUARDSMAN_API_TOKEN`. |
| `GUARDSMAN_MASTER_GAME_KEY` | Secret the game servers send when they start. |
| `VITE_DISCORD_OAUTH_CLIENT_ID`, `DISCORD_OAUTH_CLIENT_SECRET` | Login with Discord. The redirect URL is `APP_URL` followed by `/api/user/login/discord`. |
| `VITE_ROBLOX_OAUTH_CLIENT_ID`, `ROBLOX_OAUTH_CLIENT_SECRET` | Login with ROBLOX. The redirect URL is `APP_URL` followed by `/api/user/login/roblox`. |
| `GUARDSMAN_PUBLISHING_PLACES`, `GUARDSMAN_PUBLISHING_KEYS` | Universes to notify of punishments, and their Open Cloud keys. |
| `ROBLOX_USER_COOKIE` | Account used to check that a game belongs to its group. Use a dedicated account. |

Generate the two secrets with `openssl rand -hex 32`. While one is empty, its API refuses every request.

The panel has no form yet to whitelist a game, so add its place id to the group in the database:

```sql
UPDATE `groups` SET games = '[123456789]' WHERE group_id = 1234;
```

---

### Crontab Configuration

The scheduled tasks expire punishments, save rollback points and update the statistics.

1. Open the crontab of the web server user:
   ```bash
   sudo crontab -u www-data -e
   ```

2. Add the following entry to the bottom of the file:
   ```bash
   * * * * * php /opt/guardsman-web/artisan schedule:run >> /dev/null 2>&1
   ```

---

### Web-Server install:

Without SSL, in `/etc/nginx/sites-enabled/guardsman.conf`:

````bash
server {
    # Replace the example <domain> with your domain name or IP address
    listen 80;
    server_name <domain>;


    root /opt/guardsman-web/public;
    index index.html index.htm index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
        expires 1y;
        add_header Cache-Control "public, no-transform";
        add_header Accept-Encoding "gzip, compress, br";
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    access_log off;
    error_log  /var/log/nginx/guardsman.log error;

    location /api/* {
        expires -1;
        add_header 'Cache-Control' 'no-store, no-cache, must-revalidate, proxy-revalidate, max-age=0';
    }

    location /openapi.json {
        expires -1;
        add_header 'Cache-Control' 'no-store, no-cache, must-revalidate, proxy-revalidate, max-age=0';
    }

    location /statistics.json {
        expires -1;
        add_header 'Cache-Control' 'no-store, no-cache, must-revalidate, proxy-revalidate, max-age=0';
    }

    #GZIP
    # Enable gzip compression.
    gzip on;

    # Compression level (1-9).
    # 5 is a perfect compromise between size and CPU usage, offering about
    # 75% reduction for most ASCII files (almost identical to level 9).
    gzip_comp_level    5;

    # Don't compress anything that's already small and unlikely to shrink much
    # if at all (the default is 20 bytes, which is bad as that usually leads to
    # larger files after gzipping).
    gzip_min_length    256;

    # Compress data even for clients that are connecting to us via proxies,
    # identified by the "Via" header (required for CloudFront).
    gzip_proxied       any;

    # Tell proxies to cache both the gzipped and regular version of a resource
    # whenever the client's Accept-Encoding capabilities header varies;
    # Avoids the issue where a non-gzip capable client (which is extremely rare
    # today) would display gibberish if their proxy gave them the gzipped version.
    gzip_vary          on;

    # Compress all output labeled with one of the following MIME-types.
    gzip_types
      application/atom+xml
      application/javascript
      application/json
      application/ld+json
      application/manifest+json
      application/rss+xml
      application/vnd.geo+json
      application/vnd.ms-fontobject
      application/x-font-ttf
      application/x-web-app-manifest+json
      application/xhtml+xml
      application/xml
      font/opentype
      image/bmp
      image/svg+xml
      image/x-icon
      text/cache-manifest
      text/css
      text/plain
      text/vcard
      text/vnd.rim.location.xloc
      text/vtt
      text/x-component
      text/x-cross-domain-policy;
    # text/html is always compressed by gzip module

    # allow larger file uploads and longer script runtimes
    client_max_body_size 100m;
    client_body_timeout 120s;

    sendfile off;

    location /api/docs {
        proxy_pass http://127.0.0.1:9001;
    }

    location ~ \.php$ {
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param PHP_VALUE "upload_max_filesize = 100M \n post_max_size=100M";
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTP_PROXY "";
        fastcgi_intercept_errors off;
        fastcgi_buffer_size 16k;
        fastcgi_buffers 4 16k;
        fastcgi_connect_timeout 300;
        fastcgi_send_timeout 300;
        fastcgi_read_timeout 300;
    }

    location ~ /\.ht {
        deny all;
    }
}
````

---


### Post-Installation

After completing the installation, you need to create a user with **super admin** privileges:
1. Run the following command:
   ```bash
   php artisan g:role:make
   ```

   Give it a high position, such as `100`, and select every permission by listing their numbers: `0,1,2,3`…

2. Run the following command:
   ```bash
   php artisan g:user:make
   ```

3. Follow the prompts to enter the user's information.

---

### Development

```bash
composer install && npm ci
php artisan serve   # and, in another terminal: npm run dev
```

The tests need an empty MariaDB database named `guardsman_test`, which the user in `.env` can access. They erase its content:

```bash
php artisan test
```

---

### ⚠️ **Warnings**
- **No Maintenance**: This project is no longer actively maintained. Bugs and security issues will not be addressed. (Dependecies will **NOT** be updated)
- **Database Backups**: Regularly back up your database to prevent data loss.
- **Security**: Ensure your server is properly secured, especially if exposed to the internet.

---

### License
This project is provided as-is without any warranty. Use it at your own risk.
