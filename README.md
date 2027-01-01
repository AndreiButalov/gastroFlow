# GastroFlow

GastroFlow ist ein webbasiertes Restaurant-Management- und Bestellsystem. Es ermöglicht die Verwaltung von Mitarbeitern, Produkten, Kategorien, Tischen und Stationen sowie die digitale Aufnahme und Verarbeitung von Restaurantbestellungen.

Das Projekt besteht aus einem Symfony-Backend, einer Vue-Anwendung für den Service und einer Vue-Anwendung für die Küchen- und Stationsmonitore.

## Technologie-Stack

### Backend
- PHP 8.4+
- Symfony 7.4 LTS
- Doctrine ORM
- PostgreSQL 17
- Symfony Security
- REST API
- PHPUnit

### Frontends
- Vue.js 3
- TypeScript
- Vite
- Tailwind CSS 4
- Vue Router
- Pinia
- Axios
- Lucide Icons

### Infrastruktur und Kommunikation
- Docker
- Docker Compose
- Git / GitHub
- Symfony Mercure (geplante Echtzeitintegration)

---

# 1. Projektstruktur

```text
gastroFlow/
│
├── backend/
│   ├── src/
│   │   ├── Controller/
│   │   │   ├── Api/
│   │   │   └── Admin/
│   │   ├── Entity/
│   │   ├── Repository/
│   │   ├── Security/
│   │   └── Service/
│   │
│   ├── migrations/
│   ├── templates/
│   ├── public/
│   └── tests/
│
├── frontend-waiter/
│   └── src/
│       ├── components/
│       ├── router/
│       ├── services/
│       ├── stores/
│       └── views/
│
├── frontend-station/
│   └── src/
│       ├── components/
│       ├── router/
│       ├── services/
│       ├── stores/
│       └── views/
│
├── docker-compose.yml
└── README.md
```

## 2. Voraussetzungen

| Software | Version |
|---|---|
| PHP | 8.4 oder höher |
| Composer | Aktuelle Version |
| Node.js | 20 oder höher |
| npm | Wird mit Node.js installiert |
| Docker Desktop | Aktuelle Version |
| Docker Compose | Aktuelle Version |
| Git | Aktuelle Version |

### Benötigte PHP-Erweiterungen

- pdo_pgsql
- intl
- mbstring
- ctype
- iconv
- xml

Versionen überprüfen:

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

# 3. Projekt herunterladen und Datenbank starten

Repository klonen:

```powershell
git clone https://github.com/AndreiButalov/gastroFlow.git
cd gastroFlow
```

## PostgreSQL starten

Die PostgreSQL-Datenbank läuft über Docker Compose.

```powershell
docker compose up -d
```

Container überprüfen:

```powershell
docker compose ps
```

Datenbankverbindung überprüfen:

```powershell
docker exec gastroflow-db pg_isready -U gastroflow -d gastroflow
---

# 4. Symfony-Backend installieren

In das Backend-Verzeichnis wechseln:

```powershell
cd backend
```

Composer-Abhängigkeiten installieren:

```powershell
composer install
```

## Datenbank konfigurieren

Die Datei `.env.local` im Backend-Verzeichnis erstellen.

`DEIN_PASSWORT` durch das lokal konfigurierte Datenbankpasswort ersetzen.

## Datenbankmigrationen ausführen

```powershell
php bin/console doctrine:migrations:migrate
```

Optional den Datenbankstatus überprüfen:

```powershell
php bin/console doctrine:schema:validate
```

## Backend starten

Mit Symfony CLI:

```powershell
symfony server:start
```

Alternativ ohne Symfony CLI:

```powershell
php -S 127.0.0.1:8000 -t public
```

Backend-Adresse:

http://localhost:8000

---

# 5. Waiter-Frontend

Das Waiter-Frontend wird auf Service-Tablets verwendet.

Es ermöglicht Kellnern, Tische auszuwählen, Bestellungen aufzunehmen und den Status der Bestellpositionen zu verfolgen.

## Funktionen

- Dashboard mit Tisch- und Bestellübersicht
- Grafische Tischübersicht
- Auswahl von Restauranttischen
- Produkt- und Kategorieübersicht
- Aufnahme von Speisen und Getränken
- Warenkorb und Mengenverwaltung
- Bestellungen an das Backend senden
- Offene Bestellungen anzeigen
- Bestellstatus verfolgen
- Automatische Aktualisierung der Bestellübersicht

## Installation

In einem neuen PowerShell-Terminal:

```powershell
cd C:\projects\gastroFlow\frontend-waiter
```

Abhängigkeiten installieren:

```powershell
npm install
```

## Entwicklung starten

```powershell
npm run dev
```

Frontend-Adresse:

http://localhost:5173

## Produktionsbuild

```powershell
npm run build
```

---

# 6. Station-Frontend (KDS)

Das Station-Frontend ist für die Küchen-, Bar- und weiteren Stationsmonitore vorgesehen.

KDS steht für Kitchen Display System.

Jeder Monitor zeigt ausschließlich die Bestellpositionen seiner zugeordneten Station an.

## Geplante Funktionen

- Bestellungen automatisch nach Station filtern
- Neue Bestellpositionen anzeigen
- Bestellpositionen in Zubereitung setzen
- Fertige Bestellpositionen markieren
- Tisch- und Bestellinformationen anzeigen
- Statusänderungen an das Backend übertragen
- Statusänderungen an die Waiter-App übermitteln
- Echtzeitaktualisierung über Mercure

## Monitor-Aufbau

Jeder Stationsmonitor besitzt drei Bereiche:

| Bereich | Beschreibung |
|---|---|
| Neu | Neu eingegangene Bestellpositionen |
| Zubereitung | Aktuell in Bearbeitung |
| Fertig | Fertiggestellte Bestellpositionen |

Die Stationen werden dynamisch über das Backend geladen. Die Zuordnung erfolgt anhand der Station, die einem Produkt in der Datenbank zugewiesen ist.

Beispiele:

- Pizza → Küche
- Cheeseburger → Küche
- Cola → Bar
- Wasser → Bar

## Installation

In einem neuen PowerShell-Terminal:

```powershell
cd C:\projects\gastroFlow\frontend-station
```

Abhängigkeiten installieren:

```powershell
npm install
```

## Entwicklung starten

```powershell
npm run dev
```

Frontend-Adresse:

http://localhost:5174

## Produktionsbuild

```powershell
npm run build
```

---

# 7. Datenbankstruktur

Das Backend verwendet Doctrine ORM und PostgreSQL.

| Entity | Beschreibung |
|---|---|
| User | Mitarbeiter und Administratoren |
| ApiToken | API-Authentifizierung |
| Station | Küche, Bar und weitere Stationen |
| RestaurantTable | Restauranttische |
| Category | Produktkategorien |
| Product | Speisen und Getränke |
| Order | Restaurantbestellungen |
| OrderItem | Einzelne Bestellpositionen |

## Bestellstruktur

Eine Bestellung kann mehrere unterschiedliche Produkte enthalten.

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

| Status | Bedeutung |
|---|---|
| pending | Neu eingegangen |
| preparing | In Zubereitung |
| ready | Fertig |
| served | Serviert |
| cancelled | Storniert |

Dadurch können mehrere Stationen unabhängig voneinander an derselben Bestellung arbeiten.

---

# 8. REST API

Die Vue-Frontends kommunizieren mit dem Symfony-Backend über eine REST API.

## Produkt- und Kategorieverwaltung

| Methode | Endpoint | Beschreibung |
|---|---|---|
| GET | `/api/products` | Verfügbare Produkte |
| GET | `/api/categories` | Aktive Kategorien |

## Tisch- und Bestellverwaltung

| Methode | Endpoint | Beschreibung |
|---|---|---|
| GET | `/api/tables` | Restauranttische abrufen |
| GET | `/api/tables/{tableNumber}/orders` | Offene Bestellungen eines Tisches |
| POST | `/api/tables/{tableNumber}/add-items` | Produkte zur Bestellung hinzufügen |

## Stationsverwaltung

| Methode | Endpoint | Beschreibung |
|---|---|---|
| GET | `/api/stations/{stationId}/orders` | Bestellpositionen einer Station |
| PATCH | `/api/stations/{stationId}/items/{itemId}/start` | Zubereitung starten |
| PATCH | `/api/stations/{stationId}/items/{itemId}/ready` | Bestellposition als fertig markieren |

Geschützte API-Endpunkte verwenden Bearer-Token-Authentifizierung.

Die Mitarbeiterkonten werden über die Administration verwaltet.

---

# 9. Echtzeit-Kommunikation mit Mercure

Für die zukünftige Echtzeitkommunikation zwischen Backend, Waiter-Frontend und Station-Frontend ist Symfony Mercure vorgesehen.

## Ablauf

1. Der Kellner sendet eine Bestellung.
2. Symfony speichert die Bestellung und ihre Positionen in PostgreSQL.
3. Das Backend ordnet die Positionen den jeweiligen Stationen zu.
4. Mercure informiert die entsprechenden Stationsmonitore über neue Bestellungen.
5. Die Station aktualisiert den Status einer Bestellposition.
6. Symfony speichert die Statusänderung.
7. Mercure übermittelt die Statusänderung an das Waiter-Frontend.

---

# 10. Projektbereiche

## Administration (Symfony / Twig)

Die Administration dient zur Verwaltung des Restaurants.

- Dashboard
- Mitarbeiterverwaltung
- Produktverwaltung
- Kategorienverwaltung
- Tischverwaltung
- Stationsverwaltung
- Bestellhistorie und Bestellübersicht
- Monitorverwaltung
- Einstellungen
- Fiskaly / TSE

## Waiter-Frontend (Vue)

Die tägliche Bestellaufnahme und Tischverwaltung für den Service.

## Station-Frontend (Vue)

Die Bearbeitung und Statusverwaltung von Bestellpositionen durch Küche, Bar und weitere Stationen.

---

# 11. Geplante fiskaly-Integration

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

# 12. Git und sensible Dateien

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

Keine echten Produktionspasswörter, API-Schlüssel oder Zugangstoken in das Git-Repository hochladen.

---

# 13. Entwicklungsbefehle

## Symfony

```powershell
composer install
php bin/console doctrine:migrations:migrate
php bin/console lint:container
php bin/console doctrine:schema:validate
php bin/phpunit
```

## Vue – Waiter und Station

```powershell
npm install
npm run dev
npm run build
npm run type-check
```

## Docker

```powershell
docker compose up -d
docker compose ps
docker compose down
```