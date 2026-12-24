
# GastroFlow

GastroFlow ist ein webbasiertes Restaurant-Management- und Bestellsystem. Es besteht aus einem Symfony-Backend und zwei Vue-Frontends.

## Technologie-Stack

### Backend
- PHP 8.4
- Symfony 7.4 LTS
- Doctrine ORM
- PostgreSQL 17
- Symfony Security
- Symfony Mercure (Echtzeit-Kommunikation)
- REST API

### Frontend
- Vue.js 3
- TypeScript
- Vite
- Tailwind CSS 4
- Vue Router
- Pinia

### Infrastruktur
- Docker
- Docker Compose
- Git / GitHub

---

# 1. Projektstruktur

```text
gastroFlow/
│
├── backend/                 # Symfony Backend, API und Administration
│
├── frontend-waiter/         # Vue-App für Kellner und Service-Tablets
│
├── frontend-station/        # Vue-App für Küche, Bar und Grill
│
├── docker-compose.yml       # PostgreSQL Datenbank
│
└── README.md
```

---

# 2. Voraussetzungen

Vor der Installation müssen folgende Programme vorhanden sein:

| Software | Version |
|---|---|
| PHP | 8.4 oder höher |
| Composer | Aktuelle Version |
| Node.js | 20 oder höher |
| npm | Wird mit Node.js installiert |
| Docker Desktop | Aktuelle Version |
| Docker Compose | Aktuelle Version |
| Git | Aktuelle Version |
| Visual Studio Code | Empfohlen |

## PHP-Erweiterungen

Folgende PHP-Erweiterungen werden benötigt:

- pdo_pgsql
- intl
- mbstring
- ctype
- iconv
- xml

Installation überprüfen:

```powershell
php -v
composer --version
node -v
npm -v
docker --version
docker compose version
```

PHP-Erweiterungen überprüfen:

```powershell
php -m
```

---

# 3. Backend installieren

## 3.1 Repository herunterladen

Repository klonen:

```powershell
git clone https://github.com/AndreiButalov/gastroFlow.git gastroFlow
```

In das Projektverzeichnis wechseln:

```powershell
cd gastroFlow
```

## 3.2 PostgreSQL mit Docker starten

Die Datei `docker-compose.yml` befindet sich im Hauptverzeichnis des Projekts.

### docker-compose.yml

```yaml
services:
  database:
    image: postgres:17-alpine
    container_name: gastroflow-db
    restart: unless-stopped

    environment:
      POSTGRES_DB: gastroflow
      POSTGRES_USER: gastroflow
      POSTGRES_PASSWORD: gastroflow_dev_password

    ports:
      - "5433:5432"

    volumes:
      - gastroflow_postgres_data:/var/lib/postgresql/data

    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U gastroflow -d gastroflow"]
      interval: 5s
      timeout: 5s
      retries: 10

volumes:
  gastroflow_postgres_data:
```

**Wichtig:** Port 5433 wird auf Windows verwendet, weil möglicherweise bereits ein anderer PostgreSQL-Server Port 5432 belegt.

Docker Desktop starten und anschließend im Hauptverzeichnis ausführen:

```powershell
docker compose up -d
```

Container überprüfen:

```powershell
docker compose ps
```

Datenbankverbindung innerhalb des Containers überprüfen:

```powershell
docker exec gastroflow-db pg_isready -U gastroflow -d gastroflow
```

Erwartete Ausgabe:

```text
/run/postgresql:5432 - accepting connections
```

## 3.3 Symfony-Abhängigkeiten installieren

In das Backend-Verzeichnis wechseln:

```powershell
cd backend
```

Composer-Abhängigkeiten installieren:

```powershell
composer install
```

## 3.4 Datenbank konfigurieren

Im Backend-Verzeichnis die Datei `.env.local` erstellen.

Inhalt:

```dotenv
DATABASE_URL="postgresql://gastroflow:gastroflow_dev_password@127.0.0.1:5433/gastroflow?serverVersion=17&charset=utf8"
```

**Hinweis:** Das Passwort muss mit dem tatsächlich gesetzten PostgreSQL-Passwort übereinstimmen.

Die Datei `.env.local` enthält lokale Zugangsdaten und darf nicht ins Git-Repository hochgeladen werden.

## 3.5 Datenbank erstellen

Datenbankverbindung testen:

```powershell
php bin/console dbal:run-sql "SELECT current_database(), current_user;"
```

Datenbank erstellen, falls sie noch nicht existiert:

```powershell
php bin/console doctrine:database:create --if-not-exists
```

Datenbankmigrationen ausführen:

```powershell
php bin/console doctrine:migrations:migrate
```

## 3.6 Backend starten

Symfony-Entwicklungsserver starten:

```powershell
symfony server:start
```

Falls die Symfony CLI nicht installiert ist:

```powershell
php -S 127.0.0.1:8000 -t public
```

Backend-Adresse:

http://localhost:8000

---

# 4. Waiter-Frontend installieren

Das Waiter-Frontend ist für Kellner und Service-Tablets vorgesehen.

Funktionen:

- Restauranttische anzeigen
- Tische auswählen
- Bestellungen aufnehmen
- Speisen und Getränke auswählen
- Bestellungen absenden
- Bestellstatus verfolgen

## 4.1 Vue-Projekt erstellen

Ein neues PowerShell-Terminal öffnen.

In das Verzeichnis wechseln:

```powershell
cd frontend-waiter
```

Vue-Projekt erstellen:

```powershell
npm create vue@latest .
```

Empfohlene Einstellungen:

| Option | Auswahl |
|---|---|
| TypeScript | Yes |
| JSX | No |
| Vue Router | Yes |
| Pinia | Yes |
| Vitest | Optional |
| End-to-End Testing | Optional |
| ESLint | Yes |
| Prettier | Yes |

Abhängigkeiten installieren:

```powershell
npm install
```

## 4.2 Tailwind CSS 4 installieren

```powershell
npm install tailwindcss @tailwindcss/vite
```

Die Datei `vite.config.ts` öffnen und folgendermaßen konfigurieren:

```typescript
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  plugins: [
    vue(),
    tailwindcss(),
  ],
})
```

In der zentralen CSS-Datei, beispielsweise `src/assets/main.css`, folgenden Inhalt einfügen:

```css
@import "tailwindcss";
```

In `src/main.ts` sicherstellen, dass die CSS-Datei importiert wird:

```typescript
import './assets/main.css'
```

## 4.3 Waiter-Frontend starten

```powershell
npm run dev -- --host 0.0.0.0
```

Frontend-Adresse:

http://localhost:5173

---

# 5. Station-Frontend installieren

Das Station-Frontend wird für die Monitore in Küche, Bar und Grill verwendet.

Funktionen:

- Eingehende Bestellungen anzeigen
- Bestellpositionen nach Station filtern
- Bestellungen bearbeiten
- Bestellpositionen als fertig markieren
- Statusänderungen in Echtzeit empfangen

## 5.1 Vue-Projekt erstellen

Ein neues PowerShell-Terminal öffnen.

In das Verzeichnis wechseln:

```powershell
cd frontend-station
```

Vue-Projekt erstellen:

```powershell
npm create vue@latest .
```

Empfohlene Einstellungen:

| Option | Auswahl |
|---|---|
| TypeScript | Yes |
| JSX | No |
| Vue Router | Yes |
| Pinia | Yes |
| Vitest | Optional |
| End-to-End Testing | Optional |
| ESLint | Yes |
| Prettier | Yes |

Abhängigkeiten installieren:

```powershell
npm install
```

## 5.2 Tailwind CSS 4 installieren

```powershell
npm install tailwindcss @tailwindcss/vite
```

Die Datei `vite.config.ts` konfigurieren:

```typescript
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  plugins: [
    vue(),
    tailwindcss(),
  ],

  server: {
    port: 5174,
  },
})
```

In der zentralen CSS-Datei:

```css
@import "tailwindcss";
```

In `src/main.ts` den CSS-Import sicherstellen:

```typescript
import './assets/main.css'
```

## 5.3 Station-Frontend starten

```powershell
npm run dev -- --host 0.0.0.0
```

Frontend-Adresse:

http://localhost:5174

---

# 6. Alle Dienste starten

Für die Entwicklung werden vier Dienste benötigt.

| Dienst | Port | Adresse |
|---|---:|---|
| PostgreSQL | 5433 | 127.0.0.1:5433 |
| Symfony Backend | 8000 | http://localhost:8000 |
| Waiter Frontend | 5173 | http://localhost:5173 |
| Station Frontend | 5174 | http://localhost:5174 |

Die Dienste werden jeweils in einem eigenen Terminal gestartet.

### PostgreSQL

Im Hauptverzeichnis:

```powershell
docker compose up -d
```

### Symfony

Im Backend-Verzeichnis:

```powershell
php -S 127.0.0.1:8000 -t public
```

### Waiter

Im Ordner `frontend-waiter`:

```powershell
npm run dev
```

### Station

Im Ordner `frontend-station`:

```powershell
npm run dev
```

---

# 7. Datenbankstruktur

Geplante Datenbank-Entities:

| Entity | Beschreibung |
|---|---|
| User | Mitarbeiter und Administratoren |
| Station | Küche, Bar, Grill |
| RestaurantTable | Restauranttische |
| Category | Speisekarten-Kategorien |
| Dish | Speisen und Getränke |
| Order | Bestellungen |
| OrderItem | Einzelne Bestellpositionen |

## Bestellablauf

Eine Bestellung kann mehrere Positionen enthalten.

Beispiel:

```text
Tisch 5
│
└── Bestellung
    │
    ├── Pizza Margherita
    │   └── Station: Küche
    │
    ├── Cola
    │   └── Station: Bar
    │
    └── Steak
        └── Station: Grill
```

Jede Bestellposition besitzt einen eigenen Status.

Mögliche Status:

- pending
- preparing
- ready
- served
- cancelled

Dadurch können Küche, Bar und Grill unabhängig voneinander arbeiten.

---

# 8. Echtzeit-Kommunikation mit Mercure

Für die Kommunikation zwischen Backend, Waiter-Frontend und Station-Frontend wird Symfony Mercure verwendet.

Geplante Funktionen:

- Neue Bestellungen werden automatisch an die zuständige Station übertragen.
- Die Küche sieht nur ihre eigenen Bestellpositionen.
- Die Bar sieht nur Getränke.
- Der Grill sieht nur Grillgerichte.
- Statusänderungen werden in Echtzeit an das Waiter-Frontend übertragen.

Die Mercure-Integration wird im weiteren Projektverlauf eingerichtet.

---

# 9. Geplante fiskaly-Integration

Für die spätere gesetzeskonforme Kassenintegration ist fiskaly vorgesehen.

Die fiskaly-Integration wird getrennt von der normalen Bestellverwaltung entwickelt.

Geplante Struktur:

```text
backend/
└── src/
    └── Service/
        └── Fiscal/
            ├── FiskalyService.php
            ├── FiscalTransactionService.php
            └── FiscalReceiptService.php
```

Die Integration wird erst umgesetzt, wenn die grundlegende Bestell- und Kassenlogik funktioniert.

---

# 10. Git und sensible Dateien

Folgende Dateien und Ordner dürfen nicht ins Repository hochgeladen werden:

```gitignore
/backend/.env.local
/backend/.env.*.local
/backend/vendor/
/backend/var/

/frontend-waiter/node_modules/
/frontend-waiter/dist/

/frontend-station/node_modules/
/frontend-station/dist/
```

Keine echten Produktionspasswörter oder API-Schlüssel in das Git-Repository hochladen.

Für den Produktivbetrieb müssen Zugangsdaten über sichere Umgebungsvariablen bereitgestellt werden.

---

# 11. Wichtige Entwicklerbefehle

### Symfony

```powershell
php bin/console about
```

```powershell
php bin/console cache:clear
```

```powershell
php bin/console make:entity
```

```powershell
php bin/console make:migration
```

```powershell
php bin/console doctrine:migrations:migrate
```

```powershell
php bin/console dbal:run-sql "SELECT * FROM station;"
```

### Vue

```powershell
npm install
```

```powershell
npm run dev
```

```powershell
npm run build
```

### Docker

```powershell
docker compose up -d
```

```powershell
docker compose down
```

```powershell
docker compose ps
```

**Achtung:** `docker compose down -v` löscht zusätzlich die Datenbank-Volumes und damit die darin gespeicherten Daten. Diesen Befehl nicht verwenden, wenn die Daten erhalten bleiben sollen.

---

# 12. Projektstatus

GastroFlow wird schrittweise entwickelt.

Bereits eingerichtet:

- Symfony 7.4 LTS
- PostgreSQL 17 mit Docker
- Doctrine ORM
- Datenbankverbindung
- User-Entity
- Station-Entity
- Erste Datenbankmigrationen

Als Nächstes geplant:

- RestaurantTable-Entity
- Category-Entity
- Dish-Entity
- Order-Entity
- OrderItem-Entity
- Authentifizierung und Rollenverwaltung
- REST API
- Vue Waiter-Frontend
- Vue Station-Frontend
- Mercure-Echtzeitkommunikation
- fiskaly-Integration

---

**GastroFlow – Restaurant Management & Ordering System**
