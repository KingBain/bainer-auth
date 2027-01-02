<?php

declare(strict_types=1);

use PHPUnit\Event\Code\TestMethod;
use PHPUnit\Event\Facade;
use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\FinishedSubscriber;
use PHPUnit\Event\Test\Prepared;
use PHPUnit\Event\Test\PreparedSubscriber;
use SimpleSAML\Configuration;
use SimpleSAML\Test\Module\admin\Controller\FederationTest;

// The workflow runs PHPUnit from the assembled gateway root.
require getcwd() . '/tests/bootstrap.php';

// FederationTest::setUp() replaces the global SSP configuration. Supply
// the OIDC federation hook's database only after that setup has finished.
$fixture = new class implements PreparedSubscriber {
    private ?array $original = null;

    public function notify(Prepared $event): void
    {
        $test = $event->test();
        if (!$test instanceof TestMethod || $test->className() !== FederationTest::class) {
            return;
        }

        $this->original = Configuration::getInstance()->toArray();
        Configuration::loadFromArray([
            'database.dsn' => 'sqlite::memory:',
            'database.persistent' => false,
        ] + $this->original, '[ARRAY]', 'simplesaml');
    }

    public function restore(): void
    {
        if ($this->original !== null) {
            Configuration::loadFromArray($this->original, '[ARRAY]', 'simplesaml');
            $this->original = null;
        }
    }
};

Facade::instance()->registerSubscribers(
    $fixture,
    new class ($fixture->restore(...)) implements FinishedSubscriber {
        public function __construct(private readonly Closure $restore)
        {
        }

        public function notify(Finished $event): void
        {
            ($this->restore)();
        }
    },
);
