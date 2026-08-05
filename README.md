# Traces

Fork of [PrestaShop/traces](https://github.com/PrestaShop/traces), a Symfony CLI application
that turns a GitHub organization's activity into the static JSON files a contributors website
can consume.

Compared to upstream, this fork:

* reads the GitHub organization from the configuration file instead of hardcoding it
* drops the companies leaderboard, which relied on a `Sponsor company` field absent from most
  pull request templates
* takes its token from the environment only

## Installation

```bash
composer install
cp .env.example .env   # then set GH_TOKEN
cp config.dist.yml config.yml
```

The token needs the `repo` and `read:org` scopes:
https://github.com/settings/tokens/new?description=traces&scopes=repo,read:org

It is read from `GH_TOKEN`, either exported in the environment or set in `.env`.

## Usage

Every command accepts `--config` (default `config.dist.yml`). `make generate` runs them in order.

```bash
# 1- Fetch the organization repositories
$ php bin/console traces:fetch:repositories
## gh_repositories.json

# 2- Fetch contributors and their commits (-r limits it to one repository)
$ php bin/console traces:fetch:contributors -r <repository>
## contributors.json

# 3- Fetch merged pull requests
$ php bin/console traces:fetch:pullrequests:merged
## gh_pullrequests.json

# 4- Fetch every pull request and its reviews
$ php bin/console traces:fetch:pullrequests:all
## gh_pullrequests_all.json

# 5- Fetch issues (pull requests excluded)
$ php bin/console traces:fetch:issues
## gh_issues.json

# 6- Fetch published security advisories and their credits
$ php bin/console traces:fetch:security-advisories
## gh_security_advisories.json

# 7- Generate contributor statistics
$ php bin/console traces:generate:contributors
## contributors_prs.json

# 8- Generate the newcomers list
$ php bin/console traces:generate:newcontributors --limitNew=10
## newcontributors.json

# 9- Generate the reviewers/issues/pull-requests leaderboards
$ php bin/console traces:generate:topstats
## top_reviewers.json, top_issues.json, top_pullrequests.json
## and contributors_prs.json is enriched with reviews / issuesOpened / pullRequestsOpened

# 10- Generate the security contributors leaderboard
$ php bin/console traces:generate:topsecurity
## top_security.json
```

## Configuration

See `config.dist.yml`.

Option               | Description
---------------------|-------------------------------------------------------------------------
organization         | GitHub organization to read from. Required.
exclusions           | Logins to leave out (bots, service accounts).
keepExcludedUsers    | Flag excluded contributors instead of filtering them out.
fieldsWhitelist      | Fields kept from the API result. Leave blank to keep them all.
extractEmailDomain   | Extract the user's email domain into the generated file.
keepedRepositories   | Archived repositories to keep anyway.
repositoryCategories | Repositories grouped by category. Anything unlisted falls into `others`.

## Development

```bash
make qa       # cs + stan + test
make cs-fix   # apply the coding standard
```

The project follows the [Sylius coding standard](https://github.com/Sylius-Labs/CodingStandard),
is analysed with PHPStan and tested with PHPUnit.

## License

MIT — see [LICENSE.md](LICENSE.md). Copyright (c) Since 2007 PrestaShop.