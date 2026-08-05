<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Storage;

enum DataFile: string
{
    case Repositories = 'gh_repositories.json';
    case Contributors = 'contributors.json';
    case PullRequests = 'gh_pullrequests.json';
    case PullRequestsAll = 'gh_pullrequests_all.json';
    case Issues = 'gh_issues.json';
    case SecurityAdvisories = 'gh_security_advisories.json';
    case ContributorsPullRequests = 'contributors_prs.json';
    case NewContributors = 'newcontributors.json';
    case TopReviewers = 'top_reviewers.json';
    case TopIssues = 'top_issues.json';
    case TopPullRequests = 'top_pullrequests.json';
    case TopSecurity = 'top_security.json';

    public function producedBy(): string
    {
        return match ($this) {
            self::Repositories => 'traces:fetch:repositories',
            self::Contributors => 'traces:fetch:contributors',
            self::PullRequests => 'traces:fetch:pullrequests:merged',
            self::PullRequestsAll => 'traces:fetch:pullrequests:all',
            self::Issues => 'traces:fetch:issues',
            self::SecurityAdvisories => 'traces:fetch:security-advisories',
            self::ContributorsPullRequests => 'traces:generate:contributors',
            self::NewContributors => 'traces:generate:newcontributors',
            self::TopReviewers, self::TopIssues, self::TopPullRequests => 'traces:generate:topstats',
            self::TopSecurity => 'traces:generate:topsecurity',
        };
    }
}
