# Laravel Package Port Status

Laravel now has versions beyond PHP. This site tracks the most popular Laravel PHP packages and whether each has been ported to the other languages Laravel runs in (currently **Rust** and **Go**), so you can see what's ready and what's still waiting on someone to build it.

## How it works

There is no database. Everything lives in flat files in [`data/`](data) so anyone can update it with a pull request:

```
data/
├── languages.json          # The language columns (Rust, Go, …)
├── stats.json              # Packagist downloads and stars (generated, don't edit by hand)
├── schema/
│   └── package.schema.json # JSON schema for editor autocomplete and validation
└── packages/
    └── {vendor}/{package}.json   # One file per package, with its ports
```

- **Rows** are packages in `data/packages/`.
- **Columns** are languages in `data/languages.json`.
- **Cells** are the `ports` entries in each package file. A missing entry means "needs port".

The full dataset is also available as JSON at `/packages.json`.

## Contributing

Know of a port? Click **Edit** next to a package on the site, add it, and open a PR. See [CONTRIBUTING.md](CONTRIBUTING.md) for what counts as a port, statuses, which packages we track, and adding languages.

The list is maintained with help from [Amp](https://ampcode.com), an AI coding agent. It checks GitHub for new ports every hour and reviews pull requests against the rules in CONTRIBUTING.md, so you may see automated replies posted from Matt Stauffer's account. See [How this list is maintained](CONTRIBUTING.md#how-this-list-is-maintained).

## Development

```bash
composer setup
composer dev
php artisan test
```

Download and star counts are refreshed from Packagist with `php artisan ports:refresh-stats`. A scheduled GitHub Action does this weekly and opens a PR.

## License

MIT. See [LICENSE](LICENSE).
