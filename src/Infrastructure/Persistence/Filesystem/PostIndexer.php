<?php

/**
 * The file is part of the "webifycms/site", WebifyCMS site.
 *
 * @see https://webifycms.com
 *
 * @copyright Copyright (c) 2026 WebifyCMS
 * @license https://webifycms.com/license
 * @author Mohammed Shifreen <mshifreen@gmail.com>
 */
declare(strict_types=1);

namespace App\Infrastructure\Persistence\Filesystem;

use Symfony\Component\Yaml\Yaml;
use UnexpectedValueException;
use Webify\Base\Application\Service\ConfigInterface;

/**
 * Generates a post-index from Markdown files with YAML front matter.
 *
 * Scans the posts directory for .md files, parses front matter,
 * generates excerpts, and returns a sorted index array.
 *
 * The optional "author" field is an author ID resolved from
 * resources/authors.json. Posts without it keep the WebifyCMS fallback.
 *
 * @phpstan-type Author array{
 *     id: int,
 *     name: string,
 *     bio: string,
 *     url: string,
 * }
 * @phpstan-type PostMeta array{
 *     title: string,
 *     slug: string,
 *     date: string,
 *     updated: string,
 *     category: string,
 *     excerpt: string,
 *     file: string,
 *     author: null|string,
 *     authorUrl: null|string,
 *     authorBio: null|string,
 * }
 */
final readonly class PostIndexer
{
	/**
	 * The allowed post categories.
	 *
	 * Keep this list small and descriptive. Posts without a matching
	 * category in their front matter fall back to "Update".
	 *
	 * @var list<string>
	 */
	public const array CATEGORIES = ['Announcement', 'Update', 'Guide'];

	/**
	 * The maximum length of the excerpt.
	 */
	private const int EXCERPT_MAX_LENGTH = 155;

	/**
	 * The URL schemes allowed for an author link.
	 *
	 * @var list<string>
	 */
	private const array AUTHOR_URL_SCHEMES = ['http', 'https'];

	/**
	 * @var string the path to the posts directory
	 */
	private string $path;

	/**
	 * The constructor.
	 */
	public function __construct(
		private ConfigInterface $config,
	) {
		$this->path = $this->config->basePath . '/resources/posts';
	}

	/**
	 * Generates the post-index from .md files.
	 *
	 * Scans the posts directory, parses YAML front matter from each file,
	 * generates excerpts, and returns the index sorted by date descending.
	 *
	 * @return list<PostMeta>
	 */
	public function generate(): array
	{
		$mdFiles = glob($this->path . '/*.md');

		if (false === $mdFiles || [] === $mdFiles) {
			return [];
		}

		$index = [];

		foreach ($mdFiles as $mdFile) {
			$basename = basename($mdFile);

			if ('posts.json' === pathinfo($basename, PATHINFO_FILENAME)) {
				continue;
			}

			$contents = file_get_contents($mdFile);

			if (false === $contents) {
				continue;
			}

			$post = $this->parseFrontMatter($contents, $basename);

			if (null !== $post) {
				$index[] = $post;
			}
		}

		usort($index, static fn (array $a, array $b): int => $b['date'] <=> $a['date']);

		return $index;
	}

	/**
	 * Returns the post-directory path.
	 */
	public function getPath(): string
	{
		return $this->path;
	}

	/**
	 * Parses YAML front matter and body from a .md file.
	 *
	 * @return null|PostMeta
	 */
	private function parseFrontMatter(string $contents, string $basename): ?array
	{
		if (!str_starts_with($contents, '---')) {
			return null;
		}

		$end = strpos($contents, '---', 3);

		if (false === $end) {
			return null;
		}

		$yamlBlock = substr($contents, 3, $end - 3);
		$body      = substr($contents, $end + 3);
		$metadata  = Yaml::parse($yamlBlock);

		if (!is_array($metadata) || !isset($metadata['title'], $metadata['slug'], $metadata['date'])) {
			return null;
		}

		$title   = $this->requireString($metadata['title'], 'title', $basename);
		$slug    = $this->requireString($metadata['slug'], 'slug', $basename);
		$date    = $this->requireString($metadata['date'], 'date', $basename);
		$updated = $this->requireString($metadata['updated'] ?? $date, 'updated', $basename);
		$author  = $this->resolveAuthor($metadata['author'] ?? null, $basename);

		return [
			'title'     => $title,
			'slug'      => $slug,
			'date'      => $date,
			'updated'   => $updated,
			'category'  => $this->resolveCategory($metadata['category'] ?? null),
			'excerpt'   => $this->generateExcerpt($body),
			'file'      => $basename,
			'author'    => $author['name'] ?? null,
			'authorUrl' => $author['url'] ?? null,
			'authorBio' => $author['bio'] ?? null,
		];
	}

	/**
	 * Returns a front-matter field as a string, or fails with a descriptive error.
	 */
	private function requireString(mixed $value, string $field, string $basename): string
	{
		if (!is_string($value)) {
			throw new UnexpectedValueException(sprintf(
				'Invalid front matter in "%s": "%s" must be a string, %s given.',
				$basename,
				$field,
				get_debug_type($value),
			));
		}

		return $value;
	}

	/**
	 * Resolves an author ID from front matter to an author record.
	 *
	 * @return null|Author
	 */
	private function resolveAuthor(mixed $value, string $basename): ?array
	{
		if (null === $value) {
			return null;
		}

		if (!is_int($value) || 1 > $value) {
			throw new UnexpectedValueException(sprintf(
				'Invalid front matter in "%s": "author" must be a positive integer ID, %s given.',
				$basename,
				get_debug_type($value),
			));
		}

		$authors = $this->loadAuthors();
		$author  = $authors[$value] ?? null;

		if (null === $author) {
			throw new UnexpectedValueException(sprintf(
				'Invalid front matter in "%s": unknown author ID %d.',
				$basename,
				$value,
			));
		}

		return $author;
	}

	/**
	 * Loads and validates authors from resources/authors.json.
	 *
	 * @return array<int, Author>
	 */
	private function loadAuthors(): array
	{
		$path = $this->config->basePath . '/resources/authors.json';

		if (!file_exists($path)) {
			throw new UnexpectedValueException(sprintf('Authors file not found: "%s".', $path));
		}

		$contents = file_get_contents($path);

		if (false === $contents) {
			throw new UnexpectedValueException(sprintf('Unable to read authors file: "%s".', $path));
		}

		$data = json_decode($contents, true);

		if (!is_array($data)) {
			throw new UnexpectedValueException(sprintf('Invalid authors file "%s": expected a JSON array.', $path));
		}

		$authors = [];

		foreach ($data as $item) {
			if (!is_array($item)) {
				throw new UnexpectedValueException(sprintf(
					'Invalid authors file "%s": each entry must be an object.',
					$path,
				));
			}

			$id = $item['id'] ?? null;

			if (!is_int($id) || 1 > $id) {
				throw new UnexpectedValueException(sprintf(
					'Invalid authors file "%s": "id" must be a positive integer, %s given.',
					$path,
					get_debug_type($id),
				));
			}

			if (isset($authors[$id])) {
				throw new UnexpectedValueException(sprintf(
					'Invalid authors file "%s": duplicate author ID %d.',
					$path,
					$id,
				));
			}

			$name = $this->requireAuthorString($item['name'] ?? null, 'name', $id, $path);
			$bio  = $this->requireAuthorString($item['bio'] ?? null, 'bio', $id, $path);
			$url  = $this->requireAuthorString($item['url'] ?? null, 'url', $id, $path);
			$url  = $this->requireHttpUrl($url, $id, $path);

			$authors[$id] = [
				'id'   => $id,
				'name' => $name,
				'bio'  => $bio,
				'url'  => $url,
			];
		}

		return $authors;
	}

	/**
	 * Returns a required author field as a non-empty trimmed string.
	 */
	private function requireAuthorString(mixed $value, string $field, int $id, string $path): string
	{
		if (!is_string($value) || '' === trim($value)) {
			throw new UnexpectedValueException(sprintf(
				'Invalid authors file "%s": "%s" for author %d must be a non-empty string, %s given.',
				$path,
				$field,
				$id,
				get_debug_type($value),
			));
		}

		return trim($value);
	}

	/**
	 * Validates an author URL and returns it in its original form.
	 */
	private function requireHttpUrl(string $url, int $id, string $path): string
	{
		$validated = filter_var($url, FILTER_VALIDATE_URL);

		if (false === $validated) {
			throw new UnexpectedValueException(sprintf(
				'Invalid authors file "%s": "url" for author %d must be a valid URL, "%s" given.',
				$path,
				$id,
				$url,
			));
		}

		$scheme = parse_url($validated, PHP_URL_SCHEME);

		if (!is_string($scheme) || !in_array(strtolower($scheme), self::AUTHOR_URL_SCHEMES, true)) {
			throw new UnexpectedValueException(sprintf(
				'Invalid authors file "%s": "url" for author %d must use http or https, "%s" given.',
				$path,
				$id,
				$url,
			));
		}

		return $validated;
	}

	/**
	 * Resolves the post category against the allowed list.
	 *
	 * Unknown or missing categories fall back to "Update" so the index
	 * never carries a category the templates do not know how to render.
	 */
	private function resolveCategory(mixed $category): string
	{
		if (is_string($category)) {
			foreach (self::CATEGORIES as $allowed) {
				if (0 === strcasecmp($category, $allowed)) {
					return $allowed;
				}
			}
		}

		return 'Update';
	}

	/**
	 * Derives an SEO-length excerpt from the first paragraph of the body.
	 */
	private function generateExcerpt(string $markdown): string
	{
		$lines      = explode("\n", $markdown);
		$text       = '';
		$inPara     = false;
		$isFrontEnd = false;

		foreach ($lines as $line) {
			$trimmed = trim($line);

			if ('---' === $trimmed) {
				$isFrontEnd = true;

				continue;
			}

			if ($isFrontEnd) {
				$isFrontEnd = false;

				continue;
			}

			if ('' === $trimmed) {
				if ($inPara) {
					break;
				}

				continue;
			}

			if (
				(bool) preg_match('/^#{1,6}\s/', $trimmed)
				|| (bool) preg_match('/^[-*_]{3,}$/', $trimmed)
				|| (bool) preg_match('/^>\s?/', $trimmed)
				|| (bool) preg_match('/^\d*\.\s|^[-*+]\s/', $trimmed)
			) {
				continue;
			}

			$inPara = true;
			$clean  = preg_replace(
				['/\[([^]]*)]\([^)]*\)/', '/[*_~`]{1,2}/', '/^#{1,6}\s*/'],
				['$1', '', ''],
				$trimmed
			);
			$text .= ' ' . $clean;
		}

		$excerpt = trim($text);
		$excerpt = html_entity_decode($excerpt, ENT_QUOTES);

		if (mb_strlen($excerpt) > self::EXCERPT_MAX_LENGTH) {
			$excerpt = mb_substr($excerpt, 0, self::EXCERPT_MAX_LENGTH - 3);
			$pos     = mb_strrpos($excerpt, ' ');

			if (false !== $pos) {
				$excerpt = mb_substr($excerpt, 0, $pos) . '...';
			}
		}

		return $excerpt;
	}
}
