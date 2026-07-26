# Guía de Despliegue — Academia Laravel

## 1. Requisitos del Sistema

| Componente        | Versión mínima |
| ----------------- | -------------- |
| PHP               | 8.3+           |
| MariaDB           | 10.11+         |
| Node.js           | 20+            |
| npm               | (incluido con Node.js) |
| Composer          | 2.x            |
| RoadRunner        | (para Octane)  |

### Extensiones PHP requeridas

- `pdo_mysql`
- `mbstring`
- `openssl`
- `tokenizer`
- `bcmath`
- `gd`
- `pcntl`
- `zip`

---

## 2. Instalación en Windows (Laragon)

### 2.1 Instalar Laragon

1. Descargar Laragon desde [laragon.org](https://laragon.org).
2. Durante la instalación, seleccionar **PHP 8.3** y **MariaDB 10.11+**.
3. Iniciar Laragon una vez finalizada la instalación.

### 2.2 Instalar Node.js y Composer

1. Descargar e instalar Node.js 20+ desde [nodejs.org](https://nodejs.org).
2. Descargar e instalar Composer 2.x desde [getcomposer.org](https://getcomposer.org).
3. Reiniciar la terminal para que las variables de entorno se apliquen.

### 2.3 Clonar el repositorio

```bash
git clone <URL_DEL_REPOSITORIO> academia-laravel
cd academia-laravel
```

### 2.4 Instalar dependencias

```bash
composer install
npm ci
```

### 2.5 Configurar el entorno

```bash
copy .env.example .env
php artisan key:generate
```

### 2.6 Configurar la base de datos

Editar el archivo `.env` y ajustar las variables de conexión:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=academia
DB_USERNAME=root
DB_PASSWORD=
```

Crear la base de datos `academia` desde el panel de Laragon o con:

```bash
mysql -u root -e "CREATE DATABASE academia;"
```

### 2.7 Ejecutar migraciones y semillas

```bash
php artisan migrate --seed
```

### 2.8 Compilar assets

```bash
npm run build
```

### 2.9 Instalar y arrancar Octane con RoadRunner

```bash
php artisan octane:install --server=roadrunner
php artisan octane:start --port=8000
```

La aplicación estará disponible en `http://localhost:8000`.

---

## 3. Instalación en Linux (Ubuntu/Debian)

### 3.1 Instalar dependencias del sistema

```bash
sudo apt update
sudo apt install -y software-properties-common

# PHP 8.3
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.3 php8.3-cli php8.3-common php8.3-mysql \
  php8.3-mbstring php8.3-openssl php8.3-tokenizer php8.3-bcmath \
  php8.3-gd php8.3-pcntl php8.3-zip php8.3-curl php8.3-xml php8.3-dom

# MariaDB
sudo apt install -y mariadb-server mariadb-client
sudo systemctl enable mariadb
sudo systemctl start mariadb

# Node.js 20
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs

# Composer 2
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

### 3.2 Configurar la base de datos

```bash
sudo mysql -u root <<EOF
CREATE DATABASE academia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'academia'@'127.0.0.1' IDENTIFIED BY 'secret';
GRANT ALL PRIVILEGES ON academia.* TO 'academia'@'127.0.0.1';
FLUSH PRIVILEGES;
EOF
```

### 3.3 Clonar e instalar el proyecto

```bash
git clone <URL_DEL_REPOSITORIO> academia-laravel
cd academia-laravel

composer install
npm ci
```

### 3.4 Configurar el entorno

```bash
cp .env.example .env
php artisan key:generate
```

Editar `.env` con los datos de la base de datos:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=academia
DB_USERNAME=academia
DB_PASSWORD=secret
```

### 3.5 Migraciones, assets y Octane

```bash
php artisan migrate --seed
npm run build
php artisan octane:install --server=roadrunner
php artisan octane:start --port=8000
```

---

## 4. Configuración de .env

Valores recomendados para el archivo `.env`:

```env
APP_NAME=Academia
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=academia
DB_USERNAME=root
DB_PASSWORD=

CACHE_DRIVER=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
```

> **Nota:** En producción, cambia `APP_DEBUG=false` y define un `APP_KEY` seguro. Utiliza `CACHE_DRIVER=redis` y `SESSION_DRIVER=redis` si Redis está disponible.

---

## 5. Comandos Útiles

| Comando | Descripción |
| --- | --- |
| `php artisan migrate:fresh --seed` | Recriar la base de datos con datos de ejemplo |
| `php artisan route:list` | Mostrar todas las rutas registradas |
| `php artisan test` | Ejecutar la suite de tests |
| `npm run dev` | Compilar assets en modo desarrollo (watch) |
| `npm run build` | Compilar assets para producción |
| `php artisan octane:start --port=8000` | Iniciar servidor Octane en el puerto 8000 |
| `php artisan cache:clear` | Limpiar caché de la aplicación |
| `php artisan config:clear` | Limpiar caché de configuración |
| `php artisan view:clear` | Limpiar caché de vistas compiladas |

---

## 6. Credenciales por Defecto

| Campo | Valor |
| --- | --- |
| Email | `admin@academia.local` |
| Contraseña | `password` |

> **Importante:** Cambia estas credenciales después del primer inicio de sesión en entornos de producción.

---

## 7. Solución de Problemas

### Puertos en uso

Si el puerto 8000 está ocupado, arranca Octane en otro puerto:

```bash
php artisan octane:start --port=8001
```

Para detener un proceso que ocupa el puerto:

```bash
# Linux
sudo lsof -i :8000
kill -9 <PID>

# Windows (desde Laragon o PowerShell)
netstat -ano | findstr :8000
taskkill /PID <PID> /F
```

### Permisos de storage

Si Laravel no puede escribir en `storage/` o `bootstrap/cache/`:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

En Laragon, ejecuta los comandos como administrador.

### Extensiones PHP faltantes

Para verificar que todas las extensiones estén instaladas:

```bash
php -m
```

Compara la salida con la lista de extensiones requeridas en la sección [Requisitos del Sistema](#1-requisitos-del-sistema). Si falta alguna:

```bash
# Ubuntu/Debian
sudo apt install -y php8.3-<nombre_extencion>

# Windows (Laragon)
# Abre Laragon → PHP → Extensions → marca la extensión requerida → reinicia
```

### Errores de base de datos

**"Access denied for user"**
- Verifica que `DB_USERNAME` y `DB_PASSWORD` en `.env` coincidan con el usuario de MariaDB.
- Asegúrate de que el usuario tiene permisos sobre la base de datos.

**"Unknown database"**
- Crea la base de datos antes de ejecutar las migraciones:
  ```bash
  mysql -u root -e "CREATE DATABASE academia;"
  ```

**"Table doesn't exist"**
- Ejecuta las migraciones:
  ```bash
  php artisan migrate --seed
  ```
- Si el problema persiste, recria la base de datos:
  ```bash
  php artisan migrate:fresh --seed
  ```
