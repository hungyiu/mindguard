# MindBuddy & MindGuard Codebase Instructions

## Project Overview
**MindBuddy** is a dual-platform mental health monitoring system:
- **Android App**: Child/teen emotion monitoring + audio detection + mood tracking
- **Web Dashboard (MindGuard)**: Parent/therapist management + child monitoring + alerts
- **Backend**: PHP REST API + PostgreSQL (planned Supabase migration)

## Architecture

### Multi-Role System
- **Role-based access**: Parent, Guardian (same permissions as parent), Therapist, Admin
- **Entry point**: `login_new.php` handles unified login, routes users by role to `dashboard/{role}/`
- **Session management**: `SessionManager` class in `includes/session.php` manages auth state
- **Constants**: Roles defined in `includes/config.php` (ROLE_PARENT, ROLE_THERAPIST, etc.)

### Database Schema (PostgreSQL)
Key tables in `FYPdb_V8.sql`:
- **users**: Core identity (email, role, timestamps)
- **children**: Kids being monitored (medical_record_no, temp_pin for Android login)
- **child_supporters**: Links users to children (relationship_type: primary/secondary)
- **mood_records**: Mood entries from Android app
- **sound_events**: Audio anomalies detected by app (crying, shouting, screaming)
- **conversations**: Messages between child (app) and AI
- **appointments**: Therapist sessions

**Critical note**: `medical_record_no` is the unique ID for Android login (6-digit PIN), not `user_id`.

### File Organization Pattern
```
includes/
  ├── config.php           # Global constants & security settings
  ├── session.php          # SessionManager class (auth/permission checks)
  ├── functions.php        # Reusable helpers
  ├── auth_helper.php      # API token validation (Android endpoints)
  └── response_helper.php  # Standardized JSON responses

components/
  ├── header.php           # Top nav (auto-hides by role)
  ├── sidebar.php          # Left nav (role-aware routing)

api/
  ├── auth/child_login.php    # Android auth → JWT token
  ├── mood/save_mood.php      # Store mood + sync detection
  └── audio/upload_sound.php  # Audio file upload + analysis

dashboard/{role}/           # Role-specific pages (parent/, therapist/, admin/)
```

## Key Development Patterns

### 1. PHP Page Boilerplate
Every dashboard page must start with:
```php
<?php
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';

SessionManager::start();
SessionManager::requireRole(PARENT_ROLES);  // or ROLE_THERAPIST

$currentUser = SessionManager::getUser();
$pageTitle = 'Page Title';
?>
```
**Never hardcode paths** - use relative requires from the page's location.

### 2. Android API Calls
**Authentication**: Bearer token in `Authorization` header or `token` in JSON body
```php
// Validate in API
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';
if (preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
    $token = $matches[1];
}
// Fallback: $data['token'] from POST body
```

**Child Login Flow**:
1. Android sends: `{"medical_id": "HB-2025-0002", "pin": "654321"}` to `/api/auth/child_login.php`
2. PHP validates PIN, returns JWT token + child metadata
3. App stores token for subsequent API requests

### 3. Error Handling
Use centralized response helpers:
```php
require_once INCLUDES_DIR . '/response_helper.php';
sendError('ERROR_CODE', 'Human message', 400);  // Exits with JSON
sendSuccess(['data' => $result]);  // Returns 200 with JSON
```

## Conversion Status
**Complete**: Login, session mgmt, base components, config
**In Progress**: Converting HTML pages to PHP (see `CONVERSION_CHECKLIST.md`)
- Parent dashboard pages need the boilerplate + DB queries + sidebar include
- Each page queries role-appropriate data (e.g., parent sees only their children)

## Android-Backend Contract
| Endpoint | Method | Auth | Purpose |
|----------|--------|------|---------|
| `/api/auth/child_login.php` | POST | None | Get JWT token for child |
| `/api/mood/save_mood.php` | POST | Bearer | Store mood entry + trigger detection |
| `/api/audio/upload_sound.php` | POST | Bearer | Upload audio file + get analysis |

**Data formats**:
- Moods: `mood_value` 0-4 (angry→sad→average→happy→love, matching MoodActivity.java)
- Sounds: `sound_type` enum (crying, shouting, screaming, talking, etc.)
- Timestamps: ISO 8601 or Unix timestamp (specify in payload docs)

## Android Architecture
**Key Classes**:
- `SessionManager`: Stores token, child_id, child_name in SharedPreferences
- `AudioMonitorService`: Foreground service monitoring ambient sound (threshold: 70dB, min 30s interval)
- `AudioRecorder`: Captures WAV on trigger, uploads to backend
- `MoodActivity`: Records 5-point scale mood, syncs with API
- `MoodSyncManager`: Background sync for offline mood entries

**Data Flow**: User mood/audio event → stored locally → uploaded when network available → parent sees in web dashboard

## Future: Supabase Migration
Planned (see `architecture/ARCHITECTURE.md`):
- Move auth from PHP sessions to Supabase Auth (Email/Magic Link/OAuth)
- Use Supabase Postgres instead of self-hosted
- Store audio/files in Supabase Storage (replaces PHP uploads/)
- Edge Functions for post-upload processing (audio analysis, notifications)
- RLS policies for multi-tenant data isolation

**Impact on current code**: API endpoints may be refactored to use Supabase SDK, but contract (JSON format, auth headers) should remain compatible.

## Testing Workflows
- **Backend**: Use Postman/curl to test API endpoints (include Bearer token for protected routes)
- **Android**: Emulator with mock location + audio permission; test AudioMonitorService with actual sounds
- **Web**: Login as different roles (parent, therapist) to verify sidebar/dashboard routing

## Common Pitfalls
1. **Hardcoded paths in includes** - use relative paths, add define checks
2. **Forgetting role checks** - always call `SessionManager::requireRole()` before rendering sensitive data
3. **Missing CORS headers** on API endpoints - Android needs `Access-Control-Allow-*` headers
4. **PIN validation**: Must be 6 digits; check `temp_pin` first (new child onboarding), then `pin_hash` (existing)
