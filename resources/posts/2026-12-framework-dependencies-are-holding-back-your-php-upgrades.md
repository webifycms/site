---
title: 'Framework Dependencies Are Holding Back Your PHP Upgrades'
slug: framework-dependencies-are-holding-back-your-php-upgrades
date: '2026-12-15'
category: 'Guide'
author: 1
---

# Framework Dependencies Are Holding Back Your PHP Upgrades

Upgrading PHP should be a language upgrade. Too often, it becomes a framework migration: wait for a compatible release, change the APIs your business code calls, then retest everything around it. That is the uncomfortable finding in the [State of PHP 2026 report](https://lp.jetbrains.com/the-state-of-php-2026/), from JetBrains PhpStorm and The PHP Foundation.

Asked about the main challenges to upgrading PHP, 53% of developers named framework dependency or compatibility issues. It was the top answer, ahead of legacy or complex codebases at 44%. The survey also found that 24% of respondents still regularly use PHP 7.4, so this is not a hypothetical upgrade problem. It covered 6,471 developers between June and October 2026.

That delay has a cost: missed security support, newer libraries, performance improvements, and a harder time attracting developers who want current tooling. This is where architecture can help, and it is one reason WebifyCMS is built the way it is.

## How a Framework Ends Up Deciding

It rarely happens in one step. Your models extend the framework's base class. Your services call its helpers. Your validation rules live in its request objects.

A year or two later, the business rules and the framework are one thing. A new PHP version needs a newer framework release. That release changes APIs your business code calls directly. A language upgrade has turned into a rewrite of code that had nothing to do with the language.

PHP upgrades still need work without a framework, because deprecations are real. The difference is how many things have to move at the same time.

## Keeping the Business Rules Out of Reach

WebifyCMS follows Clean Architecture and Domain-Driven Design. Dependencies point inward. The domain layer holds the business rules and knows nothing about the router, the database, or the console.

When the domain needs something from outside, it describes what it needs as an interface — for example, [SlugifyInterface](https://github.com/webifycms/ext-base/blob/main/src/Domain/Service/SlugifyInterface.php):

```php
namespace Webify\Base\Domain\Service;

interface SlugifyInterface
{
    public function slugify(string $text): string;
}
```

The library that does the work sits in the infrastructure layer, behind that contract, in [SymfonyAsciiSlugify](https://github.com/webifycms/ext-base/blob/main/src/Infrastructure/Service/SymfonyAsciiSlugify.php):

```php
namespace Webify\Base\Infrastructure\Service;

final readonly class SymfonyAsciiSlugify implements SlugifyInterface
{
    public function __construct(private AsciiSlugger $slugger) {}

    public function slugify(string $text): string
    {
        return $this->slugger->slug($text)->toString();
    }
}
```

If a Symfony release holds back a PHP upgrade, or changes its API, the fix belongs in this adapter. You can update it or replace it. The code that asks for a slug does not change.

ID generation and domain event publishing follow the same pattern. Automated architecture tests with [phpat](https://github.com/phpat/phpat) — see [ArchitectureSpec](https://github.com/webifycms/ext-base/blob/main/test/Architecture/ArchitectureSpec.php) — also fail the analysis if the domain starts depending on the application or infrastructure layers.

## What This Does Not Solve

WebifyCMS is not dependency-free. Its infrastructure uses components from Symfony, The PHP League, Laravel's Illuminate, and others. Any of them can lag behind a new PHP release.

Not every library is hidden behind our own interface either. Route definitions, for example, use League's router directly. Replacing it would touch your code.

It will not rescue an existing application on PHP 7.4. WebifyCMS requires PHP 8.4 or higher, and it is still in alpha.

The promise is narrower, but more useful: upgrade work should stay at the edges, and your business rules should survive it.

## Build So You Can Move

You do not need WebifyCMS to apply this. Keep your business rules in plain PHP. Put third-party code behind interfaces you own. Let a tool check the boundaries, because good intentions fade under deadlines.

If you want to see these ideas in a working codebase, explore [WebifyCMS on GitHub](https://github.com/webifycms). Start with [ext-base](https://github.com/webifycms/ext-base), read the architecture tests, and tell us where the boundaries hold and where they leak.

Source: [The State of PHP 2026 Report](https://lp.jetbrains.com/the-state-of-php-2026/), JetBrains PhpStorm with The PHP Foundation.
