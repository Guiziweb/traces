.PHONY: qa cs cs-fix stan test clean generate

qa: cs stan test

cs:
	vendor/bin/ecs check

cs-fix:
	vendor/bin/ecs check --fix

stan:
	vendor/bin/phpstan analyse -c phpstan.neon.dist

test:
	vendor/bin/phpunit

clean:
	rm -f contributors.json
	rm -f contributors_prs.json
	rm -f gh_loginsWOCompany.json
	rm -f gh_pullrequests.json
	rm -f gh_repositories.json
	rm -f newcontributors.json
	rm -f topcompanies.json
	rm -f topcompanies_prs.json
	rm -f gh_issues.json
	rm -f gh_pullrequests_all.json
	rm -f top_reviewers.json
	rm -f top_issues.json
	rm -f top_pullrequests.json
	rm -f gh_security_advisories.json
	rm -f top_security.json

generate:
	php bin/console traces:fetch:repositories --config="./config.dist.yml"
	php bin/console traces:fetch:contributors --config="./config.dist.yml"
	php bin/console traces:fetch:pullrequests:merged
	php bin/console traces:fetch:pullrequests:all
	php bin/console traces:fetch:issues
	php bin/console traces:generate:newcontributors --limitNew=10 --config="./config.dist.yml"
	php bin/console traces:generate:topcompanies --config="./config.dist.yml"
	php bin/console traces:generate:topstats --config="./config.dist.yml"
	php bin/console traces:fetch:security-advisories
	php bin/console traces:generate:topsecurity --config="./config.dist.yml"