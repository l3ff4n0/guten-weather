#!/usr/bin/env python3
"""
Generate curated countries.json + cities.json from GeoNames dumps.

Expects:
  /tmp/geonames/countryInfo.txt
  /tmp/geonames/cities15000.txt

Download:
  curl -fsSL -o /tmp/geonames/cities15000.zip https://download.geonames.org/export/dump/cities15000.zip
  curl -fsSL -o /tmp/geonames/countryInfo.txt https://download.geonames.org/export/dump/countryInfo.txt
  unzip -o /tmp/geonames/cities15000.zip -d /tmp/geonames
"""

from __future__ import annotations

import json
import os
from collections import defaultdict

ROOT = os.path.join(os.path.dirname(__file__), '..', 'data')
COUNTRY_INFO = '/tmp/geonames/countryInfo.txt'
CITIES = '/tmp/geonames/cities15000.txt'
MIN_POP = 50000
MAX_PER_COUNTRY = 100


def main() -> None:
	countries = []
	with open(COUNTRY_INFO, encoding='utf-8') as handle:
		for line in handle:
			if not line.strip() or line.startswith('#'):
				continue
			parts = line.rstrip('\n').split('\t')
			if len(parts) < 5 or len(parts[0]) != 2:
				continue
			countries.append({'code': parts[0], 'name': parts[4]})

	countries.sort(key=lambda item: item['name'].lower())

	by_country: dict[str, list] = defaultdict(list)
	seen: dict[str, set] = defaultdict(set)

	with open(CITIES, encoding='utf-8') as handle:
		for line in handle:
			parts = line.rstrip('\n').split('\t')
			if len(parts) < 15:
				continue
			name = parts[2] or parts[1]
			try:
				lat = float(parts[4])
				lon = float(parts[5])
				population = int(parts[14] or 0)
			except ValueError:
				continue
			country = parts[8]
			feature = parts[7]
			if len(country) != 2 or not name:
				continue
			is_admin = feature in ('PPLC', 'PPLA')
			if population < MIN_POP and not is_admin:
				continue
			key = name.lower()
			if key in seen[country]:
				continue
			seen[country].add(key)
			by_country[country].append(
				{
					'name': name,
					'lat': round(lat, 4),
					'lon': round(lon, 4),
					'_pop': population,
				}
			)

	cities_out = {}
	for country_code, rows in by_country.items():
		rows.sort(key=lambda row: (-row['_pop'], row['name'].lower()))
		if len(rows) > MAX_PER_COUNTRY:
			rows = rows[:MAX_PER_COUNTRY]
		clean = [
			{'name': row['name'], 'lat': row['lat'], 'lon': row['lon']}
			for row in rows
		]
		clean.sort(key=lambda row: row['name'].lower())
		cities_out[country_code] = clean

	countries = [c for c in countries if c['code'] in cities_out]

	os.makedirs(ROOT, exist_ok=True)
	countries_path = os.path.join(ROOT, 'countries.json')
	cities_path = os.path.join(ROOT, 'cities.json')

	with open(countries_path, 'w', encoding='utf-8') as handle:
		json.dump(countries, handle, ensure_ascii=False, separators=(',', ':'))
	with open(cities_path, 'w', encoding='utf-8') as handle:
		json.dump(cities_out, handle, ensure_ascii=False, separators=(',', ':'))

	total = sum(len(rows) for rows in cities_out.values())
	print(f'Wrote {len(countries)} countries, {total} cities')
	print(f'{countries_path} ({os.path.getsize(countries_path)} bytes)')
	print(f'{cities_path} ({os.path.getsize(cities_path)} bytes)')


if __name__ == '__main__':
	main()
