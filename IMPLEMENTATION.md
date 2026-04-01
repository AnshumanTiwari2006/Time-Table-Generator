# TIMETABLE GENERATOR — FULL IMPLEMENTATION SPEC
> **For AI Code Generation** · Stack: XAMPP (Apache + PHP 8+ + MySQL) · Vanilla JS · HTML · CSS · No frameworks, no build tools.

---

## PROJECT STRUCTURE

Generate every file listed below. All files live inside `htdocs/timetable-gen/`.

```
htdocs/timetable-gen/
├── index.html                        ← redirect to pages/dashboard.html
├── .htaccess                         ← URL rewriting for API
├── pages/
│   ├── dashboard.html
│   ├── generate.html
│   ├── timetable.html
│   ├── courses.html
│   ├── instructors.html
│   ├── rooms.html
│   ├── sections.html
│   ├── snapshots.html
│   └── login.html
├── assets/
│   ├── css/
│   │   ├── tokens.css                ← design system variables
│   │   ├── layout.css                ← sidebar + main layout
│   │   ├── components.css            ← buttons, badges, modals, toasts, tables
│   │   ├── timetable-grid.css        ← timetable grid specific styles
│   │   └── animations.css            ← all @keyframes
│   └── js/
│       ├── api.js                    ← all fetch() wrappers
│       ├── solver.js                 ← CSP engine
│       ├── timetable-grid.js         ← grid render + drag-drop
│       ├── export.js                 ← CSV + PDF export
│       ├── data-table.js             ← reusable sort/search/paginate table
│       ├── toast.js                  ← toast notification system
│       └── pages/
│           ├── dashboard.js
│           ├── generate.js
│           ├── courses.js
│           ├── instructors.js
│           ├── rooms.js
│           ├── sections.js
│           └── snapshots.js
├── api/
│   ├── index.php                     ← router
│   ├── config/
│   │   └── db.php                    ← PDO connection
│   ├── middleware/
│   │   └── auth.php                  ← session check
│   ├── helpers/
│   │   └── response.php              ← json_response() helper
│   └── endpoints/
│       ├── auth.php
│       ├── courses.php
│       ├── instructors.php
│       ├── rooms.php
│       ├── sections.php
│       ├── timeslots.php
│       ├── offerings.php
│       ├── availability.php
│       ├── timetable.php
│       ├── generate.php
│       └── snapshots.php
└── db/
    ├── schema.sql
    └── seed.sql
```

---

## 1. DATABASE — `db/schema.sql`

Generate complete SQL. Use `CREATE TABLE IF NOT EXISTS`. All tables use `InnoDB`, `utf8mb4`, `CHARSET=utf8mb4`.

```sql
CREATE DATABASE IF NOT EXISTS timetable_gen CHARACTER SET utf8mb4;
USE timetable_gen;
```

### Tables (generate all with exact column specs)

**`departments`**
- `id` INT AUTO_INCREMENT PK
- `name` VARCHAR(100) NOT NULL UNIQUE
- `code` VARCHAR(10) NOT NULL UNIQUE
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

**`courses`**
- `id` INT AUTO_INCREMENT PK
- `department_id` INT NOT NULL → FK departments(id) ON DELETE CASCADE
- `code` VARCHAR(20) NOT NULL UNIQUE
- `name` VARCHAR(150) NOT NULL
- `credits` TINYINT NOT NULL DEFAULT 3
- `sessions_per_week` TINYINT NOT NULL DEFAULT 3
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

**`instructors`**
- `id` INT AUTO_INCREMENT PK
- `name` VARCHAR(100) NOT NULL
- `email` VARCHAR(150) NOT NULL UNIQUE
- `department_id` INT → FK departments(id) ON DELETE SET NULL
- `max_hours_per_week` TINYINT NOT NULL DEFAULT 20
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

**`rooms`**
- `id` INT AUTO_INCREMENT PK
- `name` VARCHAR(50) NOT NULL UNIQUE
- `capacity` INT NOT NULL DEFAULT 30
- `type` ENUM('lecture','lab','seminar') NOT NULL DEFAULT 'lecture'
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

**`sections`**
- `id` INT AUTO_INCREMENT PK
- `name` VARCHAR(50) NOT NULL
- `department_id` INT NOT NULL → FK departments(id) ON DELETE CASCADE
- `semester` TINYINT NOT NULL
- `year` YEAR NOT NULL
- `student_count` INT NOT NULL DEFAULT 30
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

**`timeslots`**
- `id` INT AUTO_INCREMENT PK
- `day` ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL
- `period` TINYINT NOT NULL COMMENT '1-8'
- `start_time` TIME NOT NULL
- `end_time` TIME NOT NULL
- UNIQUE KEY `uq_slot` (`day`,`period`)

**`course_offerings`**
- `id` INT AUTO_INCREMENT PK
- `course_id` INT NOT NULL → FK courses(id) ON DELETE CASCADE
- `section_id` INT NOT NULL → FK sections(id) ON DELETE CASCADE
- `instructor_id` INT NOT NULL → FK instructors(id)
- `semester` TINYINT NOT NULL
- `year` YEAR NOT NULL
- UNIQUE KEY `uq_offering` (`course_id`,`section_id`,`semester`,`year`)

**`instructor_availability`**
- `id` INT AUTO_INCREMENT PK
- `instructor_id` INT NOT NULL → FK instructors(id) ON DELETE CASCADE
- `timeslot_id` INT NOT NULL → FK timeslots(id) ON DELETE CASCADE
- `is_available` TINYINT(1) NOT NULL DEFAULT 1
- UNIQUE KEY `uq_avail` (`instructor_id`,`timeslot_id`)

**`schedule_snapshots`**
- `id` INT AUTO_INCREMENT PK
- `label` VARCHAR(100) NOT NULL
- `department_id` INT → FK departments(id)
- `semester` TINYINT NOT NULL
- `year` YEAR NOT NULL
- `score` DECIMAL(5,2) DEFAULT NULL
- `is_active` TINYINT(1) NOT NULL DEFAULT 0
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

**`timetable_entries`**
- `id` INT AUTO_INCREMENT PK
- `snapshot_id` INT NOT NULL → FK schedule_snapshots(id) ON DELETE CASCADE
- `offering_id` INT NOT NULL → FK course_offerings(id)
- `timeslot_id` INT NOT NULL → FK timeslots(id)
- `room_id` INT NOT NULL → FK rooms(id)
- UNIQUE KEY `uq_entry` (`snapshot_id`,`timeslot_id`,`room_id`)

**`admin_users`**
- `id` INT AUTO_INCREMENT PK
- `username` VARCHAR(50) NOT NULL UNIQUE
- `password_hash` VARCHAR(255) NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

### Indexes (add after tables)
```sql
CREATE INDEX idx_offerings_instructor ON course_offerings(instructor_id);
CREATE INDEX idx_offerings_section ON course_offerings(section_id);
CREATE INDEX idx_entries_snapshot ON timetable_entries(snapshot_id);
CREATE INDEX idx_entries_timeslot ON timetable_entries(timeslot_id);
CREATE INDEX idx_entries_room ON timetable_entries(room_id);
CREATE INDEX idx_avail_instructor ON instructor_availability(instructor_id);
```

---

## 2. DATABASE — `db/seed.sql`

Generate realistic seed data:
- 3 departments: Computer Science (CS), Information Technology (IT), Electronics (EC)
- 8 courses per department (24 total), varying credits and sessions_per_week
- 6 instructors (2 per department), realistic names
- 10 rooms: 6 lecture halls (cap 60), 2 labs (cap 30), 2 seminar (cap 20)
- Timeslots: Monday–Saturday, 8 periods. Period 1 = 09:00–10:00, Period 2 = 10:00–11:00, etc. Period 5 = 13:00–14:00 (lunch, skip or mark unavailable). Total 48 timeslots.
- 1 section per department per semester: CS-A, IT-A, EC-A, semester=4, year=2025
- 10 course_offerings linking above
- instructor_availability: all instructors available all slots EXCEPT Saturdays and Period 5 (lunch)
- 1 admin user: username=`admin`, password=`admin123` (store as `password_hash('admin123', PASSWORD_BCRYPT)` — generate the hash literal in SQL)

---

## 3. PHP CONFIG — `api/config/db.php`

```php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'timetable_gen');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
```

---

## 4. PHP HELPERS — `api/helpers/response.php`

```php
<?php
function json_response(mixed $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    echo json_encode($data);
    exit;
}

function get_body(): array {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

function require_auth(): void {
    session_start();
    if (empty($_SESSION['admin_id'])) {
        json_response(['error' => 'Unauthorized'], 401);
    }
}
```

---

## 5. PHP ROUTER — `api/index.php`

Route on `$_SERVER['REQUEST_URI']` (strip query string and leading path) and `$_SERVER['REQUEST_METHOD']`.

Handle OPTIONS preflight: respond 200 immediately.

Route map (generate full switch/if-else):
```
GET    /api/courses              → courses.php → getAll()
POST   /api/courses              → courses.php → create()   [auth]
PUT    /api/courses/{id}         → courses.php → update($id) [auth]
DELETE /api/courses/{id}         → courses.php → delete($id) [auth]

GET    /api/instructors          → instructors.php → getAll()
POST   /api/instructors          → instructors.php → create() [auth]
PUT    /api/instructors/{id}     → instructors.php → update($id) [auth]
DELETE /api/instructors/{id}     → instructors.php → delete($id) [auth]

GET    /api/rooms                → rooms.php → getAll()
POST   /api/rooms                → rooms.php → create() [auth]
PUT    /api/rooms/{id}           → rooms.php → update($id) [auth]
DELETE /api/rooms/{id}           → rooms.php → delete($id) [auth]

GET    /api/sections             → sections.php → getAll()
POST   /api/sections             → sections.php → create() [auth]
PUT    /api/sections/{id}        → sections.php → update($id) [auth]
DELETE /api/sections/{id}        → sections.php → delete($id) [auth]

GET    /api/timeslots            → timeslots.php → getAll()

GET    /api/offerings            → offerings.php → getAll()
POST   /api/offerings            → offerings.php → create() [auth]
DELETE /api/offerings/{id}       → offerings.php → delete($id) [auth]

GET    /api/instructors/{id}/availability      → availability.php → get($id)
POST   /api/instructors/{id}/availability      → availability.php → save($id) [auth]

POST   /api/generate             → generate.php → run() [auth]

GET    /api/snapshots            → snapshots.php → getAll()
GET    /api/snapshots/{id}       → snapshots.php → getOne($id)
DELETE /api/snapshots/{id}       → snapshots.php → delete($id) [auth]
POST   /api/snapshots/{id}/activate → snapshots.php → activate($id) [auth]

PATCH  /api/timetable/entries/{id} → timetable.php → updateEntry($id) [auth]

POST   /api/auth/login           → auth.php → login()
POST   /api/auth/logout          → auth.php → logout()
GET    /api/auth/check           → auth.php → check()
```

---

## 6. PHP ENDPOINTS

Generate each file fully. Every function uses PDO prepared statements. No raw SQL concatenation. Always return via `json_response()`.

### `api/endpoints/auth.php`

**`login()`**: Accept `{username, password}` from body. Fetch admin by username. `password_verify()`. On success: `session_start()`, set `$_SESSION['admin_id']`. Return `{success: true, username}`. On fail: 401.

**`logout()`**: `session_start()`, `session_destroy()`. Return `{success: true}`.

**`check()`**: `session_start()`. Return `{authenticated: bool}`.

---

### `api/endpoints/courses.php`

**`getAll()`**: JOIN with departments. Return array of `{id, code, name, credits, sessions_per_week, department_id, department_name}`.

**`create()`**: Validate required fields: `code, name, department_id, credits, sessions_per_week`. Insert. Return new record with 201.

**`update($id)`**: Accept partial body. Build dynamic SET clause. Return updated record.

**`delete($id)`**: Check if any offerings reference this course first — if yes return 409 with message. Else delete.

---

### `api/endpoints/instructors.php`

Same CRUD pattern. `getAll()` JOINs departments. Include `availability_count` (count of available slots) via subquery.

---

### `api/endpoints/rooms.php`

CRUD. `getAll()` returns all columns including `type` and `capacity`.

---

### `api/endpoints/sections.php`

CRUD. `getAll()` JOINs departments. Returns `{id, name, department_id, department_name, semester, year, student_count}`.

---

### `api/endpoints/timeslots.php`

**`getAll()`**: Return all timeslots ordered by FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), period. Return `{id, day, period, start_time, end_time}`.

---

### `api/endpoints/offerings.php`

**`getAll()`**: JOIN courses, sections, instructors. Accept optional query params: `?semester=&year=&department_id=`. Return `{id, course_id, course_code, course_name, section_id, section_name, instructor_id, instructor_name, semester, year}`.

**`create()`**: Validate. Check for duplicate offering. Insert.

**`delete($id)`**: Check for timetable_entries referencing this offering — if yes 409. Else delete.

---

### `api/endpoints/availability.php`

**`get($instructor_id)`**: Return all 48 timeslots with `is_available` flag for this instructor. If no row exists for a slot, default `is_available = 1`.

**`save($instructor_id)`**: Accept body `{slots: [{timeslot_id, is_available}]}`. Use `INSERT INTO ... ON DUPLICATE KEY UPDATE` for each slot.

---

### `api/endpoints/generate.php`

**`run()`**: 
1. Accept body: `{department_id, semester, year, label, options: {max_consecutive, prefer_morning}}`.
2. Fetch all offerings for that department+semester+year with instructor, section, course details.
3. Fetch all timeslots.
4. Fetch all rooms.
5. Fetch instructor_availability for all relevant instructors.
6. Return a structured JSON that the client-side solver will use:
```json
{
  "offerings": [...],
  "timeslots": [...],
  "rooms": [...],
  "availability": { "instructor_id": [timeslot_ids_available] },
  "options": {...},
  "meta": { "department_id": 1, "semester": 4, "year": 2025, "label": "..." }
}
```
This endpoint does NOT run the solver — it only fetches constraints. The solver runs client-side in JS. The client then POSTs results back.

Also generate **`save()`** handler on `POST /api/generate/save`:
- Accept `{meta, entries: [{offering_id, timeslot_id, room_id}], score}`.
- Create a new `schedule_snapshots` record.
- Bulk insert all entries into `timetable_entries`.
- Return `{snapshot_id, created_at}`.

---

### `api/endpoints/snapshots.php`

**`getAll()`**: Return all snapshots ordered by `created_at DESC`. JOIN departments.

**`getOne($id)`**: Return snapshot + all timetable_entries with full JOINs (course code, instructor name, room name, section name, timeslot day/period/times).

**`delete($id)`**: Delete snapshot (CASCADE handles entries).

**`activate($id)`**: Set `is_active=1` for this snapshot, `is_active=0` for all others of same department+semester+year.

---

### `api/endpoints/timetable.php`

**`updateEntry($id)`**: Accept `{timeslot_id, room_id}`. Before updating, run conflict check:
- Query: does any other entry in same snapshot have same timeslot + room? → 409 room conflict.
- Query: does offering's instructor have another entry at same timeslot in same snapshot? → 409 instructor conflict.
- If clear: update and return updated entry.

---

## 7. `.htaccess`

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ api/index.php [QSA,L]
```

---

## 8. CSS — `assets/css/tokens.css`

Define all CSS custom properties. Dark theme as default. Light theme via `[data-theme="light"]`.

```css
:root {
  /* Backgrounds */
  --bg-base: #0D1117;
  --bg-surface: #161B22;
  --bg-elevated: #21262D;
  --bg-hover: #30363D;

  /* Text */
  --text-primary: #E6EDF3;
  --text-secondary: #8B949E;
  --text-muted: #484F58;

  /* Accent */
  --accent: #00C9A7;
  --accent-dim: rgba(0, 201, 167, 0.15);
  --accent-hover: #00DDB8;

  /* Borders */
  --border: #30363D;
  --border-subtle: #21262D;

  /* Semantic */
  --color-success: #3FB950;
  --color-warning: #D29922;
  --color-danger: #F85149;
  --color-info: #58A6FF;

  /* Department colors (8) — soft, low saturation */
  --dept-0: rgba(88, 166, 255, 0.18);
  --dept-1: rgba(63, 185, 80, 0.18);
  --dept-2: rgba(210, 153, 34, 0.18);
  --dept-3: rgba(248, 81, 73, 0.18);
  --dept-4: rgba(188, 140, 255, 0.18);
  --dept-5: rgba(255, 123, 114, 0.18);
  --dept-6: rgba(0, 201, 167, 0.18);
  --dept-7: rgba(255, 166, 87, 0.18);

  /* Typography */
  --font-sans: 'DM Sans', system-ui, sans-serif;
  --font-mono: 'Space Mono', 'Courier New', monospace;

  /* Spacing */
  --radius-sm: 4px;
  --radius-md: 8px;
  --radius-lg: 12px;
  --radius-pill: 999px;

  /* Sidebar */
  --sidebar-width: 240px;
}

[data-theme="light"] {
  --bg-base: #F6F8FA;
  --bg-surface: #FFFFFF;
  --bg-elevated: #F0F2F4;
  --bg-hover: #E8EAED;
  --text-primary: #1C2128;
  --text-secondary: #57606A;
  --text-muted: #8C959F;
  --border: #D0D7DE;
  --border-subtle: #E8EAED;
}

* { box-sizing: border-box; margin: 0; padding: 0; }
html, body { height: 100%; font-family: var(--font-sans); background: var(--bg-base); color: var(--text-primary); font-size: 14px; line-height: 1.6; }
```

---

## 9. CSS — `assets/css/layout.css`

```css
/* App shell: sidebar + main */
.app-shell {
  display: flex;
  min-height: 100vh;
}

/* Sidebar */
.sidebar {
  width: var(--sidebar-width);
  background: var(--bg-surface);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; left: 0; bottom: 0;
  z-index: 100;
  overflow-y: auto;
}

.sidebar-logo {
  padding: 20px 16px 16px;
  border-bottom: 1px solid var(--border);
}
.sidebar-logo .logo-mark {
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--accent);
  letter-spacing: 0.1em;
  text-transform: uppercase;
  margin-bottom: 2px;
}
.sidebar-logo .logo-name {
  font-size: 15px;
  font-weight: 600;
  color: var(--text-primary);
}

.nav-section-label {
  font-size: 10px;
  font-family: var(--font-mono);
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: var(--text-muted);
  padding: 16px 16px 6px;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 16px;
  color: var(--text-secondary);
  text-decoration: none;
  font-size: 13px;
  border-left: 2px solid transparent;
  transition: all 0.15s;
  cursor: pointer;
}
.nav-item:hover {
  background: var(--bg-hover);
  color: var(--text-primary);
}
.nav-item.active {
  border-left-color: var(--accent);
  background: var(--accent-dim);
  color: var(--accent);
}
.nav-item svg { width: 15px; height: 15px; flex-shrink: 0; }

.sidebar-footer {
  margin-top: auto;
  padding: 12px 16px;
  border-top: 1px solid var(--border);
}

/* Main content */
.main-content {
  margin-left: var(--sidebar-width);
  flex: 1;
  padding: 28px 32px;
  max-width: calc(100vw - var(--sidebar-width));
}

.page-header {
  margin-bottom: 24px;
}
.page-header h1 {
  font-size: 20px;
  font-weight: 600;
  margin-bottom: 4px;
}
.page-header p {
  color: var(--text-secondary);
  font-size: 13px;
}

/* Top bar */
.top-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
  gap: 12px;
  flex-wrap: wrap;
}

/* Responsive */
@media (max-width: 768px) {
  .sidebar { transform: translateX(-100%); transition: transform 0.2s; }
  .sidebar.open { transform: translateX(0); }
  .main-content { margin-left: 0; padding: 16px; max-width: 100vw; }
}
```

---

## 10. CSS — `assets/css/components.css`

Generate complete styles for every component below.

### Buttons
```css
.btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 7px 16px; border-radius: var(--radius-md);
  font-size: 13px; font-weight: 500; font-family: var(--font-sans);
  border: 1px solid var(--border); background: transparent;
  color: var(--text-primary); cursor: pointer;
  transition: all 0.12s; text-decoration: none;
}
.btn:hover { background: var(--bg-hover); }
.btn:active { transform: scale(0.97); }
.btn-primary { background: var(--accent); border-color: var(--accent); color: #000; }
.btn-primary:hover { background: var(--accent-hover); border-color: var(--accent-hover); }
.btn-danger { border-color: var(--color-danger); color: var(--color-danger); }
.btn-danger:hover { background: rgba(248,81,73,0.1); }
.btn-sm { padding: 4px 10px; font-size: 12px; }
.btn-icon { padding: 6px; width: 32px; height: 32px; justify-content: center; }
```

### Cards
```css
.card {
  background: var(--bg-surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 20px;
}
.card-header {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 16px;
}
.card-title { font-size: 14px; font-weight: 600; }
```

### Stat Cards
```css
.stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin-bottom: 24px; }
.stat-card {
  background: var(--bg-surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  padding: 16px;
}
.stat-card .stat-label { font-size: 11px; font-family: var(--font-mono); text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-secondary); margin-bottom: 6px; }
.stat-card .stat-value { font-size: 26px; font-weight: 600; color: var(--text-primary); }
.stat-card .stat-sub { font-size: 11px; color: var(--text-muted); margin-top: 2px; }
```

### Badges / Pills
```css
.badge {
  display: inline-flex; align-items: center;
  padding: 2px 8px; border-radius: var(--radius-pill);
  font-size: 11px; font-family: var(--font-mono);
  border: 1px solid;
}
.badge-accent { background: var(--accent-dim); color: var(--accent); border-color: var(--accent); }
.badge-success { background: rgba(63,185,80,0.15); color: var(--color-success); border-color: var(--color-success); }
.badge-warning { background: rgba(210,153,34,0.15); color: var(--color-warning); border-color: var(--color-warning); }
.badge-danger { background: rgba(248,81,73,0.15); color: var(--color-danger); border-color: var(--color-danger); }
.badge-neutral { background: var(--bg-elevated); color: var(--text-secondary); border-color: var(--border); }
```

### Form Elements
```css
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-size: 12px; font-weight: 500; color: var(--text-secondary); margin-bottom: 5px; }
.form-input, .form-select, .form-textarea {
  width: 100%; padding: 8px 12px;
  background: var(--bg-base); border: 1px solid var(--border);
  border-radius: var(--radius-md); color: var(--text-primary);
  font-family: var(--font-sans); font-size: 13px;
  transition: border-color 0.15s;
}
.form-input:focus, .form-select:focus, .form-textarea:focus {
  outline: none; border-color: var(--accent);
  box-shadow: 0 0 0 3px var(--accent-dim);
}
.form-input.error { border-color: var(--color-danger); }
.form-input.error:focus { box-shadow: 0 0 0 3px rgba(248,81,73,0.15); }
.form-error { font-size: 11px; color: var(--color-danger); margin-top: 4px; }
```

### Modal
```css
.modal-overlay {
  position: fixed; inset: 0;
  background: rgba(0,0,0,0.6);
  display: flex; align-items: center; justify-content: center;
  z-index: 1000; padding: 20px;
  animation: fadeIn 0.15s ease;
}
.modal-overlay.hidden { display: none; }
.modal {
  background: var(--bg-surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 24px; width: 100%; max-width: 480px;
  animation: slideUp 0.2s ease;
}
.modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
.modal-title { font-size: 15px; font-weight: 600; }
.modal-footer { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }
```

### Data Table
```css
.data-table-wrapper { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th {
  text-align: left; padding: 10px 12px;
  font-size: 11px; font-family: var(--font-mono);
  text-transform: uppercase; letter-spacing: 0.08em;
  color: var(--text-secondary); border-bottom: 1px solid var(--border);
  cursor: pointer; white-space: nowrap; user-select: none;
}
.data-table th:hover { color: var(--text-primary); }
.data-table th .sort-arrow { margin-left: 4px; opacity: 0.4; }
.data-table th.sort-asc .sort-arrow::after { content: '↑'; opacity: 1; }
.data-table th.sort-desc .sort-arrow::after { content: '↓'; opacity: 1; }
.data-table td { padding: 11px 12px; border-bottom: 1px solid var(--border-subtle); font-size: 13px; }
.data-table tr:hover td { background: var(--bg-hover); }
.data-table tr.deleting td { background: rgba(248,81,73,0.08); }
.table-search {
  width: 100%; padding: 8px 12px; margin-bottom: 12px;
  background: var(--bg-base); border: 1px solid var(--border);
  border-radius: var(--radius-md); color: var(--text-primary); font-size: 13px;
}
.table-search:focus { outline: none; border-color: var(--accent); }
.pagination { display: flex; align-items: center; gap: 6px; margin-top: 12px; justify-content: flex-end; }
.pagination .page-info { font-size: 12px; color: var(--text-secondary); font-family: var(--font-mono); }
```

### Toast
```css
.toast-container { position: fixed; bottom: 20px; right: 20px; display: flex; flex-direction: column; gap: 8px; z-index: 9999; }
.toast {
  background: var(--bg-elevated); border: 1px solid var(--border);
  border-radius: var(--radius-md); padding: 12px 16px;
  min-width: 260px; max-width: 360px;
  display: flex; align-items: flex-start; gap: 10px;
  animation: slideInRight 0.25s ease;
  position: relative; overflow: hidden;
}
.toast.removing { animation: slideOutRight 0.25s ease forwards; }
.toast-icon { font-size: 14px; margin-top: 1px; flex-shrink: 0; }
.toast-body {}
.toast-title { font-size: 13px; font-weight: 500; margin-bottom: 2px; }
.toast-msg { font-size: 12px; color: var(--text-secondary); }
.toast-progress {
  position: absolute; bottom: 0; left: 0; height: 2px;
  background: var(--accent); animation: toastProgress 4s linear forwards;
}
.toast.success { border-left: 3px solid var(--color-success); }
.toast.error { border-left: 3px solid var(--color-danger); }
.toast.warning { border-left: 3px solid var(--color-warning); }
```

---

## 11. CSS — `assets/css/timetable-grid.css`

```css
/* Filter bar above grid */
.timetable-filters {
  display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap;
}
.timetable-filters select {
  padding: 6px 10px; background: var(--bg-surface);
  border: 1px solid var(--border); border-radius: var(--radius-md);
  color: var(--text-primary); font-size: 12px; cursor: pointer;
}

/* Grid container */
.timetable-scroll { overflow-x: auto; }
.timetable-grid {
  display: grid;
  /* Column 0: period labels, columns 1-6: Mon-Sat */
  grid-template-columns: 70px repeat(6, minmax(140px, 1fr));
  gap: 1px;
  background: var(--border);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  overflow: hidden;
  min-width: 900px;
}

/* Header cells (day names) */
.tg-header {
  background: var(--bg-elevated);
  padding: 10px 8px;
  font-size: 11px; font-family: var(--font-mono);
  text-transform: uppercase; letter-spacing: 0.08em;
  color: var(--text-secondary); text-align: center;
  position: sticky; top: 0; z-index: 10;
}
.tg-header.corner { background: var(--bg-surface); }

/* Period label cells */
.tg-period {
  background: var(--bg-elevated);
  padding: 8px 6px;
  font-size: 10px; font-family: var(--font-mono);
  color: var(--text-muted); text-align: right;
  display: flex; flex-direction: column; justify-content: center; align-items: flex-end;
  gap: 2px;
}
.tg-period .period-num { font-size: 12px; font-weight: 700; color: var(--text-secondary); }
.tg-period .period-time { font-size: 9px; }

/* Regular cells */
.tg-cell {
  background: var(--bg-surface);
  padding: 8px;
  min-height: 80px;
  position: relative;
  cursor: default;
  transition: background 0.1s;
}
.tg-cell.empty {
  display: flex; align-items: center; justify-content: center;
  color: var(--text-muted); font-size: 11px;
  border: 2px dashed transparent;
}
.tg-cell.empty.drag-over {
  border-color: var(--accent);
  background: var(--accent-dim);
}
.tg-cell.has-entry { cursor: grab; }
.tg-cell.has-entry:active { cursor: grabbing; }
.tg-cell.dragging { opacity: 0.5; }
.tg-cell.conflict-highlight { background: rgba(248,81,73,0.1) !important; }

/* Entry content inside a cell */
.tg-entry {
  height: 100%;
  border-radius: var(--radius-sm);
  padding: 6px 8px;
  display: flex; flex-direction: column; gap: 2px;
}
.tg-entry-top {
  display: flex; justify-content: space-between; align-items: flex-start;
}
.tg-entry-code {
  font-family: var(--font-mono); font-size: 10px;
  font-weight: 700; color: var(--accent);
}
.tg-entry-room {
  font-family: var(--font-mono); font-size: 9px;
  background: var(--bg-elevated); color: var(--text-secondary);
  padding: 1px 5px; border-radius: var(--radius-pill);
}
.tg-entry-name { font-size: 11px; font-weight: 500; color: var(--text-primary); }
.tg-entry-instructor { font-size: 11px; color: var(--text-secondary); }
.tg-entry-section { font-size: 10px; color: var(--text-muted); font-family: var(--font-mono); }

/* Tooltip on hover */
.tg-tooltip {
  position: absolute; z-index: 50;
  bottom: calc(100% + 6px); left: 0;
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  padding: 10px 12px; min-width: 200px;
  font-size: 12px; pointer-events: none;
  box-shadow: 0 4px 12px rgba(0,0,0,0.3);
  display: none;
}
.tg-cell:hover .tg-tooltip { display: block; }
.tg-tooltip-row { display: flex; justify-content: space-between; gap: 16px; margin-bottom: 3px; }
.tg-tooltip-label { color: var(--text-secondary); }
.tg-tooltip-value { font-weight: 500; color: var(--text-primary); }

/* Availability matrix */
.avail-matrix {
  display: grid;
  grid-template-columns: 80px repeat(6, 1fr);
  gap: 3px;
}
.avail-cell {
  height: 36px; border-radius: var(--radius-sm);
  border: 1px solid var(--border);
  background: rgba(63,185,80,0.15);
  cursor: pointer; transition: all 0.1s;
  display: flex; align-items: center; justify-content: center;
  font-size: 10px; color: var(--color-success);
}
.avail-cell.blocked { background: rgba(248,81,73,0.15); color: var(--color-danger); }
.avail-cell:hover { filter: brightness(1.3); }
.avail-header { font-size: 10px; font-family: var(--font-mono); color: var(--text-muted); text-align: center; padding: 4px; }
```

---

## 12. CSS — `assets/css/animations.css`

```css
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes fadeOut { from { opacity: 1; } to { opacity: 0; } }
@keyframes slideUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
@keyframes slideInRight { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }
@keyframes slideOutRight { from { opacity: 1; transform: translateX(0); } to { opacity: 0; transform: translateX(20px); } }
@keyframes toastProgress { from { width: 100%; } to { width: 0%; } }
@keyframes shake { 0%,100%{transform:translateX(0)} 20%{transform:translateX(-6px)} 40%{transform:translateX(6px)} 60%{transform:translateX(-4px)} 80%{transform:translateX(4px)} }
@keyframes spin { to { transform: rotate(360deg); } }
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.5} }
@keyframes countUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

.animate-shake { animation: shake 0.4s ease; }
.animate-spin { animation: spin 0.8s linear infinite; }
.animate-pulse { animation: pulse 1.5s ease-in-out infinite; }

/* Generate overlay */
.generate-overlay {
  position: fixed; inset: 0;
  background: rgba(0,0,0,0.85);
  display: flex; align-items: center; justify-content: center;
  z-index: 2000; flex-direction: column; gap: 20px;
  animation: fadeIn 0.2s ease;
}
.generate-overlay.hidden { display: none; }
.generate-overlay-card {
  background: var(--bg-surface); border: 1px solid var(--border);
  border-radius: var(--radius-lg); padding: 32px 40px;
  text-align: center; min-width: 340px;
  animation: slideUp 0.25s ease;
}
.generate-spinner {
  width: 40px; height: 40px; border: 3px solid var(--border);
  border-top-color: var(--accent); border-radius: 50%;
  animation: spin 0.7s linear infinite; margin: 0 auto 16px;
}
.generate-status { font-family: var(--font-mono); font-size: 12px; color: var(--accent); margin-bottom: 6px; }
.generate-counter { font-size: 30px; font-weight: 700; color: var(--text-primary); font-family: var(--font-mono); }
.generate-sub { font-size: 12px; color: var(--text-secondary); margin-top: 4px; }

/* Score card (shown after generate) */
.score-card {
  background: var(--bg-surface); border: 1px solid var(--border);
  border-radius: var(--radius-lg); padding: 28px 32px; min-width: 340px;
  animation: slideUp 0.25s ease;
}
.score-big {
  font-size: 64px; font-weight: 700; font-family: var(--font-mono);
  color: var(--accent); line-height: 1; margin-bottom: 6px;
}
.score-label { font-size: 12px; color: var(--text-secondary); font-family: var(--font-mono); text-transform: uppercase; letter-spacing: 0.08em; }
.score-breakdown { margin-top: 20px; display: flex; flex-direction: column; gap: 10px; }
.score-bar-row { display: flex; align-items: center; gap: 10px; }
.score-bar-label { font-size: 11px; color: var(--text-secondary); min-width: 120px; }
.score-bar-track { flex: 1; height: 4px; background: var(--border); border-radius: 999px; overflow: hidden; }
.score-bar-fill { height: 100%; background: var(--accent); border-radius: 999px; transition: width 0.8s ease; }
.score-bar-pct { font-size: 11px; font-family: var(--font-mono); color: var(--text-muted); min-width: 36px; text-align: right; }
```

---

## 13. JS — `assets/js/toast.js`

```javascript
// Toast notification system
const ToastManager = (() => {
  let container = null;

  function init() {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }

  function show(title, message = '', type = 'info') {
    if (!container) init();

    const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
      <div class="toast-icon">${icons[type] || icons.info}</div>
      <div class="toast-body">
        <div class="toast-title">${title}</div>
        ${message ? `<div class="toast-msg">${message}</div>` : ''}
      </div>
      <div class="toast-progress"></div>
    `;
    container.appendChild(toast);

    setTimeout(() => {
      toast.classList.add('removing');
      toast.addEventListener('animationend', () => toast.remove());
    }, 4000);
  }

  return {
    success: (t, m) => show(t, m, 'success'),
    error: (t, m) => show(t, m, 'error'),
    warning: (t, m) => show(t, m, 'warning'),
    info: (t, m) => show(t, m, 'info'),
  };
})();
```

---

## 14. JS — `assets/js/api.js`

All fetch wrappers. Base URL auto-detected from `window.location.origin + '/timetable-gen/api'`.

```javascript
const API = (() => {
  const BASE = window.location.origin + '/timetable-gen/api';

  async function request(method, path, body = null) {
    const opts = {
      method,
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
    };
    if (body) opts.body = JSON.stringify(body);
    const res = await fetch(BASE + path, opts);
    const data = await res.json();
    if (!res.ok) throw { status: res.status, ...data };
    return data;
  }

  return {
    get: (path) => request('GET', path),
    post: (path, body) => request('POST', path, body),
    put: (path, body) => request('PUT', path, body),
    patch: (path, body) => request('PATCH', path, body),
    delete: (path) => request('DELETE', path),

    // Entity shortcuts
    courses: {
      getAll: () => request('GET', '/courses'),
      create: (d) => request('POST', '/courses', d),
      update: (id, d) => request('PUT', `/courses/${id}`, d),
      delete: (id) => request('DELETE', `/courses/${id}`),
    },
    instructors: {
      getAll: () => request('GET', '/instructors'),
      create: (d) => request('POST', '/instructors', d),
      update: (id, d) => request('PUT', `/instructors/${id}`, d),
      delete: (id) => request('DELETE', `/instructors/${id}`),
      getAvailability: (id) => request('GET', `/instructors/${id}/availability`),
      saveAvailability: (id, slots) => request('POST', `/instructors/${id}/availability`, { slots }),
    },
    rooms: {
      getAll: () => request('GET', '/rooms'),
      create: (d) => request('POST', '/rooms', d),
      update: (id, d) => request('PUT', `/rooms/${id}`, d),
      delete: (id) => request('DELETE', `/rooms/${id}`),
    },
    sections: {
      getAll: () => request('GET', '/sections'),
      create: (d) => request('POST', '/sections', d),
      update: (id, d) => request('PUT', `/sections/${id}`, d),
      delete: (id) => request('DELETE', `/sections/${id}`),
    },
    timeslots: { getAll: () => request('GET', '/timeslots') },
    offerings: {
      getAll: (params = '') => request('GET', `/offerings${params}`),
      create: (d) => request('POST', '/offerings', d),
      delete: (id) => request('DELETE', `/offerings/${id}`),
    },
    generate: {
      prepare: (d) => request('POST', '/generate', d),
      save: (d) => request('POST', '/generate/save', d),
    },
    snapshots: {
      getAll: () => request('GET', '/snapshots'),
      getOne: (id) => request('GET', `/snapshots/${id}`),
      delete: (id) => request('DELETE', `/snapshots/${id}`),
      activate: (id) => request('POST', `/snapshots/${id}/activate`),
    },
    timetable: {
      updateEntry: (id, d) => request('PATCH', `/timetable/entries/${id}`, d),
    },
    auth: {
      login: (d) => request('POST', '/auth/login', d),
      logout: () => request('POST', '/auth/logout'),
      check: () => request('GET', '/auth/check'),
    },
  };
})();
```

---

## 15. JS — `assets/js/solver.js`

Implement the full CSP solver. This is the core algorithm. Generate every function.

```javascript
const Solver = (() => {

  // ── PUBLIC ENTRY POINT ──────────────────────────────────────────
  // data = { offerings, timeslots, rooms, availability, options }
  // Returns { entries, conflicts, stats }
  function solve(data) {
    const startTime = performance.now();
    const { offerings, timeslots, rooms, availability, options = {} } = data;

    // Build domain: for each offering, compute candidate (timeslot, room) pairs
    const variables = buildVariables(offerings, timeslots, rooms, availability);

    // Run backtracking with MRV + forward checking
    const assignment = {};
    const result = backtrack(assignment, variables, offerings, timeslots, rooms, options);

    const elapsed = Math.round(performance.now() - startTime);

    if (!result) {
      return { entries: [], conflicts: ['Solver could not find a conflict-free schedule. Try relaxing constraints.'], stats: { solve_time_ms: elapsed, assignments_count: 0 } };
    }

    const entries = Object.entries(result).map(([offering_id, { timeslot_id, room_id }]) => ({
      offering_id: parseInt(offering_id), timeslot_id, room_id,
    }));

    const score = scoreSchedule(entries, offerings, options);

    return {
      entries,
      conflicts: [],
      stats: { solve_time_ms: elapsed, assignments_count: entries.length, score },
    };
  }

  // ── VARIABLE DOMAINS ─────────────────────────────────────────────
  function buildVariables(offerings, timeslots, rooms, availability) {
    const variables = {};
    for (const offering of offerings) {
      const availSlots = timeslots.filter(ts => {
        const instructorAvail = availability[offering.instructor_id];
        if (!instructorAvail) return true;
        return instructorAvail.includes(ts.id);
      });
      const candidates = [];
      for (const ts of availSlots) {
        for (const room of rooms) {
          if (room.capacity >= offering.student_count) {
            candidates.push({ timeslot_id: ts.id, room_id: room.id });
          }
        }
      }
      variables[offering.id] = candidates;
    }
    return variables;
  }

  // ── BACKTRACKING ──────────────────────────────────────────────────
  function backtrack(assignment, variables, offerings, timeslots, rooms, options) {
    const unassigned = getUnassigned(assignment, variables);
    if (unassigned.length === 0) return assignment;

    // MRV: pick variable with fewest remaining domain values
    const offeringId = selectMRV(unassigned, variables);
    const domain = orderDomainLCV(offeringId, variables, assignment, offerings);

    for (const candidate of domain) {
      if (isConsistent(offeringId, candidate, assignment, offerings)) {
        assignment[offeringId] = candidate;

        // Forward checking: prune domains
        const pruned = forwardCheck(offeringId, candidate, variables, assignment, offerings);

        const result = backtrack(assignment, variables, offerings, timeslots, rooms, options);
        if (result) return result;

        // Undo
        delete assignment[offeringId];
        restoreDomains(variables, pruned);
      }
    }
    return null;
  }

  function getUnassigned(assignment, variables) {
    return Object.keys(variables).filter(id => !(id in assignment));
  }

  function selectMRV(unassigned, variables) {
    return unassigned.reduce((best, id) =>
      variables[id].length < variables[best].length ? id : best
    );
  }

  function orderDomainLCV(offeringId, variables, assignment, offerings) {
    // LCV: prefer values that eliminate fewer options for neighbors
    return [...variables[offeringId]].sort((a, b) => {
      const elimA = countEliminations(offeringId, a, variables, assignment, offerings);
      const elimB = countEliminations(offeringId, b, variables, assignment, offerings);
      return elimA - elimB;
    });
  }

  function countEliminations(offeringId, candidate, variables, assignment, offerings) {
    let count = 0;
    for (const otherId of Object.keys(variables)) {
      if (otherId === offeringId || otherId in assignment) continue;
      for (const otherCand of variables[otherId]) {
        if (conflicts(offeringId, candidate, otherId, otherCand, offerings)) count++;
      }
    }
    return count;
  }

  function isConsistent(offeringId, candidate, assignment, offerings) {
    for (const [assignedId, assignedVal] of Object.entries(assignment)) {
      if (conflicts(offeringId, candidate, assignedId, assignedVal, offerings)) return false;
    }
    return true;
  }

  function conflicts(id1, val1, id2, val2, offerings) {
    if (val1.timeslot_id !== val2.timeslot_id) return false;
    // Same room at same time
    if (val1.room_id === val2.room_id) return true;
    // Same instructor at same time
    const o1 = offerings.find(o => o.id == id1);
    const o2 = offerings.find(o => o.id == id2);
    if (o1 && o2 && o1.instructor_id === o2.instructor_id) return true;
    // Same section at same time
    if (o1 && o2 && o1.section_id === o2.section_id) return true;
    return false;
  }

  function forwardCheck(offeringId, candidate, variables, assignment, offerings) {
    const pruned = {};
    for (const otherId of Object.keys(variables)) {
      if (otherId in assignment) continue;
      const toRemove = variables[otherId].filter(c => conflicts(offeringId, candidate, otherId, c, offerings));
      if (toRemove.length > 0) {
        pruned[otherId] = toRemove;
        variables[otherId] = variables[otherId].filter(c => !toRemove.includes(c));
        if (variables[otherId].length === 0) {
          restoreDomains(variables, pruned);
          return null; // domain wipeout
        }
      }
    }
    return pruned;
  }

  function restoreDomains(variables, pruned) {
    if (!pruned) return;
    for (const [id, removed] of Object.entries(pruned)) {
      variables[id] = [...variables[id], ...removed];
    }
  }

  // ── SOFT CONSTRAINT SCORING ───────────────────────────────────────
  // Returns 0–100
  function scoreSchedule(entries, offerings, options) {
    let total = 0;
    const weights = { loadVariance: 0.4, roomFill: 0.25, gapMin: 0.2, preferMorning: 0.15 };

    // Load variance score (lower variance = higher score)
    const instructorLoad = {};
    for (const entry of entries) {
      const offering = offerings.find(o => o.id === entry.offering_id);
      if (!offering) continue;
      instructorLoad[offering.instructor_id] = (instructorLoad[offering.instructor_id] || 0) + 1;
    }
    const loads = Object.values(instructorLoad);
    if (loads.length > 1) {
      const mean = loads.reduce((a, b) => a + b, 0) / loads.length;
      const variance = loads.reduce((a, b) => a + Math.pow(b - mean, 2), 0) / loads.length;
      const loadScore = Math.max(0, 100 - variance * 10);
      total += loadScore * weights.loadVariance;
    } else {
      total += 100 * weights.loadVariance;
    }

    // Morning preference score (periods 1-4 preferred if option set)
    if (options.prefer_morning) {
      const morningCount = entries.filter(e => e.timeslot_id <= 4).length;
      const morningScore = (morningCount / entries.length) * 100;
      total += morningScore * weights.preferMorning;
    } else {
      total += 100 * weights.preferMorning;
    }

    // Room fill score (room capacity should not vastly exceed class size — handled by domain already, so score 80 flat)
    total += 80 * weights.roomFill;

    // Gap minimization: simplistic — flat 70
    total += 70 * weights.gapMin;

    return Math.round(Math.min(100, total));
  }

  return { solve };
})();
```

---

## 16. JS — `assets/js/data-table.js`

Reusable class. Supports: sort, search, paginate, custom row renderer.

```javascript
class DataTable {
  constructor(options) {
    // options: { containerId, columns, rowRenderer, pageSize = 25, searchPlaceholder }
    this.options = { pageSize: 25, ...options };
    this.data = [];
    this.filtered = [];
    this.sortCol = null;
    this.sortDir = 'asc';
    this.page = 1;
    this.container = document.getElementById(options.containerId);
    this._buildDOM();
  }

  load(data) {
    this.data = data;
    this.page = 1;
    this._filter();
  }

  _buildDOM() {
    this.container.innerHTML = `
      <input type="text" class="table-search" placeholder="${this.options.searchPlaceholder || 'Search...'}" />
      <div class="data-table-wrapper">
        <table class="data-table">
          <thead><tr>${this.options.columns.map(c => `<th data-key="${c.key}">${c.label}<span class="sort-arrow"></span></th>`).join('')}</tr></thead>
          <tbody></tbody>
        </table>
      </div>
      <div class="pagination">
        <span class="page-info"></span>
        <button class="btn btn-sm" id="pg-prev">←</button>
        <button class="btn btn-sm" id="pg-next">→</button>
      </div>
    `;
    this.searchInput = this.container.querySelector('.table-search');
    this.tbody = this.container.querySelector('tbody');
    this.pageInfo = this.container.querySelector('.page-info');

    this.searchInput.addEventListener('input', () => { this.page = 1; this._filter(); });
    this.container.querySelectorAll('th').forEach(th => {
      th.addEventListener('click', () => this._sortBy(th.dataset.key, th));
    });
    this.container.querySelector('#pg-prev').addEventListener('click', () => { if (this.page > 1) { this.page--; this._render(); } });
    this.container.querySelector('#pg-next').addEventListener('click', () => { if (this.page < this._totalPages()) { this.page++; this._render(); } });
  }

  _filter() {
    const q = this.searchInput.value.toLowerCase();
    this.filtered = q
      ? this.data.filter(row => this.options.columns.some(c => String(row[c.key] ?? '').toLowerCase().includes(q)))
      : [...this.data];
    if (this.sortCol) this._applySort();
    this._render();
  }

  _sortBy(key, th) {
    if (this.sortCol === key) {
      this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
    } else {
      this.sortCol = key; this.sortDir = 'asc';
    }
    this.container.querySelectorAll('th').forEach(t => t.classList.remove('sort-asc', 'sort-desc'));
    th.classList.add(this.sortDir === 'asc' ? 'sort-asc' : 'sort-desc');
    this._applySort();
    this._render();
  }

  _applySort() {
    this.filtered.sort((a, b) => {
      const va = a[this.sortCol] ?? ''; const vb = b[this.sortCol] ?? '';
      const cmp = typeof va === 'number' ? va - vb : String(va).localeCompare(String(vb));
      return this.sortDir === 'asc' ? cmp : -cmp;
    });
  }

  _totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.options.pageSize)); }

  _render() {
    const start = (this.page - 1) * this.options.pageSize;
    const page = this.filtered.slice(start, start + this.options.pageSize);
    this.tbody.innerHTML = page.map(row => this.options.rowRenderer(row)).join('');
    this.pageInfo.textContent = `${this.filtered.length} rows · page ${this.page}/${this._totalPages()}`;
    this._attachRowEvents();
  }

  _attachRowEvents() {
    // Double-click-to-confirm delete
    this.tbody.querySelectorAll('[data-delete]').forEach(btn => {
      let clicks = 0;
      btn.addEventListener('click', () => {
        clicks++;
        if (clicks === 1) {
          btn.textContent = 'Confirm?';
          btn.closest('tr').classList.add('deleting');
          setTimeout(() => { clicks = 0; btn.textContent = 'Delete'; btn.closest('tr').classList.remove('deleting'); }, 2000);
        } else {
          this.options.onDelete && this.options.onDelete(btn.dataset.delete);
        }
      });
    });
    this.tbody.querySelectorAll('[data-edit]').forEach(btn => {
      btn.addEventListener('click', () => {
        this.options.onEdit && this.options.onEdit(btn.dataset.edit, this.data.find(r => r.id == btn.dataset.edit));
      });
    });
  }

  refresh(data) { this.load(data); }
}
```

---

## 17. JS — `assets/js/timetable-grid.js`

```javascript
const TimetableGrid = (() => {
  const DAYS = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
  const DEPT_COLORS = ['--dept-0','--dept-1','--dept-2','--dept-3','--dept-4','--dept-5','--dept-6','--dept-7'];
  let deptColorMap = {};
  let currentEntries = [];
  let currentOfferings = [];
  let currentTimeslots = [];
  let currentRooms = [];
  let onEntryUpdate = null;
  let dragSourceEntry = null;

  function render(containerId, { entries, offerings, timeslots, rooms, departments, snapshotId, onUpdate }) {
    currentEntries = entries;
    currentOfferings = offerings;
    currentTimeslots = timeslots;
    currentRooms = rooms;
    onEntryUpdate = onUpdate;

    // Build dept color map
    departments.forEach((d, i) => { deptColorMap[d.id] = DEPT_COLORS[i % DEPT_COLORS.length]; });

    // Build lookup maps
    const periods = [...new Set(timeslots.map(ts => ts.period))].sort((a,b) => a-b);
    const tsMap = {}; timeslots.forEach(ts => tsMap[ts.id] = ts);
    const roomMap = {}; rooms.forEach(r => roomMap[r.id] = r);
    const offerMap = {}; offerings.forEach(o => offerMap[o.id] = o);
    const entryMap = {}; // key: `${day}_${period}` → entry
    entries.forEach(e => {
      const ts = tsMap[e.timeslot_id];
      if (ts) entryMap[`${ts.day}_${ts.period}`] = e;
    });

    const container = document.getElementById(containerId);

    // Grid: [period×day] cells
    let html = `<div class="timetable-grid">`;
    // Corner
    html += `<div class="tg-header corner"></div>`;
    // Day headers
    DAYS.forEach(day => { html += `<div class="tg-header">${day}</div>`; });
    // Rows
    periods.forEach(period => {
      const anyTs = timeslots.find(ts => ts.period === period);
      html += `<div class="tg-period"><span class="period-num">P${period}</span><span class="period-time">${anyTs ? anyTs.start_time.slice(0,5) : ''}</span></div>`;
      DAYS.forEach(day => {
        const key = `${day}_${period}`;
        const entry = entryMap[key];
        if (entry) {
          const offering = offerMap[entry.offering_id];
          const room = roomMap[entry.room_id];
          const deptColor = offering ? `var(${deptColorMap[offering.department_id] || '--dept-0'})` : '';
          html += `
            <div class="tg-cell has-entry" draggable="true"
                 data-entry-id="${entry.id}" data-timeslot-id="${entry.timeslot_id}" data-room-id="${entry.room_id}">
              <div class="tg-entry" style="background:${deptColor}">
                <div class="tg-entry-top">
                  <span class="tg-entry-code">${offering?.course_code || ''}</span>
                  <span class="tg-entry-room">${room?.name || ''}</span>
                </div>
                <div class="tg-entry-name">${offering?.course_name || ''}</div>
                <div class="tg-entry-instructor">${offering?.instructor_name || ''}</div>
                <div class="tg-entry-section">${offering?.section_name || ''}</div>
              </div>
              <div class="tg-tooltip">
                <div class="tg-tooltip-row"><span class="tg-tooltip-label">Course</span><span class="tg-tooltip-value">${offering?.course_name || ''}</span></div>
                <div class="tg-tooltip-row"><span class="tg-tooltip-label">Code</span><span class="tg-tooltip-value">${offering?.course_code || ''}</span></div>
                <div class="tg-tooltip-row"><span class="tg-tooltip-label">Instructor</span><span class="tg-tooltip-value">${offering?.instructor_name || ''}</span></div>
                <div class="tg-tooltip-row"><span class="tg-tooltip-label">Room</span><span class="tg-tooltip-value">${room?.name || ''} (cap ${room?.capacity || ''})</span></div>
                <div class="tg-tooltip-row"><span class="tg-tooltip-label">Section</span><span class="tg-tooltip-value">${offering?.section_name || ''}</span></div>
              </div>
            </div>`;
        } else {
          const ts = timeslots.find(t => t.day === day && t.period === period);
          html += `<div class="tg-cell empty" data-timeslot-id="${ts?.id || ''}" data-room-id="1">—</div>`;
        }
      });
    });
    html += `</div>`;
    container.innerHTML = html;

    attachDragDrop(container, snapshotId, tsMap, roomMap);
  }

  function attachDragDrop(container, snapshotId, tsMap, roomMap) {
    container.querySelectorAll('.tg-cell.has-entry').forEach(cell => {
      cell.addEventListener('dragstart', e => {
        dragSourceEntry = {
          entryId: cell.dataset.entryId,
          timeslotId: cell.dataset.timeslotId,
          roomId: cell.dataset.roomId,
        };
        cell.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
      });
      cell.addEventListener('dragend', () => cell.classList.remove('dragging'));
    });

    container.querySelectorAll('.tg-cell.empty').forEach(cell => {
      cell.addEventListener('dragover', e => { e.preventDefault(); cell.classList.add('drag-over'); });
      cell.addEventListener('dragleave', () => cell.classList.remove('drag-over'));
      cell.addEventListener('drop', async e => {
        e.preventDefault();
        cell.classList.remove('drag-over');
        if (!dragSourceEntry) return;
        const newTimeslotId = parseInt(cell.dataset.timeslotId);
        const newRoomId = parseInt(dragSourceEntry.roomId);
        if (!newTimeslotId) return;
        try {
          const result = await API.timetable.updateEntry(dragSourceEntry.entryId, { timeslot_id: newTimeslotId, room_id: newRoomId });
          onEntryUpdate && onEntryUpdate(result);
          ToastManager.success('Entry moved', 'Timetable updated');
        } catch (err) {
          ToastManager.error('Conflict detected', err.error || 'Could not move this entry');
          cell.classList.add('conflict-highlight');
          setTimeout(() => cell.classList.remove('conflict-highlight'), 1500);
        }
        dragSourceEntry = null;
      });
    });
  }

  return { render };
})();
```

---

## 18. JS — `assets/js/export.js`

```javascript
const Exporter = (() => {

  function toCSV(entries, meta) {
    const headers = ['Day', 'Period', 'Start', 'End', 'Course Code', 'Course Name', 'Instructor', 'Room', 'Section'];
    const rows = entries.map(e => [
      e.day, e.period, e.start_time, e.end_time,
      e.course_code, e.course_name, e.instructor_name, e.room_name, e.section_name
    ]);
    const csv = [headers, ...rows].map(r => r.map(v => `"${String(v ?? '').replace(/"/g,'""')}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = `timetable-${meta.label || 'export'}.csv`;
    a.click(); URL.revokeObjectURL(url);
  }

  async function toPDF(entries, meta) {
    // Use jsPDF CDN
    if (!window.jspdf) {
      await loadScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js');
      await loadScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js');
    }
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape' });
    doc.setFontSize(14);
    doc.text(`Timetable — ${meta.label || ''}`, 14, 15);
    doc.setFontSize(9);
    doc.text(`Generated: ${new Date().toLocaleString()}  |  Department: ${meta.department_name || ''}  |  Semester: ${meta.semester}`, 14, 21);
    doc.autoTable({
      startY: 26,
      head: [['Day','Period','Time','Course','Instructor','Room','Section']],
      body: entries.map(e => [e.day, `P${e.period}`, `${e.start_time}-${e.end_time}`, `${e.course_code} ${e.course_name}`, e.instructor_name, e.room_name, e.section_name]),
      styles: { fontSize: 8, cellPadding: 3 },
      headStyles: { fillColor: [0, 201, 167], textColor: 0 },
      alternateRowStyles: { fillColor: [245, 250, 248] },
    });
    doc.save(`timetable-${meta.label || 'export'}.pdf`);
  }

  function loadScript(src) {
    return new Promise((res, rej) => {
      const s = document.createElement('script'); s.src = src;
      s.onload = res; s.onerror = rej; document.head.appendChild(s);
    });
  }

  return { toCSV, toPDF };
})();
```

---

## 19. HTML PAGES — structure for every page

Every HTML page uses this shell. Generate each page fully with this structure:

```html
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PAGE_TITLE — Timetable Generator</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet" />
  <!-- Feather icons -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/feather-icons/4.29.2/feather.min.js"></script>
  <link rel="stylesheet" href="../assets/css/tokens.css" />
  <link rel="stylesheet" href="../assets/css/layout.css" />
  <link rel="stylesheet" href="../assets/css/components.css" />
  <link rel="stylesheet" href="../assets/css/animations.css" />
  <!-- page-specific CSS if needed -->
</head>
<body>
  <div class="app-shell">
    <!-- SIDEBAR (identical on every page) -->
    <aside class="sidebar">
      <div class="sidebar-logo">
        <div class="logo-mark">BCSE0455</div>
        <div class="logo-name">TimetableGen</div>
      </div>
      <nav>
        <div class="nav-section-label">Main</div>
        <a href="dashboard.html" class="nav-item" data-page="dashboard"><i data-feather="grid"></i> Dashboard</a>
        <a href="generate.html" class="nav-item" data-page="generate"><i data-feather="zap"></i> Generate</a>
        <a href="timetable.html" class="nav-item" data-page="timetable"><i data-feather="calendar"></i> Timetable</a>
        <div class="nav-section-label">Data</div>
        <a href="courses.html" class="nav-item" data-page="courses"><i data-feather="book-open"></i> Courses</a>
        <a href="instructors.html" class="nav-item" data-page="instructors"><i data-feather="users"></i> Instructors</a>
        <a href="rooms.html" class="nav-item" data-page="rooms"><i data-feather="home"></i> Rooms</a>
        <a href="sections.html" class="nav-item" data-page="sections"><i data-feather="layers"></i> Sections</a>
        <div class="nav-section-label">History</div>
        <a href="snapshots.html" class="nav-item" data-page="snapshots"><i data-feather="archive"></i> Snapshots</a>
      </nav>
      <div class="sidebar-footer">
        <button class="btn btn-sm" id="logout-btn" style="width:100%"><i data-feather="log-out"></i> Logout</button>
      </div>
    </aside>

    <!-- MAIN CONTENT (unique per page) -->
    <main class="main-content">
      <!-- PAGE CONTENT HERE -->
    </main>
  </div>

  <script src="../assets/js/toast.js"></script>
  <script src="../assets/js/api.js"></script>
  <!-- page-specific scripts -->
  <script>
    feather.replace();
    // Mark active nav item
    const page = document.querySelector(`[data-page="CURRENT_PAGE"]`);
    if (page) page.classList.add('active');
    // Logout
    document.getElementById('logout-btn').addEventListener('click', async () => {
      await API.auth.logout(); window.location.href = 'login.html';
    });
    // Auth check
    API.auth.check().then(d => { if (!d.authenticated) window.location.href = 'login.html'; }).catch(() => window.location.href = 'login.html');
  </script>
</body>
</html>
```

---

### `pages/dashboard.html` — main content section

Stat cards: Courses, Instructors, Rooms, Sections (fetched via API on load).
Active snapshot card: show name, score, department, generated date, "View" button.
Quick action buttons: Generate New, Manage Courses, Manage Instructors.
Recent snapshots list: last 5, each row showing label, score badge, date, Load button.

JS: Fetch all 4 entity counts in parallel (`Promise.all`), fetch snapshots for latest. Render stat cards. Render snapshot list.

---

### `pages/generate.html` — main content section

Form:
- Department select (populated from API)
- Semester number input (1–8)
- Year input (default current year)
- Snapshot label text input
- Accordion: "Advanced Options" — toggles:
  - Max consecutive periods (range slider, 1–4, default 2)
  - Prefer morning slots (checkbox)
- Generate button (large, accent colored)

Generate overlay (`.generate-overlay.hidden`):
- Spinner
- Status text: "Fetching constraints..."
- Counter (animate from 0 to total offerings count)
- Sub: "Running CSP solver..."

Score card (`.score-card`, hidden initially):
- Big score number
- Breakdown bars: load balance, room fit, morning preference, gap score
- Buttons: "Save & View Timetable", "Regenerate"

JS flow:
1. Form submit → show overlay
2. `API.generate.prepare(data)` → get constraints JSON
3. `Solver.solve(constraintData)` → get result
4. Animate counter, show score card
5. "Save" → `API.generate.save(result)` → redirect to timetable.html?snapshot=ID

---

### `pages/timetable.html` — main content section

- Filter bar: Department select, Instructor select, Room select, Section select, Snapshot select. All populated from API. Selecting snapshot reloads grid.
- Undo button (disabled by default, enabled after first drag)
- Export buttons: CSV, PDF
- Timetable grid container: `<div id="timetable-container"><link rel="stylesheet" href="../assets/css/timetable-grid.css"></div>`

JS:
- On load: fetch active snapshot or snapshot from URL param
- `TimetableGrid.render(...)` with full data
- On drop success: push to undo stack (max 10), enable undo button
- Undo: PATCH back to original timeslot/room
- Exports: `Exporter.toCSV(entries, meta)`, `Exporter.toPDF(entries, meta)`

---

### `pages/courses.html` — main content section

- Page header + "Add Course" button (opens modal)
- DataTable with columns: Code, Name, Department, Credits, Sessions/Week, Actions
- Add/Edit modal: fields for all course properties
- Delete with confirm
- On delete: if 409 returned, toast "Cannot delete: this course has active offerings"

JS: initialize DataTable with courses data. CRUD via API.courses.

---

### `pages/instructors.html` — main content section

- DataTable: Name, Email, Department, Max Hours, Availability (shows "X slots available"), Actions
- Edit modal includes availability matrix (`.avail-matrix` grid — days × periods, click to toggle)
- On "Save Availability": `API.instructors.saveAvailability(id, slots)`

---

### `pages/rooms.html` — main content section

DataTable: Name, Capacity, Type (lecture/lab/seminar badge), Actions. Simple CRUD.

---

### `pages/sections.html` — main content section

DataTable: Name, Department, Semester, Year, Student Count, Actions. Simple CRUD.

---

### `pages/snapshots.html` — main content section

List layout (not a table). Each snapshot: card with label, department, semester, score badge, created date, entry count.
Buttons: Load (→ timetable.html?snapshot=ID), Set Active, Delete.
Active snapshot has green accent border.

---

### `pages/login.html` — standalone page (no sidebar)

Centered card layout. Logo, "Admin Login" heading. Username + Password fields. Login button. On success → dashboard.html. On fail → shake animation on card + error message.

---

## 20. GENERATE OVERLAY — full JS flow in `assets/js/pages/generate.js`

```javascript
document.getElementById('generate-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const overlay = document.getElementById('generate-overlay');
  const scoreCard = document.getElementById('score-card');
  const counter = document.getElementById('constraint-counter');
  const statusEl = document.getElementById('generate-status');

  overlay.classList.remove('hidden');
  scoreCard.style.display = 'none';

  try {
    statusEl.textContent = 'Fetching constraints...';
    counter.textContent = '...';

    const formData = {
      department_id: parseInt(document.getElementById('dept-select').value),
      semester: parseInt(document.getElementById('semester-input').value),
      year: parseInt(document.getElementById('year-input').value),
      label: document.getElementById('label-input').value,
      options: {
        max_consecutive: parseInt(document.getElementById('max-consec').value),
        prefer_morning: document.getElementById('prefer-morning').checked,
      }
    };

    const constraints = await API.generate.prepare(formData);

    statusEl.textContent = 'Running CSP solver...';

    // Animate counter
    let count = 0;
    const target = constraints.offerings.length;
    const ticker = setInterval(() => {
      count = Math.min(count + Math.ceil(target / 20), target);
      counter.textContent = count;
      if (count >= target) clearInterval(ticker);
    }, 60);

    // Run solver (slight delay so animation is visible)
    await new Promise(r => setTimeout(r, 400));
    const result = Solver.solve(constraints);
    clearInterval(ticker);
    counter.textContent = target;

    // Show score
    statusEl.textContent = 'Complete!';
    await new Promise(r => setTimeout(r, 300));

    document.getElementById('score-big').textContent = result.stats.score ?? '—';
    // Animate bars...
    overlay.querySelector('.generate-spinner').style.display = 'none';
    scoreCard.style.display = 'block';

    // Store result for save button
    window._solverResult = { ...result, meta: formData, constraints };

  } catch (err) {
    overlay.classList.add('hidden');
    ToastManager.error('Generation failed', err.error || 'Unknown error');
  }
});

document.getElementById('save-btn').addEventListener('click', async () => {
  if (!window._solverResult) return;
  try {
    const { entries, stats, meta } = window._solverResult;
    const saved = await API.generate.save({ meta, entries, score: stats.score });
    ToastManager.success('Saved!', 'Redirecting to timetable...');
    setTimeout(() => { window.location.href = `timetable.html?snapshot=${saved.snapshot_id}`; }, 800);
  } catch (err) {
    ToastManager.error('Save failed', err.error || 'Unknown error');
  }
});
```

---

## 21. FINAL NOTES FOR CODE GENERATOR

1. Generate **every file** listed in the project structure. No file should be missing.
2. All PHP uses **PDO with prepared statements**. Zero raw SQL string concatenation.
3. All JS is **vanilla** — no jQuery, no React, no Vue. CDN only: Feather Icons, DM Sans + Space Mono fonts, jsPDF (lazy loaded on export only).
4. CSS uses only **CSS custom properties** for all colors and spacing. Never hardcode hex in component files — only in `tokens.css`.
5. Every HTML page includes the **same sidebar** verbatim. The active nav item is highlighted via `data-page` attribute + JS.
6. The solver runs **entirely client-side in the browser**. The PHP backend never executes the algorithm — it only serves data and persists results.
7. The timetable grid uses **native HTML5 drag-and-drop API**. No external DnD library.
8. Auth is **PHP sessions**. Every write endpoint calls `require_auth()` from `helpers/response.php`.
9. The `db/seed.sql` file must generate enough data that the solver has a meaningful problem: at least 10 offerings, 6 instructors, 10 rooms, 48 timeslots.
10. All CRUD modals use the **same modal structure** from `components.css`. Reuse the pattern exactly.
11. Export functions: CSV uses `Blob + URL.createObjectURL`. PDF lazy-loads jsPDF from cdnjs only when first used.
12. Dark mode is the **default** (`data-theme="dark"` on `<html>`). Light mode toggle can be added as a stretch goal.

---

*End of implementation spec. Every file, every function, every pixel is defined above. Generate all files.*
