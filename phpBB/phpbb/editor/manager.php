<?php
/**
 *
 * This file is part of the phpBB Forum Software package.
 *
 * @copyright (c) phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\\editor;

use phpbb\\textformatter\\parser_interface;
use phpbb\\textformatter\\renderer_interface;

/**
 * Shared rich-text preview pipeline backed by phpBB's configured s9e formatter.
 *
 * This deliberately delegates parsing and rendering to phpBB's formatter so
 * custom BBCodes, censoring, URL policy, mentions and user display settings
 * remain consistent with normal forum posts.
 */
class manager
{
	protected $parser;
	protected $renderer;
	protected $max_length;

	public function __construct(parser_interface $parser, renderer_interface $renderer, int $max_length = 60000)
	{
		$this->parser = $parser;
		$this->renderer = $renderer;
		$this->max_length = max(1, $max_length);
	}

	/**
	 * Parse and render untrusted composer input for a live preview.
	 *
	 * @return array{html: string, errors: array, valid: bool, character_count: int}
	 */
	public function preview(string $source): array
	{
		$length = mb_strlen($source, 'UTF-8');
		if ($length > $this->max_length)
		{
			throw new \\LengthException('The editor content exceeds the configured character limit.');
		}

		$parsed = $this->parser->parse($source);
		$errors = $this->parser->get_errors();

		return [
			'html' => $this->renderer->render($parsed),
			'errors' => $errors,
			'valid' => empty($errors),
			'character_count' => $length,
		];
	}

	/**
	 * Return the maximum source length accepted by this preview service.
	 */
	public function get_max_length(): int
	{
		return $this->max_length;
	}
}
