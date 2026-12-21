<?php

/**
 * Unit bootstrap for the theme.
 *
 * Loads Composer and Patchwork, defines ABSPATH and declares the WordPress classes the tests
 * touch. functions.php is not loaded here: tests/Pest.php loads it from the first test's setup,
 * so that what the file does at include time happens inside a test and is covered by it.
 */

declare(strict_types=1);

require_once __DIR__.'/../vendor/autoload.php';

require_once __DIR__.'/../vendor/antecedent/patchwork/Patchwork.php';

require_once __DIR__.'/QueryLog.php';

if (! defined('ABSPATH')) {
    define('ABSPATH', sys_get_temp_dir().'/news-uams-tests-no-wordpress/');
}

/*
 * The WordPress classes the theme and its tests touch, declared by hand because WordPress is not
 * loaded. They are evaluated rather than declared so that static analysis keeps reading the real
 * ones from the WordPress stubs.
 */
eval(<<<'PHP'
class WP_Error
{
    public function __construct(public string $code = '', public string $message = '') {}
}

/**
 * A WP_Query that serves the posts a test queues, in the order the template asks for them.
 *
 * Queue one list of posts per query with QueryLog::$queue; every query the template builds shifts
 * the next list off it and records its arguments in QueryLog::$received.
 */
class WP_Query
{
    /** @var list<object> */
    public array $posts = [];

    public int $current_post = -1;

    /**
     * How many times have_posts() has answered true since the loop last moved to a post. A template
     * asks it at most twice before moving (an `if` around a `while`), so a count past the limit is
     * a loop that never advances, which would otherwise run until the test times out.
     */
    private int $checks_without_moving = 0;

    /** @param array<string, mixed> $args */
    public function __construct(array $args = [])
    {
        QueryLog::$received[] = $args;
        $this->posts = array_shift(QueryLog::$queue) ?? [];
    }

    /**
     * @throws LogicException When the loop asks again and again without moving to a post.
     */
    public function have_posts(): bool
    {
        if ($this->current_post + 1 < count($this->posts)) {
            if (++$this->checks_without_moving > 10) {
                throw new LogicException('The loop asked have_posts() more than 10 times without moving to a post.');
            }

            return true;
        }

        $this->current_post = -1;

        return false;
    }

    public function the_post(): void
    {
        $this->checks_without_moving = 0;
        $this->current_post++;
        $GLOBALS['post'] = $this->posts[$this->current_post];
    }

    public function next_post(): object
    {
        $this->checks_without_moving = 0;
        $this->current_post++;

        return $this->posts[$this->current_post];
    }
}

class UAMS_Sidebar
{
    public const ID = 'sidebar';
}
PHP);

// cspell:ignore ABSPATH
