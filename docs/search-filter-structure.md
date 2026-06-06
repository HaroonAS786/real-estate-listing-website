# Search and Filter Structure

## Search Entry Points

- Homepage hero search
- Header quick search
- Dedicated property search page
- Listing archive filter sidebar
- Location landing pages
- Property type landing pages

## Core Search Fields

| Field | Type | Notes |
| --- | --- | --- |
| Keyword | Text | Searches title, address, neighborhood, property ID |
| Transaction | Select | Sale, Rent |
| Location | Autocomplete or select | Country, city, neighborhood |
| Property Type | Select | Apartment, villa, commercial, townhouse, land |
| Min Price | Number/select | Currency-aware |
| Max Price | Number/select | Currency-aware |
| Bedrooms | Select | Studio, 1, 2, 3, 4, 5+ |
| Bathrooms | Select | 1, 2, 3, 4, 5+ |
| Min Area | Number | sq ft or sq m |
| Max Area | Number | sq ft or sq m |
| Amenities | Checkbox | Pool, gym, balcony, parking, furnished |

## Filter UX

- Use chips to show active filters.
- Add "clear all" control.
- Keep search button visible on mobile.
- Preserve filters in URL query parameters.
- Support shareable filtered search URLs.
- Show result count before listing grid.

## Map View

### MVP Option

- Google Maps embed using the property map URL.
- Map button on property cards.

### Advanced Option

- Google Maps JavaScript API with property pins.
- Marker clustering.
- Price pins.
- Map bounds update result list.

## Saved Favorites

### MVP Option

- Wishlist/favorites plugin or cookie-based favorite IDs.
- Header favorite count.
- Dedicated favorites page.

### Logged-In Option

- Save favorites to user meta.
- Allow inquiry from saved property list.
- Add email alerts for saved searches.

## Recommended Search Landing Pages

- `/buy/`
- `/rent/`
- `/apartments/`
- `/villas/`
- `/commercial/`
- `/property-location/dubai/`
- `/property-location/london/`
- `/property-location/miami/`

