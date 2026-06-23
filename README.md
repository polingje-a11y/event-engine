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
[event_engine columns="2" limit="6" category="Workshop"]
```

### Shortcode Attributes

| Attribute  | Values           | Default | Description                        |
|------------|------------------|---------|------------------------------------|
| `columns`  | `1`, `2`, `3`   | `3`     | Number of grid columns             |
| `limit`    | Any number       | All     | Maximum events to display          |
| `category` | Any string       | All     | Filter events by category value    |

---

## Caching

Events are cached for **5 minutes** using WordPress transients to avoid excess API calls. The cache is automatically cleared when you save settings. To clear it manually, simply re-save the settings page.

---

## Changelog

### 1.0.0
- Initial release
- Google Sheets API integration
- Responsive 1/2/3 column grid
- Auto-detection of common column headers
- Shortcode with columns, limit, and category filtering
- 5-minute transient caching
- Entrance animations with IntersectionObserver
