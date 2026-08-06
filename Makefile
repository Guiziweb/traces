.PHONY: qa cs cs-fix stan psalm test coverage hooks clean generate

qa: cs stan psalm coverage

hooks:
	git config core.hooksPath .githooks

cs:
	vendor/bin/ecs check

cs-fix:
	vendor/bin/ecs check --fix

stan:
	vendor/bin/phpstan analyse -c phpstan.neon.dist

psalm:
	vendor/bin/psalm --no-progress

test:
	vendor/bin/phpunit

coverage:
	vendor/bin/phpunit --coverage-clover var/clover.xml
	vendor/bin/coverage-check var/clover.xml 100

clean:
	rm -f contributors.json
	rm -f contributors_prs.json
	rm -f gh_pullrequests.json
	rm -f gh_repositories.json
	rm -f newcontributors.json
	rm -f gh_issues.json
	rm -f gh_pullrequests_all.json
	rm -f top_reviewers.json
	rm -f top_issues.json
	rm -f top_pullrequests.json
	rm -f gh_security_advisories.json
	rm -f top_security.json

CONFIG ?= ./config.dist.yml
LIMIT_NEW ?= 10

generate:
	php bin/console traces:fetch:repositories --config="$(CONFIG)"
	php bin/console traces:fetch:contributors --config="$(CONFIG)"
	php bin/console traces:fetch:pullrequests:merged --config="$(CONFIG)"
	php bin/console traces:fetch:pullrequests:all --config="$(CONFIG)"
	php bin/console traces:fetch:issues --config="$(CONFIG)"
	php bin/console traces:fetch:security-advisories --config="$(CONFIG)"
	php bin/console traces:generate:contributors --config="$(CONFIG)"
	php bin/console traces:generate:newcontributors --limitNew=$(LIMIT_NEW) --config="$(CONFIG)"
	php bin/console traces:generate:topstats --config="$(CONFIG)"
	php bin/console traces:generate:topsecurity --config="$(CONFIG)"