# Location data

Curated country and city lists used by the Cloud Weather block inspector.

- `countries.json` — ISO2 code + English country name
- `cities.json` — cities keyed by ISO2 code, each with `name`, `lat`, `lon`

Source: [GeoNames](https://www.geonames.org/) `countryInfo.txt` + `cities15000.txt`  
Filter: population ≥ 50,000 or capital/admin seat (`PPLC`/`PPLA`), max 100 cities per country.

Regenerate with GeoNames dumps in `/tmp/geonames/`:

```bash
python3 scripts/generate-city-data.py
```
