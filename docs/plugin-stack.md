# Recommended WordPress Stack

## Core Stack

| Need | Recommended Option | Notes |
| --- | --- | --- |
| Page builder | Elementor or Gutenberg | Elementor for fast client-editable landing pages; Gutenberg for lean builds |
| Listing engine | Estatik or Easy Property Listings | Dedicated real estate listing features; evaluate based on IDX/MLS and map needs |
| Custom fields | Advanced Custom Fields | Useful for property specs, agent details, floor plans, and custom templates |
| Maps | Google Maps API or listing plugin map module | Use API key restrictions and billing alerts |
| Forms | Fluent Forms or Contact Form 7 | Fluent Forms is stronger for lead routing and saved entries |
| SEO | Rank Math SEO or Yoast SEO | Use one SEO plugin only |
| Cache | LiteSpeed Cache or WP Rocket | LiteSpeed if hosting supports LiteSpeed; WP Rocket for broad compatibility |
| Favorites | Listing plugin favorite feature or custom user meta | Logged-in favorites are better for lead nurture |
| Analytics | Site Kit by Google | Connect GA4 and Search Console |
| Security | Wordfence or Solid Security | Add login protection and 2FA for admins |
| Backup | UpdraftPlus or BlogVault | Offsite daily backups for active listing sites |
| WhatsApp | Click to Chat, Joinchat, or listing plugin button | Use property-specific prefilled messages |

## Build Options

### Option A: Plugin-First

Best for fast client delivery.

- Install Estatik or Easy Property Listings.
- Configure fields, search, and templates inside the plugin.
- Use Elementor/Gutenberg for page sections.
- Use ACF only for extra non-plugin fields.

### Option B: Custom MVP

Best for agencies that want control over content model and UI.

- Use the included `luxe-property-core` plugin.
- Add ACF if the admin editing experience needs richer fields.
- Build templates with theme files or Elementor dynamic tags.
- Add CRM and map integrations as phase two.

## Official Sources Checked

- Estatik Real Estate Plugin: `https://wordpress.org/plugins/estatik/`
- Easy Property Listings: `https://wordpress.org/plugins/easy-property-listings/`
- Advanced Custom Fields: `https://wordpress.org/plugins/advanced-custom-fields/`
- LiteSpeed Cache: `https://wordpress.org/plugins/litespeed-cache/`

