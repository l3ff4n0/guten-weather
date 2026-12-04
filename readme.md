=== Cloud Weather ===
Contributors:      Stefano Frasson Pianizzola
Tags:              block, weather, forecast
Tested up to:      6.7
Requires at least: 6.2
Requires PHP:      7.4
Stable tag:        0.4.1
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Gutenberg block to display current weather and forecasts via WeatherAPI.com.

### Features

- [x] Current weather layout
- [x] Forecast layout (with capped hourly carousel)
- [x] Country → City selector with latitude/longitude
- [x] Static and animated icons
- [x] Color and border-radius controls
- [x] Server-side API key (never exposed to visitors)
- [x] Transient caching for WeatherAPI responses
- [x] Compatibility with WordPress 6.2+

### CI / Release

- **CI** (`.github/workflows/ci.yml`): on every push/PR to `master` or `next-version`, runs `npm ci`, `lint:js`, and `build`.
- **Release** (`.github/workflows/release.yml`): on a `v*` tag (or manual workflow dispatch), builds assets, creates `cloud-weather.zip`, and publishes a GitHub Release with the zip attached.

#### Publish a release

1. Bump the version in `cloud-weather.php`, `block.json`, `package.json`, and `readme.md` (`Stable tag`) so they all match.
2. Merge your changes to `master` (CI should be green).
3. Tag and push:

```bash
git tag v0.4.1
git push origin v0.4.1
```

4. GitHub Actions builds the installable zip and attaches it to the release for that tag.

You can also run **Actions → Release → Run workflow** to publish a release for the current package version without pushing a tag first.
