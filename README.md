# Event Engine

**Version:** 1.0.0  
**Author:** Jeremy Poling  
**Requires:** WordPress 5.8+, PHP 7.4+

Display beautiful, responsive event listings from a Google Sheet using a simple shortcode.

---

## Installation

1. Upload the `event-engine` folder to `/wp-content/plugins/`.
2. Activate the plugin in **Plugins → Installed Plugins**.
3. Go to **Settings → Event Engine** and enter your Google Sheets credentials.

---

## Google Sheets Setup

### 1. Enable the Sheets API
1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create or select a project
3. Enable the **Google Sheets API**
4. Create an **API Key** (Credentials → Create Credentials → API Key)
5. Restrict the key to the Sheets API for security

### 2. Share your sheet
Make the Google Sheet **viewable by anyone with the link** (Viewer access — the API key handles auth).

### 3. Structure your sheet
The **first row must be column headers**. Event Engine auto-detects these header names (case-insensitive):

| Column Header     | Description                          |
|-------------------|--------------------------------------|
| Title             | Event name                           |
| Date              | Event date (any standard format)     |
| Time              | Event time                           |
| Location / Venue  | Location or venue name               |
| Description       | Short event description              |
| Category / Type   | Category label                       |
| URL / Link        | Registration or info URL             |
| Image             | Full URL to an event image           |

---

## Shortcode Usage

Basic:
```
[event_engine]
```

With options:
```
[event_engine view="list" columns="2" limit="6" category="Workshop"]
```

Slider (full-width, one event at a time):
```
[event_engine slider="true"]
```

Carousel (multi-card auto-scrolling):
```
[event_engine carousel="true"]
```

Lite versions (image + title only):
```
[event_engine slider_lite="true"]
[event_engine carousel_lite="true"]
```

### Shortcode Attributes

| Attribute            | Values              | Default | Description                                  |
|----------------------|---------------------|---------|----------------------------------------------|
| `view`               | `grid`, `list`      | `grid`  | Display layout                               |
| `columns`            | `1` – `6`           | `4`     | Number of grid columns                       |
| `limit`              | Any number           | All     | Maximum events to display                    |
| `featured`           | *(bare keyword)*     | —       | Show only featured events                    |
| `category`           | Any string           | All     | Filter events by category value              |
| `view_layout_option` | `true`               | —       | Show grid/list toggle above the display      |
| `slider`             | `true`               | —       | Full-width one-event-at-a-time slider        |
| `slider_lite`        | `true`               | —       | Slider with image + title only               |
| `carousel`           | `true`               | —       | Multi-card auto-scrolling carousel           |
| `carousel_lite`      | `true`               | —       | Carousel with image + title only             |

---






## Publishing

To bump the version number in `event-engine.php` and push to the `main` branch.   Generate a .zip of the plugin folder. In GitHub - Create a new release, update the tag to match version number, upload the new .zip file, and publish the release.  This makes the plugin available for download in the WordPress plugin repository.
